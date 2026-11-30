<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Último día de la Black Week 2026: un único correo a quien llegó al checkout y no pagó.
 * Sale SIEMPRE de la casilla de ventas (config mail.ventas) y las respuestas llegan ahí.
 *
 * - pendiente: el pedido sigue vivo (pago manual por coordinar) → se le pide completar el pago.
 * - cancelado: el pedido venció → se le invita a volver a la web antes de las 23:59.
 */
class UltimoDiaCheckoutMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function vivo(): bool
    {
        return $this->order->status !== 'cancelled' && $this->order->payment_status === 'pending';
    }

    public function envelope(): Envelope
    {
        $ventas = new Address(config('mail.ventas.address'), config('mail.ventas.name'));
        $clave = $this->vivo() ? 'subject_pendiente' : 'subject_cancelado';

        return new Envelope(
            from: $ventas,
            replyTo: [$ventas],
            subject: __("ultimo_dia_checkout.{$clave}", ['order' => $this->order->order_number], $this->order->idioma()),
        );
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing(['items.variant.product', 'address', 'user']);
        $web = rtrim((string) config('app.frontend_url', 'https://www.fathermotosport.com'), '/');
        $prefijo = $order->idioma() === Order::LOCALES[0] ? '' : '/'.$order->idioma();
        $utm = 'utm_source=email&utm_medium=ventas&utm_campaign=black-week-2026&utm_content=ultimo-dia-checkout';

        $completo = $order->user?->first_name ?: $order->address?->full_name;
        $nombre = (blank($completo) || $completo === Order::DATO_PENDIENTE) ? '' : (strtok(trim($completo), ' ') ?: '');

        return new Content(
            text: 'emails.ultimo-dia-checkout',
            with: [
                'order' => $order,
                'nombre' => $nombre,
                'vivo' => $this->vivo(),
                'items' => $order->items->map(fn ($i) => [
                    'name' => $i->variant?->product?->name ?? 'Producto',
                    'size' => $i->size,
                    'url' => $i->variant?->product?->slug ? "{$web}{$prefijo}/product/{$i->variant->product->slug}?{$utm}" : null,
                ])->all(),
                'urlPago' => $order->urlParaPagar(),
                'urlTienda' => "{$web}{$prefijo}/catalog?{$utm}",
                'l' => $order->idioma(),
                'ventas' => config('mail.ventas.address'),
                'web' => $web,
            ],
        );
    }
}
