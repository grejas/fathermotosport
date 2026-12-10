<?php

namespace App\Http\Controllers\Api;

use App\Models\PopupLead;
use App\Support\BajaDelPopup;

use App\Http\Controllers\Controller;
use App\Services\PopupLeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PopupLeadController extends Controller
{
    public function __construct(private PopupLeadService $leads) {}

    /**
     * Canjea el premio de la ruleta: registra email + WhatsApp + país y devuelve el cupón del cliente.
     *
     * 201 nuevo · 200 ya registrado con cupón vigente · 409 ya usó o venció su cupón ·
     * 422 sin giro válido (spin_required) o giro sin premio (no_prize) ·
     * 429 demasiados registros desde la misma conexión.
     */
    /** Gira la ruleta: devuelve el premio decidido por el servidor y un token para canjearlo. */
    public function spin(Request $request): JsonResponse
    {
        $device = (string) $request->validate(['device' => ['nullable', 'string', 'max:64']])['device'] ?? '';
        $clave = $device !== '' ? 'd:'.$device : 'ip:'.$request->ip();

        return response()->json($this->leads->girarRuleta($clave));
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            // Para canjear el premio, el correo, el WhatsApp y el país son obligatorios.
            'whatsapp' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9 ()\-]{7,20}$/'],
            'spin_token' => ['required', 'string', 'max:600'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'locale' => ['nullable', 'string', 'in:es,en,pt'],
            'consent' => ['accepted'],
            'source' => ['nullable', 'array'],
            'source.*' => ['nullable', 'string', 'max:200'],
            // Trampa para bots: un campo oculto que una persona nunca llena.
            'website' => ['prohibited'],
        ]);

        $porcentaje = $this->leads->porcentajeDelToken($datos['spin_token']);
        if ($porcentaje === null) {
            return response()->json(['status' => 'spin_required'], 422);
        }

        // «Gracias por tu participación»: ese giro no trae cupón que canjear.
        if ($porcentaje === 0) {
            return response()->json(['status' => 'no_prize'], 422);
        }

        $resultado = $this->leads->register($datos, $request->ip(), $porcentaje);

        return match ($resultado['status']) {
            'limited' => response()->json(['status' => 'limited'], 429),
            'already_used' => response()->json(['status' => 'already_used'], 409),
            default => response()->json([
                'status' => $resultado['status'],
                'code' => $resultado['lead']->coupon->code,
                'percent' => (int) $resultado['lead']->coupon->value,
                'expires_at' => $resultado['lead']->coupon->expires_at?->toIso8601String(),
                'minimum_amount' => (float) $resultado['lead']->coupon->minimum_amount,
            ], $resultado['status'] === 'new' ? 201 : 200),
        };
    }

    /** Baja de los correos del popup. La firma de la URL ya la verificó el middleware. */
    public function unsubscribe(Request $request, PopupLead $lead)
    {
        BajaDelPopup::darDeBaja($lead);

        if ($request->isMethod('post')) {
            return response()->noContent();
        }

        return response()->view('popup-baja', ['idioma' => $lead->idioma()]);
    }
}
