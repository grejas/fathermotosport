<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Métodos de pago locales por Stripe: OXXO (México, MXN), Klarna en Europa (EUR), Bizum
 * (España, EUR) y cripto (USD). Bizum y cripto solo con la aprobación de Stripe encendida.
 */
class StripeMetodosLocalesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Cache::flush();

        Http::fake(function (ClientRequest $request) {
            // Relectura de un intent ya creado (para reutilizarlo): lo último que se creó.
            if ($request->method() === 'GET' && str_contains($request->url(), '/v1/payment_intents/') && $this->ultimoIntent) {
                return Http::response($this->ultimoIntent);
            }
            if (str_contains($request->url(), 'frankfurter.app')) {
                return Http::response(['rates' => ['EUR' => 0.9, 'MXN' => 20.0]]); // 1 USD = 0,90 EUR = 20 MXN
            }
            if (str_contains($request->url(), '/v1/payment_method_configurations')) {
                return $request->method() === 'GET'
                    ? Http::response(['data' => [
                        ['id' => 'pmc_default', 'name' => null, 'active' => true, 'is_default' => true,
                            'card' => ['display_preference' => ['preference' => 'on']],
                            'affirm' => ['display_preference' => ['preference' => 'on']],
                            'klarna' => ['display_preference' => ['preference' => 'on']],
                            'oxxo' => ['display_preference' => ['preference' => 'off']],
                            'bizum' => ['display_preference' => ['preference' => 'off']],
                            'crypto' => ['display_preference' => ['preference' => 'off']],
                            'scalapay' => ['display_preference' => ['preference' => 'off']]],
                    ]])
                    : Http::response(['id' => 'pmc_solo_'.str_replace(' ', '_', strtolower(str_replace('FMS solo ', '', (string) $request['name'])))]);
            }

            if (! str_ends_with($request->url(), '/v1/payment_intents')) {
                return Http::response(['id' => 'cus_1']); // Customer de la tarjeta guardada
            }
            $this->creados++;
            $this->ultimoIntent = [
                'id' => 'pi_cuotas_1',
                'client_secret' => 'pi_cuotas_1_secret',
                'status' => 'requires_payment_method',
                'amount' => (int) ($request['amount'] ?? 0),
                'currency' => (string) ($request['currency'] ?? 'usd'),
                'metadata' => (array) ($request['metadata'] ?? []),
                'payment_method_configuration_details' => ['id' => (string) ($request['payment_method_configuration'] ?? 'pmc_default')],
            ];

            return Http::response($this->ultimoIntent);
        });
    }

    /** Último PaymentIntent creado en el fake de Stripe (se relee al reutilizarlo). */
    private ?array $ultimoIntent = null;

    private int $creados = 0;

    private function pedido(string $pais, int $precio = 430): Order
    {
        $product = Product::factory()->create(['price' => $precio, 'sale_price' => null, 'weight' => 1]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => 5]);

        $order = $this->postJson('/api/v1/orders', [
            'guest_email' => 'cliente@example.com',
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
            'address' => [
                'full_name' => 'Customer Test', 'phone' => '+34 600 000 000', 'country' => $pais,
                'state' => 'Madrid', 'city' => 'Madrid', 'postal_code' => '28001', 'address_line' => 'Calle Mayor 1',
            ],
            'payment_method' => 'stripe',
        ])->assertCreated()->json('order');

        return Order::findOrFail($order['id']);
    }

    private function intent(Order $order, string $modo): TestResponse
    {
        return $this->postJson('/api/v1/payments/stripe/intent', [
            'order_id' => $order->id, 'mode' => $modo, 'save_card' => true,
        ], ['X-Order-Token' => $order->access_token]);
    }

    public function test_oxxo_cobra_en_pesos_para_mexico_con_voucher_de_3_dias(): void
    {
        $order = $this->pedido('México');
        $mxn = round((float) $order->total * 20.0, 2);

        $this->intent($order, 'oxxo')->assertOk()->assertJsonPath('currency', 'MXN');

        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents')
            && $r['currency'] === 'mxn'
            && (int) $r['amount'] === (int) round($mxn * 100)
            && $r['payment_method_configuration'] === 'pmc_solo_oxxo'
            && $r['payment_method_options']['oxxo']['expires_after_days'] === 3);

        $pago = Payment::where('transaction_id', 'pi_cuotas_1')->firstOrFail();
        $this->assertSame('MXN', $pago->currency);
        $this->assertEqualsWithDelta($mxn, (float) $pago->amount, 0.001);
    }

    public function test_oxxo_no_sirve_fuera_de_mexico_ni_sobre_10000_mxn(): void
    {
        $this->intent($this->pedido('España'), 'oxxo')->assertStatus(422);
        // 600 USD = 12.000 MXN: pasa el tope de OXXO.
        $this->intent($this->pedido('México', 600), 'oxxo')->assertStatus(422);
        Http::assertNotSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents'));
    }

    public function test_el_webhook_confirma_oxxo_solo_con_el_monto_en_pesos(): void
    {
        $order = $this->pedido('México');
        $this->intent($order, 'oxxo')->assertOk();
        $pago = Payment::where('transaction_id', 'pi_cuotas_1')->firstOrFail();
        $centavos = (int) round((float) $pago->amount * 100);

        // Mismo número pero en USD: no es lo acordado.
        $this->webhook(['id' => 'pi_cuotas_1', 'amount' => $centavos, 'amount_received' => $centavos, 'currency' => 'usd'])->assertOk();
        $this->assertSame('pending', $order->fresh()->payment_status);

        $this->webhook(['id' => 'pi_cuotas_1', 'amount' => $centavos, 'amount_received' => $centavos, 'currency' => 'mxn'])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_tarjeta_y_billetera_con_envio_a_mexico_se_cobran_en_pesos(): void
    {
        foreach (['card', 'wallet'] as $modo) {
            $order = $this->pedido('México');
            $mxn = round((float) $order->total * 20.0, 2);

            $r = $this->intent($order, $modo)->assertOk()->assertJsonPath('currency', 'MXN');
            $this->assertEqualsWithDelta($mxn, (float) $r->json('amount'), 0.001);

            $pago = Payment::where('order_id', $order->id)->latest()->firstOrFail();
            $this->assertSame('MXN', $pago->currency);
            $this->assertEqualsWithDelta($mxn, (float) $pago->amount, 0.001);
        }
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents')
            && $r['currency'] === 'mxn' && filled($r['metadata']['total_usd'] ?? null));
    }

    public function test_tarjeta_fuera_de_mexico_sigue_en_dolares_y_se_puede_apagar(): void
    {
        $this->intent($this->pedido('España'), 'card')->assertOk()->assertJsonPath('currency', 'USD');

        config(['services.stripe.mxn_mexico' => false]);
        $this->intent($this->pedido('México'), 'card')->assertOk()->assertJsonPath('currency', 'USD');
    }

    public function test_el_webhook_confirma_la_tarjeta_de_mexico_solo_en_pesos(): void
    {
        $order = $this->pedido('México');
        $this->intent($order, 'card')->assertOk();
        $pago = Payment::where('order_id', $order->id)->latest()->firstOrFail();
        $centavos = (int) round((float) $pago->amount * 100);

        $usd = (int) round((float) $order->total * 100);
        $this->webhook(['id' => $pago->transaction_id, 'amount' => $usd, 'amount_received' => $usd, 'currency' => 'usd'])->assertOk();
        $this->assertSame('pending', $order->fresh()->payment_status);

        $this->webhook(['id' => $pago->transaction_id, 'amount' => $centavos, 'amount_received' => $centavos, 'currency' => 'mxn'])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_la_tarjeta_de_mexico_reutiliza_el_cobro_en_pesos_en_vez_de_crear_otro(): void
    {
        $order = $this->pedido('México');
        $primero = $this->intent($order, 'card')->assertOk()->json();
        $this->assertSame(1, $this->creados);

        // Recarga o reintento: mismo intent, mismo monto en pesos, sin crear otro cobro.
        $this->intent($order, 'card')->assertOk()
            ->assertJsonPath('reused', true)
            ->assertJsonPath('payment_intent_id', $primero['payment_intent_id'])
            ->assertJsonPath('currency', 'MXN');
        $this->assertSame(1, $this->creados);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }

    public function test_tipo_de_cambio_publico_para_mostrar_pesos(): void
    {
        $this->assertEqualsWithDelta(20.0, (float) $this->getJson('/api/v1/fx/mxn')->assertOk()->json('mxn_por_usd'), 0.0001);
    }

    public function test_klarna_europa_cobra_en_euros_y_klarna_us_sigue_solo_en_eeuu(): void
    {
        config(['services.stripe.habilitar_klarna_eu' => true]);
        foreach (['España', 'Alemania'] as $pais) {
            $this->intent($this->pedido($pais), 'klarna_eu')->assertOk()->assertJsonPath('currency', 'EUR');
        }
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents')
            && $r['currency'] === 'eur' && $r['payment_method_configuration'] === 'pmc_solo_klarna');

        $this->intent($this->pedido('Estados Unidos'), 'klarna_eu')->assertStatus(422);
        $this->intent($this->pedido('España'), 'klarna')->assertStatus(422);
    }

    public function test_bizum_y_cripto_estan_apagados_hasta_que_stripe_los_aprueba(): void
    {
        $this->intent($this->pedido('España'), 'bizum')->assertStatus(422);
        $this->intent($this->pedido('Estados Unidos'), 'crypto')->assertStatus(422);
        Http::assertNotSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents'));

        $this->getJson('/api/v1/payments/stripe/config')->assertOk()
            ->assertJsonMissing(['bizum'])->assertJsonMissing(['crypto']);
    }

    public function test_bizum_y_cripto_cuando_estan_habilitados(): void
    {
        config(['services.stripe.habilitar_bizum' => true, 'services.stripe.habilitar_crypto' => true]);

        $this->intent($this->pedido('España'), 'bizum')->assertOk()->assertJsonPath('currency', 'EUR');
        $this->intent($this->pedido('Estados Unidos'), 'bizum')->assertStatus(422);
        $this->intent($this->pedido('Colombia'), 'crypto')->assertOk()->assertJsonPath('currency', 'USD');

        $this->getJson('/api/v1/payments/stripe/config')->assertOk()
            ->assertJsonFragment(['bizum'])->assertJsonFragment(['crypto']);
    }

    private function webhook(array $objeto): TestResponse
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $payload = json_encode(['type' => 'payment_intent.succeeded', 'data' => ['object' => $objeto + ['status' => 'succeeded']]]);
        $t = time();
        $firma = 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, 'whsec_test');

        return $this->call('POST', '/api/v1/webhooks/stripe', [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $firma], $payload);
    }

    public function test_klarna_europa_esta_apagado_por_defecto(): void
    {
        // La cuenta de Stripe de EE. UU. rechaza Klarna en EUR: no debe ofrecerse ni aceptarse.
        $this->assertNotContains('klarna_eu', \App\Services\Payments\StripeService::modosHabilitados());
        $this->intent($this->pedido('España'), 'klarna_eu')->assertStatus(422);
    }
}
