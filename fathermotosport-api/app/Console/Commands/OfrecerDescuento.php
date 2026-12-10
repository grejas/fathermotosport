<?php

namespace App\Console\Commands;

use App\Mail\OfertaRecuperacionMail;
use App\Models\Coupon;
use App\Models\Order;
use App\Support\CorreosDeVentas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Oferta de recuperación desde ventas@ para un pedido que no se pagó (también si la
 * limpieza automática ya lo canceló): video del producto, su ficha y un cupón de un
 * solo uso con el carrito listo para retomar.
 *
 *   php artisan pedidos:ofrecer-descuento FMS-0140 --pct=5 --ver   (solo muestra el correo)
 *   php artisan pedidos:ofrecer-descuento FMS-0140 --pct=5 --dias=7
 *   php artisan pedidos:ofrecer-descuento FMS-0140 FMS-0141 --cupon=NAVIDAD15   (cupón general existente)
 *
 * No imprime correos ni datos del cliente.
 */
class OfrecerDescuento extends Command
{
    protected $signature = 'pedidos:ofrecer-descuento {pedido* : Números de pedido (FMS-0140 …)}
                            {--pct=5 : Porcentaje de descuento (1 a 20)}
                            {--dias=7 : Días de validez del cupón (1 a 14)}
                            {--ver : Solo muestra el correo, no crea el cupón ni lo envía}
                            {--nota= : Línea opcional al inicio del correo}
                            {--cupon= : Usa un cupón general ya creado y vigente (p. ej. NAVIDAD15) en vez de crear uno}';

    protected $description = 'Envía desde ventas@ una oferta de recuperación (video + cupón de un uso) a pedidos sin pagar.';

    public function handle(): int
    {
        $pct = max(1, min(20, (int) $this->option('pct')));
        $dias = max(1, min(14, (int) $this->option('dias')));
        $fallos = 0;

        $general = null;
        if (filled($codigo = $this->option('cupon'))) {
            $general = Coupon::valid()->whereNull('user_id')->where('code', strtoupper(trim($codigo)))->first();
            if (! $general) {
                $this->error("El cupón {$codigo} no existe, no es general o ya no está vigente.");

                return self::FAILURE;
            }
        }

        foreach ($this->argument('pedido') as $numero) {
            $order = Order::with(['items.variant.product.images', 'address', 'user'])->where('order_number', $numero)->first();
            $email = $order?->emailDelCliente();

            $motivo = match (true) {
                ! $order => 'no existe',
                $order->payment_status === 'paid' => 'ya está pagado',
                $order->status === 'refunded' => 'está reembolsado',
                filled($order->attention_reason) => 'está marcado para revisión',
                blank($email) => 'no tiene correo',
                CorreosDeVentas::esInterno($email) => 'es un pedido interno o de prueba',
                CorreosDeVentas::dadoDeBaja($email, $order->user) => 'el cliente se dio de baja',
                default => null,
            };

            if ($motivo) {
                $this->warn("{$numero}: no se envía ({$motivo}).");
                $fallos += $order ? 0 : 1;

                continue;
            }

            $coupon = $general ?? new Coupon([
                'code' => 'VUELVE'.$pct.'-'.strtoupper(Str::random(5)),
                'type' => 'percentage', 'value' => $pct, 'minimum_amount' => 0,
                'max_uses' => 1, 'used_count' => 0,
                'start_date' => now(), 'end_date' => now()->addDays($dias), 'expires_at' => now()->addDays($dias),
                'is_active' => true,
            ]);

            if ($this->option('ver')) {
                $mail = new OfertaRecuperacionMail($order, $coupon, $this->option('nota'));
                $this->line('De: '.config('mail.ventas.name').' <'.config('mail.ventas.address').'>');
                $this->line('Asunto: '.$mail->envelope()->subject);
                $this->line($mail->render());

                continue;
            }

            try {
                if (! $coupon->exists) {
                    $coupon->save();
                }
                Mail::to($email)->send(new OfertaRecuperacionMail($order, $coupon, $this->option('nota')));
                $this->info("{$numero}: oferta enviada desde ".config('mail.ventas.address')." · cupón {$coupon->code} (".($coupon->type === 'fixed' ? 'USD '.$coupon->value : "{$pct} %").', vence '.$coupon->end_date->timezone('America/La_Paz')->format('d/m H:i').' La Paz)');
            } catch (Throwable $e) {
                Log::error('Oferta de recuperación: falló el envío.', ['pedido' => $numero, 'error' => $e->getMessage()]);
                $this->error("{$numero}: no se pudo enviar (ver log).");
                $fallos++;
            }
        }

        return $fallos ? self::FAILURE : self::SUCCESS;
    }
}
