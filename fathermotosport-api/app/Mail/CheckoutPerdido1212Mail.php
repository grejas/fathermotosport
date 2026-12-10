<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\PrecioFinal;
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
 * Promo 12.12 para quien dejó un pedido sin pagar (carritos:promo-1212). Muestra lo que
 * dejó en el carrito con el precio de hoy (el de la oferta solo si de verdad está vigente)
 * y lo que está en oferta. Sale y se responde en ventas@; lleva baja de un clic.
 */
class CheckoutPerdido1212Mail extends Mailable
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
            subject: __('promo_1212.subject', [], $this->order->idioma()),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.CorreosDeVentas::urlBaja($this->order).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            'Resend-Idempotency-Key' => "promo-1212:{$this->order->getKey()}",
        ]);
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing(['items.variant.product.images', 'address', 'user']);
        $idioma = $order->idioma();
        $contacto = PieDeCorreo::contacto();
        $precios = app(PrecioFinal::class);

        $lineas = $order->items->map(function ($item) use ($precios) {
            $producto = $item->variant?->product;
            $actual = $producto ? $precios->de($producto) : null;
            $lista = $producto ? (float) $producto->price : null;
            $final = $actual ? (float) $actual['final_price'] : null;

            return [
                'item' => $item,
                'producto' => $producto,
                'imagen' => ImagenDeCorreo::url($producto?->primary_image, comprobarArchivo: true),
                'lista' => $lista !== null && $final !== null && $final < $lista ? $lista : null,
                'precio' => $final !== null ? $final * $item->quantity : (float) $item->subtotal,
            ];
        })->all();

        return new Content(
            view: 'emails.checkout-perdido-1212',
            with: [
                'emailLocale' => $idioma,
                'nombre' => CorreosDeVentas::nombre($order),
                'lineas' => $lineas,
                'urlRetomar' => CorreosDeVentas::urlRetomar($order, 'promo-1212'),
                'urlOfertas' => CorreosDeVentas::urlWeb($order, '/catalog', ['on_sale' => 1, 'utm_source' => 'email', 'utm_medium' => 'recuperacion', 'utm_campaign' => 'promo-1212']),
                'urlTienda' => CorreosDeVentas::urlWeb($order, ''),
                'urlBaja' => CorreosDeVentas::urlBaja($order),
                'whatsapp' => $contacto['whatsapp'] !== null
                    ? 'https://wa.me/'.$contacto['whatsapp'].'?text='.rawurlencode(__('promo_1212.wa_text', [], $idioma))
                    : null,
            ],
        );
    }
}
