<?php

namespace App\Console\Commands;

use App\Mail\RecordarPagoMail;
use App\Models\Order;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Recordatorio de pago desde ventas@ para pedidos pendientes que la recuperación
 * automática no cubre (Mercado Pago México, transferencias). Solo a pedidos sin pagar
 * y todavía vigentes (no cancelados).
 *
 *   php artisan pedidos:recordar-pago FMS-0126 --ver                (solo muestra el correo)
 *   php artisan pedidos:recordar-pago FMS-0126 FMS-0127 --extender=48  (extiende la reserva y envía)
 *
 * --extender corre el vencimiento del pago a "ahora + N horas" (si eso es más tarde),
 * con el mismo monto ya cotizado, para que el pedido no se cancele antes de que el
 * cliente alcance a pagar. No imprime correos ni datos del cliente.
 */
class RecordarPago extends Command
{
    protected $signature = 'pedidos:recordar-pago {pedido* : Números de pedido (FMS-0126 …)}
                            {--ver : Solo muestra el correo, no lo envía}
                            {--extender= : Horas de reserva extra para el pago (máx. 96)}
                            {--nota= : Línea opcional al inicio del correo}';

    protected $description = 'Envía desde ventas@ un recordatorio de pago a pedidos pendientes.';

    public function handle(): int
    {
        $fallos = 0;
        $horas = $this->option('extender') !== null ? max(1, min(96, (int) $this->option('extender'))) : null;

        foreach ($this->argument('pedido') as $numero) {
            $order = Order::with(['items.variant.product', 'address', 'user'])->where('order_number', $numero)->first();

            $motivo = match (true) {
                ! $order => 'no existe',
                $order->payment_status === 'paid' => 'ya está pagado',
                in_array($order->status, ['cancelled', 'refunded'], true) => 'está cancelado',
                filled($order->attention_reason) => 'está marcado para revisión',
                blank($order->emailDelCliente()) => 'no tiene correo',
                default => null,
            };

            if ($motivo) {
                $this->warn("{$numero}: no se envía ({$motivo}).");
                $fallos += $order ? 0 : 1;

                continue;
            }

            if ($this->option('ver')) {
                $mail = new RecordarPagoMail($order, $this->option('nota'));
                $this->line('De: '.config('mail.ventas.name').' <'.config('mail.ventas.address').'>');
                $this->line('Asunto: '.$mail->envelope()->subject);
                $this->line($mail->render());

                continue;
            }

            if ($horas && ManualPaymentService::esManual($order->payment_method)) {
                $nuevo = now()->addHours($horas);
                if (! $order->payment_expires_at || $order->payment_expires_at->lt($nuevo)) {
                    $order->forceFill(['payment_expires_at' => $nuevo])->saveQuietly();
                }
            }

            try {
                Mail::to($order->emailDelCliente())->send(new RecordarPagoMail($order->fresh(['items.variant.product', 'address', 'user']), $this->option('nota')));
                // Marca el primer recordatorio: el automático (pagos:recordar-pendientes) no lo repite.
                if ((int) $order->cart_recovery_step < 1) {
                    $order->forceFill(['cart_recovery_step' => 1])->saveQuietly();
                }
                $this->info("{$numero}: recordatorio enviado desde ".config('mail.ventas.address')
                    .($order->payment_expires_at ? ' · reservado hasta '.$order->fresh()->payment_expires_at->timezone('America/La_Paz')->format('d/m H:i').' (La Paz)' : ''));
            } catch (Throwable $e) {
                Log::error('Recordatorio de pago: falló el envío.', ['pedido' => $numero, 'error' => $e->getMessage()]);
                $this->error("{$numero}: no se pudo enviar (ver log).");
                $fallos++;
            }
        }

        return $fallos ? self::FAILURE : self::SUCCESS;
    }
}
