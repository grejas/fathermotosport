<?php

namespace Tests\Feature;

use App\Mail\RecuperarPagoMail;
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

/** "Completa tu pago con tarjeta": siempre desde ventas@, también a pedidos que la limpieza ya canceló. */
class RecuperarPagoTest extends TestCase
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
        $product = Product::factory()->create(['category_id' => $cat->id, 'name' => 'Casco Prueba', 'slug' => 'casco-prueba-'.uniqid()]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => 3]);
        $address = Address::create(['full_name' => 'John Smith', 'phone' => '3055550100', 'country' => 'Estados Unidos',
            'city' => 'Miami', 'state' => 'FL', 'address_line' => 'Street 1']);
        $order = Order::create(array_merge(['address_id' => $address->id, 'guest_email' => 'cliente@example.com', 'status' => 'cancelled',
            'subtotal' => 116.10, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 116.10, 'payment_status' => 'pending',
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'Estados Unidos', 'locale' => 'es'], $extra));
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 116.10,
            'subtotal' => 116.10, 'size' => 'M']);

        return $order;
    }

    public function test_sale_de_ventas_en_ingles_con_el_carrito_listo_aunque_este_cancelado(): void
    {
        Mail::fake();
        $order = $this->pedido();

        $this->artisan('pedidos:recuperar-pago', ['pedido' => [$order->order_number], '--idioma' => 'en', '--antes' => 'Afterpay'])
            ->assertSuccessful();

        Mail::assertSent(RecuperarPagoMail::class, function (RecuperarPagoMail $mail) use ($order) {
            $texto = $mail->render();

            return $mail->hasTo('cliente@example.com')
                && $mail->hasFrom('ventas@fathermotosport.com')
                && $mail->hasReplyTo('ventas@fathermotosport.com')
                && ! str_contains($texto, 'gmail.com')
                && str_contains($mail->envelope()->subject, $order->order_number)
                && str_contains($texto, 'Hi John,')
                && str_contains($texto, 'Afterpay payment')
                && str_contains($texto, '- 1x Casco Prueba (size M)')
                && str_contains($texto, 'USD 116.10')
                && str_contains($texto, '/en/cart?recuperar='.$order->id.'&t='.$order->access_token)
                && str_contains($texto, 'utm_campaign=recuperar-pago');
        });
        // No reabre ni toca el pedido.
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_en_espanol_por_defecto_sin_prefijo(): void
    {
        Mail::fake();
        $order = $this->pedido(['country' => 'España']);

        $this->artisan('pedidos:recuperar-pago', ['pedido' => [$order->order_number], '--antes' => 'Scalapay'])->assertSuccessful();

        Mail::assertSent(RecuperarPagoMail::class, fn (RecuperarPagoMail $mail) => str_contains($mail->render(), 'pago con Scalapay')
            && str_contains($mail->render(), '/cart?recuperar='.$order->id)
            && ! str_contains($mail->render(), '/es/cart'));
    }

    public function test_no_escribe_a_pagados_reembolsados_ni_en_revision(): void
    {
        Mail::fake();
        $pagado = $this->pedido(['payment_status' => 'paid', 'status' => 'processing']);
        $reembolsado = $this->pedido(['status' => 'refunded']);
        $revision = $this->pedido(['attention_reason' => 'monto no cuadra']);

        $this->artisan('pedidos:recuperar-pago', ['pedido' => [$pagado->order_number, $reembolsado->order_number, $revision->order_number]])
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_ver_no_envia_y_un_idioma_invalido_falla(): void
    {
        Mail::fake();
        $order = $this->pedido();

        $this->artisan('pedidos:recuperar-pago', ['pedido' => [$order->order_number], '--ver' => true])->assertSuccessful();
        $this->artisan('pedidos:recuperar-pago', ['pedido' => [$order->order_number], '--idioma' => 'fr'])->assertFailed();

        Mail::assertNothingSent();
    }
}
