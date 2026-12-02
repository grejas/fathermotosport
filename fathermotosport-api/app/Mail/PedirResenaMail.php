<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\CorreosDeVentas;
use App\Support\ImagenDeCorreo;
use App\Support\PieDeCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Pide la reseña unos días después de la entrega (resenas:pedir). Una por pedido.
 * Cada producto trae sus 5 estrellas: el clic abre la página de reseña del pedido con
 * ese producto y esa puntuación ya elegidos (entra con el token: no hace falta cuenta).
 * Sale y se responde en ventas@.
 */
class PedirResenaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->locale($order->idioma());
    }

    public function envelope(): Envelope
    {
        $ventas = (string) config('mail.ventas.address');

        return new Envelope(
            from: new Address($ventas, 'FatherMotoSport'),
            replyTo: [new Address($ventas, (string) config('mail.ventas.name'))],
            subject: __('pedir_resena.subject', ['name' => CorreosDeVentas::nombre($this->order) ?? ''], $this->order->idioma()),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.CorreosDeVentas::urlBaja($this->order).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            'Resend-Idempotency-Key' => "resena:{$this->order->getKey()}",
        ]);
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing(['items.variant.product.images', 'address', 'user']);
        $productos = $order->items
            ->filter(fn ($item) => $item->variant?->product !== null)
            ->unique(fn ($item) => $item->variant->product->id)
            ->values()
            ->map(fn ($item) => [
                'id' => $item->variant->product->id,
                'name' => $item->variant->product->name,
                'image' => ImagenDeCorreo::url($item->variant->product->primary_image, comprobarArchivo: true),
                'stars' => collect(range(1, 5))->mapWithKeys(fn ($n) => [
                    $n => CorreosDeVentas::urlResena($order, ['producto' => $item->variant->product->id, 'estrellas' => $n]),
                ])->all(),
            ]);

        return new Content(
            view: 'emails.pedir-resena',
            with: [
                'order' => $order,
                'emailLocale' => $order->idioma(),
                'nombre' => CorreosDeVentas::nombre($order),
                'productos' => $productos,
                'urlResena' => CorreosDeVentas::urlResena($order),
                'urlBaja' => CorreosDeVentas::urlBaja($order),
                'urlTienda' => CorreosDeVentas::urlWeb($order, ''),
                'nombreTienda' => PieDeCorreo::TIENDA,
            ],
        );
    }
}
