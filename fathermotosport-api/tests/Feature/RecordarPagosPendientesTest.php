<?php

namespace Tests\Feature;

use App\Mail\RecordarPagoMail;
use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Payments\StripeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Recordatorios automáticos de pago (Mercado Pago MX, fichas OXXO) y cancelación con OXXO vigente. */
class RecordarPagosPendientesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function pedido(array $extra = []): Order
    {
        $product = Product::factory()->create(['category_id' => Category::firstOrFail()->id, 'name' => 'Sudadera Prueba', 'slug' => 'sudadera-'.uniqid()]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'L', 'stock' => 3]);
        $address = Address::create(['full_name' => 'Ana López', 'phone' => '5512345678', 'country' => 'México', 'city' => 'CDMX', 'state' => 'CDMX', 'address_line' => 'Calle 1']);
        $order = Order::create(array_merge(['address_id' => $address->id, 'guest_email' => 'cliente@example.com', 'status' => 'pending',
            'subtotal' => 129, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 129, 'payment_status' => 'pending',
            'shipping_status' => 'pending', 'payment_method' => 'mercadopago_mx', 'payment_currency' => 'MXN', 'payment_amount' => 2600,
            'payment_expires_at' => now()->addHours(46), 'country' => 'México', 'locale' => 'es'], $extra));
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 129, 'subtotal' => 129, 'size' => 'L']);

        return $order;
    }

    private function viejo(Order $order, int $minutos): Order
    {
        $order->forceFill(['created_at' => now()->subMinutes($minutos)])->saveQuietly();

        return $order;
    }

    private function fichaOxxo(int $venceEnHoras): void
    {
        $this->mock(StripeService::class, fn ($m) => $m->shouldReceive('confirmPayment')->andReturn([
            'status' => 'requires_action',
            'next_action' => ['oxxo_display_details' => [
                'expires_after' => now()->addHours($venceEnHoras)->timestamp,
                'hosted_voucher_url' => 'https://payments.stripe.com/oxxo/voucher/test_123',
            ]],
        ]));
    }

    private function pedidoOxxo(): Order
    {
        $order = $this->pedido(['payment_method' => 'stripe', 'payment_currency' => null, 'payment_amount' => null, 'payment_expires_at' => null]);
        Payment::create(['order_id' => $order->id, 'provider' => 'stripe', 'transaction_id' => 'pi_test_oxxo', 'currency' => 'MXN', 'amount' => 2554.72, 'status' => 'pending']);

        return $order;
    }

    public function test_mercado_pago_primer_aviso_a_las_2h_y_segundo_12h_antes_de_vencer_desde_ventas(): void
    {
        Mail::fake();
        $order = $this->viejo($this->pedido(), 60);

        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertNothingSent();

        $this->viejo($order, 125);
        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 1);
        Mail::assertSent(RecordarPagoMail::class, fn ($m) => $m->hasFrom('ventas@fathermotosport.com') && str_contains($m->render(), 'videollamada'));
        $this->assertSame(1, (int) $order->fresh()->cart_recovery_step);

        // Otra corrida sin cambios: no repite.
        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 1);

        $order->forceFill(['payment_expires_at' => now()->addHours(10)])->saveQuietly();
        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 2);
        $this->assertSame(2, (int) $order->fresh()->cart_recovery_step);
    }

    public function test_no_escribe_a_pagados_cancelados_ni_al_que_ya_recibio_el_aviso_manual(): void
    {
        Mail::fake();
        $this->viejo($this->pedido(['payment_status' => 'paid', 'status' => 'processing']), 200);
        $this->viejo($this->pedido(['status' => 'cancelled']), 200);
        $manual = $this->viejo($this->pedido(), 200);
        $this->artisan('pedidos:recordar-pago', ['pedido' => [$manual->order_number]])->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 1);

        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();

        Mail::assertSent(RecordarPagoMail::class, 1);
    }

    public function test_oxxo_vigente_no_se_cancela_y_recibe_la_ficha_24h_antes_de_vencer(): void
    {
        Mail::fake();
        $this->fichaOxxo(20);
        $order = $this->viejo($this->pedidoOxxo(), 60 * 30);

        $this->artisan('orders:cancel-abandoned', ['--apply' => true, '--minutes' => 30])->assertSuccessful();
        $this->assertSame('pending', $order->fresh()->status);

        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, function (RecordarPagoMail $m) {
            $texto = $m->render();

            return str_contains($texto, 'https://payments.stripe.com/oxxo/voucher/test_123') && str_contains($texto, 'OXXO');
        });
    }

    public function test_oxxo_recibe_la_ficha_a_las_2h_y_otra_vez_24h_antes_de_vencer(): void
    {
        Mail::fake();
        $this->fichaOxxo(60);
        $order = $this->viejo($this->pedidoOxxo(), 60);

        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertNothingSent();

        $this->viejo($order, 130);
        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 1);
        Mail::assertSent(RecordarPagoMail::class, fn (RecordarPagoMail $m) => str_contains($m->render(), 'https://payments.stripe.com/oxxo/voucher/test_123'));
        $this->assertSame(1, (int) $order->fresh()->cart_recovery_step);

        // Sin cambios no repite.
        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 1);

        $this->fichaOxxo(20);
        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 2);
        $this->assertSame(2, (int) $order->fresh()->cart_recovery_step);

        $this->artisan('pagos:recordar-pendientes')->assertSuccessful();
        Mail::assertSent(RecordarPagoMail::class, 2);
    }

    public function test_oxxo_sin_ficha_se_cancela_como_siempre(): void
    {
        $this->mock(StripeService::class, fn ($m) => $m->shouldReceive('confirmPayment')->andReturn(['status' => 'requires_payment_method']));
        $order = $this->viejo($this->pedidoOxxo(), 60);

        $this->artisan('orders:cancel-abandoned', ['--apply' => true, '--minutes' => 30])->assertSuccessful();

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_tarjeta_sin_pago_en_pesos_no_consulta_stripe_y_se_cancela(): void
    {
        $this->mock(StripeService::class, fn ($m) => $m->shouldNotReceive('confirmPayment'));
        $order = $this->viejo($this->pedido(['payment_method' => 'stripe', 'payment_expires_at' => null]), 60);

        $this->artisan('orders:cancel-abandoned', ['--apply' => true, '--minutes' => 30])->assertSuccessful();

        $this->assertSame('cancelled', $order->fresh()->status);
    }
}
