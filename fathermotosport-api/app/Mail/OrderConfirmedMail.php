<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public ?User $user = null)
    {
        // Si no se pasa el usuario, usar el del pedido (puede ser null en guest).
        $this->user = $user ?? $order->user;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "✅ Tu pedido {$this->order->order_number} fue confirmado — FatherMotoSport",
            // Copia oculta a ventas@: cada pago confirmado deja constancia de que el correo salio.
            bcc: [new Address(config('mail.ventas.address'), config('mail.ventas.name'))],
        );
    }

    private function cobradoEnOtraMoneda(): ?string
    {
        $pago = $this->order->payments()
            ->where('status', 'approved')
            ->whereNotNull('amount')
            ->whereRaw('UPPER(currency) NOT IN (?, ?)', ['USD', 'USDT'])
            ->latest()
            ->first();

        return $pago ? number_format((float) $pago->amount, 2).' '.strtoupper((string) $pago->currency) : null;
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-confirmed',
            with: [
                'order' => $this->order->loadMissing(['items.variant.product', 'address']),
                // Cobro en otra moneda (tarjeta u OXXO de México en MXN, cuotas en EUR): lo que
                // realmente pagó, para que coincida con su banco.
                'cobrado' => $this->cobradoEnOtraMoneda(),
                'user' => $this->user,
            ],
        );
    }
}
