<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Support\Paises;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Integración con Stripe (PaymentIntents) usando la API REST y el cliente HTTP de Laravel.
 */
class StripeService
{
    private const BASE_URL = 'https://api.stripe.com';

    private function client()
    {
        return Http::withToken((string) config('services.stripe.secret'))
            ->asForm()
            ->baseUrl(self::BASE_URL);
    }

    /**
     * Monto del pedido en la unidad mínima de la moneda (centavos), como lo espera
     * Stripe. Es público porque al reutilizar un intent hay que comparar el monto
     * que Stripe tiene guardado contra el del pedido, con la misma regla de redondeo.
     */
    public function montoEnCentavos(Order $order): int
    {
        return (int) round((float) $order->total * 100);
    }

    /**
     * Crea un PaymentIntent y devuelve el client_secret para el frontend.
     *
     * @return array{id: string, client_secret: string, raw: array}
     */
    /**
     * @param  string|null  $modo  'card' = solo tarjeta (formulario de tarjeta, carga más
     *                             rápido); 'wallet' o null = métodos automáticos (Apple
     *                             Pay, Google Pay, Amazon Pay y tarjeta).
     */
    public function createPaymentIntent(Order $order, bool $guardarTarjeta = false, ?string $modo = null, ?float $montoLocal = null): array
    {
        $datos = [
            'amount' => $this->montoEnCentavos($order),
            'currency' => config('services.stripe.currency', 'usd'),
            'description' => "Pedido {$order->order_number} - FatherMotoSport",
            'metadata' => [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ],
        ];

        // Esta cuenta de Stripe ya no acepta payment_method_types: los métodos salen de una
        // configuración. Para "solo tarjeta" se usa una propia (ver configuracionSoloTarjeta).
        $datos['automatic_payment_methods'] = ['enabled' => 'true'];
        $soloTarjeta = $modo === 'card' ? $this->configuracionSoloTarjeta() : null;
        if ($soloTarjeta) {
            $datos['payment_method_configuration'] = $soloTarjeta;
        }

        // Pago en cuotas (Afterpay, Affirm, Klarna, Scalapay): cada uno con su propia
        // configuración de un solo método y la dirección de envío, que las financieras usan
        // para aprobar. Nunca guarda tarjeta. Scalapay se cobra en euros.
        if (isset(self::CUOTAS[$modo])) {
            $plan = self::CUOTAS[$modo];
            $config = $this->configuracionSolo($plan['metodo'], $plan['config']);
            if (! $config) {
                throw new \RuntimeException("{$plan['nombre']} no está disponible en la cuenta de Stripe.");
            }
            $datos['payment_method_configuration'] = $config;
            if ($modo === 'oxxo') {
                // El voucher vence a los 3 días; el pedido pendiente se cancela con el cron de abandonos.
                $datos['payment_method_options'] = ['oxxo' => ['expires_after_days' => 3]];
            }
            if ($envio = $this->envioParaStripe($order)) {
                $datos['shipping'] = $envio;
            }
            if ($plan['moneda'] !== 'usd') {
                if ($montoLocal === null) {
                    throw new \RuntimeException("Falta la cotización en {$plan['moneda']} para {$plan['nombre']}.");
                }
                $datos['currency'] = $plan['moneda'];
                $datos['amount'] = (int) round($montoLocal * 100);
                $datos['metadata']['total_usd'] = number_format((float) $order->total, 2, '.', '');
            }
            $guardarTarjeta = false;
        }

        // Tarjeta y billeteras con envío a México: se cobran en pesos (cotizados por el
        // controlador con el tipo de cambio del día), para que el cliente vea en su banco
        // el mismo monto que en la web y no pague la conversión de su banco.
        if (! isset(self::CUOTAS[$modo]) && $montoLocal !== null) {
            $datos['currency'] = self::MONEDA_MEXICO;
            $datos['amount'] = (int) round($montoLocal * 100);
            $datos['metadata']['total_usd'] = number_format((float) $order->total, 2, '.', '');
        }

        // Pedido normal, y solo si la web lo pide (es la que muestra el aviso al cliente):
        // la tarjeta queda guardada en un Customer de Stripe para que la venta cruzada se
        // cobre en un toque, sin volver a escribirla. Solo la tarjeta (incluye Apple Pay
        // y Google Pay): ponerlo a nivel del intent ocultaría los métodos que no admiten
        // guardarse. Si Stripe no crea el Customer, se cobra igual, sin guardar nada.
        if ($guardarTarjeta && ! $order->esUpsell() && ($cliente = $this->crearCliente($order))) {
            $datos['customer'] = $cliente;
            // Solo tarjeta: a nivel del intent (así coincide con el formulario que la web
            // ya precargó). Con métodos automáticos, solo para la tarjeta.
            if ($soloTarjeta) {
                $datos['setup_future_usage'] = 'on_session';
            } else {
                $datos['payment_method_options'] = ['card' => ['setup_future_usage' => 'on_session']];
            }
        }

        $response = $this->client()->post('/v1/payment_intents', $datos)->throw()->json();

        return [
            'id' => $response['id'],
            'client_secret' => $response['client_secret'],
            'raw' => $response,
        ];
    }

