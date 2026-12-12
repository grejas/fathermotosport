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
 * Cupón de agradecimiento a clientes que ya compraron un artículo de más de X USD.
 * Un correo por cliente (su último pedido pagado), desde ventas@, una sola vez por cupón.
 *
 *   php artisan clientes:cupon-compradores --cupon=NAVIDAD20 --simular
 *   php artisan clientes:cupon-compradores --cupon=NAVIDAD20 --ver        (muestra el primero)
 *   php artisan clientes:cupon-compradores --cupon=NAVIDAD20
 *
 * Salta pedidos reembolsados o en revisión, correos del equipo/prueba y bajas. Cuenta en
 * el cupo diario de promociones. No imprime correos.
 */
class CuponCompradores extends Command
{
    protected $signature = 'clientes:cupon-compradores {--cupon= : Cupón general vigente} {--min-item=100 : Precio mínimo (USD) de algún artículo comprado}
                            {--simular} {--ver}';

    protected $description = 'Envía desde ventas@ un cupón de agradecimiento a clientes que compraron artículos de más de X USD.';

    public function handle(EnvioPromocional $cupo): int
    {
        $coupon = Coupon::valid()->whereNull('user_id')->where('code', strtoupper(trim((string) $this->option('cupon'))))->first();
        if (! $coupon) {
            $this->error('El cupón no existe, no es general o no está vigente.');

            return self::FAILURE;
        }
        $min = (float) $this->option('min-item');

        $pedidos = Order::with(['items', 'user', 'address'])
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'refunded')
            ->whereNull('attention_reason')
            ->orderByDesc('created_at')
            ->get()
            ->filter(fn (Order $o) => $o->items->contains(fn ($i) => (float) $i->unit_price > $min));

        $porCliente = $pedidos->groupBy(fn (Order $o) => mb_strtolower((string) $o->emailDelCliente()))
            ->reject(fn ($g, $email) => $email === '')
            ->map(fn ($g) => $g->first());

        $enviados = 0;
        foreach ($porCliente as $email => $order) {
            $motivo = match (true) {
                CorreosDeVentas::esInterno($email) => 'interno o de prueba',
                CorreosDeVentas::dadoDeBaja($email, $order->user) => 'se dio de baja',
                Cache::has($this->clave($email, $coupon)) => 'ya lo recibió',
                default => null,
            };
            if ($motivo) {
                $this->line("  {$order->order_number}: no se envía ({$motivo}).");

                continue;
            }
            if ($this->option('ver')) {
                $mail = new CuponClienteMail($order, $coupon);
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
                Mail::to($email)->send(new CuponClienteMail($order, $coupon));
                $cupo->contar();
                Cache::put($this->clave($email, $coupon), true, now()->addDays(60));
                $enviados++;
                $this->info("  {$order->order_number}: enviado desde ".config('mail.ventas.address').'.');
                usleep(300_000);
            } catch (Throwable $e) {
                Log::error('Cupón a cliente: falló el envío.', ['pedido' => $order->order_number, 'error' => $e::class]);
                $this->error("  {$order->order_number}: no se pudo enviar.");
            }
        }
        $this->info("Clientes: {$porCliente->count()} · enviados: {$enviados}");

        return self::SUCCESS;
    }

    private function clave(string $email, Coupon $coupon): string
    {
        return 'cupon-cliente:'.$coupon->code.':'.sha1($email);
    }
}
