<?php

namespace App\Console\Commands;

use App\Mail\CorreoCuponLeads31;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PopupLead;
use App\Services\CorreosDelPopup;
use App\Services\CouponService;
use App\Services\EnvioPromocional;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Cupón personal del 10 % hasta el 31-dic-2026 23:59 BO para los contactos del popup, desde ventas@.
 *
 *   php artisan leads:cupon-31dic --alargar   (solo alarga los cupones de la campaña 48 h sin usar; no envía)
 *   php artisan leads:cupon-31dic --simular   (cuenta, no envía)
 *   php artisan leads:cupon-31dic --ver       (muestra un correo, no envía)
 *   php artisan leads:cupon-31dic             (envía)
 *
 * Quien ya tiene su cupón de la campaña de 48 h lo conserva (alargado); el resto recibe uno nuevo (L31-).
 * Nunca a quien ya compró, a bajas, rebotes o spam. Se puede repetir: no reenvía a quien ya lo recibió.
 * No imprime correos.
 */
class CuponLeads31Dic extends Command
{
    protected $signature = 'leads:cupon-31dic {--alargar} {--simular} {--ver} {--limite=0}';

    protected $description = 'Cupón personal del 10 % hasta el 31-dic a los contactos del popup, desde ventas@.';

    private const PCT = 10;

    private const ARCHIVO = 'cupon-31dic-enviados.json';

    private function vence(): Carbon
    {
        return Carbon::parse('2026-12-31 23:59:59', 'America/La_Paz')->setTimezone(config('app.timezone'));
    }

