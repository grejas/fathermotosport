<?php

namespace App\Services\WhatsApp;

use App\Models\PopupLead;
use App\Models\WhatsappEnvio;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Campañas por WhatsApp Cloud API a los contactos del popup que dieron su consentimiento.
 * Plantilla de marketing aprobada por Meta, un mensaje por contacto y campaña, sin datos
 * personales en la salida (solo conteos).
 */
class CampanaWhatsapp
{
    public function campana(string $clave): array
    {
        $c = config("whatsapp.campanas.$clave");
        if (! is_array($c)) {
            throw new RuntimeException("Campaña desconocida: $clave");
        }

        return $c;
    }

    public function configurado(): bool
    {
        return filled(config('whatsapp.token')) && filled(config('whatsapp.phone_id')) && filled(config('whatsapp.waba_id'));
    }

    /** Número en formato internacional solo dígitos (sin +), o null si no sirve. */
    public static function numero(?string $whatsapp): ?string
    {
        $raw = trim((string) $whatsapp);
        $digitos = preg_replace('/\D+/', '', $raw);
        if (! str_starts_with($raw, '+') || strlen($digitos) < 10 || strlen($digitos) > 15) {
            return null;
        }

        return $digitos;
    }

    /** Contactos que pueden recibir la campaña (consentimiento, sin baja, número válido, sin envío previo). */
    public function destinatarios(string $clave): Collection
    {
        $ya = WhatsappEnvio::where('campana', $clave)->where('estado', 'enviado')->pluck('popup_lead_id')->all();
        // Números que ya recibieron (aunque vengan de otro registro del popup con el mismo WhatsApp).
        $numerosYa = PopupLead::whereIn('id', $ya)->pluck('whatsapp')->map(fn ($w) => self::numero($w))->filter()->all();

        return PopupLead::query()
            ->where('consent', true)
            ->whereNull('unsubscribed_at')
            ->whereNotNull('whatsapp')
            ->whereNotIn('id', $ya)
            ->orderBy('id')
            ->get()
            ->filter(fn (PopupLead $l) => self::numero($l->whatsapp) !== null && ! in_array(self::numero($l->whatsapp), $numerosYa, true))
            ->unique(fn (PopupLead $l) => self::numero($l->whatsapp))
            ->values();
    }

    /** Meta no acepta "pt" para plantillas: el portugués va como pt_BR. Los demás, tal cual. */
    public const CODIGOS_META = ['pt' => 'pt_BR'];

    public static function codigoMeta(string $idioma): string
    {
        return self::CODIGOS_META[$idioma] ?? $idioma;
    }

    private static function idiomaDeMeta(string $codigo): string
    {
        return array_search($codigo, self::CODIGOS_META, true) ?: $codigo;
    }

    private function graph(string $ruta): string
    {
        return 'https://graph.facebook.com/'.config('whatsapp.version').'/'.ltrim($ruta, '/');
    }

    private function http()
    {
        return Http::withToken((string) config('whatsapp.token'))->acceptJson()->timeout(20);
    }

    /** Estado de la plantilla por idioma: ['es' => 'APPROVED', 'en' => 'PENDING', 'pt' => null]. */
    public function estadoPlantilla(string $clave): array
    {
        $c = $this->campana($clave);
        $r = $this->http()->get($this->graph(config('whatsapp.waba_id').'/message_templates'), [
            'name' => $c['plantilla'], 'fields' => 'name,language,status,rejected_reason', 'limit' => 50,
        ]);
        if ($r->failed()) {
            throw new RuntimeException('Meta respondió '.$r->status().': '.($r->json('error.message') ?? 'sin detalle'));
        }
        $estado = array_fill_keys(array_keys($c['idiomas']), null);
        foreach ((array) $r->json('data') as $t) {
            $idioma = self::idiomaDeMeta((string) ($t['language'] ?? ''));
            if (($t['name'] ?? null) === $c['plantilla'] && array_key_exists($idioma, $estado)) {
                $estado[$idioma] = $t['status'].(! empty($t['rejected_reason']) && $t['rejected_reason'] !== 'NONE' ? ' ('.$t['rejected_reason'].')' : '');
            }
        }

        return $estado;
    }

