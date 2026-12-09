<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmedMail;
use App\Mail\RecordarPagoMail;
use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Correos a clientes de México: muestran los pesos que se cobran con tarjeta. */
class PesosMexicoCorreosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Cache::flush();
        Http::fake(['*frankfurter.app*' => Http::response(['rates' => ['MXN' => 20.0]])]);
    }

    private function pedido(string $pais): Order
    {
        $product = Product::factory()->create(['category_id' => Category::firstOrFail()->id, 'name' => 'Alas LED', 'slug' => 'alas-led-'.uniqid()]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => null, 'stock' => 3]);
        $address = Address::create(['full_name' => 'Ana López', 'phone' => '5512345678', 'country' => $pais,
            'city' => 'CDMX', 'state' => 'CDMX', 'address_line' => 'Calle 1']);
        $order = Order::create(['address_id' => $address->id, 'guest_email' => 'cliente@example.com', 'status' => 'pending',
            'subtotal' => 75.99, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 75.99, 'payment_status' => 'pending',
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => $pais, 'locale' => 'es']);
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 75.99, 'subtotal' => 75.99]);

        return $order;
    }

    public function test_el_recordatorio_de_tarjeta_de_mexico_muestra_los_pesos(): void
    {
        $texto = (new RecordarPagoMail($this->pedido('México')))->render();
        $this->assertStringContainsString('USD 75.99 (≈ 1,519.80 MXN)', $texto);

        $this->assertStringNotContainsString('MXN', (new RecordarPagoMail($this->pedido('España')))->render());
    }

    public function test_la_confirmacion_muestra_lo_cobrado_en_pesos(): void
    {
        $order = $this->pedido('México');
        Payment::create(['order_id' => $order->id, 'provider' => 'stripe', 'transaction_id' => 'pi_1',
            'currency' => 'MXN', 'amount' => 1519.80, 'status' => 'approved', 'paid_at' => now()]);

        $this->assertStringContainsString('1,519.80 MXN', (new OrderConfirmedMail($order))->render());

        $usd = $this->pedido('España');
        Payment::create(['order_id' => $usd->id, 'provider' => 'stripe', 'transaction_id' => 'pi_2',
            'currency' => 'USD', 'amount' => 75.99, 'status' => 'approved', 'paid_at' => now()]);
        $this->assertStringNotContainsString('Cobrado', (new OrderConfirmedMail($usd))->render());
    }
}
