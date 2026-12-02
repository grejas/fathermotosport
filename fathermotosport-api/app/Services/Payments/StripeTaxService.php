<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Support\Paises;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sales tax de EE. UU. con Stripe Tax.
 *
 * Stripe solo cobra impuesto en los estados donde la LLC está registrada (Dashboard →
 * Tax → Registrations). Mientras no haya registros, el cálculo devuelve 0 y no cuesta
 * nada: así se respetan los umbrales de cada estado. Cuando el monitoreo de Stripe avise
 * que se pasó el umbral de un estado y se registre ahí, el impuesto empieza a cobrarse
 * solo, sin tocar código.
 *
 * Solo envíos a EE. UU. Si Stripe no responde, el pedido sigue con impuesto 0 (se
 * registra en el log): una caída de Stripe Tax no debe frenar ventas.
 */
class StripeTaxService
{
    private const BASE_URL = 'https://api.stripe.com';

    public static function activo(): bool
    {
        return (bool) config('services.stripe.tax_enabled') && filled(config('services.stripe.secret'));
    }

    /**
     * Calcula el impuesto de un pedido a EE. UU.
     *
     * @param  array<int, array{reference: string, amount: float, quantity: int}>  $lineas  Montos ya con el descuento repartido.
     * @param  array{line1?: ?string, city?: ?string, state?: ?string, postal_code?: ?string, country?: ?string}  $direccion
     * @return array{tax: float, calculation_id: ?string}
     */
    public function calcular(array $lineas, float $envio, array $direccion): array
    {
        $cero = ['tax' => 0.0, 'calculation_id' => null];
        $pais = Paises::iso($direccion['country'] ?? null);
        if (! self::activo() || $pais !== 'US' || blank($direccion['postal_code'] ?? null)) {
            return $cero;
        }

        $datos = [
            'currency' => 'usd',
            'customer_details' => [
                'address' => array_filter([
                    'line1' => $direccion['line1'] ?? null,
                    'city' => $direccion['city'] ?? null,
                    'state' => $direccion['state'] ?? null,
                    'postal_code' => $direccion['postal_code'] ?? null,
                    'country' => 'US',
                ], fn ($v) => filled($v)),
                'address_source' => 'shipping',
            ],
            'line_items' => array_values(array_map(fn ($l) => [
                'amount' => (int) round($l['amount'] * 100),
                'quantity' => max(1, (int) $l['quantity']),
                'reference' => mb_substr($l['reference'], 0, 500),
            ], array_filter($lineas, fn ($l) => $l['amount'] > 0))),
        ];
        if ($envio > 0) {
            $datos['shipping_cost'] = ['amount' => (int) round($envio * 100)];
        }
        if ($datos['line_items'] === []) {
            return $cero;
        }

        try {
            $res = $this->client()->post('/v1/tax/calculations', $datos);
            if (! $res->successful()) {
                Log::warning('Stripe Tax: cálculo rechazado', ['status' => $res->status(), 'error' => $res->json('error.message')]);

                return $cero;
            }

            return [
                'tax' => round(((int) $res->json('tax_amount_exclusive', 0)) / 100, 2),
                'calculation_id' => $res->json('id'),
            ];
        } catch (\Throwable $e) {
            Log::warning('Stripe Tax: sin respuesta al calcular', ['error' => $e->getMessage()]);

            return $cero;
        }
    }

    /**
     * Reparte el descuento del pedido entre las líneas (proporcional al monto), para
     * que el impuesto se calcule sobre lo que el cliente paga de verdad.
     *
     * @param  array<int, array{reference: string, amount: float, quantity: int}>  $lineas
     * @return array<int, array{reference: string, amount: float, quantity: int}>
     */
    public static function aplicarDescuento(array $lineas, float $descuento): array
    {
        $total = array_sum(array_column($lineas, 'amount'));
        if ($descuento <= 0 || $total <= 0) {
            return $lineas;
        }
        $descuento = min($descuento, $total);
        $restante = round($descuento, 2);
        $ultimo = array_key_last($lineas);
        foreach ($lineas as $i => $l) {
            $parte = $i === $ultimo ? $restante : round($descuento * $l['amount'] / $total, 2);
            $parte = min($parte, $l['amount']);
            $lineas[$i]['amount'] = round($l['amount'] - $parte, 2);
            $restante = round($restante - $parte, 2);
        }

        return $lineas;
    }

    /**
     * Registra en Stripe Tax la venta ya pagada (para las declaraciones del estado).
     * Solo si el pedido llevó impuesto. Idempotente: no repite si ya está registrada.
     */
    public function registrarVenta(Order $order): void
    {
        if (! self::activo() || $order->payment_status !== 'paid' || blank($order->tax_calculation_id) || filled($order->tax_transaction_id)
            || (float) $order->tax <= 0) {
            return;
        }

        try {
            $res = $this->client()
                ->withHeaders(['Idempotency-Key' => 'tax-tx-'.$order->id])
                ->post('/v1/tax/transactions/create_from_calculation', [
                    'calculation' => $order->tax_calculation_id,
                    'reference' => $order->order_number,
                ]);
            if ($res->successful()) {
                $order->forceFill(['tax_transaction_id' => $res->json('id')])->saveQuietly();
            } else {
                Log::warning('Stripe Tax: no se registró la venta', ['order' => $order->order_number, 'error' => $res->json('error.message')]);
            }
        } catch (\Throwable $e) {
            Log::warning('Stripe Tax: sin respuesta al registrar la venta', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }

    private function client()
    {
        return Http::withToken((string) config('services.stripe.secret'))
            ->asForm()
            ->timeout(6)
            ->baseUrl(self::BASE_URL);
    }
}
