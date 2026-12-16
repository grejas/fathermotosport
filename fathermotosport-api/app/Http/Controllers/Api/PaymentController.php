<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\OrderConfirmedMail;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Services\Payments\ManualPaymentService;
use App\Services\Payments\MercadoPagoService;
use App\Services\Payments\PaypalService;
use App\Services\Payments\StripeService;
use App\Support\Countries;
use App\Support\ShippingCountries;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function __construct(
        private PaypalService $paypal,
        private StripeService $stripe,
        private MercadoPagoService $mercadopago,
    ) {}

    // ───────────────────────── PayPal ─────────────────────────

    public function paypalCreate(Request $request): JsonResponse
    {
        $order = Order::findOrFail($request->validate(['order_id' => 'required|uuid'])['order_id']);

        // Solo el comprador (token del pedido o sesión con permiso) puede iniciar el pago.
        if (! $order->isAccessibleBy($request->user('sanctum'), Order::tokenFromRequest($request))) {
            abort(403, 'No puedes pagar este pedido.');
        }

        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Este pedido ya fue pagado.'], 409);
        }

        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            return response()->json(['message' => 'Este pedido ya no se puede pagar.'], 409);
        }

        // Reutiliza la orden de PayPal creada hace menos de 30 minutos: evita generar
        // una nueva (y un cobro doble) si el cliente recarga o vuelve atrás.
        $pendiente = Payment::where('order_id', $order->id)
            ->where('provider', 'paypal')
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(30))
            ->latest()
            ->first();

        if ($pendiente && filled($pendiente->gateway_response['approval_url'] ?? null)) {
            return response()->json([
                'paypal_order_id' => $pendiente->transaction_id,
                'approval_url' => $pendiente->gateway_response['approval_url'],
                'reused' => true,
            ]);
        }

        try {
            $paypalOrder = $this->paypal->createOrder($order);
        } catch (RequestException $e) {
            Log::error('PayPal rechazó la creación de la orden.', [
                'order' => $order->id,
                'status' => $e->response->status(),
                'body' => $e->response->json(),
            ]);

            return response()->json([
                'message' => 'No pudimos iniciar el pago con PayPal. Intentá de nuevo o contactanos por WhatsApp.',
            ], 502);
        }

        $payment = $this->recordPayment($order, 'paypal', $paypalOrder['id'], 'USD');
        $payment->update(['gateway_response' => ['approval_url' => $paypalOrder['approval_url']]]);

        return response()->json([
            'paypal_order_id' => $paypalOrder['id'],
            'approval_url' => $paypalOrder['approval_url'],
        ]);
    }

    /**
     * $paypalOrderId es el id de la orden de PayPal (el ?token= del retorno).
     * Devuelve solo el estado del pedido: nunca el pedido completo con datos personales.
     */
    public function paypalCapture(Request $request, string $paypalOrderId): JsonResponse
    {
        $payment = Payment::with('order')->where('transaction_id', $paypalOrderId)->first();

        if (! $payment) {
            // Sin esta línea, un 404 acá no dejaba ningún rastro en el log.
            Log::warning('Captura de PayPal para una orden que no existe en payments.', [
                'paypal_order' => $paypalOrderId,
            ]);

            abort(404, 'No encontramos el pago de PayPal.');
        }

        $order = $payment->order;

        if (! $order || ! $order->isAccessibleBy($request->user('sanctum'), Order::tokenFromRequest($request))) {
            Log::warning('Captura de PayPal rechazada por falta de autorización.', [
                'paypal_order' => $paypalOrderId,
                'pedido' => $order?->order_number,
                'con_token' => filled(Order::tokenFromRequest($request)),
                'con_sesion' => (bool) $request->user('sanctum'),
            ]);

            abort(403, 'No puedes confirmar el pago de este pedido.');
        }

        // Idempotente: si ya se capturó (por el retorno o por el webhook), no se repite.
        if ($order->payment_status === 'paid') {
            return $this->estadoDelPago('COMPLETED', $order->fresh('address'));
        }

        try {
            $result = $this->capturarOReleer($paypalOrderId);
        } catch (RequestException $e) {
            // Ej. el cliente volvió sin aprobar el pago (ORDER_NOT_APPROVED).
            Log::warning('PayPal rechazó la captura.', [
                'order' => $order->id,
                'paypal_order' => $paypalOrderId,
                'status' => $e->response->status(),
                'body' => $e->response->json(),
            ]);

            $motivo = data_get($e->response->json(), 'details.0.issue', 'CAPTURE_FAILED');

            // Volver sin aprobar no es un pago fallido: el cliente no llegó a pagar, y
            // eso lo cubre el aviso por abandono. Cualquier otro rechazo (fondos, tarjeta
            // de la cuenta PayPal declinada...) sí lo es.
            if ($motivo !== 'ORDER_NOT_APPROVED') {
                $this->registrarPagoFallido($order, 'paypal', $motivo);
            }

            return response()->json([
                'status' => $motivo,
                'message' => 'PayPal no pudo confirmar el pago. Tu pedido quedó pendiente.',
                // Para que la pantalla de error muestre "FMS-0001" y no el UUID.
                'order_number' => $order->order_number,
            ], 422);
        }

        $status = $result['status'] ?? null;

        if (! $this->aplicarCapturaPaypal($payment, $result)) {
            return response()->json([
                'status' => $status,
                'message' => 'El monto cobrado no coincide con el del pedido. Contactanos por WhatsApp.',
                'order_number' => $order->order_number,
            ], 409);
        }

        return $this->estadoDelPago($status, $order->fresh('address'));
    }

    /**
     * Captura la orden de PayPal. Si ya estaba capturada (el webhook de aprobación se
     * adelantó al retorno del cliente, o al revés), la relee en vez de fallar: la
     * respuesta de la consulta trae las mismas capturas, montos y datos del comprador.
     *
     * @return array<string, mixed>
     *
     * @throws RequestException si PayPal rechaza la captura por cualquier otro motivo
     */
    private function capturarOReleer(string $paypalOrderId): array
    {
        try {
            return $this->paypal->captureOrder($paypalOrderId);
        } catch (RequestException $e) {
            if (data_get($e->response->json(), 'details.0.issue') !== 'ORDER_ALREADY_CAPTURED') {
                throw $e;
            }

            return $this->paypal->getOrder($paypalOrderId);
        }
    }

    /**
     * Aplica una captura de PayPal, venga del retorno del cliente o del webhook de
     * aprobación: mismas validaciones en los dos caminos. Devuelve false solo si se
     * cobró un monto o una moneda que no son los del pedido.
     *
     * @param  array<string, mixed>  $result
     */
    private function aplicarCapturaPaypal(Payment $payment, array $result): bool
    {
        $order = $payment->order;
        $status = $result['status'] ?? null;

        if ($status !== 'COMPLETED') {
            // PayPal respondió 200 pero sin COMPLETED (ej. PENDING o DECLINED).
            Log::warning('Captura de PayPal sin estado COMPLETED.', [
                'pedido' => $order->order_number,
                'paypal_order' => $payment->transaction_id,
                'estado' => $status,
                'respuesta' => json_encode($result),
            ]);

            // PENDING no es un fallo: PayPal todavía lo está procesando.
            if (in_array($status, ['DECLINED', 'FAILED', 'VOIDED'], true)) {
                $this->registrarPagoFallido($order, 'paypal', (string) $status);
            }

            return true;
        }

        if (! $this->montoCoincide($result, $order)) {
            Log::error('Captura de PayPal con monto o moneda distintos a los del pedido.', [
                'order' => $order->id,
                'esperado' => $order->total,
                'paypal' => $result,
            ]);

            // El dinero entró pero no es lo acordado: no se marca pagado y lo resuelve
            // una persona. La marca además lo saca del cron de abandonos y del aviso de
            // recuperación, que si no le dirían al cliente que no recibimos su pago.
            $this->marcarParaAtencion($order, sprintf(
                'PayPal cobró un monto o moneda distintos de los del pedido (%s %s). Revisar antes de enviar.',
                number_format((float) $order->total, 2),
                config('services.paypal.currency', 'USD')
            ));

            return false;
        }

        // Express: los datos del comprador llegan recién ahora. Se completan dentro de
        // markPaid, con el pedido bloqueado y antes de marcarlo pagado: así la
        // confirmación tiene email, y si el retorno y el webhook llegan juntos los datos
        // se completan una sola vez.
        $this->markPaid($payment, $result, function (Order $bloqueado) use ($result) {
            if ($bloqueado->esperaDatosDePaypal()) {
                $this->completarPedidoConDatosDePaypal($bloqueado, $result);
            }
        });

        return true;
    }

    /**
     * Completa un pedido Express con lo que informó PayPal: nombre, email, teléfono
     * y dirección de envío. Si el país no coincide con el que el cliente eligió en el
     * carrito, el envío cobrado puede no corresponder: queda anotado para revisión.
     */
    private function completarPedidoConDatosDePaypal(Order $order, array $result): void
    {
        $payer = data_get($result, 'payer', []);
        $shipping = data_get($result, 'purchase_units.0.shipping', []);

        $nombre = trim(data_get($shipping, 'name.full_name')
            ?: trim(data_get($payer, 'name.given_name', '').' '.data_get($payer, 'name.surname', '')));
        $email = data_get($payer, 'email_address');
        $telefono = data_get($payer, 'phone.phone_number.national_number');

        $paisIso = strtoupper((string) data_get($shipping, 'address.country_code'));
        $paisNombre = ShippingCountries::name($paisIso) ?? Countries::name($paisIso) ?? $paisIso;

        if ($order->address) {
            $order->address->update(array_filter([
                'full_name' => $nombre ?: null,
                'phone' => $telefono ?: null,
                'country' => $paisNombre ?: null,
                'state' => data_get($shipping, 'address.admin_area_1'),
                'city' => data_get($shipping, 'address.admin_area_2'),
                'postal_code' => data_get($shipping, 'address.postal_code'),
                'address_line' => trim(data_get($shipping, 'address.address_line_1', '')
                    .' '.data_get($shipping, 'address.address_line_2', '')) ?: null,
            ]));
        }

        $cambios = [];

        // Sin cuenta en el sitio: el email de PayPal queda como el email verificado del
        // pedido. Se deja constancia de que lo informó PayPal (y no alguien
        // escribiéndolo en un formulario): es lo que habilita vincular otros pedidos y
        // crear la cuenta con ese email. El que escribió el cliente en la tienda sigue
        // en notification_email, intacto: los avisos van a ese.
        if ($email && ! $order->user_id && ! $order->guest_email) {
            $cambios['guest_email'] = $email;
            $cambios['email_verificado_por'] = 'paypal';
        }

        $escrito = $order->notification_email;

        if ($email && $escrito && strcasecmp(trim($email), trim($escrito)) !== 0) {
            $cambios['notes'] = trim((string) $order->notes."\n".sprintf(
                'Email de PayPal (%s) distinto del escrito en la tienda (%s). Los avisos van al escrito.',
                $email,
                $escrito
            ));
        }

        // El país del envío cobrado vs. el que PayPal informó.
        $paisCobrado = $order->country;
        if ($paisNombre && $paisCobrado && $paisNombre !== $paisCobrado) {
            Log::warning('PayPal Express: el país de la dirección no coincide con el cobrado.', [
                'pedido' => $order->order_number,
                'cobrado' => $paisCobrado,
                'paypal' => $paisNombre,
                'envio' => $order->shipping,
            ]);

            // Mismo mecanismo que "pagado sin stock": insignia y filtro en el panel.
            $motivo = "Envío cobrado para {$paisCobrado}, pero PayPal informó {$paisNombre}. Revisar diferencia.";
        }

        if ($cambios) {
            $order->update($cambios);
        }

        // Después del update, y por el helper, para que el motivo se sume a cualquier
        // otro que ya tenga el pedido en vez de reemplazarlo.
        if (isset($motivo)) {
            $this->marcarParaAtencion($order, $motivo);
        }
    }

    /**
     * Respuesta mínima del pago: sin dirección ni teléfono.
     * Incluye nombre y email solo para ofrecer crear la cuenta en la pantalla de
     * éxito; quien recibe esto ya demostró tener el token del pedido.
     */
    private function estadoDelPago(?string $status, ?Order $order): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'order' => $order ? [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'payment_status' => $order->payment_status,
                'status' => $order->status,
                'total' => $order->total,
                // Pedido de invitado pagado: se le puede ofrecer crear una cuenta.
                'is_guest' => $order->user_id === null,
                'customer_name' => $order->address?->full_name,
                'customer_email' => $order->guest_email,
            ] : null,
        ]);
    }

    /**
     * Descuenta el stock de un pedido ya pagado y registra los movimientos de
     * inventario. Se bloquean las filas para que dos pagos simultáneos no lean el
     * mismo stock.
     *
     * Si falta stock (dos compradores por la última unidad), el cobro ya ocurrió:
     * no se puede rechazar. Se descuenta lo que haya, nunca por debajo de 0, y el
     * pedido queda marcado para que el admin lo resuelva a mano.
     */
    private function descontarStock(Order $order): void
    {
        $faltantes = [];

        DB::transaction(function () use ($order, &$faltantes) {
            $items = $order->items()->with('variant.product')->get();

            $variantes = ProductVariant::whereIn('id', $items->pluck('product_variant_id')->filter())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $variant = $variantes->get($item->product_variant_id);

                if (! $variant) {
                    continue;
                }

                $pedido = (int) $item->quantity;
                $disponible = (int) $variant->stock;
                $aDescontar = min($pedido, max(0, $disponible));

                if ($aDescontar < $pedido) {
                    $faltantes[] = ($variant->sku ?: $variant->id)
                        .' (pedidas '.$pedido.', disponibles '.$disponible.')';
                }

                if ($aDescontar > 0) {
                    $variant->decrement('stock', $aDescontar);

                    InventoryMovement::create([
                        'product_id' => $variant->product_id,
                        'user_id' => null,
                        'type' => 'sale',
                        'quantity' => -$aDescontar,
                        'reason' => "Venta - pedido {$order->order_number}",
                    ]);
                }
            }
        });

        if ($faltantes === []) {
            return;
        }

        Log::error('Pedido pagado sin stock suficiente: requiere atención manual.', [
            'pedido' => $order->order_number,
            'order_id' => $order->id,
            'faltantes' => $faltantes,
        ]);

        $this->marcarParaAtencion(
            $order,
            'Pagado sin stock suficiente: '.implode(' · ', $faltantes)
        );
    }

    /**
     * Marca un pedido para revisión manual del admin (columna attention_reason, que
     * el panel muestra como insignia y permite filtrar) y deja el detalle en notas.
     */
    private function marcarParaAtencion(Order $order, string $motivo): void
    {
        // Un pedido puede juntar más de un motivo (revivido Y sin stock): se acumulan,
        // porque perder el primero dejaría al admin resolviendo solo la mitad.
        $previo = trim((string) $order->attention_reason);

        $order->update([
            'attention_reason' => $previo === '' ? $motivo : $previo.' · '.$motivo,
            'notes' => trim((string) $order->notes."\n⚠️ ".$motivo),
        ]);
    }

    /** Compara el importe capturado por PayPal con el total del pedido. */
    private function montoCoincide(array $result, Order $order): bool
    {
        $capturas = data_get($result, 'purchase_units.*.payments.captures.*.amount.value');
        $cobrado = array_sum(array_map('floatval', $capturas ?: []));

        // Todas las capturas en la moneda con la que se creó la orden: 304.90 BRL no
        // son 304.90 USD aunque el número coincida.
        $monedas = array_values(array_unique(array_filter(
            (array) data_get($result, 'purchase_units.*.payments.captures.*.amount.currency_code')
        )));
        $monedaOk = $monedas === [] || $monedas === [config('services.paypal.currency', 'USD')];

        return $monedaOk && abs($cobrado - (float) $order->total) < 0.01;
    }

    // ───────────────────────── Stripe ─────────────────────────

    /**
     * Estados en los que Stripe todavía acepta pagar un PaymentIntent existente. Si el
     * intent está en otro (cancelado, procesando, ya cobrado) hay que crear uno nuevo.
     */
    private const STRIPE_INTENT_REUSABLE = [
        'requires_payment_method',
        'requires_confirmation',
        'requires_action',
    ];

    public function stripeIntent(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'order_id' => 'required|uuid',
            'save_card' => 'sometimes|boolean',
            // card = solo el formulario de tarjeta; wallet = Apple Pay, Google Pay, Amazon Pay.
            // Cuotas con financieras aliadas de Stripe: afterpay, affirm y klarna (envíos a
            // EE. UU.) y scalapay (España, Francia, Italia, Países Bajos y Portugal, en EUR).
            'mode' => 'sometimes|nullable|in:card,wallet,'.implode(',', array_keys(StripeService::CUOTAS)),
        ]);
        $modo = $datos['mode'] ?? null;
        $order = Order::findOrFail($datos['order_id']);

        // Mismas guardas que paypalCreate: sin esto, conocer un UUID alcanzaba para
        // generar cobros sobre el pedido de otra persona.
        if (! $order->isAccessibleBy($request->user('sanctum'), Order::tokenFromRequest($request))) {
            abort(403, 'No puedes pagar este pedido.');
        }

        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Este pedido ya fue pagado.'], 409);
        }

        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            return response()->json(['message' => 'Este pedido ya no se puede pagar.'], 409);
        }

        // Cuotas y métodos locales: país de envío y total dentro de los límites del plan.
        // Los que no cobran en USD (Scalapay, Klarna Europa, Bizum en EUR; OXXO en MXN) se
        // cotizan hoy: el total en USD se convierte a la moneda del cobro.
        $plan = StripeService::CUOTAS[$modo] ?? null;
        $montoLocal = null;
        if ($plan) {
            $order->loadMissing('address');
            if (! StripeService::modoHabilitado($modo)) {
                return response()->json(['message' => $plan['nombre'].' no está disponible en este momento. Elige otro método de pago.'], 422);
            }
            if ($plan['moneda'] !== 'usd') {
                $fx = app(ManualPaymentService::class);
                $usdPorMoneda = $plan['moneda'] === 'mxn' ? $fx->usdPorPesoMexicano() : $fx->usdPorEuro();
                if (! $usdPorMoneda) {
                    return response()->json([
                        'message' => 'No pudimos obtener el tipo de cambio. Intenta de nuevo en unos minutos o elige otro método de pago.',
                    ], 503);
                }
                $montoLocal = round((float) $order->total / $usdPorMoneda, 2);
            }
            if (! StripeService::cuotasDisponible($modo, $order, $montoLocal)) {
                $donde = $plan['paises'] === null ? '' : ' solo para envíos a '.implode(', ', $plan['paises']).' y';

                return response()->json([
                    'message' => sprintf('%s está disponible%s compras de %s a %s %s. Elige otro método de pago.',
                        $plan['nombre'], $donde ?: ' para', number_format($plan['min'], 0, ',', '.'),
                        number_format($plan['max'], 0, ',', '.'), strtoupper($plan['moneda'])),
                ], 422);
            }
        }

        // Moneda del cobro cuando no es USD (la del plan de cuotas, o pesos para la
        // tarjeta con envío a México). Sin cotización en pesos, la tarjeta se cobra en USD.
        $monedaLocal = $montoLocal !== null ? $plan['moneda'] : null;
        if (! $plan && StripeService::cobraEnPesos($order->loadMissing('address'), $modo)) {
            $usdPorPeso = app(ManualPaymentService::class)->usdPorPesoMexicano();
            if ($usdPorPeso) {
                $montoLocal = round((float) $order->total / $usdPorPeso, 2);
                $monedaLocal = StripeService::MONEDA_MEXICO;
            } else {
                Log::warning('Stripe: sin tipo de cambio MXN, la tarjeta de México se cobra en USD.', ['order' => $order->id]);
            }
        }

        // Reutiliza el intent creado hace menos de 30 minutos si Stripe lo sigue
        // aceptando: evita cobrar dos veces al cliente que recarga o vuelve atrás.
        // En otra moneda no se reutiliza: el tipo de cambio pudo moverse desde el intento anterior.
        // La tarjeta de México en pesos también se reutiliza (con el monto en pesos ya
        // cotizado): crear otro intent en cada reintento podía terminar en dos cobros.
        // Las cuotas en EUR/MXN no: se cotizan de nuevo.
        $pesosTarjeta = ! $plan && $monedaLocal === StripeService::MONEDA_MEXICO;
        if (($montoLocal === null || $pesosTarjeta)
            && ($reusado = $this->intentReutilizable($order, $modo, $pesosTarjeta ? StripeService::MONEDA_MEXICO : null, (bool) ($datos['save_card'] ?? false)))) {
            return response()->json($reusado + ['reused' => true]);
        }

        try {
            // save_card: la web avisa que la tarjeta se guarda para la oferta en un toque.
            $intent = $this->stripe->createPaymentIntent($order, (bool) ($datos['save_card'] ?? false), $modo, $montoLocal);
        } catch (\RuntimeException $e) {
            // El método de cuotas no está activado en la cuenta de Stripe.
            Log::error('Stripe: '.$e->getMessage(), ['order' => $order->id]);

            return response()->json([
                'message' => ($plan['nombre'] ?? 'Este método').' no está disponible en este momento. Elige otro método de pago.',
            ], 503);
        } catch (RequestException $e) {
            Log::error('Stripe rechazó la creación del PaymentIntent.', [
                'order' => $order->id,
                'status' => $e->response->status(),
                'body' => $e->response->json(),
            ]);

            return response()->json([
                'message' => 'No pudimos iniciar el pago con tarjeta. Intentá de nuevo o contactanos por WhatsApp.',
            ], 502);
        }

        // En otra moneda se guarda lo que se cobra (EUR/MXN): el webhook lo compara contra eso.
        $montoLocal !== null
            ? $this->recordPayment($order, 'stripe', $intent['id'], strtoupper((string) $monedaLocal), $montoLocal)
            : $this->recordPayment($order, 'stripe', $intent['id'], strtoupper((string) config('services.stripe.currency', 'usd')));

        return response()->json([
            'client_secret' => $intent['client_secret'],
            'payment_intent_id' => $intent['id'],
            // Monto y moneda del cobro: en EUR/MXN la web muestra el total en esa moneda.
            'amount' => round(((int) ($intent['raw']['amount'] ?? 0)) / 100, 2),
            'currency' => strtoupper((string) ($intent['raw']['currency'] ?? 'usd')),
            // Para que el formulario precargado coincida con el cobro (guarda o no la tarjeta).
            'setup_future_usage' => $intent['raw']['setup_future_usage'] ?? null,
        ]);
    }

    /**
     * Devuelve el client_secret de un intent pendiente que todavía se pueda pagar, o
     * null si hay que crear uno nuevo.
     *
     * El client_secret se relee de Stripe en vez de guardarse en nuestra base: es una
     * credencial que permite confirmar ese cobro, y no hace falta tenerla en reposo.
     *
     * @return array{client_secret: string, payment_intent_id: string}|null
     */
    private function intentReutilizable(Order $order, ?string $modo = null, ?string $moneda = null, bool $guardarTarjeta = false): ?array
    {
        $pendiente = Payment::where('order_id', $order->id)
            ->where('provider', 'stripe')
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(30))
            ->latest()
            ->first();

        if (! $pendiente) {
            return null;
        }

        try {
            $intent = $this->stripe->confirmPayment($pendiente->transaction_id);
        } catch (RequestException $e) {
            // El intent ya no existe o Stripe no responde: se crea uno nuevo.
            Log::warning('No se pudo releer un PaymentIntent pendiente de Stripe.', [
                'order' => $order->id,
                'intent' => $pendiente->transaction_id,
                'status' => $e->response->status(),
            ]);

            return null;
        }

        $pagable = in_array($intent['status'] ?? '', self::STRIPE_INTENT_REUSABLE, true);
        // El monto del intent tiene que seguir coincidiendo con el del pedido: si el
        // total cambió, reutilizarlo cobraría el importe viejo.
        // En pesos (tarjeta de México) el monto del intent es el cotizado en ese momento: se
        // compara contra lo guardado en el pago y contra el total en USD que lleva el intent.
        $montoCoincide = $moneda === null
            ? (int) ($intent['amount'] ?? 0) === $this->stripe->montoEnCentavos($order)
            : strtoupper((string) $pendiente->currency) === strtoupper($moneda)
                && (int) ($intent['amount'] ?? 0) === (int) round((float) $pendiente->amount * 100)
                && (string) ($intent['metadata']['total_usd'] ?? '') === number_format((float) $order->total, 2, '.', '');

        // Tiene que ser del mismo tipo: un intent de solo tarjeta no sirve para la
        // billetera ni para las cuotas, ni al revés (ni uno de Affirm para Klarna).
        $config = $intent['payment_method_configuration_details']['id'] ?? null;
        $soloTarjeta = filled($config) && $config === $this->stripe->configuracionSoloTarjeta();
        if (isset(StripeService::CUOTAS[$modo])) {
            $mismoModo = filled($config) && $config === $this->stripe->configuracionDeCuotas($modo);
        } else {
            $mismoModo = $modo === null || (($modo === 'card') === $soloTarjeta);
            foreach (array_keys(StripeService::CUOTAS) as $cuotas) {
                $mismoModo = $mismoModo && ! (filled($config) && $config === $this->stripe->configuracionDeCuotas($cuotas));
            }
        }
        // La moneda del intent tiene que ser la pedida (USD, o MXN para la tarjeta de México).
        $mismoModo = $mismoModo && strtolower((string) ($intent['currency'] ?? 'usd')) === strtolower($moneda ?? 'usd');

        // Un intent viejo que guardaba la tarjeta haría que Stripe vuelva a mostrar el aviso de
        // "pagos futuros" (se quitó el 2-dic): ese no se reutiliza, se crea uno sin guardar nada.
        $guardaTarjeta = filled($intent['setup_future_usage'] ?? null)
            || filled($intent['payment_method_options']['card']['setup_future_usage'] ?? null);

        if (! $pagable || ! $montoCoincide || ! $mismoModo || ($guardaTarjeta && ! $guardarTarjeta) || blank($intent['client_secret'] ?? null)) {
            return null;
        }

        return [
            'client_secret' => $intent['client_secret'],
            'payment_intent_id' => $intent['id'],
            'setup_future_usage' => $intent['setup_future_usage'] ?? null,
            // Monto y moneda del cobro, para que la web muestre el total en pesos también al reutilizarlo.
            'amount' => round(((int) ($intent['amount'] ?? 0)) / 100, 2),
            'currency' => strtoupper((string) ($intent['currency'] ?? 'usd')),
        ];
    }

    public function stripeConfirm(Request $request): JsonResponse
    {
        $data = $request->validate(['payment_intent_id' => 'required|string']);

        $payment = Payment::with('order.address')
            ->where('provider', 'stripe')
            ->where('transaction_id', $data['payment_intent_id'])
            ->first();

        $order = $payment?->order;

        if (! $payment || ! $order) {
            return response()->json(['message' => 'No encontramos ese pago.'], 404);
        }

        // El id del intent no autoriza por sí solo: hace falta el token del pedido o
        // una sesión con permiso, igual que para iniciar el cobro.
        if (! $order->isAccessibleBy($request->user('sanctum'), Order::tokenFromRequest($request))) {
            abort(403, 'No puedes consultar este pago.');
        }

        try {
            $intent = $this->stripe->confirmPayment($data['payment_intent_id']);
        } catch (RequestException $e) {
            Log::error('Stripe rechazó la consulta del PaymentIntent.', [
                'order' => $order->id,
                'intent' => $data['payment_intent_id'],
                'status' => $e->response->status(),
                'body' => $e->response->json(),
            ]);

            return response()->json([
                'message' => 'No pudimos confirmar el pago con tarjeta.',
            ], 502);
        }

        // El estado lo dice Stripe, no el cliente: acá se relee la fuente de verdad.
        if (($intent['status'] ?? null) === 'succeeded') {
            $this->markPaid($payment, $intent);
        }

        // Respuesta acotada (el mismo helper que usa PayPal): antes devolvía el modelo
        // Order completo, y con él el access_token del pedido, las notas y la dirección.
        return $this->estadoDelPago($intent['status'] ?? null, $order->fresh(['address']));
    }

    /**
     * Venta cruzada en un toque: cobra el pedido de upsell con la tarjeta con la que se
     * pagó el pedido original, sin volver a pedirla. Solo para upsells; el pedido
     * original tiene que estar pagado con una tarjeta guardada en Stripe.
     *
     * Si el banco pide 3-D Secure, devuelve el client_secret para que el navegador
     * complete la verificación y después confirme por /payments/stripe/confirm.
     */
    public function stripeSavedCard(Request $request): JsonResponse
    {
        $order = Order::findOrFail($request->validate(['order_id' => 'required|uuid'])['order_id']);

        if (! $order->isAccessibleBy($request->user('sanctum'), Order::tokenFromRequest($request))) {
            abort(403, 'No puedes pagar este pedido.');
        }

        if (! $order->esUpsell()) {
            return response()->json(['message' => 'Solo se puede pagar así un producto agregado a un pedido.'], 422);
        }

        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Este pedido ya fue pagado.'], 409);
        }

        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            return response()->json(['message' => 'Este pedido ya no se puede pagar.'], 409);
        }

        $original = $order->upsellOf;
        $tarjeta = $original && $original->payment_status === 'paid'
            ? $this->stripe->tarjetaDelPedido($original)
            : null;

        if (! $tarjeta) {
            return response()->json(['message' => 'No hay una tarjeta guardada para este pedido.', 'sin_tarjeta' => true], 409);
        }

        // Envío a México: en pesos, al tipo de cambio del día (sin cotización, en USD).
        $montoPesos = null;
        if (StripeService::cobraEnPesos($order->loadMissing('address'), 'card')
            && ($usdPorPeso = app(ManualPaymentService::class)->usdPorPesoMexicano())) {
            $montoPesos = round((float) $order->total / $usdPorPeso, 2);
        }

        try {
            $intent = $this->stripe->cobrarConTarjetaGuardada($order, $tarjeta, $montoPesos);
        } catch (RequestException $e) {
            // 402: el banco rechazó la tarjeta. El cliente puede pagar con otro medio.
            $rechazada = $e->response->status() === 402;

            Log::warning('Stripe no cobró la venta cruzada con la tarjeta guardada.', [
                'order' => $order->id,
                'status' => $e->response->status(),
                'code' => $e->response->json('error.code'),
            ]);

            if ($rechazada) {
                $this->registrarPagoFallido($order, 'stripe', (string) $e->response->json('error.decline_code', $e->response->json('error.code', 'card_declined')));
            }

            return response()->json([
                'message' => $rechazada
                    ? 'Tu banco rechazó el cobro. Prueba con otra tarjeta o con PayPal.'
                    : 'No pudimos cobrar con tu tarjeta. Prueba con otro medio de pago.',
                'sin_tarjeta' => true,
            ], $rechazada ? 402 : 502);
        }

        $payment = $montoPesos !== null
            ? $this->recordPayment($order, 'stripe', $intent['id'], strtoupper(StripeService::MONEDA_MEXICO), $montoPesos)
            : $this->recordPayment($order, 'stripe', $intent['id'], strtoupper((string) config('services.stripe.currency', 'usd')));

        if ($intent['status'] === 'succeeded') {
            $this->markPaid($payment, $intent['raw']);
        }

        $respuesta = $this->estadoDelPago($intent['status'], $order->fresh(['address']))->getData(true);

        return response()->json($respuesta + [
            'payment_intent_id' => $intent['id'],
            // Solo hace falta para completar la verificación del banco.
            'client_secret' => $intent['status'] === 'requires_action' ? $intent['client_secret'] : null,
        ]);
    }

    /**
     * Configuración pública para la web: el id de "solo tarjeta", para precargar el
     * formulario de tarjeta antes de crear el cobro. Null si no hay (se carga después).
     */
    /**
     * Tipo de cambio público para mostrar precios en pesos a visitantes de México: el
     * mismo con el que se cobra la tarjeta y OXXO. Sin cotización, null (la web solo
     * muestra USD).
     */
    public function tipoDeCambio(): JsonResponse
    {
        $usdPorPeso = app(ManualPaymentService::class)->usdPorPesoMexicano();

        return response()->json([
            'mxn_por_usd' => $usdPorPeso ? round(1 / $usdPorPeso, 4) : null,
        ])->header('Cache-Control', 'public, max-age=300');
    }

    public function stripeConfig(): JsonResponse
    {
        return response()->json([
            'card_configuration' => $this->stripe->configuracionSoloTarjeta(),
            // Modos que la web puede ofrecer ahora (Bizum y cripto solo con aprobación de Stripe).
            'modos' => StripeService::modosHabilitados(),
        ]);
    }

    // ─────────────────────── MercadoPago ───────────────────────

    /**
     * Inicia el pago con Mercado Pago México. El total se cobra en MXN con la cotización
     * del día en que el cliente paga: cada intento nuevo vuelve a cotizar, y el monto
     * queda fijado en el pedido para que el webhook lo compare con lo cobrado.
     */
    public function mercadopagoCreate(Request $request): JsonResponse
    {
        if (! MercadoPagoService::configurado()) {
            return response()->json([
                'message' => 'Mercado Pago no está disponible en este momento. Elige otro método o escríbenos por WhatsApp.',
            ], 503);
        }

        $order = Order::findOrFail($request->validate(['order_id' => 'required|uuid'])['order_id']);

        if (! $order->isAccessibleBy($request->user('sanctum'), Order::tokenFromRequest($request))) {
            abort(403, 'No puedes pagar este pedido.');
        }

        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Este pedido ya fue pagado.'], 409);
        }

        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            return response()->json(['message' => 'Este pedido ya no se puede pagar.'], 409);
        }

        // Reutiliza la preferencia de hoy si sigue pendiente: recargar la página no debe
        // cambiar el monto ni crear otra. Al día siguiente se cotiza de nuevo.
        $pendiente = Payment::where('order_id', $order->id)
            ->where('provider', 'mercadopago')
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->startOfDay())
            ->latest()
            ->first();

        if ($pendiente && filled($pendiente->gateway_response['init_point'] ?? null)
            && $order->payment_currency === MercadoPagoService::MONEDA) {
            return response()->json([
                'preference_id' => $pendiente->transaction_id,
                'init_point' => $pendiente->gateway_response['init_point'],
                'amount' => ManualPaymentService::formatoMonto($order->payment_amount, MercadoPagoService::MONEDA),
                'currency' => MercadoPagoService::MONEDA,
                'reused' => true,
            ]);
        }

        $tasa = app(ManualPaymentService::class)->usdPorPesoMexicano();
        if ($tasa === null) {
            return response()->json([
                'message' => 'No pudimos obtener el tipo de cambio en este momento. Intenta de nuevo en unos minutos o elige otro método de pago.',
            ], 503);
        }

        $cotizacion = ['moneda' => MercadoPagoService::MONEDA, 'tasa' => $tasa];
        $order->forceFill([
            'payment_method' => 'mercadopago',
            'payment_currency' => MercadoPagoService::MONEDA,
            'payment_amount' => ManualPaymentService::montoAPagar((float) $order->total, $cotizacion),
            'payment_rate' => $tasa,
            // Si venía de transferencia / cripto, su vencimiento ya no aplica.
            'payment_expires_at' => null,
        ])->save();

        try {
            $preference = $this->mercadopago->createPreference($order);
        } catch (RequestException $e) {
            Log::error('Mercado Pago rechazó la creación de la preferencia.', [
                'order' => $order->id,
                'status' => $e->response->status(),
                'body' => $e->response->json(),
            ]);

            return response()->json([
                'message' => 'No pudimos iniciar el pago con Mercado Pago. Intenta de nuevo o escríbenos por WhatsApp.',
            ], 502);
        }

        $payment = $this->recordPayment($order, 'mercadopago', $preference['id'], MercadoPagoService::MONEDA, (float) $order->payment_amount);
        $payment->update(['gateway_response' => ['init_point' => $preference['init_point']]]);

        return response()->json([
            'preference_id' => $preference['id'],
            'init_point' => $preference['init_point'],
            'amount' => ManualPaymentService::formatoMonto($order->payment_amount, MercadoPagoService::MONEDA),
            'currency' => MercadoPagoService::MONEDA,
        ]);
    }

    // ───────────────────────── Webhooks ─────────────────────────

    public function paypalWebhook(Request $request): JsonResponse
    {
        if (! $this->paypal->verifyWebhook($this->flatHeaders($request), $request->all())) {
            Log::warning('Webhook PayPal con firma inválida.');

            return response()->json(['message' => 'Firma inválida.'], 400);
        }

        $event = $request->input('event_type');

        // Captura rechazada: solo se anota el fallo, para adelantar el aviso de
        // recuperación. No se cancela ni se toca el estado de pago.
        if ($event === 'PAYMENT.CAPTURE.DENIED') {
            $reference = $request->input('resource.supplementary_data.related_ids.order_id')
                ?? $request->input('resource.id');
            $order = Payment::with('order')->where('provider', 'paypal')->where('transaction_id', $reference)->first()?->order;

            if ($order) {
                $this->registrarPagoFallido($order, 'paypal', 'PAYMENT.CAPTURE.DENIED');
            }

            return response()->json(['received' => true, 'handled' => (bool) $order]);
        }

        // El comprador aprobó en PayPal. El dinero todavía no se movió, así que esto NO
        // marca pagado: captura la orden desde el servidor, con las mismas validaciones
        // que el retorno, y solo una captura COMPLETED marca el pedido.
        if ($event === 'CHECKOUT.ORDER.APPROVED') {
            return $this->capturarAprobadaDesdeWebhook((string) $request->input('resource.id'));
        }

        // Solo la captura confirma el cobro.
        if ($event !== 'PAYMENT.CAPTURE.COMPLETED') {
            return response()->json(['received' => true, 'handled' => false]);
        }

        // En este evento resource.id es el id de la captura; el de la orden de PayPal
        // (el que guardamos como transaction_id) viene en supplementary_data.
        $reference = $request->input('resource.supplementary_data.related_ids.order_id')
            ?? $request->input('resource.id');

        $payment = Payment::where('transaction_id', $reference)->first();

        if (! $payment) {
            Log::warning('Webhook de captura de PayPal sin pago asociado.', ['referencia' => $reference]);

            return response()->json(['received' => true, 'handled' => false]);
        }

        $this->markPaid($payment, $request->all());

        return response()->json(['received' => true, 'handled' => true]);
    }

    /**
     * Captura una orden que el cliente aprobó en PayPal. Normalmente la captura el
     * retorno al sitio (paypalCapture); pero si el cliente cerró la pestaña después de
     * aprobar, nadie la capturaba y el pedido quedaba sin cobrar ni completar.
     *
     * Seguro frente al retorno simultáneo: PayPal captura una orden una sola vez (el
     * segundo intento recibe ORDER_ALREADY_CAPTURED y la relee) y markPaid procesa el
     * pedido una sola vez, bloqueado. Un 2xx sin capturar no hace que PayPal reintente:
     * el retorno del cliente, si llega, lo vuelve a intentar.
     */
    private function capturarAprobadaDesdeWebhook(string $paypalOrderId): JsonResponse
    {
        $payment = Payment::with('order')
            ->where('provider', 'paypal')
            ->where('transaction_id', $paypalOrderId)
            ->first();

        if (! $payment?->order) {
            Log::warning('Webhook de aprobación de PayPal sin pago asociado.', ['paypal_order' => $paypalOrderId]);

            return response()->json(['received' => true, 'handled' => false]);
        }

        if ($payment->order->payment_status === 'paid') {
            return response()->json(['received' => true, 'handled' => true]);
        }

        try {
            $result = $this->capturarOReleer($paypalOrderId);
        } catch (RequestException $e) {
            $motivo = data_get($e->response->json(), 'details.0.issue', 'CAPTURE_FAILED');

            Log::warning('Webhook de aprobación de PayPal: la captura falló.', [
                'pedido' => $payment->order->order_number,
                'paypal_order' => $paypalOrderId,
                'motivo' => $motivo,
            ]);

            if ($motivo !== 'ORDER_NOT_APPROVED') {
                $this->registrarPagoFallido($payment->order, 'paypal', $motivo);
            }

            return response()->json(['received' => true, 'handled' => false]);
        }

        $aplicado = $this->aplicarCapturaPaypal($payment, $result);

        return response()->json(['received' => true, 'handled' => $aplicado && ($result['status'] ?? null) === 'COMPLETED']);
    }

    public function stripeWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        if (! $this->stripe->verifyWebhook($payload, $signature)) {
            Log::warning('Webhook Stripe con firma inválida.');

            return response()->json(['message' => 'Firma inválida.'], 400);
        }

        $event = $request->input('type');

        // Cobro rechazado (fondos insuficientes, tarjeta declinada...): solo se anota el
        // fallo, para adelantar el aviso de recuperación. El cliente puede reintentar con
        // el mismo intent, así que ni se cancela el pedido ni se toca su estado de pago.
        if ($event === 'payment_intent.payment_failed') {
            $intentId = $request->input('data.object.id');
            $order = Payment::with('order')->where('provider', 'stripe')->where('transaction_id', $intentId)->first()?->order;

            if ($order) {
                $this->registrarPagoFallido(
                    $order,
                    'stripe',
                    (string) $request->input('data.object.last_payment_error.code', 'payment_failed')
                );
            } else {
                Log::warning('Webhook Stripe de pago fallido sobre un pago que no existe.', ['intent' => $intentId]);
            }

            return response()->json(['received' => true]);
        }

        // payment_intent.succeeded es el otro evento con efecto. El resto sale por el
        // 'received' de abajo: contestar 2xx evita que Stripe reintente algo que de
        // todos modos no vamos a procesar.
        if ($event !== 'payment_intent.succeeded') {
            return response()->json(['received' => true]);
        }

        $intent = $request->input('data.object', []);
        $intentId = $intent['id'] ?? null;

        // Se filtra por provider igual que stripeConfirm: los ids de las pasarelas no
        // colisionan hoy, pero que los dos caminos busquen distinto es pedir problemas.
        $payment = Payment::with('order')
            ->where('provider', 'stripe')
            ->where('transaction_id', $intentId)
            ->first();

        $order = $payment?->order;

        if (! $payment || ! $order) {
            Log::warning('Webhook Stripe sobre un pago que no existe.', ['intent' => $intentId]);

            return response()->json(['received' => true]);
        }

        // El monto lo fija el backend al crear el intent, así que el cliente no puede
        // alterarlo. Pero si el total del pedido se editó después, cobramos el importe
        // viejo: eso no se marca pagado en silencio.
        $cobrado = (int) ($intent['amount_received'] ?? $intent['amount'] ?? 0);
        // Cobro en otra moneda (EUR: Scalapay, Klarna, Bizum; MXN: OXXO): se compara contra
        // el monto fijado al crearlo en esa moneda.
        $monedaPago = strtoupper((string) $payment->currency);
        $enLocal = $monedaPago !== '' && $monedaPago !== strtoupper((string) config('services.stripe.currency', 'usd'));
        $esperado = $enLocal
            ? (int) round((float) $payment->amount * 100)
            : $this->stripe->montoEnCentavos($order);
        if ($enLocal && strtoupper((string) ($intent['currency'] ?? '')) !== $monedaPago) {
            $esperado = -1;
        }

        if ($cobrado !== $esperado) {
            Log::error('Webhook Stripe con monto distinto al del pedido: requiere atención manual.', [
                'pedido' => $order->order_number,
                'cobrado_centavos' => $cobrado,
                'esperado_centavos' => $esperado,
                'intent' => $intentId,
            ]);

            $this->marcarParaAtencion($order, sprintf(
                'Stripe cobró %s %s pero se esperaba %s. Revisar antes de enviar.',
                number_format($cobrado / 100, 2),
                strtoupper((string) ($intent['currency'] ?? 'usd')),
                $enLocal ? number_format((float) $payment->amount, 2).' '.$monedaPago : number_format($esperado / 100, 2).' USD'
            ));

            // No se marca pagado: el importe no es el acordado y lo decide una persona.
            // El pedido queda fuera del alcance del cron de abandonos por su marca de
            // atención, así que no se va a cancelar solo mientras se revisa.
            return response()->json(['received' => true]);
        }

        $this->markPaid($payment, $intent);

        return response()->json(['received' => true]);
    }

    public function mercadopagoWebhook(Request $request): JsonResponse
    {
        // PHP convierte el "data.id" de la query en "data_id".
        $query = $request->query();
        if (! $this->mercadopago->verifyWebhook($this->flatHeaders($request), $query)) {
            Log::warning('Webhook MercadoPago con firma inválida.');

            return response()->json(['message' => 'Firma inválida.'], 400);
        }

        $tipo = $request->input('type') ?? $query['type'] ?? null;
        $paymentId = $request->input('data.id') ?? $query['data_id'] ?? null;

        if ($paymentId && ($tipo === null || $tipo === 'payment')) {
            $detail = $this->mercadopago->getPayment((string) $paymentId);
            $orderId = $detail['external_reference'] ?? null;
            $order = $orderId ? Order::find($orderId) : null;

            if (($detail['status'] ?? null) === 'approved' && $order) {
                $payment = Payment::where('order_id', $order->id)
                    ->where('provider', 'mercadopago')
                    ->latest()
                    ->first();

                if ($payment && MercadoPagoService::montoCubre($detail, $order)) {
                    $this->markPaid($payment, [
                        'mercadopago_payment_id' => $detail['id'] ?? $paymentId,
                        'status' => $detail['status'],
                        'payment_type' => $detail['payment_type_id'] ?? null,
                        'amount' => $detail['transaction_amount'] ?? null,
                        'currency' => $detail['currency_id'] ?? null,
                        'rate_usd' => (string) $order->payment_rate,
                    ]);
                } elseif ($payment) {
                    Log::error('Mercado Pago: el monto cobrado no cubre el pedido.', [
                        'pedido' => $order->order_number,
                        'esperado' => $order->payment_amount.' '.$order->payment_currency,
                        'cobrado' => ($detail['transaction_amount'] ?? '?').' '.($detail['currency_id'] ?? '?'),
                    ]);
                    $this->marcarParaAtencion($order, sprintf(
                        'Mercado Pago cobró %s %s y el pedido espera %s %s. Revisar antes de enviar.',
                        $detail['transaction_amount'] ?? '?', $detail['currency_id'] ?? '?',
                        $order->payment_amount, $order->payment_currency,
                    ));
                }
            }
        }

        return response()->json(['received' => true]);
    }

    // ───────────────────────── Pagos manuales ─────────────────────────

    /**
     * Confirma un pago de transferencia o cripto que el equipo ya vio entrar (panel →
     * pedido → "Confirmar pago recibido"). Pasa por markPaid, igual que una pasarela:
     * descuenta el stock, marca el pedido y manda la confirmación al cliente, una sola vez.
     *
     * @param  string  $referencia  Hash de la transacción o referencia del extracto bancario.
     */
    public function confirmarPagoManual(Order $order, string $referencia, ?string $nota = null, mixed $confirmadoPor = null): void
    {
        if (! ManualPaymentService::esManual($order->payment_method)) {
            throw new \InvalidArgumentException('El pedido no es de pago manual.');
        }

        // Un mismo hash no puede pagar dos pedidos: transaction_id es único.
        $referencia = trim($referencia);
        $transactionId = $order->payment_method.':'.$referencia;

        $existente = Payment::where('transaction_id', $transactionId)->first();
        if ($existente && $existente->order_id !== $order->id) {
            throw new \InvalidArgumentException('Esa referencia ya se usó para confirmar otro pedido.');
        }

        // El registro del pago va en USD, como el total del pedido; lo cobrado en
        // EUR / USDT / BTC queda en gateway_response.
        $payment = $this->recordPayment($order, $order->payment_method, $transactionId, 'USD');

        $this->markPaid($payment, [
            'manual' => true,
            'method' => $order->payment_method,
            'reference' => $referencia,
            'expected_amount' => $order->payment_amount !== null
                ? ManualPaymentService::formatoMonto($order->payment_amount, $order->payment_currency)
                : null,
            'currency' => $order->payment_currency,
            'note' => $nota,
            'confirmed_by' => $confirmadoPor,
            'confirmed_at' => now()->toIso8601String(),
        ]);
    }

    // ───────────────────────── Helpers ─────────────────────────

    private function recordPayment(Order $order, string $provider, string $transactionId, string $currency, ?float $amount = null): Payment
    {
        return Payment::updateOrCreate(
            ['transaction_id' => $transactionId],
            [
                'order_id' => $order->id,
                'provider' => $provider,
                'currency' => $currency,
                // Por defecto el total en USD; Mercado Pago guarda lo que cobra en MXN.
                'amount' => $amount ?? $order->total,
                'status' => 'pending',
            ]
        );
    }

    /**
     * Anota que la pasarela rechazó un cobro. Solo sirve para que el aviso de
     * recuperación salga a los pocos minutos del rechazo (ver RecuperarPagosPendientes):
     * no marca nada como pagado ni cancela. Si el pedido ya no está pendiente, no se
     * anota: un rechazo viejo que llega tarde no debe pisar un pago que sí entró.
     */
    private function registrarPagoFallido(Order $order, string $pasarela, string $motivo): void
    {
        if ($order->payment_status !== 'pending') {
            return;
        }

        // Cada rechazo reinicia la espera: si reintenta y vuelve a fallar, se le da el
        // mismo margen desde el último intento.
        $order->forceFill(['payment_failed_at' => now()])->save();

        Log::info('Pago rechazado por la pasarela.', [
            'pedido' => $order->order_number,
            'pasarela' => $pasarela,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Marca el pago aprobado y el pedido pagado, descuenta el stock y avisa al cliente.
     *
     * Todo con el pedido bloqueado: el retorno del cliente y un webhook pueden llegar a
     * la vez, y sin el bloqueo los dos verían "pendiente" y descontarían el stock (y
     * mandarían la confirmación) dos veces. El segundo encuentra el pedido pagado y no
     * hace nada más.
     *
     * @param  (callable(Order): void)|null  $antesDeMarcar  Corre con el pedido bloqueado
     *                                                       y solo si todavía no estaba pagado.
     */
    private function markPaid(Payment $payment, array $gatewayResponse, ?callable $antesDeMarcar = null): void
    {
        $order = DB::transaction(function () use ($payment, $gatewayResponse, $antesDeMarcar) {
            $payment->update([
                'status' => 'approved',
                'gateway_response' => $gatewayResponse,
                'paid_at' => now(),
            ]);

            $order = Order::with('address')->whereKey($payment->order_id)->lockForUpdate()->first();

            // Ya pagado (lo procesó el otro camino): ni stock ni email de nuevo.
            if (! $order || $order->payment_status === 'paid') {
                return null;
            }

            if ($antesDeMarcar) {
                $antesDeMarcar($order);
                $order->refresh();
            }

            // El link de aprobación de PayPal vive más que la ventana del cron de
            // abandonos, así que un pedido ya cancelado puede pagarse después. El pago
            // manda (el dinero entró), pero el admin tiene que saber que revivió algo
            // que había dado por muerto.
            $revivido = $order->status === 'cancelled';

            $order->update([
                'payment_status' => 'paid',
                'status' => 'processing',
            ]);

            if ($revivido) {
                $this->marcarParaAtencion($order, 'Pedido cancelado por falta de pago y luego pagado. Confirmar que sigue vigente.');
            }

            // El stock se descuenta acá, con el pago confirmado, no al crear el pedido.
            $this->descontarStock($order);

            return $order;
        });

        if (! $order) {
            return;
        }

        // Fuera de la transacción: un SMTP lento no debe tener el pedido bloqueado.
        // Va al email que el cliente escribió en la tienda, si lo hay (ver emailDelCliente).
        $order = $order->fresh(['items.variant.product', 'address', 'user']);
        $email = $order->emailDelCliente();

        if ($email) {
            try {
                Mail::to($email)->send(new OrderConfirmedMail($order));
            } catch (\Throwable $e) {
                Log::error('Error enviando confirmación de pedido', ['order' => $order->id, 'error' => $e->getMessage()]);
            }
        }
    }

    private function flatHeaders(Request $request): array
    {
        $flat = [];
        foreach ($request->headers->all() as $key => $values) {
            $flat[strtolower($key)] = is_array($values) ? ($values[0] ?? null) : $values;
        }

        return $flat;
    }
}
