<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente mínimo de la API de ManyChat para la recuperación por WhatsApp: busca o crea el
 * contacto por su WhatsApp, le carga los datos del pedido en campos propios y dispara el
 * flujo "FMS Recuperar checkout" (que envía la plantilla aprobada fms_pedido_pendiente).
 * No registra teléfonos ni la clave en logs.
 */
class ManyChat
{
    /** Campos del contacto que usa el flujo: nombre en la API => descripción. */
    public const CAMPOS = [
        'fms_telefono' => 'WhatsApp del cliente según la tienda (para encontrarlo por API)',
        'fms_nombre' => 'Nombre del cliente en su último pedido',
        'fms_pedido' => 'Número del pedido sin pagar (FMS-0000)',
        'fms_codigo' => 'Código del botón Retomar mi pedido (/r/{código})',
    ];

    public function configurado(): bool
    {
        return filled(config('whatsapp.manychat.api_key'));
    }

    private function http()
    {
        return Http::withToken((string) config('whatsapp.manychat.api_key'))
            ->baseUrl('https://api.manychat.com')->acceptJson()->timeout(20);
    }

    private function ok($r, string $que): array
    {
        if ($r->failed() || $r->json('status') !== 'success') {
            throw new RuntimeException("ManyChat ($que): ".mb_substr((string) ($r->json('message') ?? json_encode($r->json('details')) ?? $r->status()), 0, 200));
        }

        return (array) $r->json('data');
    }

    /** ['fms_nombre' => id, ...]; crea los que falten. */
    public function campos(bool $crear = false): array
    {
        $existentes = collect($this->ok($this->http()->get('/fb/page/getCustomFields'), 'campos'))
            ->filter(fn ($c) => isset(self::CAMPOS[$c['name'] ?? '']))
            ->mapWithKeys(fn ($c) => [$c['name'] => (int) $c['id']])->all();

        if ($crear) {
            foreach (self::CAMPOS as $nombre => $descripcion) {
                if (! isset($existentes[$nombre])) {
                    $d = $this->ok($this->http()->post('/fb/page/createCustomField', [
                        'caption' => $nombre, 'type' => 'text', 'description' => $descripcion,
                    ]), "crear campo $nombre");
                    $existentes[$nombre] = (int) ($d['field']['id'] ?? $d['id'] ?? 0);
                }
            }
        }

        return $existentes;
    }

    /**
     * ns del flujo de recuperación, buscado por nombre (cacheado 1 h): primero el del idioma
     * ("FMS Recuperar checkout EN"), si no el general ("FMS Recuperar checkout").
     */
    public function flujo(string $idioma = 'es'): ?string
    {
        $base = (string) config('whatsapp.manychat.flujo_recuperacion');

        $porNombre = Cache::remember('manychat.flujos', 3600, fn () => collect(
            $this->ok($this->http()->get('/fb/page/getFlows'), 'flujos')['flows'] ?? []
        )->mapWithKeys(fn ($f) => [mb_strtolower(trim($f['name'] ?? '')) => $f['ns']])->all());

        return $porNombre[mb_strtolower($base.' '.$idioma)] ?? $porNombre[mb_strtolower($base)] ?? null;
    }

    /** id del contacto con ese WhatsApp (solo dígitos), creándolo si no existe. Null si existe pero no se puede encontrar. */
    public function contacto(string $numero, string $nombre, array $campos): ?string
    {
        $tel = '+'.$numero;
        if (isset($campos['fms_telefono'])) {
            $hallados = $this->ok($this->http()->get('/fb/subscriber/findByCustomField', [
                'field_id' => $campos['fms_telefono'], 'field_value' => $tel,
            ]), 'buscar');
            if (! empty($hallados[0]['id'])) {
                return (string) $hallados[0]['id'];
            }
        }

        $r = $this->http()->post('/fb/subscriber/createSubscriber', [
            'first_name' => $nombre ?: 'Cliente',
            'whatsapp_phone' => $tel,
            'consent_phrase' => 'Dejó su WhatsApp en el checkout de fathermotosport.com para recibir avisos de su pedido.',
        ]);
        if ($r->json('status') === 'success' && $r->json('data.id')) {
            return (string) $r->json('data.id');
        }
        // Ya existe en ManyChat (escribió antes por WhatsApp): probar por el teléfono del sistema.
        $porTel = $this->http()->get('/fb/subscriber/findBySystemField', ['phone' => $tel]);
        if ($porTel->json('status') === 'success' && $porTel->json('data.id')) {
            return (string) $porTel->json('data.id');
        }

        return null;
    }

    /** Carga los datos del pedido y dispara el flujo. Devuelve null si salió, o el error. */
    public function enviarRecuperacion(string $numero, string $nombre, string $pedido, string $codigo, string $idioma = 'es'): ?string
    {
        try {
            $flujo = $this->flujo($idioma);
            if (! $flujo) {
                return 'ManyChat: falta el flujo "'.config('whatsapp.manychat.flujo_recuperacion').'"';
            }
            $campos = $this->campos();
            $id = $this->contacto($numero, $nombre, $campos);
            if (! $id) {
                return 'ManyChat: el contacto ya existe y no se pudo ubicar por API';
            }
            $valores = ['fms_telefono' => '+'.$numero, 'fms_nombre' => $nombre, 'fms_pedido' => $pedido, 'fms_codigo' => $codigo];
            $this->ok($this->http()->post('/fb/subscriber/setCustomFields', [
                'subscriber_id' => $id,
                'fields' => collect($valores)->filter(fn ($v, $k) => isset($campos[$k]))
                    ->map(fn ($v, $k) => ['field_id' => $campos[$k], 'field_value' => $v])->values()->all(),
            ]), 'datos');
            $this->ok($this->http()->post('/fb/sending/sendFlow', ['subscriber_id' => $id, 'flow_ns' => $flujo]), 'flujo');

            return null;
        } catch (\Throwable $e) {
            return mb_substr($e->getMessage(), 0, 250);
        }
    }
}
