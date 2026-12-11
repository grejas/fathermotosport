<?php

namespace App\Services\WhatsApp;

use App\Models\Order;
use App\Support\CorreosDeVentas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Recuperación de pedidos sin pagar por WhatsApp Cloud API: un mensaje con plantilla
 * aprobada por Meta, entre 30 min y 24 h después de creado el pedido, con un botón que
 * reconstruye el carrito (/r/{código}). Mismas exclusiones que los correos de
 * recuperación: ya compró, tiene un pedido más nuevo, se dio de baja, es del equipo,
 * está en revisión, es venta cruzada o pago coordinado. Nunca imprime números.
 */
class RecuperacionWhatsapp
{
    public const DESDE_MINUTOS = 30;

    public const HASTA_HORAS = 24;

    /** Métodos manuales cuyo pedido pendiente sí se recupera por WhatsApp. */
    public const METODOS_PENDIENTES = ['mercadopago_mx'];

    /** Prefijo telefónico por país (como se guarda en la dirección). */
    public const PREFIJOS = [
        'México' => '52', 'Mexico' => '52', 'Estados Unidos' => '1', 'United States' => '1', 'Canadá' => '1',
        'España' => '34', 'Spain' => '34', 'Colombia' => '57', 'Perú' => '51', 'Peru' => '51', 'Chile' => '56',
        'Argentina' => '54', 'Brasil' => '55', 'Brazil' => '55', 'Bolivia' => '591', 'Ecuador' => '593',
        'Guatemala' => '502', 'Costa Rica' => '506', 'El Salvador' => '503', 'Reino Unido' => '44', 'United Kingdom' => '44',
        'Portugal' => '351', 'Italia' => '39', 'Francia' => '33', 'Alemania' => '49', 'Uruguay' => '598', 'Paraguay' => '595',
        'Panamá' => '507', 'Honduras' => '504', 'Nicaragua' => '505', 'República Dominicana' => '1', 'Puerto Rico' => '1', 'Venezuela' => '58',
    ];

    /** Código de idioma de Meta para cada idioma de la tienda (Meta no tiene "pt" a secas). */
    public const IDIOMA_META = ['es' => 'es', 'en' => 'en', 'pt' => 'pt_BR'];

    public static function idiomaMeta(string $idioma): string
    {
        return self::IDIOMA_META[$idioma] ?? $idioma;
    }

    public function config(): array
    {
        return (array) config('whatsapp.recuperacion');
    }

    public function configurado(): bool
    {
        return filled(config('whatsapp.token')) && filled(config('whatsapp.phone_id')) && filled(config('whatsapp.waba_id'));
    }

    /**
     * Número internacional (solo dígitos) a partir del teléfono y el país de la dirección.
     * Con "+" se respeta tal cual; sin "+" se antepone el prefijo del país si no lo trae.
     */
    public static function numero(?string $telefono, ?string $pais): ?string
    {
        $raw = trim((string) $telefono);
        $digitos = preg_replace('/\D+/', '', $raw);
        if ($digitos === '') {
            return null;
        }
        if (! str_starts_with($raw, '+') && ! str_starts_with($raw, '00')) {
            $prefijo = self::PREFIJOS[trim((string) $pais)] ?? null;
            if ($prefijo === null) {
                return null;
            }
            if (! str_starts_with($digitos, $prefijo) || strlen($digitos) <= 10) {
                $digitos = $prefijo.ltrim($digitos, '0');
            }
        } elseif (str_starts_with($raw, '00')) {
            $digitos = substr($digitos, 2);
        }

        return strlen($digitos) >= 10 && strlen($digitos) <= 15 ? $digitos : null;
    }

    /** Código del botón: id del pedido + huella corta del token (no se puede adivinar). */
    public static function codigo(Order $order): string
    {
        return $order->getKey().'-'.self::huella($order);
    }

    public static function huella(Order $order): string
    {
        return substr(hash('sha256', 'wa-recuperar|'.$order->access_token), 0, 12);
    }

