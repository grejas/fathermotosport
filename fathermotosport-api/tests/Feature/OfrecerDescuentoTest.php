<?php

namespace Tests\Feature;

use App\Mail\OfertaRecuperacionMail;
use App\Models\Address;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Oferta de recuperación: desde ventas@, con video del catálogo y cupón de un uso, también a pedidos cancelados. */
class OfrecerDescuentoTest extends TestCase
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
        $product = Product::factory()->create(['category_id' => $cat->id, 'name' => 'Casco Prueba Pink', 'slug' => 'casco-prueba-pink']);
        ProductImage::withoutEvents(fn () => ProductImage::forceCreate(['id' => (string) \Illuminate\Support\Str::uuid(), 'product_id' => $product->id, 'url' => 'products/videos/pink.mp4',
            'media_type' => ProductImage::VIDEO, 'sort_order' => 1]));
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'L', 'stock' => 3]);
        $address = Address::create(['full_name' => 'John Doe', 'phone' => '5550100', 'country' => 'Estados Unidos',
            'city' => 'Denton', 'state' => 'TX', 'address_line' => 'Street 1']);
        $order = Order::create(array_merge(['address_id' => $address->id, 'guest_email' => 'cliente@example.com', 'status' => 'cancelled',
            'subtotal' => 430, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 430, 'payment_status' => 'pending',
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'Estados Unidos', 'locale' => 'en'], $extra));
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 430,
            'subtotal' => 430, 'size' => 'L']);

        return $order;
    }

    public function test_pedido_cancelado_recibe_video_ficha_y_cupon_de_un_uso_desde_ventas(): void
    {
        Mail::fake();
        $order = $this->pedido();

        $this->artisan('pedidos:ofrecer-descuento', ['pedido' => [$order->order_number], '--pct' => 5])->assertSuccessful();

        $coupon = Coupon::where('code', 'like', 'VUELVE5-%')->sole();
        $this->assertSame('percentage', $coupon->type);
        $this->assertSame(1, $coupon->max_uses);
        $this->assertTrue($coupon->isValid());

        Mail::assertSent(OfertaRecuperacionMail::class, function (OfertaRecuperacionMail $mail) use ($coupon) {
            $texto = $mail->render();

            return $mail->hasTo('cliente@example.com')
                && $mail->hasFrom('ventas@fathermotosport.com')
                && $mail->hasReplyTo('ventas@fathermotosport.com')
                && str_contains($mail->envelope()->subject, '5% off')
                && str_contains($texto, 'Hi John,')
                && str_contains($texto, 'storage/products/videos/pink.mp4')
                && str_contains($texto, '/en/product/casco-prueba-pink')
                && str_contains($texto, 'cupon='.$coupon->code)
                && str_contains($texto, $coupon->code);
        });
    }

    public function test_no_envia_a_pagados_internos_ni_crea_cupon_con_ver(): void
    {
        Mail::fake();
        $pagado = $this->pedido(['payment_status' => 'paid']);
        $this->artisan('pedidos:ofrecer-descuento', ['pedido' => [$pagado->order_number]])->assertSuccessful();

        $this->artisan('pedidos:ofrecer-descuento', ['pedido' => ['FMS-9999'], '--ver' => true])->assertFailed();

        Mail::assertNothingSent();
        $this->assertSame(0, Coupon::where('code', 'like', 'VUELVE%')->count());
    }
    public function test_cupon_general_existente_se_envia_sin_crear_otro(): void
    {
        Mail::fake();
        $order = $this->pedido(['locale' => 'es']);
        $order->address->update(['country' => 'México']);
        Coupon::create(['code' => 'NAVIDAD15', 'type' => 'fixed', 'value' => 15, 'minimum_amount' => 0, 'used_count' => 0,
            'start_date' => now()->subHour(), 'end_date' => now()->addHours(3), 'expires_at' => now()->addHours(3), 'is_active' => true]);

        $this->artisan('pedidos:ofrecer-descuento', ['pedido' => [$order->order_number], '--cupon' => 'navidad15'])->assertSuccessful();

        $this->assertSame(1, Coupon::count());
        Mail::assertSent(OfertaRecuperacionMail::class, function (OfertaRecuperacionMail $mail) {
            $texto = $mail->render();

            return $mail->hasFrom('ventas@fathermotosport.com')
                && str_contains($mail->envelope()->subject, 'USD 15')
                && str_contains($texto, 'USD 15 de descuento con el cupón NAVIDAD15')
                && str_contains($texto, 'hora del centro de México')
                && str_contains($texto, 'cupon=NAVIDAD15');
        });
    }

    public function test_cupon_general_vencido_no_envia_nada(): void
    {
        Mail::fake();
        $order = $this->pedido();
        Coupon::create(['code' => 'VIEJO15', 'type' => 'fixed', 'value' => 15, 'minimum_amount' => 0, 'used_count' => 0,
            'start_date' => now()->subDays(2), 'end_date' => now()->subHour(), 'expires_at' => now()->subHour(), 'is_active' => true]);

        $this->artisan('pedidos:ofrecer-descuento', ['pedido' => [$order->order_number], '--cupon' => 'VIEJO15'])->assertFailed();
        Mail::assertNothingSent();
    }
}
