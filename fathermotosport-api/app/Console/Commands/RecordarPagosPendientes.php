<?php

namespace App\Console\Commands;

use App\Mail\RecordarPagoMail;
use App\Models\Order;
use App\Services\Payments\ManualPaymentService;
use App\Services\Payments\StripeService;
use App\Support\CorreosDeVentas;
use App\Support\FichaOxxo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Recordatorios automáticos, desde ventas@, para los pedidos que siguen vigentes pero
 * esperan un pago que el cliente hace por fuera y que la recuperación normal no cubre:
 *
 *   - Pago coordinado (Mercado Pago México, transferencias, cripto): un recordatorio a
 *     las 2 h de creado el pedido y otro cuando faltan 12 h para que venza la reserva.
 *   - Ficha OXXO generada y sin pagar: la ficha a las 2 h y otra vez cuando faltan
 *     24 h para que venza.
 *
 * Usa cart_recovery_step como marca (1 = primer aviso, 2 = segundo): mientras el pedido
 * está pendiente la secuencia de carritos (que solo mira cancelados) no lo usa. Nunca a
 * pedidos pagados, cancelados, en revisión, de venta cruzada, sin correo, de baja o del
 * equipo. No imprime datos del cliente.
 */
class RecordarPagosPendientes extends Command
{
    protected $signature = 'pagos:recordar-pendientes {--dry-run : Solo muestra a quién le escribiría}';

    protected $description = 'Recordatorios de pago automáticos (Mercado Pago MX, transferencias, fichas OXXO).';

    public const PRIMER_AVISO_HORAS = 2;

    public const SEGUNDO_AVISO_HORAS_ANTES = 12;

    public const OXXO_HORAS_ANTES = 24;

    public function handle(StripeService $stripe): int
    {
        $seco = (bool) $this->option('dry-run');
        $enviados = 0;

        foreach ($this->pendientes()->get() as $order) {
            [$paso, $ficha] = $this->pasoQueToca($order, $stripe);
            if ($paso === null) {
                continue;
            }

            $motivo = $this->motivoParaNoEscribir($order);
            if ($motivo) {
                $this->line("  {$order->order_number}: no se escribe ({$motivo}).");

                continue;
            }

            if ($seco) {
                $this->info("  {$order->order_number}: saldría el aviso {$paso}".($ficha ? ' (OXXO)' : '').'.');

                continue;
            }

            if ($this->enviar($order, $paso, $ficha)) {
                $enviados++;
                $this->info("  {$order->order_number}: aviso {$paso} enviado".($ficha ? ' (OXXO)' : '').'.');
            }
        }

        $this->info("Recordatorios de pago enviados: {$enviados}");

        return self::SUCCESS;
    }

    private function pendientes()
    {
        return Order::query()
            ->with(['user', 'address', 'items.variant.product'])
            ->where('payment_status', 'pending')
            ->where('status', 'pending')
            ->whereNull('attention_reason')
            ->whereNull('upsell_of_order_id')
            ->where('cart_recovery_step', '<', 2)
            ->where('created_at', '>=', now()->subDays(10))
            ->where(fn ($q) => $q
                ->whereIn('payment_method', Order::METODOS_CON_COORDINACION_MANUAL)
                ->orWhere('payment_method', 'stripe'))
            ->orderBy('created_at');
    }

    /** @return array{0: ?int, 1: ?array} paso que corresponde ahora (o null) y la ficha OXXO. */
    private function pasoQueToca(Order $order, StripeService $stripe): array
    {
        $paso = (int) $order->cart_recovery_step;

        if (ManualPaymentService::esManual($order->payment_method)) {
            if ($paso === 0 && $order->created_at->lte(now()->subHours(self::PRIMER_AVISO_HORAS))) {
                return [1, null];
            }
            if ($paso === 1 && $order->payment_expires_at
                && $order->payment_expires_at->isFuture()
                && $order->payment_expires_at->lte(now()->addHours(self::SEGUNDO_AVISO_HORAS_ANTES))) {
                return [2, null];
            }

            return [null, null];
        }

        // Stripe: solo las fichas OXXO vigentes. Dos avisos con la ficha: a las 2 h de
        // generada y cuando faltan 24 h para que venza (si al primer aviso ya falta menos
        // de 24 h, va directo el último).
        if ($paso >= 2 || $order->created_at->gt(now()->subHours(self::PRIMER_AVISO_HORAS))) {
            return [null, null];
        }

        try {
            $ficha = FichaOxxo::vigente($order, $stripe);
        } catch (Throwable $e) {
            Log::warning('Recordatorio OXXO: no se pudo consultar Stripe.', ['pedido' => $order->order_number, 'error' => $e->getMessage()]);

            return [null, null];
        }

        if (! $ficha) {
            return [null, null];
        }

        $ultimo = $ficha['vence']->lte(now()->addHours(self::OXXO_HORAS_ANTES));

        if ($paso === 0) {
            return [$ultimo ? 2 : 1, $ficha];
        }

        return $ultimo ? [2, $ficha] : [null, null];
    }

    private function motivoParaNoEscribir(Order $order): ?string
    {
        $email = $order->emailDelCliente();

        return match (true) {
            blank($email) => 'sin correo',
            CorreosDeVentas::esInterno($email) => 'correo del equipo',
            CorreosDeVentas::dadoDeBaja($email, $order->user) => 'se dio de baja',
            $order->items->isEmpty() => 'sin productos',
            default => null,
        };
    }

    private function enviar(Order $order, int $paso, ?array $ficha): bool
    {
        $marcado = DB::transaction(function () use ($order, $paso) {
            $fresco = Order::query()->whereKey($order->getKey())->lockForUpdate()->first();
            if (! $fresco || $fresco->payment_status === 'paid' || $fresco->status !== 'pending'
                || (int) $fresco->cart_recovery_step >= $paso) {
                return false;
            }
            $fresco->forceFill(['cart_recovery_step' => $paso])->saveQuietly();

            return true;
        });

        if (! $marcado) {
            return false;
        }

        try {
            Mail::to($order->emailDelCliente())->send(new RecordarPagoMail($order->fresh(['items.variant.product', 'address', 'user']), null, $ficha));

            return true;
        } catch (Throwable $e) {
            $order->forceFill(['cart_recovery_step' => $paso - 1])->saveQuietly();
            Log::error('Recordatorio de pago: falló el envío.', ['pedido' => $order->order_number, 'paso' => $paso, 'error' => $e->getMessage()]);
            $this->warn("  {$order->order_number}: falló el envío del aviso {$paso}.");

            return false;
        }
    }
}