    private function compradores(): array
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q
                ->where('payment_status', 'paid')
                ->orWhereIn('status', ['paid', 'processing', 'confirmed', 'reserved', 'shipped', 'delivered', 'completed'])
                ->orWhereNotIn('payment_status', ['pending', 'failed', 'expired', 'cancelled', 'unpaid']))
            ->with('user')->get()
            ->map(fn (Order $o) => mb_strtolower(trim((string) $o->emailDelCliente())))
            ->filter()->unique()->values()->all();
    }

    /** Cupón de la campaña de 48 h (L48- o los primeros, creados desde el 24-dic con ~48 h), sin usar. */
    private function cuponCampana(PopupLead $lead): ?Coupon
    {
        $c = $lead->coupon;
        if (! $c || (int) $c->used_count > 0) {
            return null;
        }
        if (str_starts_with((string) $c->code, 'L48-') || str_starts_with((string) $c->code, 'L31-')) {
            return $c;
        }
        $desde = Carbon::parse('2026-12-24 00:00:00', 'UTC');

        return ($c->start_date && $c->expires_at && $c->start_date->gte($desde)
            && ($c->start_date->diffInHours($c->expires_at) <= 49 || $c->expires_at->eq($this->vence()))) ? $c : null;
    }

    private function alargar(Coupon $c): void
    {
        $c->update(['end_date' => $this->vence(), 'expires_at' => $this->vence(), 'is_active' => true]);
    }

    private function enviados(): array
    {
        $p = storage_path('app/'.self::ARCHIVO);

        return is_file($p) ? (json_decode((string) file_get_contents($p), true) ?: []) : [];
    }

    private function marcar(int $id): void
    {
        $lista = $this->enviados();
        $lista[(string) $id] = now()->toIso8601String();
        file_put_contents(storage_path('app/'.self::ARCHIVO), json_encode($lista), LOCK_EX);
    }

    public function handle(CouponService $cupones, CorreosDelPopup $popup, EnvioPromocional $cupo): int
    {
        $leads = PopupLead::query()->where('consent', true)->whereNull('unsubscribed_at')->orderBy('id')->with('coupon')->get();

        if ($this->option('alargar')) {
            $n = 0;
            foreach ($leads as $lead) {
                if ($c = $this->cuponCampana($lead)) {
                    $this->alargar($c);
                    $n++;
                }
            }
            $this->info(json_encode(['alargados' => $n, 'hasta' => (string) $this->vence()]));

            return self::SUCCESS;
        }

        $compradores = array_flip($this->compradores());
        $ya = $this->enviados();
        $cuenta = ['leads' => $leads->count(), 'compro' => 0, 'bloqueado' => 0, 'ya_recibio' => 0, 'elegibles' => 0,
            'con_su_cupon' => 0, 'cupon_nuevo' => 0, 'enviados' => 0, 'fallidos' => 0, 'pendientes' => 0];
        $cola = [];
        foreach ($leads as $lead) {
            $email = mb_strtolower(trim($lead->email));
            if (isset($compradores[$email])) {
                $cuenta['compro']++;
            } elseif ($popup->bloqueado($email)) {
                $cuenta['bloqueado']++;
            } elseif (isset($ya[(string) $lead->getKey()])) {
                $cuenta['ya_recibio']++;
            } else {
                $cola[] = $lead;
                $this->cuponCampana($lead) ? $cuenta['con_su_cupon']++ : $cuenta['cupon_nuevo']++;
            }
        }
        $cuenta['elegibles'] = count($cola);

        if ($this->option('simular')) {
            $this->info(json_encode($cuenta));

            return self::SUCCESS;
        }

        if ($this->option('ver')) {
            $lead = $cola[0] ?? $leads->first();
            $lead->setRelation('coupon', new Coupon(['code' => 'L31-EJEMPLO', 'type' => 'percentage', 'value' => self::PCT, 'expires_at' => $this->vence()]));
            $lead->percent = self::PCT;
            $mail = new CorreoCuponLeads31($lead);
            $this->line('Asunto: '.$mail->envelope()->subject);
            $this->line(strip_tags($mail->render()));

            return self::SUCCESS;
        }

        $limite = (int) $this->option('limite');
        $seguidos = 0;
        foreach ($cola as $i => $lead) {
            if ($limite > 0 && $cuenta['enviados'] >= $limite) {
                $cuenta['pendientes'] = count($cola) - $i;
                break;
            }
            if (! $cupo->quedaCupo()) {
                $this->warn('Cupo de promociones agotado: se corta aquí.');
                $cuenta['pendientes'] = count($cola) - $i;
                break;
            }
            $antes = [$lead->coupon_id, $lead->percent];
            $nuevo = null;
            try {
                if ($c = $this->cuponCampana($lead)) {
                    $this->alargar($c);
                } else {
                    $nuevo = $cupones->generatePopupCoupon(self::PCT, 1, (float) config('popup.minimum_amount'));
                    $nuevo->update(['start_date' => now(), 'end_date' => $this->vence(), 'expires_at' => $this->vence(), 'is_active' => true]);
                    $nuevo->update(['code' => 'L31-'.substr($nuevo->code, -6)]);
                    $lead->forceFill(['coupon_id' => $nuevo->id, 'percent' => self::PCT])->save();
                }
                $lead->percent = $lead->percent ?: self::PCT;
                $lead->load('coupon');

                try {
                    Mail::to($lead->email)->send(new CorreoCuponLeads31($lead));
                } catch (Throwable $e) {
                    if ($nuevo) {
                        $lead->forceFill(['coupon_id' => $antes[0], 'percent' => $antes[1]])->save();
                        $nuevo->delete();
                    }
                    throw $e;
                }
                $this->marcar($lead->getKey());
                $nuevo ? $cuenta['cupon_nuevo_enviado'] = ($cuenta['cupon_nuevo_enviado'] ?? 0) + 1 : null;
                $cupo->contar();
                $cuenta['enviados']++;
                $seguidos = 0;
                usleep(1_100_000); // ~55 por minuto: bajo el tope por minuto
            } catch (Throwable $e) {
                $cuenta['fallidos']++;
                $cuenta['error'] = class_basename($e).': '.mb_substr(preg_replace('/\S+@\S+/', '<correo>', $e->getMessage()), 0, 140);
                Log::error('Cupón leads 31-dic: falló el envío.', ['lead' => $lead->getKey(), 'error' => $e::class]);
                if (++$seguidos >= 3) {
                    $this->warn('3 fallos seguidos: se corta.');
                    $cuenta['pendientes'] = count($cola) - $i - 1;
                    break;
                }
            }
        }

        $this->info(json_encode($cuenta));

        return self::SUCCESS;
    }
}
