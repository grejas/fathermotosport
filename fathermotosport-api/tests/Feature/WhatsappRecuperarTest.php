<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\WhatsApp\RecuperacionWhatsapp;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

/** WhatsApp de recuperación: número, ventana, exclusiones, envío único y enlace del botón. */
class WhatsappRecuperarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['whatsapp.token' => 't', 'whatsapp.phone_id' => '1', 'whatsapp.waba_id' => '2', 'app.frontend_url' => 'https://www.fathermotosport.com']);
    }

    private function abandonado(array $extra = [], int $minutos = 90, string $tel = '5588109111'): Order
    {
        $product = Product::factory()->create(['category_id' => Category::firstOrFail()->id, 'slug' => 'p-'.uniqid()]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'L', 'stock' => 3]);
        $address = Address::create(['full_name' => 'José Pérez', 'phone' => $tel, 'country' => 'México', 'city' => 'CDMX', 'state' => 'CDMX', 'address_line' => 'Calle 1']);
        $order = Order::create(array_merge(['address_id' => $address->id, 'guest_email' => 'c'.uniqid().'@example.com', 'status' => 'cancelled',
            'subtotal' => 129, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 129, 'payment_status' => 'pending',
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'México', 'locale' => 'es'], $extra));
        OrderItem::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 129, 'subtotal' => 129, 'size' => 'L']);
        $order->forceFill(['created_at' => now()->subMinutes($minutos)])->saveQuietly();

        return $order;
    }

    private function meta(): void
    {
        Http::fake([
            '*/message_templates*' => Http::response(['data' => [['name' => 'fms_pedido_pendiente', 'language' => 'es', 'status' => 'APPROVED', 'category' => 'UTILITY']]]),
            '*/messages' => Http::response(['messages' => [['id' => 'wamid.1']]]),
        ]);
    }

    public function test_numeros_con_y_sin_prefijo(): void
    {
        $this->assertSame('525588109111', RecuperacionWhatsapp::numero('5588109111', 'México'));
        $this->assertSame('524731407273', RecuperacionWhatsapp::numero('473 140 7273', 'México'));
        $this->assertSame('526142192602', RecuperacionWhatsapp::numero('+526142192602', 'México'));
        $this->assertSame('19407033018', RecuperacionWhatsapp::numero('+1 9407033018', 'Estados Unidos'));
        $this->assertSame('19407033018', RecuperacionWhatsapp::numero('9407033018', 'Estados Unidos'));
        $this->assertSame('34633780698', RecuperacionWhatsapp::numero('633780698', 'España'));
        $this->assertNull(RecuperacionWhatsapp::numero('123', 'México'));
        $this->assertNull(RecuperacionWhatsapp::numero('5588109111', 'Narnia'));
    }

    public function test_envia_una_sola_vez_con_nombre_pedido_y_boton(): void
    {
        $this->meta();
        $order = $this->abandonado();

        $this->artisan('whatsapp:recuperar')->assertSuccessful();
        $this->artisan('whatsapp:recuperar')->assertSuccessful();

        $envios = Http::recorded(fn ($req) => str_ends_with($req->url(), '/messages'));
        $this->assertCount(1, $envios);
        $body = $envios->first()[0]->data();
        $this->assertSame('525588109111', $body['to']);
        $this->assertSame('José', $body['template']['components'][0]['parameters'][0]['text']);
        $this->assertSame($order->order_number, $body['template']['components'][0]['parameters'][1]['text']);
        $this->assertSame(RecuperacionWhatsapp::codigo($order), $body['template']['components'][1]['parameters'][0]['text']);
        $this->assertNotNull($order->fresh()->whatsapp_recovery_sent_at);
    }

    public function test_fuera_de_ventana_pagados_y_quien_compro_despues_no_reciben(): void
    {
        $this->meta();
        $this->abandonado([], 10);              // muy reciente
        $this->abandonado([], 60 * 30);         // muy viejo
        $this->abandonado(['payment_method' => 'binance_pay']); // pago coordinado a mano
        $compro = $this->abandonado([], 120, '5511111111');
        Order::create(['address_id' => $compro->address_id, 'guest_email' => $compro->guest_email, 'status' => 'processing',
            'subtotal' => 129, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 129, 'payment_status' => 'paid',
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'México', 'locale' => 'es']);

        $this->artisan('whatsapp:recuperar')->assertSuccessful();

        $this->assertCount(0, Http::recorded(fn ($req) => str_ends_with($req->url(), '/messages')));
    }

    public function test_sin_plantilla_aprobada_no_envia(): void
    {
        Http::fake(['*/message_templates*' => Http::response(['data' => [['name' => 'fms_pedido_pendiente', 'language' => 'es', 'status' => 'PENDING']]])]);
        $this->abandonado();

        $this->artisan('whatsapp:recuperar')->assertSuccessful();

        Http::assertNotSent(fn ($req) => str_ends_with($req->url(), '/messages'));
    }

    public function test_el_boton_lleva_al_carrito_y_rechaza_codigos_falsos(): void
    {
        $order = $this->abandonado();

        $r = $this->get('/r/'.RecuperacionWhatsapp::codigo($order));
        $r->assertRedirect();
        $this->assertStringContainsString('recuperar='.$order->id, $r->headers->get('Location'));
        $this->assertStringContainsString('utm_source=whatsapp', $r->headers->get('Location'));

        $falso = $this->get('/r/'.$order->id.'-000000000000');
        $this->assertSame('https://www.fathermotosport.com', $falso->headers->get('Location'));
    }

    public function test_portugues_usa_pt_br_en_meta(): void
    {
        Http::fake([
            '*/message_templates*' => Http::response(['data' => [['name' => 'fms_pedido_pendiente', 'language' => 'pt_BR', 'status' => 'APPROVED', 'category' => 'UTILITY']]]),
            '*/messages' => Http::response(['messages' => [['id' => 'wamid.1']]]),
        ]);
        $this->abandonado(['locale' => 'pt']);

        $this->artisan('whatsapp:recuperar')->assertSuccessful();

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/messages') && $req['template']['language']['code'] === 'pt_BR');
    }

    public function test_sin_permiso_de_meta_no_gasta_el_pedido(): void
    {
        Http::fake([
            '*/message_templates*' => Http::response(['data' => [['name' => 'fms_pedido_pendiente', 'language' => 'es', 'status' => 'APPROVED', 'category' => 'UTILITY']]]),
            '*/messages' => Http::response(['error' => ['message' => 'Application does not have permission for this action', 'code' => 10]], 403),
        ]);
        $order = $this->abandonado();

        $this->artisan('whatsapp:recuperar')->assertSuccessful();

        $this->assertNull($order->fresh()->whatsapp_recovery_sent_at);
        $this->assertStringContainsString('permission', $order->fresh()->whatsapp_recovery_error);
    }

    public function test_con_manychat_carga_los_datos_y_dispara_el_flujo(): void
    {
        config(['whatsapp.manychat.api_key' => 'mc']);
        Http::fake([
            '*/message_templates*' => Http::response(['data' => [['name' => 'fms_pedido_pendiente', 'language' => 'es', 'status' => 'APPROVED', 'category' => 'UTILITY']]]),
            'api.manychat.com/fb/page/getFlows' => Http::response(['status' => 'success', 'data' => ['flows' => [['ns' => 'content123', 'name' => 'FMS Recuperar checkout']]]]),
            'api.manychat.com/fb/page/getCustomFields' => Http::response(['status' => 'success', 'data' => [
                ['id' => 1, 'name' => 'fms_telefono'], ['id' => 2, 'name' => 'fms_nombre'], ['id' => 3, 'name' => 'fms_pedido'], ['id' => 4, 'name' => 'fms_codigo'],
            ]]),
            'api.manychat.com/fb/subscriber/findByCustomField*' => Http::response(['status' => 'success', 'data' => []]),
            'api.manychat.com/fb/subscriber/createSubscriber' => Http::response(['status' => 'success', 'data' => ['id' => '999']]),
            'api.manychat.com/fb/subscriber/setCustomFields' => Http::response(['status' => 'success', 'data' => []]),
            'api.manychat.com/fb/sending/sendFlow' => Http::response(['status' => 'success', 'data' => []]),
        ]);
        $order = $this->abandonado();

        $this->artisan('whatsapp:recuperar')->assertSuccessful();

        Http::assertSent(fn ($r) => str_contains($r->url(), 'createSubscriber') && $r['whatsapp_phone'] === '+525588109111' && $r['first_name'] === 'José');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'setCustomFields') && collect($r['fields'])->contains(fn ($f) => $f['field_id'] === 4 && $f['field_value'] === RecuperacionWhatsapp::codigo($order)));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendFlow') && $r['subscriber_id'] === '999' && $r['flow_ns'] === 'content123');
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/messages'));
        $this->assertNotNull($order->fresh()->whatsapp_recovery_sent_at);
        $this->assertNull($order->fresh()->whatsapp_recovery_error);
    }

    public function test_desde_15_minutos_pendientes_salvo_pago_en_curso(): void
    {
        $this->meta();
        $stripe = Mockery::mock(\App\Services\Payments\StripeService::class);
        $stripe->shouldReceive('confirmPayment')->with('pi_oxxo')->andReturn(['status' => 'requires_action']);
        $stripe->shouldReceive('confirmPayment')->with('pi_tarjeta')->andReturn(['status' => 'requires_payment_method']);
        $this->app->instance(\App\Services\Payments\StripeService::class, $stripe);

        $mp = $this->abandonado(['payment_method' => 'mercadopago_mx', 'status' => 'pending'], 20, '5522222222');
        $tarjeta = $this->abandonado(['status' => 'pending'], 16, '5533333333');
        $oxxo = $this->abandonado(['status' => 'pending'], 20, '5544444444');
        $reciente = $this->abandonado(['status' => 'pending'], 10, '5566666666');
        Payment::create(['order_id' => $tarjeta->id, 'provider' => 'stripe', 'transaction_id' => 'pi_tarjeta', 'amount' => 129, 'currency' => 'USD', 'status' => 'pending']);
        Payment::create(['order_id' => $oxxo->id, 'provider' => 'stripe', 'transaction_id' => 'pi_oxxo', 'amount' => 129, 'currency' => 'USD', 'status' => 'pending']);

        $this->artisan('whatsapp:recuperar')->assertSuccessful();

        $this->assertNotNull($mp->fresh()->whatsapp_recovery_sent_at);
        $this->assertNotNull($tarjeta->fresh()->whatsapp_recovery_sent_at);
        $this->assertNull($oxxo->fresh()->whatsapp_recovery_sent_at);
        $this->assertNull($reciente->fresh()->whatsapp_recovery_sent_at);
    }
}