    /** Pedido para un código del botón, o null si no coincide. */
    public static function pedidoDelCodigo(string $codigo): ?Order
    {
        if (! preg_match('/^([0-9a-f\-]{36})-([0-9a-f]{12})$/', $codigo, $m)) {
            return null;
        }
        $order = Order::find($m[1]);

        return $order && hash_equals(self::huella($order), $m[2]) ? $order : null;
    }

    private function graph(string $ruta): string
    {
        return 'https://graph.facebook.com/'.config('whatsapp.version').'/'.ltrim($ruta, '/');
    }

    private function http()
    {
        return Http::withToken((string) config('whatsapp.token'))->acceptJson()->timeout(20);
    }

    /** ['es' => 'APPROVED', 'en' => 'PENDING', 'pt' => null] */
    public function estadoPlantilla(): array
    {
        $c = $this->config();
        $r = $this->http()->get($this->graph(config('whatsapp.waba_id').'/message_templates'), [
            'name' => $c['plantilla'], 'fields' => 'name,language,status,category,rejected_reason', 'limit' => 50,
        ]);
        if ($r->failed()) {
            throw new RuntimeException('Meta respondió '.$r->status().': '.($r->json('error.message') ?? 'sin detalle'));
        }
        $estado = array_fill_keys(array_keys($c['idiomas']), null);
        foreach ((array) $r->json('data') as $t) {
            $idioma = array_search($t['language'] ?? '', self::IDIOMA_META, true) ?: ($t['language'] ?? '');
            if (($t['name'] ?? null) === $c['plantilla'] && array_key_exists($idioma, $estado)) {
                $estado[$idioma] = $t['status'].' · '.($t['category'] ?? '?')
                    .(! empty($t['rejected_reason']) && $t['rejected_reason'] !== 'NONE' ? ' ('.$t['rejected_reason'].')' : '');
            }
        }

        return $estado;
    }

    /** Crea en Meta las plantillas que falten (categoría UTILITY: recordatorio de un pedido propio). */
    public function crearPlantillas(): array
    {
        $c = $this->config();
        $res = [];
        foreach ($this->estadoPlantilla() as $idioma => $estado) {
            if ($estado !== null) {
                $res[$idioma] = 'ya existe';

                continue;
            }
            $t = $c['idiomas'][$idioma];
            $r = $this->http()->post($this->graph(config('whatsapp.waba_id').'/message_templates'), [
                'name' => $c['plantilla'],
                'language' => self::idiomaMeta($idioma),
                'category' => 'UTILITY',
                'components' => [
                    ['type' => 'BODY', 'text' => $t['body'], 'example' => ['body_text' => [['Ana', 'FMS-0141']]]],
                    ['type' => 'BUTTONS', 'buttons' => [
                        ['type' => 'URL', 'text' => $t['boton_url'], 'url' => $c['url_base'].'{{1}}',
                            'example' => [$c['url_base'].'9ac4eb33-684b-47dd-ad83-1a5f56d97fe6-1a2b3c4d5e6f']],
                        ['type' => 'QUICK_REPLY', 'text' => $t['boton_baja']],
                    ]],
                ],
            ]);
            $res[$idioma] = $r->successful() ? 'creada' : 'error: '.($r->json('error.error_user_msg') ?? $r->json('error.message') ?? $r->status());
        }

        return $res;
    }

    /** Pedidos abandonados en la ventana de envío que todavía no recibieron el WhatsApp. */
    public function candidatos(): Collection
    {
        return Order::query()
            ->with(['address', 'user', 'items'])
            ->where('payment_status', '!=', 'paid')
            // Cancelados por abandono, o pendientes de Mercado Pago (link manual que nunca se paga
            // y no se cancela solo): son la mayoría de los pedidos perdidos de México.
            ->where(fn ($q) => $q->where('status', 'cancelled')
                ->orWhere(fn ($q) => $q->where('status', 'pending')->whereIn('payment_method', self::METODOS_PENDIENTES)))
            ->whereNull('whatsapp_recovery_sent_at')
            ->whereNull('attention_reason')
            ->whereNull('upsell_of_order_id')
            ->where(fn ($q) => $q->whereNull('payment_method')
                ->orWhereNotIn('payment_method', array_diff(Order::METODOS_CON_COORDINACION_MANUAL, self::METODOS_PENDIENTES)))
            ->whereBetween('created_at', [now()->subHours(self::HASTA_HORAS), now()->subMinutes(self::DESDE_MINUTOS)])
            ->orderBy('created_at')
            ->get();
    }

