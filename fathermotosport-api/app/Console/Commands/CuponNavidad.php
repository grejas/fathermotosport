<?php

namespace App\Console\Commands;

use App\Mail\CuponClienteMail;
use App\Models\Coupon;
use App\Models\Order;
use App\Services\EnvioPromocional;
use App\Support\CorreosDeVentas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Felicitación de Navidad con cupón, desde ventas@, una vez por cliente y cupón, a:
 *  - quien hizo un pedido en los últimos N días (pagado o no), y
 *  - quien recibió el WhatsApp de recuperación de checkout.
 *
 *   php artisan clientes:cupon-navidad --cupon=NAVIDAD5 --simular
 *   php artisan clientes:cupon-navidad --cupon=NAVIDAD5 --ver
 *   php artisan clientes:cupon-navidad --cupon=NAVIDAD5
 *
 * Salta reembolsados, correos del equipo/prueba y bajas. Cuenta en el cupo diario. No imprime correos.
 */
class CuponNavidad extends Command
{
    protected $signature = 'clientes:cupon-navidad {--cupon= : Cupón general vigente} {--dias=90 : Pedidos de los últimos N días}
                            {--simular} {--ver}';

    protected $description = 'Felicitación de Navidad con cupón a clientes de los últimos N días y a quienes recibieron el WhatsApp de recuperación.';

    public function handle(EnvioPromocional $cupo): int
    {
        $coupon = Coupon::valid()->whereNull('user_id')->where('code', strtoupper(trim((string) $this->option('cupon'))))->first();
        if (! $coupon) {
            $this->error('El cupón no existe, no es general o no está vigente.');

            return self::FAILURE;
        }
        $desde = now()->subDays(max(1, (int) $this->option('dias')));

        $pedidos = Order::with(['user', 'address'])
            ->whereNull('upsell_of_order_id')
            ->where('status', '!=', 'refunded')
            ->where(fn ($q) => $q->where('created_at', '>=', $desde)->orWhereNotNull('whatsapp_recovery_sent_at'))
            ->orderByDesc('created_at')
            ->get();

        // Un correo por cliente: su pedido más reciente (para idioma y nombre).
        $porCliente = $pedidos->groupBy(fn (Order $o) => mb_strtolower(trim((string) $o->emailDelCliente())))
            ->reject(fn ($g, $email) => $email === '')
            ->map(fn ($g) => $g->first());

        $enviados = 0;
        $saltados = [];
        foreach ($porCliente as $email => $order) {
            $motivo = match (true) {
                CorreosDeVentas::esInterno($email) => 'interno o de prueba',
                CorreosDeVentas::dadoDeBaja($email, $order->user) => 'se dio de baja',
                Cache::has($this->clave($email, $coupon)) => 'ya lo recibió',
                default => null,
            };
            if ($motivo) {
                $saltados[$motivo] = ($saltados[$motivo] ?? 0) + 1;

                continue;
            }
            $mail = new CuponClienteMail($order, $coupon, 'navidad');
            if ($this->option('ver')) {
                $this->line('Asunto: '.$mail->envelope()->subject);
                $this->line($mail->render());

                return self::SUCCESS;
            }
            if ($this->option('simular')) {
                $this->info("  {$order->order_number}: saldría ({$order->idioma()}).");

                continue;
            }
            if (! $cupo->quedaCupo()) {
                $this->warn('Cupo diario de promociones agotado: se corta aquí.');

                break;
            }
            try {
                Mail::to($email)->send($mail);
                $cupo->contar();
                Cache::put($this->clave($email, $coupon), true, now()->addDays(60));
                $enviados++;
                $this->info("  {$order->order_number}: enviado desde ".config('mail.ventas.address').'.');
                usleep(300_000);
            } catch (Throwable $e) {
                Log::error('Cupón de Navidad: falló el envío.', ['pedido' => $order->order_number, 'error' => $e::class]);
                $this->error("  {$order->order_number}: no se pudo enviar.");
            }
        }
        foreach ($saltados as $motivo => $n) {
            $this->line("  no se envía ({$motivo}): {$n}");
        }
        $this->info("Clientes: {$porCliente->count()} · enviados: {$enviados}");

        return self::SUCCESS;
    }

    private function clave(string $email, Coupon $coupon): string
    {
        return 'cupon-cliente:'.$coupon->code.':'.sha1($email);
    }
}