    /** Moneda del cobro con tarjeta y billeteras para envíos a México. */
    public const MONEDA_MEXICO = 'mxn';

    /**
     * ¿Este cobro (tarjeta, billetera o el formulario general; no las cuotas ni OXXO,
     * que tienen su propia moneda) va en pesos? Solo para envíos a México y si no se
     * apagó con STRIPE_MXN_MEXICO=false.
     */
    public static function cobraEnPesos(Order $order, ?string $modo): bool
    {
        if (isset(self::CUOTAS[$modo]) || ! config('services.stripe.mxn_mexico', true)) {
            return false;
        }

        return Paises::iso($order->address?->country ?? $order->country) === 'MX';
    }

    /** Nombre de la configuración de métodos de pago "solo tarjeta" que crea la tienda. */
    public const CONFIG_SOLO_TARJETA = 'FMS solo tarjeta';

    /** Nombre de la configuración "solo Afterpay" (paga en 4 cuotas, clientes de EE. UU.). */
    public const CONFIG_SOLO_AFTERPAY = 'FMS solo Afterpay';

    /** Límites de Afterpay en EE. UU. para el total del pedido, en USD. */
    public const AFTERPAY_MIN_USD = 1.0;

    public const AFTERPAY_MAX_USD = 4000.0;

    /**
     * Pagos en cuotas por financieras aliadas de Stripe. La financiera evalúa al cliente,
     * le da el crédito y cobra las cuotas; la tienda recibe el total al aprobarse. Una
     * cuenta de Stripe de EE. UU. solo puede ofrecerlas a estos países (docs de Stripe,
     * dic-2026). Límites del total del pedido en la moneda del cobro. La web aplica las
     * mismas reglas para mostrar cada opción.
     *
     * @var array<string, array{metodo: string, config: string, nombre: string, paises: list<string>, moneda: string, min: float, max: float}>
     */
    public const CUOTAS = [
        'afterpay' => ['metodo' => 'afterpay_clearpay', 'config' => self::CONFIG_SOLO_AFTERPAY, 'nombre' => 'Afterpay',
            'paises' => ['US'], 'moneda' => 'usd', 'min' => self::AFTERPAY_MIN_USD, 'max' => self::AFTERPAY_MAX_USD],
        // Affirm: desde 50 USD; 4 cuotas sin interés o pagos mensuales hasta 36 meses.
        'affirm' => ['metodo' => 'affirm', 'config' => 'FMS solo Affirm', 'nombre' => 'Affirm',
            'paises' => ['US'], 'moneda' => 'usd', 'min' => 50.0, 'max' => 30000.0],
        // Klarna (EE. UU.): 4 cuotas, a 30 días o financiación; Pay in 4 llega a 10.000 USD.
        'klarna' => ['metodo' => 'klarna', 'config' => 'FMS solo Klarna', 'nombre' => 'Klarna',
            'paises' => ['US'], 'moneda' => 'usd', 'min' => 1.0, 'max' => 10000.0],
        // Scalapay: 3 o 4 cuotas para clientes de España, Francia, Italia, Países Bajos y
        // Portugal, cobrando en euros (5 a 4.999,99 EUR).
        'scalapay' => ['metodo' => 'scalapay', 'config' => 'FMS solo Scalapay', 'nombre' => 'Scalapay',
            'paises' => ['ES', 'FR', 'IT', 'NL', 'PT'], 'moneda' => 'eur', 'min' => 5.0, 'max' => 4999.99],
        // Klarna en Europa: se cobra en euros (el de EE. UU. sigue siendo 'klarna', en USD).
        // Apagado: la cuenta de Stripe de EE. UU. solo permite Klarna en USD y rechaza el cobro en EUR
        // (dic-2026). Se enciende con STRIPE_KLARNA_EU_ENABLED cuando Stripe lo habilite.
        'klarna_eu' => ['metodo' => 'klarna', 'config' => 'FMS solo Klarna', 'nombre' => 'Klarna',
            'paises' => ['AT', 'BE', 'DE', 'ES', 'FI', 'FR', 'IE', 'IT', 'NL', 'PT'], 'moneda' => 'eur', 'min' => 1.0, 'max' => 10000.0, 'flag' => 'klarna_eu'],
        // OXXO Pay (México): voucher que se paga en efectivo en tienda; solo MXN y hasta
        // 10.000 MXN por pedido. El pago es diferido: lo confirma el webhook.
        'oxxo' => ['metodo' => 'oxxo', 'config' => 'FMS solo OXXO', 'nombre' => 'OXXO',
            'paises' => ['MX'], 'moneda' => 'mxn', 'min' => 10.0, 'max' => 10000.0],
        // Bizum (España): pago inmediato en euros desde la app del banco. Solo se ofrece
        // cuando Stripe lo aprobó (STRIPE_BIZUM_ENABLED).
        'bizum' => ['metodo' => 'bizum', 'config' => 'FMS solo Bizum', 'nombre' => 'Bizum',
            'paises' => ['ES'], 'moneda' => 'eur', 'min' => 1.0, 'max' => 1000.0, 'flag' => 'bizum'],
        // Cripto y stablecoins (USDC): se liquida en USD. Solo cuando Stripe lo aprobó
        // (STRIPE_CRYPTO_ENABLED). paises null = todos los países.
        'crypto' => ['metodo' => 'crypto', 'config' => 'FMS solo Cripto', 'nombre' => 'Cripto',
            'paises' => null, 'moneda' => 'usd', 'min' => 1.0, 'max' => 20000.0, 'flag' => 'crypto'],
    ];

