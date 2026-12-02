<?php

namespace App\Console\Commands;

use App\Mail\CarritoAbandonadoMail;
use App\Models\Order;
use App\Support\CorreosDeVentas;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Secuencia de 3 correos para quien dejó un pedido sin pagar (ya cancelado a los 30 min):
 * 1 h, 24 h y 72 h después de crearlo. Cada paso tiene una ventana de 24 h: un pedido
 * viejo nunca recibe de golpe un paso atrasado (por ejemplo, al desplegar esto).
 *
 * No se escribe a: quien ya compró después (con ese correo), quien tiene un abandono más
 * nuevo (la secuencia sigue solo con el último), quien se dio de baja, los correos del
 * equipo, pedidos de venta cruzada, en revisión o de pago manual (transferencia/cripto).
 */
class RecuperarCarritos extends Command
{
    protected $signature = 'carritos:recuperar {--dry-run : Solo muestra a quién le escribiría}';

    protected $description = 'Envía la secuencia de recuperación (1 h, 24 h, 72 h) de los pedidos no pagados.';

    /** Paso => minutos desde que se creó el pedido. */
    public const PASOS = [1 => 60, 2 => 1440, 3 => 4320];

    /** Ventana para enviar cada paso: pasada, el paso ya no sale. */
    public const VENTANA_MINUTOS = 1440;

    /** Marca de "no seguir": la secuencia se cierra sin enviar más. */
    public const CERRADA = 9;

    public function handle(): int
    {
        $seco = (bool) $this->option('dry-run');
        $enviados = 0;

        foreach (self::PASOS as $paso => $minutos) {
            $pedidos = $this->candidatos(Order::query(), $paso)
                ->whereBetween('created_at', [now()->subMinutes($minutos + self::VENTANA_MINUTOS), now()->subMinutes($minutos)])
                ->with(['user', 'address', 'items'])
                ->orderBy('created_at')
                ->get();

            foreach ($pedidos as $order) {
                $motivo = $this->motivoParaNoEscribir($order);
                if ($motivo !== null) {
                    $this->line("  {$order->order_number}: no se escribe ({$motivo}).");
                    if (! $seco) {
                        $order->forceFill(['cart_recovery_step' => self::CERRADA])->saveQuietly();
                    }

                    continue;
                }

                if ($seco) {
                    $this->info("  {$order->order_number}: saldría el paso {$paso}.");

                    continue;
                }

                if ($this->enviar($order, $paso)) {
                    $enviados++;
                    $this->info("  {$order->order_number}: paso {$paso} enviado.");
                }
            }
        }

        $this->info("Correos de recuperación enviados: {$enviados}");

        return self::SUCCESS;
    }

    private function candidatos(Builder $query, int $paso): Builder
    {
        return $query
            ->where('cart_recovery_step', $paso - 1)
            ->where('payment_status', '!=', 'paid')
            ->where('status', 'cancelled')
            ->whereNull('attention_reason')
            ->whereNull('upsell_of_order_id')
            ->where(fn ($q) => $q->whereNull('payment_method')
                ->orWhereNotIn('payment_method', Order::METODOS_CON_COORDINACION_MANUAL));
    }

    private function motivoParaNoEscribir(Order $order): ?string
    {
        $email = $order->emailDelCliente();
        if (blank($email)) {
            return 'sin correo';
        }
        if (CorreosDeVentas::esInterno($email)) {
            return 'correo del equipo';
        }
        if ($order->items->isEmpty()) {
            return 'sin productos';
        }
        if (CorreosDeVentas::dadoDeBaja($email, $order->user)) {
            return 'se dio de baja';
        }

        $mismoCliente = fn (Builder $q) => $q->where(fn ($q) => $q
            ->whereRaw('LOWER(notification_email) = ?', [mb_strtolower($email)])
            ->orWhereRaw('LOWER(guest_email) = ?', [mb_strtolower($email)])
            ->when($order->user_id, fn ($q) => $q->orWhere('user_id', $order->user_id)));

        if (Order::query()->paid()->where('created_at', '>=', $order->created_at)->where($mismoCliente)->exists()) {
            return 'ya compró';
        }
        if (Order::query()->whereKeyNot($order->getKey())->where('payment_status', '!=', 'paid')
            ->where('created_at', '>', $order->created_at)->where($mismoCliente)->exists()) {
            return 'tiene un pedido más nuevo';
        }

        return null;
    }

    /** Marca el paso con el pedido bloqueado (no sale dos veces) y envía. */
    private function enviar(Order $order, int $paso): bool
    {
        $marcado = DB::transaction(function () use ($order, $paso) {
            $fresco = Order::query()->whereKey($order->getKey())->lockForUpdate()->first();
            if (! $fresco || (int) $fresco->cart_recovery_step !== $paso - 1 || $fresco->payment_status === 'paid') {
                return false;
            }
            $fresco->forceFill(['cart_recovery_step' => $paso, 'cart_recovery_sent_at' => now()])->saveQuietly();

            return true;
        });

        if (! $marcado) {
            return false;
        }

        try {
            Mail::to($order->emailDelCliente())->send(new CarritoAbandonadoMail($order->fresh(['user', 'address', 'items']), $paso));

            return true;
        } catch (Throwable $e) {
            // Se deshace la marca: en la próxima ejecución se vuelve a intentar.
            $order->forceFill(['cart_recovery_step' => $paso - 1])->saveQuietly();
            Log::error('Recuperación de carrito: falló el envío.', [
                'order' => $order->order_number,
                'paso' => $paso,
                'error' => $e->getMessage(),
            ]);
            $this->warn("  {$order->order_number}: falló el envío del paso {$paso}.");

            return false;
        }
    }
}
