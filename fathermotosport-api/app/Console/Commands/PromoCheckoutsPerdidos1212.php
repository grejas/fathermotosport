<?php

namespace App\Console\Commands;

use App\Mail\CheckoutPerdido1212Mail;
use App\Models\Order;
use App\Models\PopupLead;
use App\Models\User;
use App\Services\CampanaManual;
use App\Services\EnvioPromocional;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Promo 12.12 para quien dejó un pedido sin pagar (checkout perdido) y NO está en la
 * campaña general (clientes con correo comprobado o contactos del popup con consentimiento:
 * esos ya reciben la campaña). Un correo por persona, con su último carrito, desde ventas@.
 *
 * Reglas: pedidos cancelados y sin pagar de los últimos 45 días, con más de 72 h (la
 * secuencia de recuperación ya terminó); no a quien ya compró o tiene un pedido en curso,
 * se dio de baja, es del equipo o eligió un pago con coordinación manual. Respeta el cupo
 * diario de envíos. Cada pedido queda marcado (cart_recovery_step = 4): no se repite.
 * Nunca imprime correos: solo el número de pedido.
 */
class PromoCheckoutsPerdidos1212 extends Command
{
    protected $signature = 'carritos:promo-1212 {--dry-run : Solo cuenta a quién le escribiría} {--limit=0 : Máximo de correos (0 = todos los que quepan en el cupo)}';

    protected $description = 'Envía la promo 12.12 a los checkouts perdidos que no están en la campaña general.';

    public const PASO_PROMO = 4;

    public function handle(RecuperarCarritos $recuperar, EnvioPromocional $envio): int
    {
        $seco = (bool) $this->option('dry-run');
        $limite = (int) $this->option('limit');

        $cubiertos = $this->correosCubiertos();
        [, $compradores] = CampanaManual::compradores();

        $pedidos = Order::query()
            ->where('payment_status', '!=', 'paid')
            ->where('status', 'cancelled')
            ->whereIn('cart_recovery_step', [0, 1, 2, 3])
            ->whereNull('attention_reason')
            ->whereNull('upsell_of_order_id')
            ->where(fn ($q) => $q->whereNull('payment_method')->orWhereNotIn('payment_method', Order::METODOS_CON_COORDINACION_MANUAL))
            ->where('created_at', '>=', now()->subDays(45))
            ->where('created_at', '<=', now()->subHours(72))
            ->with(['user', 'address', 'items'])
            ->orderByDesc('created_at')
            ->get();

        $vistos = [];
        $enviados = $omitidos = $cupo = 0;

        foreach ($pedidos as $order) {
            $email = mb_strtolower(trim((string) $order->emailDelCliente()));
            if ($email === '' || isset($vistos[$email])) {
                continue; // un correo por persona: el último carrito
            }
            $vistos[$email] = true;

            if (in_array($email, $cubiertos, true) || in_array($email, $compradores, true) || $recuperar->motivoParaNoEscribir($order) !== null) {
                $omitidos++;

                continue;
            }

            if ($limite > 0 && $enviados >= $limite) {
                break;
            }
            if ($seco) {
                $enviados++;

                continue;
            }
            if (! $envio->quedaCupo()) {
                $cupo++;

                break;
            }

            try {
                Mail::to($order->emailDelCliente())->send(new CheckoutPerdido1212Mail($order));
            } catch (Throwable $e) {
                Log::error('Promo 12.12: falló un envío.', ['order' => $order->order_number, 'error' => $e::class]);
                $this->warn("  {$order->order_number}: falló el envío.");

                continue;
            }

            $order->forceFill(['cart_recovery_step' => self::PASO_PROMO, 'cart_recovery_sent_at' => now()])->saveQuietly();
            $envio->contar();
            $enviados++;
        }

        $this->info(($seco ? 'Saldrían: ' : 'Enviados: ').$enviados.". Omitidos: {$omitidos}.".($cupo ? ' Cupo diario agotado: el resto sale en la próxima corrida.' : ''));

        return self::SUCCESS;
    }

    /** Correos que ya reciben la campaña general (cuenta con correo comprobado o popup con consentimiento). */
    private function correosCubiertos(): array
    {
        $usuarios = User::destinatariosDePromociones()->pluck('email');
        $popup = PopupLead::query()->where('consent', true)->whereNull('unsubscribed_at')->whereNotNull('email')->pluck('email');

        return $usuarios->merge($popup)->map(fn ($e) => mb_strtolower(trim($e)))->unique()->values()->all();
    }
}
