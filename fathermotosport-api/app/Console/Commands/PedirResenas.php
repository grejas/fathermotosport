<?php

namespace App\Console\Commands;

use App\Mail\PedirResenaMail;
use App\Models\Order;
use App\Models\Review;
use App\Support\CorreosDeVentas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pide la reseña de los pedidos entregados: 3 días después de la entrega (hasta 30 días)
 * o, si la entrega no se marcó, 20 días después del despacho (hasta 45). Una vez por
 * pedido; no a quien se dio de baja, a los correos del equipo ni a la venta cruzada
 * (sus productos ya van en el correo del pedido principal si se entregaron juntos).
 */
class PedirResenas extends Command
{
    protected $signature = 'resenas:pedir {--dry-run : Solo muestra a quién le escribiría}';

    protected $description = 'Envía el pedido de reseña de los pedidos entregados.';

    public function handle(): int
    {
        $seco = (bool) $this->option('dry-run');
        $enviados = 0;

        $pedidos = Order::query()
            ->paid()
            ->whereNull('review_requested_at')
            ->whereNull('upsell_of_order_id')
            ->whereHas('shipment', fn ($q) => $q
                ->where(fn ($q) => $q->whereBetween('delivered_at', [now()->subDays(30), now()->subDays(3)]))
                ->orWhere(fn ($q) => $q->whereNull('delivered_at')
                    ->whereBetween('shipped_at', [now()->subDays(45), now()->subDays(20)])))
            ->with(['user', 'address', 'items.variant'])
            ->get();

        foreach ($pedidos as $order) {
            $email = $order->emailDelCliente();
            $motivo = match (true) {
                blank($email) => 'sin correo',
                CorreosDeVentas::esInterno($email) => 'correo del equipo',
                CorreosDeVentas::dadoDeBaja($email, $order->user) => 'se dio de baja',
                $this->yaReseno($order) => 'ya reseñó todo',
                default => null,
            };

            if ($motivo !== null) {
                $this->line("  {$order->order_number}: no se escribe ({$motivo}).");
                if (! $seco) {
                    $order->forceFill(['review_requested_at' => now()])->saveQuietly();
                }

                continue;
            }

            if ($seco) {
                $this->info("  {$order->order_number}: saldría el pedido de reseña.");

                continue;
            }

            $order->forceFill(['review_requested_at' => now()])->saveQuietly();
            try {
                Mail::to($email)->send(new PedirResenaMail($order));
                $enviados++;
                $this->info("  {$order->order_number}: pedido de reseña enviado.");
            } catch (Throwable $e) {
                $order->forceFill(['review_requested_at' => null])->saveQuietly();
                Log::error('Pedido de reseña: falló el envío.', ['order' => $order->order_number, 'error' => $e->getMessage()]);
                $this->warn("  {$order->order_number}: falló el envío.");
            }
        }

        $this->info("Pedidos de reseña enviados: {$enviados}");

        return self::SUCCESS;
    }

    private function yaReseno(Order $order): bool
    {
        $productos = $order->items->map(fn ($i) => $i->variant?->product_id)->filter()->unique();
        if ($productos->isEmpty()) {
            return true;
        }
        $hechas = Review::query()
            ->whereIn('product_id', $productos)
            ->where(fn ($q) => $q->where('order_id', $order->id)
                ->when($order->user_id, fn ($q) => $q->orWhere('user_id', $order->user_id)))
            ->distinct()->count('product_id');

        return $hechas >= $productos->count();
    }
}
