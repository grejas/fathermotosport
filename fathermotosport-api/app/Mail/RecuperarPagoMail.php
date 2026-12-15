<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Payments\ManualPaymentService;
use App\Services\Payments\StripeService;
use App\Support\CorreosDeVentas;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * "Completa tu pago con tarjeta": para un pedido cuyo pago no se completó (cuotas que la
 * financiera no aprobó o que el cliente no terminó, tarjeta rechazada), aunque la limpieza
 * automática ya lo haya cancelado. Lleva el enlace que vuelve a cargar el carrito con los
 * mismos productos para pagar con tarjeta o Apple Pay / Google Pay. Sin descuentos ni
 * urgencia. Sale SIEMPRE de la casilla de ventas (config mail.ventas) y las respuestas
 * llegan ahí: nunca desde un correo personal.
 */
class RecuperarPagoMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string|null  $antes  Método con el que intentó pagar (p. ej. "Afterpay"), para nombrarlo.
     * @param  string|null  $idioma  es, en o pt; por defecto el del pedido.
     */
    public function __construct(
        public Order $order,
        public ?string $antes = null,
        public ?string $nota = null,
        public ?string $idioma = null,
    ) {
        $this->locale($this->idioma());
    }

    private function idioma(): string
    {
        return Order::idiomaValido($this->idioma) ?? $this->order->idioma();
    }

    public function envelope(): Envelope
    {
        $ventas = new Address(config('mail.ventas.address'), config('mail.ventas.name'));

        return new Envelope(
            from: $ventas,
            replyTo: [$ventas],
            subject: __('recuperar_pago.subject', ['order' => $this->order->order_number], $this->idioma()),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.CorreosDeVentas::urlBaja($this->order).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    /** Total en USD y, con envío a México, su equivalente en pesos (la tarjeta se cobra en MXN). */
    private function total(Order $order): string
    {
        $usd = 'USD '.number_format((float) $order->total, 2);
        if (! StripeService::cobraEnPesos($order, 'card')) {
            return $usd;
        }
        $usdPorPeso = app(ManualPaymentService::class)->usdPorPesoMexicano();

        return $usdPorPeso ? $usd.' (≈ '.number_format((float) $order->total / $usdPorPeso, 2).' MXN)' : $usd;
    }

    /** Enlace del botón: el carrito con los productos del pedido, listo para pagar. */
    public function url(): string
    {
        $url = CorreosDeVentas::urlRetomar($this->order, 'recuperar-pago');
        // Con otro idioma que el del pedido, la web también en ese idioma (el español va sin prefijo).
        if ($this->idioma() === $this->order->idioma()) {
            return $url;
        }
        $base = rtrim((string) config('app.frontend_url'), '/');
        $resto = substr($url, strlen($base));
        $resto = preg_replace('#^/('.implode('|', Order::LOCALES).')(?=/)#', '', $resto);
        $prefijo = $this->idioma() === Order::LOCALES[0] ? '' : '/'.$this->idioma();

        return $base.$prefijo.$resto;
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing(['items.variant.product', 'address', 'user']);

        return new Content(
            text: 'emails.recuperar-pago',
            with: [
                'order' => $order,
                'nombre' => CorreosDeVentas::nombre($order) ?? '',
                'items' => $order->items->map(fn ($item) => [
                    'name' => $item->variant?->product?->name ?? 'Producto',
                    'size' => $item->size,
                    'quantity' => $item->quantity,
                ])->all(),
                'monto' => $this->total($order),
                'antes' => filled($this->antes) ? trim((string) $this->antes) : null,
                'url' => $this->url(),
                'l' => $this->idioma(),
                'web' => rtrim(config('app.frontend_url', 'https://fathermotosport.com'), '/'),
                'ventas' => config('mail.ventas.address'),
                'nota' => $this->nota,
            ],
        );
    }
}
