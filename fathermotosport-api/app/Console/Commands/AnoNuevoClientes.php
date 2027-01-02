<?php

namespace App\Console\Commands;

use App\Mail\AnoNuevoClienteMail;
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
 * Saludo de Año Nuevo, desde ventas@, a cada cliente que pagó un pedido en los últimos N
 * meses (un correo por cliente, con su último pedido pagado). Una sola vez por cliente.
 *
 *   php artisan clientes:ano-nuevo --simular              (cuántos y en qué idioma; no envía)
 *   php artisan clientes:ano-nuevo --ver                  (muestra el primero)
 *   php artisan clientes:ano-nuevo --prueba=ventas@fathermotosport.com   (una copia de muestra)
 *   php artisan clientes:ano-nuevo                        (envía)
 *
 * Salta reembolsados o en revisión, correos del equipo/prueba y bajas. Cuenta en el cupo
 * diario de promociones. No imprime correos de clientes.
 */
class AnoNuevoClientes extends Command
{
    protected $signature = 'clientes:ano-nuevo {--meses=3 : Pagaron en los últimos N meses} {--simular} {--ver} {--prueba= : Manda solo una muestra a este correo} {--cupon= : Cupón general vigente que va en el correo}';

    protected $description = 'Envía desde ventas@ el saludo de Año Nuevo a los clientes que pagaron en los últimos meses.';

    public function handle(EnvioPromocional $cupo): int
    {
        $desde = now()->subMonths(max(1, (int) $this->option('meses')));

        $cupon = null;
        if ($codigo = trim((string) $this->option('cupon'))) {
            $cupon = Coupon::valid()->whereNull('user_id')->where('code', strtoupper($codigo))->first();
            if (! $cupon) {
                $this->error("El cupón {$codigo} no existe, no es general o no está vigente. No se envió nada.");

                return self::FAILURE;
            }
        }

        $pedidos = Order::with(['user', 'address', 'payments'])
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'refunded')
            ->whereNull('attention_reason')
            ->orderByDesc('created_at')
            ->get()
            ->filter(fn (Order $o) => ($o->payments->max('paid_at') ?? $o->updated_at) >= $desde);

        $porCliente = $pedidos->groupBy(fn (Order $o) => mb_strtolower(trim((string) $o->emailDelCliente())))
            ->reject(fn ($g, $email) => $email === '')
            ->map(fn ($g) => $g->first());

        if ($prueba = $this->option('prueba')) {
            if (! CorreosDeVentas::esInterno($prueba) || ! ($order = $porCliente->first())) {
                $this->error('La muestra solo va a un correo del equipo, y tiene que haber al menos un cliente.');

                return self::FAILURE;
            }
            Mail::to($prueba)->send(new AnoNuevoClienteMail($order, $cupon));
            $this->info("Muestra enviada al correo del equipo (con el pedido {$order->order_number}).");

            return self::SUCCESS;
        }

        $enviados = 0;
        foreach ($porCliente as $email => $order) {
            $motivo = match (true) {
                CorreosDeVentas::esInterno($email) => 'interno o de prueba',
                CorreosDeVentas::dadoDeBaja($email, $order->user) => 'se dio de baja',
                Cache::has($this->clave($email)) => 'ya lo recibió',
                default => null,
            };
            if ($motivo) {
                $this->line("  {$order->order_number}: no se envía ({$motivo}).");

                continue;
            }
            if ($this->option('ver')) {
                $mail = new AnoNuevoClienteMail($order, $cupon);
                $this->line('Asunto: '.$mail->envelope()->subject);
                $this->line($mail->render());

                return self::SUCCESS;
            }
            if ($this->option('simular')) {
                $this->info("  {$order->order_number}: saldría ({$order->idioma()}).");

                continue;
            }
            if (! $cupo->quedaCupo()) {
                $this->warn('Cupo diario de promociones agotado: se corta aquí (volver a correr mañana sigue donde quedó).');

                break;
            }
            try {
                Mail::to($email)->send(new AnoNuevoClienteMail($order, $cupon));
                $cupo->contar();
                Cache::put($this->clave($email), true, now()->addDays(60));
                $enviados++;
                $this->info("  {$order->order_number}: enviado desde ".config('mail.ventas.address').'.');
                usleep(300_000);
            } catch (Throwable $e) {
                Log::error('Año Nuevo a cliente: falló el envío.', ['pedido' => $order->order_number, 'error' => $e::class]);
                $this->error("  {$order->order_number}: no se pudo enviar.");
            }
        }
        $this->info("Clientes: {$porCliente->count()} · enviados: {$enviados}");

        return self::SUCCESS;
    }

    private function clave(string $email): string
    {
        return 'ano-nuevo-2027:'.sha1($email);
    }
}
