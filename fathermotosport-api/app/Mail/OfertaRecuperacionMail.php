<?php

namespace App\Mail;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductImage;
use App\Support\CorreosDeVentas;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Oferta de recuperación, escrita por el equipo de ventas, para un pedido que no se
 * pagó (aunque ya esté cancelado): el video del producto del catálogo, su ficha y un
 * cupón personal de un uso con el carrito listo para retomar. Sale SIEMPRE de la
 * casilla de ventas (config mail.ventas) y las respuestas llegan ahí.
 */
class OfertaRecuperacionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public Coupon $coupon, public ?string $nota = null)
    {
        $this->locale($order->idioma());
    }

    public function envelope(): Envelope
    {
        $ventas = new Address(config('mail.ventas.address'), config('mail.ventas.name'));
        $order = $this->order->loadMissing(['items.variant.product']);

        return new Envelope(
            from: $ventas,
            replyTo: [$ventas],
            subject: __($this->esFijo() ? 'oferta_recuperacion.subject_fixed' : 'oferta_recuperacion.subject', [
                'product' => $order->items->first()?->variant?->product?->name ?? 'FatherMotoSport',
                'pct' => $this->porcentaje(),
                'amount' => $this->porcentaje(),
            ], $order->idioma()),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.CorreosDeVentas::urlBaja($this->order).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            'Resend-Idempotency-Key' => "oferta-recuperacion:{$this->order->getKey()}:{$this->coupon->code}",
        ]);
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing(['items.variant.product.images', 'address', 'user']);
        $l = $order->idioma();

        return new Content(
            text: 'emails.oferta-recuperacion',
            with: [
                'order' => $order,
                'l' => $l,
                'nombre' => CorreosDeVentas::nombre($order),
                'items' => $order->items->map(function ($item) use ($order) {
                    $product = $item->variant?->product;
                    $video = $product?->images?->firstWhere('media_type', ProductImage::VIDEO);

                    return [
                        'name' => $product?->name ?? 'Producto',
                        'size' => $item->size,
                        'quantity' => $item->quantity,
                        'video' => $video ? ProductImage::publicUrl($video->url) : null,
                        'url' => $product?->slug ? CorreosDeVentas::urlWeb($order, '/product/'.$product->slug, [
                            'utm_source' => 'email', 'utm_medium' => 'recuperacion', 'utm_campaign' => 'oferta-recuperacion',
                        ]) : null,
                    ];
                })->all(),
                'pct' => $this->porcentaje(),
                'fijo' => $this->esFijo(),
                'hora' => $this->horaLocal($order),
                'codigo' => $this->coupon->code,
                'vence' => $this->coupon->end_date?->locale($l)->translatedFormat($l === 'en' ? 'F j' : 'j \d\e F'),
                'urlCarrito' => CorreosDeVentas::urlRetomar($order, 'oferta-recuperacion', ['cupon' => $this->coupon->code]),
                'ventas' => config('mail.ventas.address'),
                'web' => rtrim(config('app.frontend_url', 'https://fathermotosport.com'), '/'),
                'nota' => $this->nota,
            ],
        );
    }

    private function esFijo(): bool
    {
        return $this->coupon->type === 'fixed';
    }

    /** Hora de vencimiento en la zona del cliente (cupones generales de pocas horas). */
    private function horaLocal(Order $order): array
    {
        [$zona, $etiqueta] = match (mb_strtolower((string) $order->address?->country)) {
            'méxico', 'mexico', 'mx' => ['America/Mexico_City', 'mx'],
            'españa', 'espana', 'spain', 'es' => ['Europe/Madrid', 'es'],
            'estados unidos', 'united states', 'usa', 'us' => ['America/Chicago', 'us'],
            default => ['America/La_Paz', 'bo'],
        };
        $l = $order->idioma();
        $fin = $this->coupon->expires_at ?? $this->coupon->end_date;

        return [
            'date' => $fin?->copy()->timezone($zona)->locale($l)->translatedFormat($l === 'en' ? 'F j' : 'j \d\e F'),
            'hour' => $fin?->copy()->timezone($zona)->format($l === 'en' ? 'g:i A' : 'H:i'),
            'zone' => __("oferta_recuperacion.zone_{$etiqueta}", [], $l),
        ];
    }

    private function porcentaje(): string
    {
        return rtrim(rtrim(number_format((float) $this->coupon->value, 2, '.', ''), '0'), '.');
    }
}
