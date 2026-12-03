<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** El pedido guarda de dónde llegó el comprador (UTM e ids de clic), y nada más. */
class OrigenDePedidoTest extends TestCase
{
    use RefreshDatabase;

    private function pedido(array $extra): \Illuminate\Testing\TestResponse
    {
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        $product = Product::factory()->create(['price' => 100, 'sale_price' => null, 'weight' => 1]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => 5]);

        return $this->postJson('/api/v1/orders', [
            'guest_email' => 'cliente@example.com',
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
            'address' => ['full_name' => 'Cliente', 'phone' => '+1 305 555 0100', 'country' => 'Estados Unidos',
                'state' => 'FL', 'city' => 'Miami', 'postal_code' => '33101', 'address_line' => '100 Ocean Dr'],
            'payment_method' => 'stripe',
        ] + $extra);
    }

    public function test_guarda_el_origen_limpio(): void
    {
        $id = $this->pedido(['attribution' => [
            'utm_source' => 'tiktok_en', 'utm_campaign' => '<b>lanzamiento</b>', 'landing' => '/en/product/x',
            'ttclid' => 'abc', 'otro' => 'no se guarda',
        ]])->assertCreated()->json('order.id');

        $this->assertSame(
            ['utm_source' => 'tiktok_en', 'utm_campaign' => 'lanzamiento', 'landing' => '/en/product/x', 'ttclid' => 'abc'],
            Order::findOrFail($id)->attribution
        );
    }

    public function test_sin_origen_queda_vacio(): void
    {
        $id = $this->pedido([])->assertCreated()->json('order.id');
        $this->assertNull(Order::findOrFail($id)->attribution);
    }
}