    /** Motivo para no escribir, o null si se puede. */
    public function motivo(Order $order): ?string
    {
        if ($order->items->isEmpty()) {
            return 'sin productos';
        }
        if (self::numero($order->address?->phone, $order->address?->country ?? $order->country) === null) {
            return 'sin número válido';
        }
        $email = $order->emailDelCliente();
        if ($email && (CorreosDeVentas::esInterno($email) || CorreosDeVentas::dadoDeBaja($email, $order->user))) {
            return 'baja o equipo';
        }

        $mismo = fn ($q) => $q->where(fn ($q) => $q
            ->when($email, fn ($q) => $q->whereRaw('LOWER(guest_email) = ?', [mb_strtolower($email)])
                ->orWhereRaw('LOWER(notification_email) = ?', [mb_strtolower($email)]))
            ->when($order->user_id, fn ($q) => $q->orWhere('user_id', $order->user_id))
            ->orWhere('address_id', $order->address_id));

        if (Order::query()->paid()->where('created_at', '>=', $order->created_at)->where($mismo)->exists()) {
            return 'ya compró';
        }
        if (Order::query()->whereKeyNot($order->getKey())->where('created_at', '>', $order->created_at)->where($mismo)->exists()) {
            return 'tiene un pedido más nuevo';
        }
        // Mismo número que ya recibió el WhatsApp de otro pedido en las últimas 24 h.
        $numero = self::numero($order->address?->phone, $order->address?->country ?? $order->country);
        $recientes = Order::query()->with('address')->whereNotNull('whatsapp_recovery_sent_at')
            ->where('whatsapp_recovery_sent_at', '>=', now()->subDay())->get();
        if ($recientes->contains(fn (Order $o) => self::numero($o->address?->phone, $o->address?->country ?? $o->country) === $numero)) {
            return 'ya recibió otro hoy';
        }

        return null;
    }

    /** Envía el mensaje. Devuelve null si salió, o el error. */
    public function enviar(Order $order, string $idioma): ?string
    {
        $c = $this->config();
        $nombre = CorreosDeVentas::nombre($order) ?: ($idioma === 'en' ? 'there' : ($idioma === 'pt' ? 'tudo bem' : 'qué tal'));

        // Con ManyChat configurado se envía por su flujo (el número está en coexistencia y
        // Meta solo deja enviar a la app que lo conectó). El flujo usa la misma plantilla.
        $manychat = app(ManyChat::class);
        if ($manychat->configurado()) {
            return $manychat->enviarRecuperacion(
                (string) self::numero($order->address?->phone, $order->address?->country ?? $order->country),
                mb_substr($nombre, 0, 40), $order->order_number, self::codigo($order), $idioma);
        }
        $r = $this->http()->post($this->graph(config('whatsapp.phone_id').'/messages'), [
            'messaging_product' => 'whatsapp',
            'to' => self::numero($order->address?->phone, $order->address?->country ?? $order->country),
            'type' => 'template',
            'template' => [
                'name' => $c['plantilla'],
                'language' => ['code' => self::idiomaMeta($idioma)],
                'components' => [
                    ['type' => 'body', 'parameters' => [
                        ['type' => 'text', 'text' => mb_substr($nombre, 0, 40)],
                        ['type' => 'text', 'text' => $order->order_number],
                    ]],
                    ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [
                        ['type' => 'text', 'text' => self::codigo($order)],
                    ]],
                ],
            ],
        ]);

        return $r->successful() && $r->json('messages.0.id')
            ? null
            : mb_substr((string) ($r->json('error.error_data.details') ?? $r->json('error.message') ?? $r->status()), 0, 250);
    }
}
