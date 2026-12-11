<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Push\AvisosDelPanel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aviso al equipo, a los 10 min de un pedido sin pagar, con el WhatsApp del cliente listo. */
class AvisarPedidosSinPagarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function pedido(int $minutos, array $extra = [], string $telefono = '+52 871 480 9834'): Order
    {
        $product = Product::factory()->create(['category_id' => Category::firstOrFail()->id, 'name' => 'Alas LED Dragón', 'slug' => 'alas-'.uniqid()]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'U', 'stock' => 3]);
        $address = Address::create(['full_name' => 'Estrella Ruiz', 'phone' => $telefono, 'country' => 'México', 'city' => 'Torreón', 'state' => 'Coahuila', 'address_line' => 'Calle 1']);
        $order = Order::create(array_merge(['address_id' => $address->id, 'guest_email' => 'estrella@gmail.com', 'status' => 'pending',
            'subtotal' => 59.99, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 59.99, 'payment_status' => 'pending',
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'México', 'locale' => 'es'], $extra));
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 59.99, 'subtotal' => 59.99, 'size' => 'U']);
        $order->forceFill(['created_at' => now()->subMinutes($minutos)])->saveQuietly();

        return $order;
    }

    public function test_avisa_una_vez_con_el_whatsapp_del_cliente_y_el_mensaje_listo(): void
    {
        $order = $this->pedido(12);
        $this->pedido(4);
        $this->pedido(12, ['payment_status' => 'paid', 'status' => 'processing']);

        $urls = [];
        $this->mock(AvisosDelPanel::class, function ($m) use (&$urls) {
            $m->shouldReceive('enviar')->andReturnUsing(function ($titulo, $texto, $url) use (&$urls) {
                $urls[] = [$titulo, $url];

                return 1;
            });
        });

        $this->artisan('pedidos:avisar-sin-pagar')->assertSuccessful();
        $this->artisan('pedidos:avisar-sin-pagar')->assertSuccessful();

        $this->assertCount(1, $urls);
        [$titulo, $url] = $urls[0];
        $this->assertStringContainsString($order->order_number, $titulo);
        $this->assertStringStartsWith('https://wa.me/528714809834?text=', $url);
        $texto = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString('Hola Estrella', $texto);
        $this->assertStringContainsString($order->order_number.' (Alas LED Dragón)', $texto);
    }

    public function test_telefono_local_toma_el_prefijo_del_pais_y_sin_telefono_va_al_panel(): void
    {
        $local = $this->pedido(15, [], '871 480 9834');
        $this->assertStringStartsWith('https://wa.me/528714809834?text=', \App\Console\Commands\AvisarPedidosSinPagar::enlaceWhatsapp($local));

        $sin = $this->pedido(15, [], 'no tengo');
        $this->assertNull(\App\Console\Commands\AvisarPedidosSinPagar::enlaceWhatsapp($sin));
    }
}
