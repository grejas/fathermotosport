<?php

namespace Tests\Feature;

use App\Mail\CuponClienteMail;
use App\Models\Address;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CuponCompradoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['mail.dominios_prueba' => []]);
        Coupon::create(['code' => 'NAVIDAD20', 'type' => 'fixed', 'value' => 20, 'minimum_amount' => 150, 'used_count' => 0,
            'start_date' => now()->subDay(), 'end_date' => now()->addDays(2), 'expires_at' => now()->addDays(2), 'is_active' => true]);
    }

    private function pedido(string $email, float $precio, string $pago = 'paid'): Order
    {
        $product = Product::factory()->create(['category_id' => Category::firstOrFail()->id, 'slug' => 'p-'.uniqid()]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'L', 'stock' => 3]);
        $address = Address::create(['full_name' => 'Ana Pérez', 'phone' => '5588109111', 'country' => 'México', 'city' => 'CDMX', 'state' => 'CDMX', 'address_line' => 'Calle 1']);
        $order = Order::create(['address_id' => $address->id, 'guest_email' => $email, 'status' => 'processing',
            'subtotal' => $precio, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => $precio, 'payment_status' => $pago,
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'México', 'locale' => 'es']);
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => $precio, 'subtotal' => $precio, 'size' => 'L']);

        return $order;
    }

    public function test_un_correo_por_cliente_que_compro_mas_de_100_y_solo_una_vez(): void
    {
        Mail::fake();
        $this->pedido('ana@cliente.com', 399);
        $this->pedido('ana@cliente.com', 120);
        $this->pedido('luis@cliente.com', 59.99);          // artículo barato
        $this->pedido('eva@cliente.com', 399, 'pending');  // no pagó
        $this->pedido('equipo@fathermotosport.com', 399);  // interno

        $this->artisan('clientes:cupon-compradores --cupon=NAVIDAD20')->assertSuccessful();
        $this->artisan('clientes:cupon-compradores --cupon=NAVIDAD20')->assertSuccessful();

        Mail::assertSent(CuponClienteMail::class, 1);
        Mail::assertSent(CuponClienteMail::class, fn ($m) => $m->hasTo('ana@cliente.com')
            && $m->hasFrom(config('mail.ventas.address'))
            && str_contains($m->render(), 'NAVIDAD20'));
    }

    public function test_cupon_vencido_no_envia(): void
    {
        Mail::fake();
        Coupon::where('code', 'NAVIDAD20')->update(['end_date' => now()->subDay(), 'expires_at' => now()->subDay()]);
        $this->pedido('ana@cliente.com', 399);

        $this->artisan('clientes:cupon-compradores --cupon=NAVIDAD20')->assertFailed();
        Mail::assertNothingSent();
    }
}
