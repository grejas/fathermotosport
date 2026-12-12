<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * ¿El cliente está pagando ahora mismo? (3-D Secure, ficha OXXO vigente, PayPal aprobado
 * o cobro que entró y el webhook no llegó). Lanza si la pasarela no responde: quien llama
 * debe tratar la duda como "en curso" y no escribirle al cliente.
 */
class PagoEnCurso
{
    public const STRIPE = ['processing', 'requires_action', 'requires_capture', 'succeeded'];

    public const PAYPAL = ['APPROVED', 'COMPLETED'];

    public function __construct(private StripeService $stripe, private PaypalService $paypal) {}

    public function __invoke(Order $order): bool
    {
        foreach ($order->payments()->where('status', 'pending')->get() as $payment) {
            /** @var Payment $payment */
            $enCurso = match ($payment->provider) {
                'stripe' => in_array($this->stripe->confirmPayment($payment->transaction_id)['status'] ?? null, self::STRIPE, true),
                'paypal' => in_array($this->paypal->getOrder($payment->transaction_id)['status'] ?? null, self::PAYPAL, true),
                default => false,
            };
            if ($enCurso) {
                return true;
            }
        }

        return false;
    }
}
