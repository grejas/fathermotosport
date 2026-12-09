<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Recordatorio de pago, escrito por el equipo de ventas, para un pedido que sigue
 * pendiente (sobre todo los de pago coordinado: Mercado Pago México, transferencia),
 * que no entran en la recuperación automática. Sale SIEMPRE de la casilla de ventas
 * (config mail.ventas) y las respuestas llegan ahí: nunca desde un correo personal.
 */
class RecordarPagoMail extends Mailable
{
    use Queueable, SerializesModels;

    /** `ficha`: ficha de OXXO vigente (url del voucher y vencimiento), si la hay. */
    public function __construct(public Order $order, public ?string $nota = null, public ?array $ficha = null) {}

    public function envelope(): Envelope
    {
        $ventas = new Address(config('mail.ventas.address'), config('mail.ventas.name'));

        return new Envelope(
            from: $ventas,
            replyTo: [$ventas],
            subject: __('recordar_pago.subject', ['order' => $this->order->order_number], $this->order->idioma()),
        );
    }

    /** Total en USD y, con envío a México, su equivalente en pesos (la tarjeta se cobra en MXN). */
    private function totalConPesos(Order $order): string
    {
        $usd = 'USD '.number_format((float) $order->total, 2);
        if (! \App\Services\Payments\StripeService::cobraEnPesos($order, 'card')) {
            return $usd;
        }
        $usdPorPeso = app(ManualPaymentService::class)->usdPorPesoMexicano();

        return $usdPorPeso ? $usd.' (≈ '.number_format((float) $order->total / $usdPorPeso, 2).' MXN)' : $usd;
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing(['items.variant.product', 'address', 'user']);
        $pago = app(ManualPaymentService::class)->instrucciones($order);

        $completo = $order->user?->first_name ?: $order->address?->full_name;
        $nombre = blank($completo) || $completo === Order::DATO_PENDIENTE ? '' : (strtok(trim($completo), ' ') ?: '');

        return new Content(
            text: 'emails.recordar-pago',
            with: [
                'order' => $order,
                'nombre' => $nombre,
                'items' => $order->items->map(fn ($item) => [
                    'name' => $item->variant?->product?->name ?? 'Producto',
                    'size' => $item->size,
                    'quantity' => $item->quantity,
                ])->all(),
                // Monto en la moneda del cobro (MXN para Mercado Pago) o el total en USD.
                'monto' => $pago ? $pago['amount'].' '.$pago['currency'] : $this->totalConPesos($order),
                'metodo' => $order->payment_method,
                'vence' => ($this->ficha['vence'] ?? $order->payment_expires_at)?->timezone($order->address?->country === 'México' ? 'America/Mexico_City' : 'America/La_Paz')->format('d/m/Y H:i'),
                'url' => $this->ficha['url'] ?? $order->urlParaPagar(),
                'oxxo' => $this->ficha !== null,
                'l' => $order->idioma(),
                'web' => rtrim(config('app.frontend_url', 'https://fathermotosport.com'), '/'),
                'ventas' => config('mail.ventas.address'),
                'nota' => $this->nota,
            ],
        );
    }
}