    /** Crea en Meta las plantillas que falten. Devuelve [idioma => 'creada'|'error: …']. */
    public function crearPlantillas(string $clave): array
    {
        $c = $this->campana($clave);
        $res = [];
        foreach ($this->estadoPlantilla($clave) as $idioma => $estado) {
            if ($estado !== null) {
                continue;
            }
            $t = $c['idiomas'][$idioma];
            $r = $this->http()->post($this->graph(config('whatsapp.waba_id').'/message_templates'), [
                'name' => $c['plantilla'],
                'language' => self::codigoMeta($idioma),
                'category' => 'MARKETING',
                'components' => [
                    ['type' => 'BODY', 'text' => $t['body']],
                    ['type' => 'BUTTONS', 'buttons' => [
                        ['type' => 'URL', 'text' => $t['boton_url'], 'url' => $t['url']],
                        ['type' => 'QUICK_REPLY', 'text' => $t['boton_baja']],
                    ]],
                ],
            ]);
            $res[$idioma] = $r->successful() ? 'creada' : 'error: '.($r->json('error.error_user_msg') ?? $r->json('error.message') ?? $r->status());
        }

        return $res;
    }

    /**
     * Envía hasta $limite mensajes. Solo usa idiomas con plantilla APPROVED; los demás contactos
     * quedan para la próxima corrida. Devuelve conteos.
     */
    public function enviar(string $clave, int $limite, bool $simular = false): array
    {
        $c = $this->campana($clave);
        if (now()->greaterThan($c['vence'])) {
            throw new RuntimeException('La campaña ya venció ('.$c['vence'].').');
        }
        $aprobados = $simular ? array_keys($c['idiomas']) : array_keys(array_filter(
            $this->estadoPlantilla($clave), fn ($e) => $e === 'APPROVED'
        ));

        $cuenta = ['pendientes' => 0, 'enviados' => 0, 'fallidos' => 0, 'sin_plantilla' => 0, 'por_idioma' => []];
        $lista = $this->destinatarios($clave);
        $cuenta['pendientes'] = $lista->count();

        foreach ($lista as $lead) {
            if ($cuenta['enviados'] + $cuenta['fallidos'] >= $limite) {
                break;
            }
            $idioma = array_key_exists($lead->idioma(), $c['idiomas']) ? $lead->idioma() : 'es';
            if (! in_array($idioma, $aprobados, true)) {
                $cuenta['sin_plantilla']++;

                continue;
            }
            $cuenta['por_idioma'][$idioma] = ($cuenta['por_idioma'][$idioma] ?? 0) + 1;
            if ($simular) {
                $cuenta['enviados']++;

                continue;
            }
            $r = $this->http()->post($this->graph(config('whatsapp.phone_id').'/messages'), [
                'messaging_product' => 'whatsapp',
                'to' => self::numero($lead->whatsapp),
                'type' => 'template',
                'template' => ['name' => $c['plantilla'], 'language' => ['code' => self::codigoMeta($idioma)]],
            ]);
            $ok = $r->successful() && $r->json('messages.0.id');
            WhatsappEnvio::updateOrCreate(
                ['popup_lead_id' => $lead->id, 'campana' => $clave],
                ['idioma' => $idioma, 'estado' => $ok ? 'enviado' : 'fallido',
                    'wamid' => $ok ? $r->json('messages.0.id') : null,
                    'error' => $ok ? null : mb_substr((string) ($r->json('error.message') ?? $r->status()), 0, 250)]
            );
            $ok ? $cuenta['enviados']++ : $cuenta['fallidos']++;
            usleep(300_000);
        }

        return $cuenta;
    }
}
