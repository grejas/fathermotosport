<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\Push\AvisosDelPanel;
use App\Services\Push\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Guarda o borra el dispositivo del personal que activa las notificaciones del panel.
 */
class SuscripcionPushController extends Controller
{
    public function guardar(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isStaff(), 403);

        $datos = $request->validate([
            'endpoint' => ['required', 'url', 'starts_with:https://', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        if (strlen(WebPush::b64d($datos['keys']['p256dh'])) !== 65 || strlen(WebPush::b64d($datos['keys']['auth'])) !== 16) {
            return response()->json(['ok' => false, 'error' => 'Claves inválidas'], 422);
        }

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashDe($datos['endpoint'])],
            [
                'user_id' => $user->id,
                'endpoint' => $datos['endpoint'],
                'public_key' => $datos['keys']['p256dh'],
                'auth_token' => $datos['keys']['auth'],
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function probar(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isStaff(), 403);

        $entregados = app(AvisosDelPanel::class)->enviar(
            '🏍️ FatherMotoSport',
            'Notificaciones activas. Así te llegarán los pedidos nuevos y los pagos.',
            url('/admin'),
            'prueba',
            $user->id,
        );

        return response()->json(['ok' => $entregados > 0, 'entregados' => $entregados]);
    }

    public function borrar(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isStaff(), 403);

        $endpoint = (string) $request->input('endpoint');
        PushSubscription::where('user_id', $user->id)
            ->where('endpoint_hash', PushSubscription::hashDe($endpoint))
            ->delete();

        return response()->json(['ok' => true]);
    }
}
