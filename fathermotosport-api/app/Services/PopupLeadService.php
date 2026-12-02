<?php

namespace App\Services;

use App\Models\PopupLead;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Registra los contactos del popup y les entrega su cupón.
 *
 * Reglas:
 * - Un email = un cupón. Si el email ya está registrado y su cupón sigue vigente y sin
 *   usar, se le devuelve el mismo (no se puede "tirar de nuevo" para sacar 25 %).
 *   Si ya lo usó o venció, no recibe otro.
 * - Máximo N contactos nuevos por IP y por día (config popup.max_per_ip_per_day).
 */
class PopupLeadService
{
    public function __construct(private CouponService $coupons) {}

    /**
     * @param  array{email:string, whatsapp?:?string, country?:?string, locale?:?string, source?:?array}  $datos
     * @return array{status:'new'|'existing'|'already_used'|'limited', lead:?PopupLead}
     */
    public function register(array $datos, ?string $ip, ?int $porcentaje = null): array
    {
        $email = mb_strtolower(trim($datos['email']));
        $ipHash = $ip ? hash('sha256', $ip.'|'.config('app.key')) : null;

        $existente = PopupLead::with('coupon')->where('email', $email)->first();
        if ($existente) {
            // Completar el WhatsApp si antes no lo dio.
            if (! $existente->whatsapp && ! empty($datos['whatsapp'])) {
                $existente->update(['whatsapp' => $datos['whatsapp']]);
            }
            $cupon = $existente->coupon;
            if ($cupon && $cupon->isValid()) {
                return ['status' => 'existing', 'lead' => $existente];
            }

            return ['status' => 'already_used', 'lead' => $existente];
        }

        if ($ipHash && $this->nuevosHoyDesde($ipHash) >= config('popup.max_per_ip_per_day')) {
            return ['status' => 'limited', 'lead' => null];
        }

        $lead = DB::transaction(function () use ($datos, $email, $ipHash, $porcentaje) {
            // El porcentaje viene de la ruleta (token firmado por el servidor); sin ella, se sortea
            // aquí solo entre los premios. "Gracias por participar" (0) nunca llega a registrarse.
            $porcentaje = $porcentaje ?: $this->sortearPremio();
            $cupon = $this->coupons->generatePopupCoupon(
                $porcentaje,
                config('popup.valid_days'),
                config('popup.minimum_amount'),
            );

            return PopupLead::create([
                'email' => $email,
                'whatsapp' => $datos['whatsapp'] ?? null,
                'country' => isset($datos['country']) ? strtoupper($datos['country']) : null,
                'locale' => $datos['locale'] ?? null,
                'coupon_id' => $cupon->id,
                'percent' => $porcentaje,
                'source' => $datos['source'] ?? null,
                'consent' => true,
                'consent_at' => now(),
                'ip_hash' => $ipHash,
            ])->load('coupon');
        });

        return ['status' => 'new', 'lead' => $lead];
    }

    /**
     * Gira la ruleta: el servidor decide el premio y lo firma en un token que el cliente
     * devuelve al canjear. Quien gira de nuevo (mismo dispositivo/conexión, 24 h) recibe el
     * MISMO resultado, así que no se puede "girar hasta sacar 10 %".
     *
     * @return array{percent:int, token:string}
     */
    public function girarRuleta(string $clave): array
    {
        $porcentaje = (int) Cache::remember(
            'popup:spin:'.hash('sha256', $clave.'|'.config('app.key')),
            now()->addHours(24),
            fn () => $this->sortearPorcentaje()
        );

        return [
            'percent' => $porcentaje,
            'token' => Crypt::encryptString(json_encode(['p' => $porcentaje, 'exp' => now()->addHours(24)->timestamp])),
        ];
    }

    /** Porcentaje que trae un token de la ruleta, o null si es falso, alterado o venció. */
    public function porcentajeDelToken(?string $token): ?int
    {
        if (! $token) {
            return null;
        }
        try {
            $d = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }
        $p = (int) ($d['p'] ?? 0);

        return ($d['exp'] ?? 0) >= now()->timestamp && array_key_exists($p, config('popup.weights')) ? $p : null;
    }

    /** Porcentaje al azar según los pesos de config/popup.php (0 = sin premio). */
    public function sortearPorcentaje(): int
    {
        return $this->sortearEntre(config('popup.weights'));
    }

    /** Solo entre los premios (sin el 0), para registros que llegan sin ruleta. */
    public function sortearPremio(): int
    {
        $premios = array_filter(config('popup.weights'), fn ($peso, $p) => (int) $p > 0, ARRAY_FILTER_USE_BOTH);

        return $this->sortearEntre($premios ?: [5 => 1]);
    }

    /** @param  array<int,int>  $pesos */
    private function sortearEntre(array $pesos): int
    {
        $total = array_sum($pesos);
        $tiro = random_int(1, $total);

        foreach ($pesos as $porcentaje => $peso) {
            $tiro -= $peso;
            if ($tiro <= 0) {
                return (int) $porcentaje;
            }
        }

        return (int) array_key_first($pesos);
    }

    private function nuevosHoyDesde(string $ipHash): int
    {
        return PopupLead::where('ip_hash', $ipHash)->where('created_at', '>=', now()->subDay())->count();
    }
}
