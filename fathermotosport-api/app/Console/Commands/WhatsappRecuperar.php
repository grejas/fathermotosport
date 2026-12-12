<?php

namespace App\Console\Commands;

use App\Services\Payments\PagoEnCurso;
use App\Services\WhatsApp\RecuperacionWhatsapp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Recuperación de pedidos sin pagar por WhatsApp (plantilla aprobada por Meta).
 *   php artisan whatsapp:recuperar --plantillas   crea las plantillas que falten y muestra su estado
 *   php artisan whatsapp:recuperar --simular      cuenta a quién le escribiría, sin enviar
 *   php artisan whatsapp:recuperar                envía (solo idiomas con plantilla APPROVED)
 * La salida solo tiene números de pedido y conteos: nunca teléfonos ni correos.
 */
class WhatsappRecuperar extends Command
{
    protected $signature = 'whatsapp:recuperar {--plantillas} {--simular} {--limite=30}';

    protected $description = 'Envía por WhatsApp el recordatorio de los pedidos que quedaron sin pagar (1 h a 24 h).';

    public function handle(RecuperacionWhatsapp $wa, PagoEnCurso $pagoEnCurso): int
    {
        if (! $wa->configurado()) {
            $this->warn('WhatsApp Cloud API sin configurar (WHATSAPP_TOKEN / PHONE_ID / WABA_ID): no se envía nada.');

            return self::SUCCESS;
        }

        try {
            if ($this->option('plantillas')) {
                foreach ($wa->crearPlantillas() as $idioma => $r) {
                    $this->line("crear $idioma: $r");
                }
                foreach ($wa->estadoPlantilla() as $idioma => $e) {
                    $this->line("plantilla $idioma: ".($e ?? 'no existe'));
                }

                return self::SUCCESS;
            }

            $simular = (bool) $this->option('simular');
            $aprobados = collect($wa->estadoPlantilla())
                ->filter(fn ($e) => is_string($e) && str_starts_with($e, 'APPROVED'))->keys()->all();
            if (! $simular && $aprobados === []) {
                $this->line('Plantilla todavía sin aprobar: no se envía nada.');

                return self::SUCCESS;
            }
        } catch (Throwable $e) {
            Log::warning('WhatsApp recuperación: no se pudo consultar Meta.', ['error' => $e->getMessage()]);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $enviados = 0;
        foreach ($wa->candidatos() as $order) {
            if ($enviados >= max(1, (int) $this->option('limite'))) {
                break;
            }
            $motivo = $wa->motivo($order);
            if ($motivo) {
                $this->line("  {$order->order_number}: no se escribe ({$motivo}).");

                continue;
            }
            if ($order->status === 'pending' && ! in_array($order->payment_method, RecuperacionWhatsapp::METODOS_PENDIENTES, true)) {
                try {
                    if ($pagoEnCurso($order)) {
                        $this->line("  {$order->order_number}: pago en curso en la pasarela, no se escribe.");

                        continue;
                    }
                } catch (Throwable $e) {
                    Log::warning('WhatsApp recuperación: no se pudo consultar la pasarela.', ['pedido' => $order->order_number, 'error' => $e::class]);
                    $this->line("  {$order->order_number}: no se pudo consultar la pasarela, no se escribe.");

                    continue;
                }
            }
            $idioma = $order->idioma();
            if (! $simular && ! in_array($idioma, $aprobados, true)) {
                $this->line("  {$order->order_number}: plantilla '{$idioma}' sin aprobar.");

                continue;
            }
            if ($simular) {
                $this->info("  {$order->order_number}: saldría el WhatsApp ({$idioma}).");

                continue;
            }

            // Se marca antes de enviar (con el pedido bloqueado): nunca sale dos veces.
            $marcado = DB::transaction(function () use ($order) {
                $fresco = $order->newQuery()->whereKey($order->getKey())->lockForUpdate()->first();
                if (! $fresco || $fresco->whatsapp_recovery_sent_at || $fresco->payment_status === 'paid') {
                    return false;
                }
                $fresco->forceFill(['whatsapp_recovery_sent_at' => now()])->saveQuietly();

                return true;
            });
            if (! $marcado) {
                continue;
            }

            $error = $wa->enviar($order, $idioma);
            if ($error && str_contains(mb_strtolower($error), 'permission')) {
                // Falta de permiso de la app en Meta: no es culpa del pedido. Se desmarca
                // para reintentarlo cuando se arregle y se corta la corrida.
                $order->newQuery()->whereKey($order->getKey())
                    ->update(['whatsapp_recovery_sent_at' => null, 'whatsapp_recovery_error' => mb_substr($error, 0, 250)]);
                Log::warning('WhatsApp recuperación: la app no tiene permiso para enviar.', ['error' => $error]);
                $this->error("Meta rechazó el envío por permisos ({$error}). Se reintenta en la próxima corrida.");

                break;
            }
            if ($error) {
                $order->forceFill(['whatsapp_recovery_error' => $error])->saveQuietly();
                $this->warn("  {$order->order_number}: falló ({$error}).");

                continue;
            }
            $enviados++;
            $this->info("  {$order->order_number}: WhatsApp enviado ({$idioma}).");
            usleep(300_000);
        }

        $this->info("WhatsApp de recuperación enviados: {$enviados}");

        return self::SUCCESS;
    }
}
