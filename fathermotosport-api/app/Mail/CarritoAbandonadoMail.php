<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\PromoCascos;
use App\Support\CorreosDeVentas;
use App\Support\EntregaNavidad;
use App\Support\ImagenDeCorreo;
use App\Support\PieDeCorreo;
use App\Support\RegaloVisera;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Secuencia de recuperación de un pedido que no se pagó (carritos:recuperar):
 *   paso 1 (1 h)  — ¿tuviste algún problema? + retomar la compra.
 *   paso 2 (24 h) — responde las dudas típicas: aduana, talla, pagos, desistimiento.
 *   paso 3 (72 h) — último recordatorio; la promo de 2 cascos si está activa.
 * Sale y se responde en ventas@ (los escribe "el equipo"); lleva baja de un clic.
 */
class CarritoAbandonadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public int $paso)
    {
        $this->locale($order->idioma());
    }

    public function envelope(): Envelope
    {
        $ventas = (string) config('mail.ventas.address');

        return new Envelope(
            from: new Address($ventas, 'FatherMotoSport'),
            replyTo: [new Address($ventas, (string) config('mail.ventas.name'))],
            subject: __("carrito_abandonado.{$this->clave()}.subject", [], $this->order->idioma()),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.CorreosDeVentas::urlBaja($this->order).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            'Resend-Idempotency-Key' => "recuperacion-{$this->paso}:{$this->order->getKey()}",
        ]);
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing(['items.variant.product.images', 'address', 'user']);
        $idioma = $order->idioma();
        $contacto = PieDeCorreo::contacto();
        $navidad = EntregaNavidad::pedirHasta($order->address?->country ?? $order->country);

        return new Content(
            view: 'emails.carrito-abandonado',
            with: [
                'order' => $order,
                'paso' => $this->paso,
                'emailLocale' => $idioma,
                'nombre' => CorreosDeVentas::nombre($order),
                'miniaturas' => $order->items->mapWithKeys(fn ($item) => [
                    $item->id => ImagenDeCorreo::url($item->variant?->product?->primary_image, comprobarArchivo: true),
                ])->all(),
                'urlRetomar' => CorreosDeVentas::urlRetomar($order, "recuperacion-{$this->paso}", $this->conRegalo()
                    ? ['regalo' => RegaloVisera::firma($order)]
                    : []),
                // Paso 3 con casco: visera extra de regalo, 7 días desde este correo.
                'clave' => $this->clave(),
                'regaloHasta' => $this->conRegalo()
                    ? now()->addDays(RegaloVisera::DIAS_DE_VALIDEZ)->locale($idioma)->translatedFormat($idioma === 'en' ? 'F j' : 'j \d\e F')
                    : null,
                'urlBaja' => CorreosDeVentas::urlBaja($order),
                'urlTienda' => CorreosDeVentas::urlWeb($order, ''),
                'navidad' => $navidad ? $navidad->locale($idioma)->translatedFormat($idioma === 'en' ? 'F j' : 'j \d\e F') : null,
                'promo' => $this->paso === 3 ? $this->promoCascos() : null,
                'whatsapp' => $contacto['whatsapp'] !== null
                    ? 'https://wa.me/'.$contacto['whatsapp'].'?text='.rawurlencode(__('carrito_abandonado.wa_text', ['number' => $order->order_number], $idioma))
                    : null,
                'nombreTienda' => PieDeCorreo::TIENDA,
            ],
        );
    }

    /** El 3.er correo ofrece la visera de regalo si el carrito tenía un casco. */
    public function conRegalo(): bool
    {
        return $this->paso === 3 && RegaloVisera::teniaCasco($this->order);
    }

    /** Textos del paso: el 3 tiene su versión con regalo. */
    private function clave(): string
    {
        return $this->conRegalo() ? 'paso3_regalo' : "paso{$this->paso}";
    }

    /** Promo de 2+ cascos si está activa: el porcentaje y el mínimo, para el texto. */
    private function promoCascos(): ?array
    {
        try {
            $c = PromoCascos::config();
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return ($c['activa'] ?? false) ? ['percent' => (int) $c['porcentaje'], 'min' => (int) $c['minimo']] : null;
    }
}