    /**
     * ¿El modo está habilitado en la cuenta? Los que dependen de una aprobación de Stripe
     * (Bizum, cripto) se encienden con una variable de entorno cuando llega.
     */
    public static function modoHabilitado(string $modo): bool
    {
        $plan = self::CUOTAS[$modo] ?? null;
        if (! $plan) {
            return false;
        }

        return empty($plan['flag']) || (bool) config('services.stripe.habilitar_'.$plan['flag'], false);
    }

    /** Modos extra (no USD ni cuotas de EE. UU.) que la web puede ofrecer ahora. */
    public static function modosHabilitados(): array
    {
        return array_values(array_filter(array_keys(self::CUOTAS), fn ($m) => self::modoHabilitado($m)));
    }

    /** Id de la configuración de un solo método para un modo de cuotas; null si no hay. */
    public function configuracionDeCuotas(string $modo): ?string
    {
        $plan = self::CUOTAS[$modo] ?? null;

        return $plan ? $this->configuracionSolo($plan['metodo'], $plan['config']) : null;
    }

    /**
     * ¿El pedido puede pagarse con este plan de cuotas? País de envío y total (en la
     * moneda del cobro: $montoLocal para los que no cobran en USD).
     */
    public static function cuotasDisponible(string $modo, Order $order, ?float $montoLocal = null): bool
    {
        $plan = self::CUOTAS[$modo] ?? null;
        if (! $plan || ! self::modoHabilitado($modo)) {
            return false;
        }
        if ($plan['paises'] !== null && ! in_array(Paises::iso($order->address?->country), $plan['paises'], true)) {
            return false;
        }
        $monto = $plan['moneda'] === 'usd' ? (float) $order->total : $montoLocal;

        return $monto !== null && $monto >= $plan['min'] && $monto <= $plan['max'];
    }

    /**
     * Id de una configuración de métodos de pago con SOLO tarjeta (sin Apple Pay, Google
     * Pay, Link, Amazon Pay ni bancos). El formulario de tarjeta carga mucho más rápido
     * así. Null si Stripe no lo permite: entonces se cobra con la configuración normal.
     */
    public function configuracionSoloTarjeta(): ?string
    {
        return $this->configuracionSolo('card', self::CONFIG_SOLO_TARJETA);
    }

