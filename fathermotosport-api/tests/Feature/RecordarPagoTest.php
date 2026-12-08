<?php

namespace Tests\Feature;

use App\Mail\RecordarPagoMail;
use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Recordatorio de pago a pedidos pendientes: siempre desde ventas@ y solo a pedidos vigentes. */
class RecordarPagoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function pedido(array $extra = []): Order
    {
        $cat = Category::firstOrFail();
        $product = Product::factory()->create(['category_id' => $cat->id, 'name' => 'Sudadera Prueba', 'slug' => 'sudadera-prueba-'.uniqid()]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'L', 'stock' => 3]);
        $address = Address::create(['full_name' => 'Ana López', 'phone' => '5512345678', 'country' => 'México',
            'city' => 'CDMX', 'state' => 'CDMX', 'address_line' => 'Calle 1']);
        $order = Order::create(array_merge(['address_id' => $address->id, 'guest_email' => 'cliente@example.com', 'status' => 'pending',
            'subtotal' => 129, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 129, 'payment_status' => 'pending',
            'shipping_status' => 'pending', 'payment_method' => 'mercadopago_mx', 'payment_currency' => 'MXN', 'payment_amount' => 2600,
            'payment_expires_at' => now()->addHours(2), 'country' => 'México', 'locale' => 'es'], $extra));
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 129,
            'subtotal' => 129, 'size' => 'L']);

        return $order;
    }

    public function test_sale_de_ventas_con_monto_en_mxn_link_de_pago_y_extiende_la_reserva(): void
    {
        Mail::fake();
        $order = $this->pedido();

        $this->artisan('pedidos:recordar-pago', ['pedido' => [$order->order_number], '--extender' => 48])->assertSuccessful();

        $this->assertTrue($order->fresh()->payment_expires_at->gt(now()->addHours(47)));
        Mail::assertSent(RecordarPagoMail::class, function (RecordarPagoMail $mail) use ($order) {
            $texto = $mail->render();

            return $mail->hasTo('cliente@example.com')
                && $mail->hasFrom('ventas@fathermotosport.com')
                && $mail->hasReplyTo('ventas@fathermotosport.com')
                && ! str_contains($texto, 'gmail.com')
                && str_contains($texto, 'Hola Ana,')
                && str_contains($texto, '- 1x Sudadera Prueba (talla L)')
                && str_contains($texto, 'MXN')
                && str_contains($texto, 'Mercado Pago')
                && str_contains($texto, '/checkout/pay/'.$order->id.'?t=');
        });
    }

    public function test_no_escribe_a_pedidos_pagados_ni_cancelados(): void
    {
        Mail::fake();
        $pagado = $this->pedido(['payment_status' => 'paid', 'status' => 'processing']);
        $cancelado = $this->pedido(['status' => 'cancelled']);

        $this->artisan('pedidos:recordar-pago', ['pedido' => [$pagado->order_number, $cancelado->order_number]])->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_ver_no_envia_ni_cambia_el_vencimiento(): void
    {
        Mail::fake();
        $order = $this->pedido();
        $antes = $order->payment_expires_at;

        $this->artisan('pedidos:recordar-pago', ['pedido' => [$order->order_number], '--ver' => true, '--extender' => 48])->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertTrue($order->fresh()->payment_expires_at->equalTo($antes));
    }
}
