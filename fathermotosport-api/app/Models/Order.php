<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Services\MetaConversions;
use App\Services\Payments\StripeTaxService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Order extends Model
{
    /**
     * Marcador que llevan nombre y dirección de un pedido PayPal Express hasta que
     * el cliente vuelve de PayPal: recién ahí se conocen sus datos reales.
     * (addresses.full_name y .address_line no aceptan null.)
     */
    public const DATO_PENDIENTE = 'Pendiente — PayPal';

    /**
     * Métodos de pago que NO cobran en el acto y necesitan que una persona coordine el
     * cobro (transferencia, contra entrega, WhatsApp). Son los únicos que reciben el
     * correo de "recibimos tu pedido" al crearse.
     *
     * paypal, stripe y mercadopago no están: son pasarelas que cobran en el momento, así
     * que su primer correo es el de pago confirmado, desde markPaid(). Sí están la
     * transferencia SEPA y las cripto (ver ManualPaymentService): su correo de "recibimos
     * tu pedido" lleva los datos para pagar.
     *
     * Es una lista de los que SÍ avisan y no de los que no, justamente para que una
     * pasarela nueva quede fuera del correo prematuro sin que nadie tenga que acordarse
     * de agregarla acá. Antes la condición era `payment_method !== 'paypal'` y por eso
     * Stripe avisaba "recibimos tu pedido" incluso con la tarjeta rechazada.
     */
    public const METODOS_CON_COORDINACION_MANUAL = ['sepa', 'us_bank', 'usdt_trc20', 'usdt_bep20', 'btc', 'btc_bep20', 'binance_pay', 'mercadopago_mx', 'paypal_manual'];

    /** Nombre de cada método para el panel y los correos. */
    public const METODOS_DE_PAGO = [
        'paypal' => 'PayPal',
        'stripe' => 'Tarjeta (Stripe)',
        'mercadopago' => 'MercadoPago',
        'sepa' => 'Transferencia SEPA (EUR)',
        'us_bank' => 'Transferencia EE.UU. · ACH / Wire (USD)',
        'usdt_trc20' => 'USDT · TRC20',
        'usdt_bep20' => 'USDT · BEP20',
        'btc' => 'Bitcoin (BTC)',
        'btc_bep20' => 'BTCB · BNB Smart Chain (BEP20)',
        'binance_pay' => 'Binance Pay',
        'mercadopago_mx' => 'Mercado Pago México (link · MXN)',
        'paypal_manual' => 'PayPal (envío manual · USD)',
    ];

    /** Idiomas de la tienda. El primero es el de respaldo: el de los pedidos sin idioma. */
    public const LOCALES = ['es', 'pt', 'en'];

    use HasUuid;

    /** Campos de origen (UTM e ids de clic) que se guardan con el pedido. */
    public const CAMPOS_ORIGEN = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'landing', 'ttclid', 'fbclid', 'gclid',
        // Desde dic-2026 (lib/attribution.ts): canal, fuente, sitio de donde vino, tipo de clic y primer origen.
        'channel', 'source', 'referrer', 'click', 'first_channel', 'first_source', 'first_campaign',
    ];

    /**
     * Origen limpio: solo los campos conocidos, texto de hasta 200 caracteres. Null si no
     * vino nada.
     *
     * @return array<string, string>|null
     */
    public static function origenLimpio(mixed $datos): ?array
    {
        if (! is_array($datos)) {
            return null;
        }
        $limpio = [];
        foreach (self::CAMPOS_ORIGEN as $campo) {
            $valor = $datos[$campo] ?? null;
            if (is_string($valor) && trim($valor) !== '') {
                $limpio[$campo] = mb_substr(strip_tags(trim($valor)), 0, 200);
            }
        }

        return $limpio ?: null;
    }

    protected $fillable = [
        'attribution',
        'order_number',
        'access_token',
        'user_id',
        'upsell_of_order_id',
        'address_id',
        'guest_email',
        'notification_email',
        'email_verificado_por',
        'status',
        'subtotal',
        'discount',
        'shipping',
        'shipping_option_id',
        'shipping_method_name',
        'tax',
        'tax_calculation_id',
        'total',
        'payment_status',
        'shipping_status',
        'payment_method',
        'country',
        'locale',
        'terms_accepted_at',
        'terms_version',
        'notes',
        'attention_reason',
        // Cotización fijada al crear un pedido de pago manual (ManualPaymentService).
        'payment_currency',
        'payment_amount',
        'payment_rate',
        'payment_expires_at',
        // Visera extra de regalo del 3.er correo de recuperación (RegaloVisera).
        'gift_visor_color_id',
        'gift_visor_color',
        'gift_from_order_id',
    ];

    protected $casts = [
        'attribution' => 'array',
        'terms_accepted_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        // Ventana de la venta cruzada. No van en $fillable: solo las escribe UpsellService.
        'upsell_offered_at' => 'datetime',
        'cart_recovery_sent_at' => 'datetime',
        'review_requested_at' => 'datetime',
        'upsell_dismissed_at' => 'datetime',
        // Recuperación de pago. Tampoco van en $fillable: las escriben el webhook / la
        // captura (fallo) y el comando payments:recover-pending (aviso enviado).
        'payment_failed_at' => 'datetime',
        'recovery_email_sent_at' => 'datetime',
        'payment_amount' => 'decimal:8',
        'payment_rate' => 'decimal:8',
        'payment_expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = static::generateOrderNumber();
            }

            // Token del comprador (sobre todo el invitado, que no tiene cuenta).
            if (empty($order->access_token)) {
                $order->access_token = Str::random(48);
            }
        });

        // Compra a Meta desde el servidor, con cualquier método de pago (también los que se
        // confirman a mano en el panel). Después de responder, para no demorar a nadie.
        static::updated(function (Order $order) {
            if ($order->wasChanged('payment_status') && $order->payment_status === 'paid'
                && MetaConversions::enabled()) {
                $id = $order->id;
                dispatch(function () use ($id) {
                    $pedido = Order::find($id);
                    if ($pedido) {
                        app(MetaConversions::class)->sendPurchase($pedido);
                    }
                })->afterResponse();
            }

            // Venta con sales tax pagada: se registra en Stripe Tax para la declaración.
            if ($order->wasChanged('payment_status') && $order->payment_status === 'paid'
                && (float) $order->tax > 0 && filled($order->tax_calculation_id)) {
                $id = $order->id;
                dispatch(function () use ($id) {
                    $pedido = Order::find($id);
                    if ($pedido) {
                        app(StripeTaxService::class)->registrarVenta($pedido);
                    }
                })->afterResponse();
            }
        });
    }

    /**
     * ¿Quien pide puede ver/pagar este pedido? Vale por token de acceso (comprador
     * invitado o enlace del email) o por sesión: el dueño del pedido y el staff.
     */
    public function isAccessibleBy(?User $user, ?string $token): bool
    {
        if (filled($token) && filled($this->access_token) && hash_equals($this->access_token, $token)) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return $user->isAdmin() || $user->isEmpleado() || ($this->user_id !== null && $this->user_id === $user->id);
    }

    /**
     * Email al que se le escriben los avisos del pedido: el que el cliente escribió en
     * la tienda (notification_email) y, si no hay, el de siempre: el del invitado o el
     * de su cuenta.
     *
     * Solo para AVISAR. Vincular pedidos o crear una cuenta usa guest_email junto con
     * email_verificado_por, nunca este: el escrito no prueba de quién es la casilla.
     */
    public function emailDelCliente(): ?string
    {
        return $this->notification_email ?: ($this->guest_email ?: $this->user?->email);
    }

    /** Idioma del pedido, o el de respaldo si no se guardó (pedidos anteriores). */
    public function idioma(): string
    {
        return in_array($this->locale, self::LOCALES, true) ? $this->locale : self::LOCALES[0];
    }

    /** El idioma que manda el checkout, si es uno de la tienda; si no, null. */
    public static function idiomaValido(mixed $locale): ?string
    {
        return in_array($locale, self::LOCALES, true) ? $locale : null;
    }

    /**
     * Página donde el cliente retoma el pago de este pedido. Lleva el token de acceso,
     * así sirve también para quien compró sin cuenta. El idioma por defecto va sin
     * prefijo en la ruta, como en el resto del sitio (localePrefix "as-needed").
     */
    public function urlParaPagar(): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');
        $prefijo = $this->idioma() === self::LOCALES[0] ? '' : '/'.$this->idioma();

        return "{$base}{$prefijo}/checkout/pay/{$this->id}?t={$this->access_token}";
    }

    /** Token de acceso que llega por query (?token=) o por la cabecera X-Order-Token. */
    public static function tokenFromRequest(Request $request): ?string
    {
        return $request->header('X-Order-Token') ?? $request->query('token');
    }

    /**
     * Genera un correlativo tipo FMS-0001.
     */
    public static function generateOrderNumber(): string
    {
        $last = static::query()
            ->select('order_number')
            ->where('order_number', 'like', 'FMS-%')
            ->orderByDesc('order_number')
            ->lockForUpdate()
            ->value('order_number');

        $next = $last ? ((int) substr($last, 4)) + 1 : 1;

        return 'FMS-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    // Relaciones
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * ¿Es un pedido Express que todavía espera los datos del comprador?
     * Si lo es, PayPal debe pedir la dirección (shipping_preference GET_FROM_FILE)
     * y al volver hay que completar el pedido con lo que informó.
     */
    public function esperaDatosDePaypal(): bool
    {
        return $this->address?->address_line === self::DATO_PENDIENTE;
    }

    /**
     * ¿El cobro de este pedido lo coordina una persona, en vez de una pasarela?
     * Decide si al crearse se le avisa al cliente que recibimos su pedido.
     */
    public function requiereCoordinacionManual(): bool
    {
        return in_array($this->payment_method, self::METODOS_CON_COORDINACION_MANUAL, true);
    }

    /** Pedido del que salió esta venta cruzada, si es una. */
    public function upsellOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'upsell_of_order_id');
    }

    /** Ventas cruzadas generadas a partir de este pedido. */
    public function upsellOrders(): HasMany
    {
        return $this->hasMany(self::class, 'upsell_of_order_id');
    }

    /** ¿Este pedido es una venta cruzada de otro? Se envía junto con aquel. */
    public function esUpsell(): bool
    {
        return $this->upsell_of_order_id !== null;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(OrderCoupon::class);
    }

    // Scopes
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid');
    }
}