    /** Id de la configuración con SOLO Afterpay. Null si Stripe no la permite. */
    public function configuracionSoloAfterpay(): ?string
    {
        return $this->configuracionSolo('afterpay_clearpay', self::CONFIG_SOLO_AFTERPAY);
    }

    /**
     * Configuración de métodos de pago con un único método encendido. Se busca por nombre
     * y, si no existe, se crea copiando la de la cuenta con todo apagado salvo ese método.
     * Se recuerda un día.
     */
    private function configuracionSolo(string $metodo, string $nombre): ?string
    {
        $clave = 'stripe_config_'.md5($nombre);
        $id = Cache::get($clave);
        if (is_string($id) && $id !== '') {
            return $id;
        }

        try {
            $lista = $this->client()->get('/v1/payment_method_configurations', ['limit' => 100])->throw()->json('data') ?? [];

            $existente = collect($lista)->first(fn ($c) => ($c['name'] ?? null) === $nombre && ($c['active'] ?? false));
            $id = $existente['id'] ?? null;

            if (! $id) {
                $base = collect($lista)->first(fn ($c) => $c['is_default'] ?? false) ?? [];
                $datos = ['name' => $nombre, $metodo => ['display_preference' => ['preference' => 'on']]];

                foreach ($base as $otro => $valor) {
                    if ($otro !== $metodo && is_array($valor) && isset($valor['display_preference'])) {
                        $datos[$otro] = ['display_preference' => ['preference' => 'off']];
                    }
                }

                $id = $this->client()->post('/v1/payment_method_configurations', $datos)->throw()->json('id');
            }
        } catch (RequestException $e) {
            Log::warning("Stripe: no se pudo obtener la configuración \"{$nombre}\".", [
                'status' => $e->response->status(),
                'error' => $e->response->json('error.message'),
            ]);

            return null;
        }

        if (! is_string($id) || ! str_starts_with($id, 'pmc_')) {
            return null;
        }

        Cache::put($clave, $id, now()->addDay());

        return $id;
    }

    /**
     * ¿El pedido puede pagarse con Afterpay? Envío a EE. UU. y total dentro de los límites
     * de Afterpay. La web aplica la misma regla para mostrar la opción.
     */
    public static function afterpayDisponible(Order $order): bool
    {
        return self::cuotasDisponible('afterpay', $order);
    }

    /**
     * Dirección de envío en el formato de Stripe. Las financieras de cuotas la usan para aprobar la compra.
     *
     * @return array<string, mixed>|null
     */
    private function envioParaStripe(Order $order): ?array
    {
        $direccion = $order->address;
        if (! $direccion) {
            return null;
        }

        return [
            'name' => (string) $direccion->full_name,
            'phone' => (string) $direccion->phone,
            'address' => array_filter([
                'line1' => (string) $direccion->address_line,
                'city' => (string) $direccion->city,
                'state' => $direccion->state,
                'postal_code' => $direccion->postal_code,
                'country' => Paises::iso($direccion->country),
            ]),
        ];
    }

    /** Customer de Stripe para el comprador del pedido; null si Stripe lo rechaza. */
    private function crearCliente(Order $order): ?string
    {
        try {
            $cliente = $this->client()->post('/v1/customers', array_filter([
                'email' => $order->emailDelCliente(),
                'metadata' => ['order_id' => $order->id, 'order_number' => $order->order_number],
            ]))->throw()->json();
        } catch (RequestException $e) {
            Log::warning('Stripe no creó el Customer: el pago sigue sin guardar la tarjeta.', [
                'order' => $order->id,
                'status' => $e->response->status(),
            ]);

            return null;
        }

        $id = $cliente['id'] ?? null;

        return is_string($id) && str_starts_with($id, 'cus_') ? $id : null;
    }

    /**
     * Tarjeta guardada del pago aprobado de un pedido (el último), o null si se pagó
     * con otro medio o la tarjeta no quedó guardada.
     *
     * @return array{customer: string, payment_method: string, brand: string|null, last4: string|null}|null
     */
    public function tarjetaDelPedido(Order $order): ?array
    {
        $pago = Payment::where('order_id', $order->id)
            ->where('provider', 'stripe')
            ->where('status', 'approved')
            ->latest()
            ->first();

        return $pago ? $this->tarjetaGuardada($pago->transaction_id) : null;
    }

