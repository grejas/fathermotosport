<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Payments\StripeService;
use App\Support\FichaOxxo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Cancela los pedidos que quedaron sin pagar.
 *
 * Hace falta sobre todo por PayPal Express: un clic desde el carrito ya crea el
 * pedido, así que los abandonos dejan pedidos pendientes que nunca se van a pagar.
 * El stock no se devuelve porque nunca se descontó: eso pasa al confirmar el pago.
 */
class CancelAbandonedOrders extends Command
{
    protected $signature = 'orders:cancel-abandoned
                            {--minutes=30 : Antigüedad mínima del pedido sin pagar}
                            {--apply : Aplica los cambios (sin este flag solo muestra qué haría)}';

    protected $description = 'Cancela los pedidos que quedaron pendientes de pago.';

    public function handle(StripeService $stripe): int
    {
        $apply = (bool) $this->option('apply');
        $minutos = max(1, (int) $this->option('minutes'));
        $limite = now()->subMinutes($minutos);

        $this->info($apply
            ? "Modo APPLY: se cancelarán los pedidos sin pagar anteriores a {$limite}."
            : "Modo DRY-RUN: nada se modifica. Pedidos sin pagar anteriores a {$limite}.");

        $pedidos = Order::with('items')
            ->where('payment_status', 'pending')
            ->where('status', 'pending')
            // Un pedido marcado para revisión no se cancela solo: puede tener dinero
            // cobrado que no cuadra (ver el webhook de Stripe) y lo resuelve una persona.
            ->whereNull('attention_reason')
            ->where(fn ($q) => $q
                // Pasarelas: el cobro es al instante, a los N minutos es un abandono.
                ->where(fn ($q) => $q
                    ->where(fn ($q) => $q->whereNull('payment_method')
                        ->orWhereNotIn('payment_method', Order::METODOS_CON_COORDINACION_MANUAL))
                    ->where('created_at', '<', $limite))
                // Transferencia / cripto: el cliente paga por fuera y una transferencia
                // tarda días. Se cancelan recién cuando vence su cotización.
                ->orWhere(fn ($q) => $q
                    ->whereIn('payment_method', Order::METODOS_CON_COORDINACION_MANUAL)
                    ->whereNotNull('payment_expires_at')
                    ->where('payment_expires_at', '<', now())))
            ->get()
            // OXXO: con la ficha generada el cliente tiene 3 días para pagar en tienda.
            // No es un abandono: se cancela recién cuando la ficha vence.
            ->reject(fn (Order $order) => $this->conFichaOxxoVigente($order, $stripe));

        if ($pedidos->isEmpty()) {
            $this->info('No hay pedidos abandonados.');

            return self::SUCCESS;
        }

        foreach ($pedidos as $order) {
            $detalle = $order->items->map(fn ($item) => $item->quantity.'× '.($item->size ?? 'sin talla'))->implode(', ');
            $this->line("  {$order->order_number} · {$order->created_at} · {$detalle}");

            // El stock no se toca: desde que se descuenta al confirmar el pago
            // (PaymentController::markPaid), un pedido sin pagar nunca lo reservó.
            if ($apply) {
                $order->update(['status' => 'cancelled']);
            }
        }

        $this->newLine();
        $this->info(($apply ? 'Cancelados: ' : 'Se cancelarían: ').$pedidos->count().' pedido(s)');

        if ($apply) {
            Log::info('Pedidos abandonados cancelados.', [
                'pedidos' => $pedidos->pluck('order_number')->all(),
            ]);
        } else {
            $this->comment('Para aplicarlo: php artisan orders:cancel-abandoned --apply');
        }

        return self::SUCCESS;
    }

    private function conFichaOxxoVigente(Order $order, StripeService $stripe): bool
    {
        if ($order->payment_method !== 'stripe') {
            return false;
        }

        try {
            $ficha = FichaOxxo::vigente($order, $stripe);
        } catch (\Throwable $e) {
            // Sin saber si la ficha sigue vigente, mejor no cancelar todavía: se
            // reintenta en la próxima ejecución.
            Log::warning('Cancelar abandonados: no se pudo consultar la ficha OXXO.', [
                'pedido' => $order->order_number,
                'error' => $e->getMessage(),
            ]);

            return true;
        }

        if ($ficha) {
            $this->line("  {$order->order_number}: ficha OXXO vigente hasta {$ficha['vence']}, no se cancela.");
        }

        return $ficha !== null;
    }
}
