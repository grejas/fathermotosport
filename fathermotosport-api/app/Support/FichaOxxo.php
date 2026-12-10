<?php

namespace App\Support;

use App\Models\Order;
use App\Services\Payments\StripeService;
use Illuminate\Support\Carbon;

/**
 * Ficha de OXXO vigente de un pedido: el cliente ya la generó y todavía puede pagarla
 * en tienda (vence a los 3 días). Mientras esté vigente el pedido no es un abandono:
 * no se cancela y, en lugar de "¿tuviste algún problema?", se le recuerda la ficha.
 *
 * Solo se consulta a Stripe por los pedidos con un pago pendiente en pesos (OXXO, o la
 * tarjeta con envío a México).
 */
class FichaOxxo
{
    /**
     * @return array{url: ?string, vence: Carbon}|null null si no hay ficha vigente.
     *
     * @throws \Throwable si Stripe no responde (quien llama decide qué hacer).
     */
    public static function vigente(Order $order, StripeService $stripe): ?array
    {
        // Desde que la tarjeta de México también se cobra en pesos, un pago pendiente en
        // MXN puede ser de tarjeta: se revisan los últimos y vale el que tenga ficha.
        $pagos = $order->payments()
            ->where('provider', 'stripe')
            ->where('status', 'pending')
            ->whereRaw('LOWER(currency) = ?', ['mxn'])
            ->whereNotNull('transaction_id')
            ->latest()
            ->limit(3)
            ->get();

        foreach ($pagos as $pago) {
            $intent = $stripe->confirmPayment($pago->transaction_id);
            $ficha = $intent['next_action']['oxxo_display_details'] ?? null;

            if (($intent['status'] ?? null) !== 'requires_action' || ! is_array($ficha) || empty($ficha['expires_after'])) {
                continue;
            }

            $vence = Carbon::createFromTimestamp((int) $ficha['expires_after']);

            if ($vence->isFuture()) {
                return ['url' => $ficha['hosted_voucher_url'] ?? null, 'vence' => $vence];
            }
        }

        return null;
    }
}
