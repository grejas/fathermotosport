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
 * Pagos en cuotas con financieras aliadas de Stripe: Affirm y Klarna para envíos a
 * EE. UU. y Scalapay (en euros) para España, Francia, Italia, Países Bajos y Portugal.
 */
class StripeCuotasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Cache::flush();

        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), 'frankfurter.app')) {
                return Http::response(['rates' => ['EUR' => 0.9]]); // 1 USD = 0,90 EUR
            }
            if (str_contains($request->url(), '/v1/payment_method_configurations')) {
                return $request->method() === 'GET'
                    ? Http::response(['data' => [
                        ['id' => 'pmc_default', 'name' => null, 'active' => true, 'is_default' => true,
                            'card' => ['display_preference' => ['preference' => 'on']],
                            'affirm' => ['display_preference' => ['preference' => 'on']],
                            'klarna' => ['display_preference' => ['preference' => 'on']],
                            'scalapay' => ['display_preference' => ['preference' => 'off']]],
                    ]])
                    : Http::response(['id' => 'pmc_solo_'.str_replace(' ', '_', strtolower(str_replace('FMS solo ', '', (string) $request['name'])))]);
            }

            return Http::response([
                'id' => 'pi_cuotas_1',
                'client_secret' => 'pi_cuotas_1_secret',
                'status' => 'requires_payment_method',
                'amount' => (int) ($request['amount'] ?? 0),
                'currency' => (string) ($request['currency'] ?? 'usd'),
            ]);
        });
    }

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

    public function test_affirm_y_klarna_para_envios_a_eeuu_con_su_configuracion(): void
    {
        foreach (['affirm' => 'Affirm', 'klarna' => 'Klarna'] as $modo => $nombre) {
            $order = $this->pedido('Estados Unidos');

            $this->intent($order, $modo)->assertOk()
                ->assertJsonPath('client_secret', 'pi_cuotas_1_secret')
                ->assertJsonPath('currency', 'USD');

            Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_method_configurations')
                && $r->method() === 'POST'
                && $r['name'] === "FMS solo {$nombre}"
                && $r[$modo]['display_preference']['preference'] === 'on'
                && $r['card']['display_preference']['preference'] === 'off');

            Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents')
                && $r['payment_method_configuration'] === "pmc_solo_{$modo}"
                && $r['currency'] === 'usd'
                && $r['shipping']['address']['country'] === 'US'
                && ! isset($r['customer']));
        }
    }

    public function test_affirm_pide_minimo_50_usd_y_no_sirve_fuera_de_eeuu(): void
    {
        $this->intent($this->pedido('Estados Unidos', 30), 'affirm')->assertStatus(422);
        $this->intent($this->pedido('España'), 'klarna')->assertStatus(422);
        Http::assertNotSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents'));
    }

    public function test_scalapay_cobra_en_euros_para_espana(): void
    {
        $order = $this->pedido('España');
        $eur = round((float) $order->total * 0.9, 2);

        $this->intent($order, 'scalapay')->assertOk()
            ->assertJsonPath('currency', 'EUR');
        $this->assertEqualsWithDelta($eur, (float) $this->intent($order, 'scalapay')->json('amount'), 0.001);

        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents')
            && $r['currency'] === 'eur'
            && (int) $r['amount'] === (int) round($eur * 100)
            && $r['payment_method_configuration'] === 'pmc_solo_scalapay'
            && $r['metadata']['total_usd'] === number_format((float) $order->total, 2, '.', ''));

        $pago = Payment::where('transaction_id', 'pi_cuotas_1')->firstOrFail();
        $this->assertSame('EUR', $pago->currency);
        $this->assertEqualsWithDelta($eur, (float) $pago->amount, 0.001);
    }

    public function test_scalapay_no_sirve_para_eeuu(): void
    {
        $this->intent($this->pedido('Estados Unidos'), 'scalapay')->assertStatus(422);
    }

    public function test_webhook_marca_pagado_el_cobro_en_euros_solo_si_el_monto_coincide(): void
    {
        $order = $this->pedido('España');
        $this->intent($order, 'scalapay')->assertOk();
        $pago = Payment::where('transaction_id', 'pi_cuotas_1')->firstOrFail();

        // Monto en EUR distinto: no se marca pagado.
        $this->webhook(['id' => 'pi_cuotas_1', 'amount' => 100, 'amount_received' => 100, 'currency' => 'eur'])->assertOk();
        $this->assertSame('pending', $order->fresh()->payment_status);

        $centavos = (int) round((float) $pago->amount * 100);
        $this->webhook(['id' => 'pi_cuotas_1', 'amount' => $centavos, 'amount_received' => $centavos, 'currency' => 'eur'])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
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
}
