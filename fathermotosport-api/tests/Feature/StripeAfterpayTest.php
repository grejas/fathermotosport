<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Afterpay (paga en 4 cuotas) por Stripe: solo envíos a EE. UU., con su propia
 * configuración de métodos de pago y la dirección de envío que Afterpay exige.
 */
class StripeAfterpayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Cache::flush();

        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), '/v1/payment_method_configurations')) {
                return $request->method() === 'GET'
                    ? Http::response(['data' => [
                        ['id' => 'pmc_default', 'name' => null, 'active' => true, 'is_default' => true,
                            'card' => ['display_preference' => ['preference' => 'on']],
                            'afterpay_clearpay' => ['display_preference' => ['preference' => 'on']]],
                    ]])
                    : Http::response(['id' => 'pmc_solo_afterpay']);
            }

            return Http::response([
                'id' => 'pi_afterpay_1',
                'client_secret' => 'pi_afterpay_1_secret',
                'status' => 'requires_payment_method',
                'amount' => (int) ($request['amount'] ?? 0),
            ]);
        });
    }

    private function pedido(string $pais, int $precio = 200): Order
    {
        $product = Product::factory()->create(['price' => $precio, 'sale_price' => null, 'weight' => 1]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => 5]);

        $order = $this->postJson('/api/v1/orders', [
            'guest_email' => 'cliente@example.com',
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
            'address' => [
                'full_name' => 'Customer Test', 'phone' => '+1 305 555 0100', 'country' => $pais,
                'state' => 'FL', 'city' => 'Miami', 'postal_code' => '33101', 'address_line' => '100 Ocean Dr',
            ],
            'payment_method' => 'stripe',
        ])->assertCreated()->json('order');

        return Order::findOrFail($order['id']);
    }

    private function intent(Order $order)
    {
        return $this->postJson('/api/v1/payments/stripe/intent', [
            'order_id' => $order->id, 'mode' => 'afterpay', 'save_card' => true,
        ], ['X-Order-Token' => $order->access_token]);
    }

    public function test_us_order_gets_an_afterpay_intent_with_shipping_and_no_saved_card(): void
    {
        $order = $this->pedido('Estados Unidos');

        $this->intent($order)->assertOk()->assertJsonPath('client_secret', 'pi_afterpay_1_secret');

        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_method_configurations')
            && $r->method() === 'POST'
            && $r['name'] === 'FMS solo Afterpay'
            && $r['afterpay_clearpay']['display_preference']['preference'] === 'on'
            && $r['card']['display_preference']['preference'] === 'off');

        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents')
            && $r['payment_method_configuration'] === 'pmc_solo_afterpay'
            && $r['shipping']['address']['country'] === 'US'
            && $r['shipping']['address']['postal_code'] === '33101'
            && $r['shipping']['name'] === 'Customer Test'
            && ! isset($r['customer'])
            && ! isset($r['payment_method_options']));
    }

    public function test_afterpay_is_refused_outside_the_us(): void
    {
        $order = $this->pedido('Bolivia');

        $this->intent($order)->assertStatus(422);
        Http::assertNotSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/v1/payment_intents'));
    }

    public function test_afterpay_is_refused_above_its_limit(): void
    {
        $order = $this->pedido('Estados Unidos', 4500);

        $this->intent($order)->assertStatus(422);
    }
}
