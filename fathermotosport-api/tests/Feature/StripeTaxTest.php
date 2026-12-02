<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreConfig;
use App\Services\Payments\StripeTaxService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Sales tax de EE. UU. con Stripe Tax: solo envíos a EE. UU., se suma al total y se
 * registra la venta cuando se paga. Sin registro en el estado, Stripe devuelve 0.
 */
class StripeTaxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Cache::flush();
        config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.tax_enabled' => true]);
    }

    private function pedir(string $pais, string $metodo = 'usdt_trc20')
    {
        $product = Product::factory()->create(['price' => 200, 'sale_price' => null, 'weight' => 1]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => 5]);
        StoreConfig::current()->update(['usdt_trc20_address' => 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf']);

        return $this->postJson('/api/v1/orders', [
            'guest_email' => 'cliente@example.com',
            'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
            'address' => [
                'full_name' => 'Cliente Prueba', 'phone' => '2125550123', 'country' => $pais,
                'city' => 'New York', 'state' => 'NY', 'postal_code' => '10118', 'address_line' => '350 5th Ave',
            ],
            'payment_method' => $metodo,
        ]);
    }

    public function test_us_order_adds_stripe_tax_to_total(): void
    {
        Http::fake([
            'api.stripe.com/v1/tax/calculations' => Http::response(['id' => 'taxcalc_1', 'tax_amount_exclusive' => 3550]),
            '*' => Http::response([], 200),
        ]);

        $res = $this->pedir('Estados Unidos')->assertCreated();
        $order = Order::findOrFail($res->json('order.id'));

        $this->assertSame('35.50', (string) $order->tax);
        $this->assertSame('taxcalc_1', $order->tax_calculation_id);
        $this->assertEqualsWithDelta((float) $order->subtotal + (float) $order->shipping + 35.50, (float) $order->total, 0.001);

        Http::assertSent(function (Request $r) {
            return str_ends_with($r->url(), '/v1/tax/calculations')
                && $r['customer_details']['address']['postal_code'] === '10118'
                && $r['customer_details']['address']['country'] === 'US'
                && $r['line_items'][0]['amount'] === 40000;
        });
    }

    public function test_no_registration_means_zero_tax(): void
    {
        Http::fake(['api.stripe.com/v1/tax/calculations' => Http::response(['id' => 'taxcalc_2', 'tax_amount_exclusive' => 0])]);
        $order = Order::findOrFail($this->pedir('United States')->assertCreated()->json('order.id'));
        $this->assertSame('0.00', (string) $order->tax);
    }

    public function test_other_countries_never_call_stripe_tax(): void
    {
        Http::fake();
        $order = Order::findOrFail($this->pedir('Bolivia')->assertCreated()->json('order.id'));
        $this->assertSame('0.00', (string) $order->tax);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/v1/tax/'));
    }

    public function test_stripe_failure_does_not_block_the_sale(): void
    {
        Http::fake(['api.stripe.com/v1/tax/calculations' => Http::response(['error' => ['message' => 'down']], 500)]);
        $order = Order::findOrFail($this->pedir('Estados Unidos')->assertCreated()->json('order.id'));
        $this->assertSame('0.00', (string) $order->tax);
    }

    public function test_disabled_by_config(): void
    {
        config(['services.stripe.tax_enabled' => false]);
        Http::fake();
        $this->pedir('Estados Unidos')->assertCreated();
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/v1/tax/'));
    }

    public function test_paid_order_with_tax_is_recorded_once(): void
    {
        Http::fake([
            'api.stripe.com/v1/tax/calculations' => Http::response(['id' => 'taxcalc_3', 'tax_amount_exclusive' => 1000]),
            'api.stripe.com/v1/tax/transactions/create_from_calculation' => Http::response(['id' => 'tax_tx_1']),
        ]);
        $order = Order::findOrFail($this->pedir('Estados Unidos')->assertCreated()->json('order.id'));

        app(StripeTaxService::class)->registrarVenta($order);
        $this->assertNull($order->fresh()->tax_transaction_id, 'Sin pagar no se registra');

        $order->update(['payment_status' => 'paid', 'status' => 'processing']);
        app(StripeTaxService::class)->registrarVenta($order->fresh());
        app(StripeTaxService::class)->registrarVenta($order->fresh());

        $this->assertSame('tax_tx_1', $order->fresh()->tax_transaction_id);
        Http::assertSentCount(2); // un cálculo + un registro (el update de pago dispara afterResponse, no en tests)
    }

    public function test_discount_is_spread_over_lines(): void
    {
        $lineas = StripeTaxService::aplicarDescuento([
            ['reference' => 'a', 'amount' => 300.0, 'quantity' => 1],
            ['reference' => 'b', 'amount' => 100.0, 'quantity' => 1],
        ], 40);
        $this->assertSame([270.0, 90.0], array_column($lineas, 'amount'));
    }

    public function test_quote_endpoint(): void
    {
        Http::fake(['api.stripe.com/v1/tax/calculations' => Http::response(['id' => 'taxcalc_q', 'tax_amount_exclusive' => 887])]);
        $this->postJson('/api/v1/tax/quote', ['amount' => 100, 'shipping' => 0, 'country' => 'US', 'state' => 'NY', 'postal_code' => '10118', 'city' => 'New York'])
            ->assertOk()->assertJsonPath('tax', 8.87);
        $this->postJson('/api/v1/tax/quote', ['amount' => 100, 'country' => 'BO'])->assertOk()->assertJsonPath('tax', 0);
    }
}
