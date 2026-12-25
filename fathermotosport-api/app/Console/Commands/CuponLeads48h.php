<?php

namespace App\Console\Commands;

use App\Mail\CorreoCuponLeads;
use App\Models\Order;
use App\Models\PopupLead;
use App\Services\CorreosDelPopup;
use App\Services\CouponService;
use App\Services\EnvioPromocional;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Cupón por tiempo limitado (por defecto 10 % y 48 h) a los contactos del popup de la web,
 * desde ventas@. Cada contacto recibe su propio cupón de un solo uso. Nunca a quien ya
 * pagó, compró o reservó (por correo), ni a bajas, rebotes o spam.
 *
 *   php artisan leads:cupon-48h --simular          (cuenta y explica, no envía)
 *   php artisan leads:cupon-48h --ver              (muestra el primer correo, no envía)
 *   php artisan leads:cupon-48h --limite=40        (envía hasta 40)
 *
 * Se puede repetir sin duplicar: salta a quien ya recibió uno de esta oferta. No imprime correos.
 */
class CuponLeads48h extends Command
{
    protected $signature = 'leads:cupon-48h {--pct=10} {--horas=48} {--limite=0 : Máximo de correos (0 = todos los que quepan en el cupo diario)}
                            {--simular} {--ver}';

    protected $description = 'Envía desde ventas@ un cupón de 48 h a los contactos del popup que todavía no compraron.';

    /** Pedidos que cuentan como "ya compró o reservó". */
    private function compradores(): array
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q
                ->where('payment_status', 'paid')
                ->orWhereIn('status', ['paid', 'processing', 'confirmed', 'reserved', 'shipped', 'delivered', 'completed'])
                ->orWhereNotIn('payment_status', ['pending', 'failed', 'expired', 'cancelled', 'unpaid']))
            ->with('user')
            ->get()
            ->map(fn (Order $o) => mb_strtolower(trim((string) $o->emailDelCliente())))
            ->filter()->unique()->values()->all();
    }

    public function handle(CouponService $cupones, CorreosDelPopup $popup, EnvioPromocional $cupo): int
    {
        $pct = max(1, min(20, (int) $this->option('pct')));
        $horas = max(1, min(168, (int) $this->option('horas')));
        $limite = (int) $this->option('limite');
        $marca = "leads48h:{$pct}";

        $compradores = array_flip($this->compradores());
        $leads = PopupLead::query()->where('consent', true)->whereNull('unsubscribed_at')->orderBy('id')->with('coupon')->get();

        $cuenta = ['leads' => $leads->count(), 'compro' => 0, 'bloqueado' => 0, 'ya_recibio' => 0, 'elegibles' => 0, 'enviados' => 0, 'fallidos' => 0];
        $cola = [];

        foreach ($leads as $lead) {
            $email = mb_strtolower(trim($lead->email));
            if (isset($compradores[$email])) {
                $cuenta['compro']++;
            } elseif ($popup->bloqueado($email)) {
                $cuenta['bloqueado']++;
            } elseif ($this->yaRecibio($lead)) {
                $cuenta['ya_recibio']++;
            } else {
                $cola[] = $lead;
            }
        }
        $cuenta['elegibles'] = count($cola);

        if ($this->option('simular')) {
            $this->info(json_encode($cuenta));

            return self::SUCCESS;
        }

        $seguidos = 0;
        foreach ($cola as $lead) {
            if ($limite > 0 && $cuenta['enviados'] >= $limite) {
                break;
            }
            if (! $cupo->quedaCupo()) {
                $this->warn('Cupo diario de promociones agotado: se corta aquí.');
                break;
            }

            try {
                if ($this->option('ver')) {
                    $this->mostrar($lead, $cupones, $pct, $horas);

                    return self::SUCCESS;
                }

                // Un cupón propio por contacto (un solo uso, sin dueño), que vence en N horas.
                $antes = [$lead->coupon_id, $lead->percent];
                $cupon = $cupones->generatePopupCoupon($pct, 1, (float) config('popup.minimum_amount'));
                $vence = now()->addHours($horas);
                $cupon->update(['start_date' => now(), 'end_date' => $vence, 'expires_at' => $vence]);
                $cupon->update(['code' => 'L48-'.substr($cupon->code, -6)]);
                $lead->forceFill(['coupon_id' => $cupon->id, 'percent' => $pct])->save();
                $lead->load('coupon');

                try {
                    Mail::to($lead->email)->send(new CorreoCuponLeads($lead));
                } catch (Throwable $e) {
                    $lead->forceFill(['coupon_id' => $antes[0], 'percent' => $antes[1]])->save();
                    $cupon->delete();
                    throw $e;
                }
                $seguidos = 0;
                $cupo->contar();
                $cuenta['enviados']++;
                usleep(300_000);
            } catch (Throwable $e) {
                $cuenta['fallidos']++;
                $cuenta['error'] = class_basename($e).': '.mb_substr($e->getMessage(), 0, 120);
                if (++$seguidos >= 3) {
                    $this->warn('3 fallos seguidos: se corta.');
                    break;
                }
                Log::error('Cupón leads 48h: falló el envío.', ['lead' => $lead->getKey(), 'error' => $e::class]);
            }
        }

        $this->info(json_encode($cuenta));

        return self::SUCCESS;
    }

    private function mostrar(PopupLead $lead, CouponService $cupones, int $pct, int $horas): void
    {
        // Vista previa con un cupón de muestra que NO se guarda.
        $c = new \App\Models\Coupon(['code' => 'WEB-EJEMPLO', 'type' => 'percentage', 'value' => $pct, 'expires_at' => now()->addHours($horas)]);
        $lead->setRelation('coupon', $c);
        $lead->percent = $pct;
        $mail = new CorreoCuponLeads($lead);
        $this->line('Asunto: '.$mail->envelope()->subject);
        $this->line($mail->render());
    }

    private function clave(PopupLead $lead, string $marca): string
    {
        return 'cupon-leads:'.$marca.':'.$lead->getKey();
    }

    /** Cupón de esta oferta: código L48- o, los primeros envíos, cupón de 48 h creado en la campaña (desde el 24-dic). */
    private function yaRecibio(PopupLead $lead): bool
    {
        $c = $lead->coupon;
        if (! $c) {
            return false;
        }
        if (! $c->is_active) {
            return false;
        }
        if (str_starts_with((string) $c->code, 'L48-')) {
            return true;
        }

        return $c->start_date && $c->expires_at
            && $c->start_date->gte(\Carbon\Carbon::parse('2026-12-24 00:00:00', 'UTC'))
            && $c->start_date->diffInHours($c->expires_at) <= 49;
    }
}