    /**
     * Tarjeta con la que se pagó un pedido, si quedó guardada y se puede volver a usar.
     * Sale del PaymentIntent que lo cobró (la fuente de verdad es Stripe, no nuestra
     * base): Customer, PaymentMethod, marca y últimos 4 dígitos.
     *
     * @return array{customer: string, payment_method: string, brand: string|null, last4: string|null}|null
     */
    public function tarjetaGuardada(string $paymentIntentId): ?array
    {
        try {
            $intent = $this->client()
                ->get("/v1/payment_intents/{$paymentIntentId}", ['expand' => ['payment_method']])
                ->throw()
                ->json();
        } catch (RequestException $e) {
            return null;
        }

        $customer = $intent['customer'] ?? null;
        $metodo = $intent['payment_method'] ?? null;
        $guardada = ($intent['payment_method_options']['card']['setup_future_usage'] ?? null) !== null
            || ($intent['setup_future_usage'] ?? null) !== null;

        if (($intent['status'] ?? null) !== 'succeeded' || ! $guardada || ! is_string($customer)
            || ! is_array($metodo) || ($metodo['type'] ?? null) !== 'card' || ($metodo['customer'] ?? null) !== $customer) {
            return null;
        }

        return [
            'customer' => $customer,
            'payment_method' => (string) $metodo['id'],
            'brand' => $metodo['card']['brand'] ?? null,
            'last4' => $metodo['card']['last4'] ?? null,
        ];
    }

    /**
     * Cobra un pedido con una tarjeta ya guardada, con el cliente presente (no es un
     * cobro en segundo plano). Si el banco pide 3-D Secure, el intent vuelve con
     * status requires_action y el navegador completa la verificación con su
     * client_secret.
     *
     * @param  array{customer: string, payment_method: string}  $tarjeta
     * @return array{id: string, client_secret: string, status: string, raw: array}
     */
    public function cobrarConTarjetaGuardada(Order $order, array $tarjeta, ?float $montoPesos = null): array
    {
        // México: la venta cruzada se cobra en pesos, como el pedido original.
        $moneda = $montoPesos !== null ? self::MONEDA_MEXICO : (string) config('services.stripe.currency', 'usd');
        $centavos = $montoPesos !== null ? (int) round($montoPesos * 100) : $this->montoEnCentavos($order);

        // Clave de idempotencia por pedido, moneda y monto: un doble toque o un reintento
        // por red no cobran dos veces; si el cliente cambia lo elegido, el monto cambia y
        // es un cobro nuevo.
        $clave = $montoPesos !== null ? "upsell-{$order->id}-{$moneda}-{$centavos}" : "upsell-{$order->id}-{$centavos}";

        $metadata = ['order_id' => $order->id, 'order_number' => $order->order_number];
        if ($montoPesos !== null) {
            $metadata['total_usd'] = number_format((float) $order->total, 2, '.', '');
        }

        $response = $this->client()->withHeaders(['Idempotency-Key' => $clave])->post('/v1/payment_intents', [
            'amount' => $centavos,
            'currency' => $moneda,
            'description' => "Pedido {$order->order_number} - FatherMotoSport",
            'metadata' => $metadata,
            'customer' => $tarjeta['customer'],
            'payment_method' => $tarjeta['payment_method'],
            // Sin redirecciones: así confirmar en el servidor no exige una return_url (y esta
            // cuenta ya no acepta payment_method_types).
            'automatic_payment_methods' => ['enabled' => 'true', 'allow_redirects' => 'never'],
            'confirm' => 'true',
        ])->throw()->json();

        return [
            'id' => $response['id'],
            'client_secret' => $response['client_secret'],
            'status' => (string) ($response['status'] ?? ''),
            'raw' => $response,
        ];
    }

    /**
     * Recupera el estado de un PaymentIntent para confirmar el pago.
     */
    public function confirmPayment(string $paymentIntentId): array
    {
        return $this->client()
            ->get("/v1/payment_intents/{$paymentIntentId}")
            ->throw()
            ->json();
    }

    /**
     * Verifica la firma de un webhook de Stripe (header Stripe-Signature) usando STRIPE_WEBHOOK_SECRET.
     */
    public function verifyWebhook(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if (! $secret || ! $signatureHeader) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            $parts[$key][] = $value;
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];

        if (! $timestamp || empty($signatures)) {
            return false;
        }

        // Rechaza eventos con más de 5 minutos de antigüedad (replay protection).
        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, (string) $signature)) {
                return true;
            }
        }

        return false;
    }
}
