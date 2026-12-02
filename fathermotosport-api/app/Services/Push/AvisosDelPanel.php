<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Manda notificaciones al celular del personal que tocó «Activar» en el panel.
 * Nunca lanza excepciones: un aviso que falla no puede romper un pedido.
 */
class AvisosDelPanel
{
    public function __construct(private readonly WebPush $push) {}

    /**
     * @param  string|null  $soloUsuario  manda solo a ese usuario (prueba).
     * @return int dispositivos a los que se entregó.
     */
    public function enviar(string $titulo, string $texto, string $url, ?string $etiqueta = null, ?string $soloUsuario = null): int
    {
        if (! $this->push->configurado()) {
            return 0;
        }

        $payload = json_encode([
            'title' => $titulo,
            'body' => $texto,
            'url' => $url,
            'tag' => $etiqueta,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $entregados = 0;

        try {
            $suscripciones = PushSubscription::query()
                ->with('user.role')
                ->when($soloUsuario, fn ($q) => $q->where('user_id', $soloUsuario))
                ->get();

            foreach ($suscripciones as $s) {
                if (! $s->user || ! $s->user->isStaff()) {
                    continue;
                }

                try {
                    $codigo = $this->push->enviar($s->endpoint, $s->public_key, $s->auth_token, $payload);

                    if (in_array($codigo, [404, 410], true)) {
                        $s->delete(); // el navegador la dio de baja
                    } elseif ($codigo >= 200 && $codigo < 300) {
                        $s->forceFill(['last_used_at' => now()])->save();
                        $entregados++;
                    } else {
                        Log::warning('Push del panel: respuesta '.$codigo, ['suscripcion' => $s->id]);
                    }
                } catch (Throwable $e) {
                    Log::warning('Push del panel falló: '.$e->getMessage(), ['suscripcion' => $s->id]);
                }
            }
        } catch (Throwable $e) {
            Log::error('Push del panel: '.$e->getMessage());
        }

        return $entregados;
    }
}
