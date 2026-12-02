<?php

namespace Tests\Feature;

use App\Mail\CarritoAbandonadoMail;
use App\Mail\PedirResenaMail;
use App\Models\Category;
use App\Models\MailUnsubscribe;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\VisorColor;
use App\Services\PromoCascos;
use App\Support\CorreosDeVentas;
use App\Support\RegaloVisera;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Correos de ventas@: secuencia de recuperación de carrito (1 h, 24 h, 72 h), pedido de
 * reseña tras la entrega, reseña sin cuenta con el token del pedido y baja.
 */
class RecuperacionYResenasTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'cliente@example.com';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Http::fake(fn () => Http::response(['id' => 'pi_1', 'status' => 'requires_payment_method', 'amount' => 10000]));
    }

    private function pedido(string $email = self::EMAIL, string $locale = 'es', bool $casco = true, ?array $regalo = null, int $estado = 201): ?Order
    {
        $product = Product::factory()->create([
            'name' => $casco ? 'Casco Integral Prueba' : 'Riñonera Prueba', 'price' => 100, 'sale_price' => null, 'weight' => 1,
            'category_id' => $casco ? PromoCascos::config()['categoria_id'] : $this->otraCategoria(),
        ]);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => 5]);

        $res = $this->postJson('/api/v1/orders', array_filter([
            'guest_email' => $email,
            'gift_visor' => $regalo,
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
            'address' => [
                'full_name' => 'Carla Prueba', 'phone' => '76543210', 'country' => 'Bolivia',
                'city' => 'Santa Cruz', 'address_line' => 'Av. Prueba 123',
            ],
            'payment_method' => 'stripe',
            'locale' => $locale,
        ], fn ($v) => $v !== null))->assertStatus($estado);

        return $estado === 201 ? Order::findOrFail($res->json('order.id')) : null;
    }

    private function otraCategoria(): int
    {
        $cascos = PromoCascos::config()['categoria_id'];

        return (int) Category::query()->where('id', '!=', $cascos)->value('id');
    }

    /** Pedido abandonado que ya recibió el 3.er correo; devuelve el regalo firmado. */
    private function regaloDe(Order $abandonado, ?string $visorId = null): array
    {
        $abandonado->forceFill(['status' => 'cancelled', 'cart_recovery_step' => 3, 'cart_recovery_sent_at' => now()])->saveQuietly();

        return [
            'from_order' => $abandonado->id,
            'signature' => RegaloVisera::firma($abandonado),
            'visor_color_id' => $visorId ?? (VisorColor::query()->where('is_active', true)->value('id')
                ?? VisorColor::create(['name' => 'Iridium Gold', 'hex_color' => '#D4AF37', 'is_active' => true, 'sort_order' => 1])->id),
        ];
    }

    private function cancelarYRecuperar(): void
    {
        $this->artisan('orders:cancel-abandoned --apply --minutes=30')->assertSuccessful();
        $this->artisan('carritos:recuperar')->assertSuccessful();
    }

    // ───────── Recuperación ─────────

    public function test_three_steps_at_1h_24h_and_72h_from_sales_mailbox(): void
    {
        $order = $this->pedido();

        $this->travel(59)->minutes();
        $this->cancelarYRecuperar();
        Mail::assertNotSent(CarritoAbandonadoMail::class);

        $this->travel(2)->minutes();
        $this->cancelarYRecuperar();
        Mail::assertSent(CarritoAbandonadoMail::class, fn ($m) => $m->paso === 1 && $m->hasTo(self::EMAIL)
            && $m->hasFrom(config('mail.ventas.address')) && $m->hasReplyTo(config('mail.ventas.address')));
        $this->assertSame(1, $order->fresh()->cart_recovery_step);

        // Otra ejecución en la misma hora no repite el paso.
        $this->cancelarYRecuperar();
        Mail::assertSent(CarritoAbandonadoMail::class, 1);

        $this->travel(23)->hours();
        $this->cancelarYRecuperar();
        Mail::assertSent(CarritoAbandonadoMail::class, fn ($m) => $m->paso === 2);

        $this->travel(48)->hours();
        $this->cancelarYRecuperar();
        Mail::assertSent(CarritoAbandonadoMail::class, fn ($m) => $m->paso === 3);
        Mail::assertSent(CarritoAbandonadoMail::class, 3);

        $this->travel(5)->days();
        $this->cancelarYRecuperar();
        Mail::assertSent(CarritoAbandonadoMail::class, 3);
    }

    public function test_old_orders_never_get_a_late_step(): void
    {
        $order = $this->pedido();
        $this->artisan('orders:cancel-abandoned --apply --minutes=0')->assertSuccessful();

        // Desplegado 3 días después: el paso 1 ya venció su ventana y no sale.
        $this->travel(3)->days();
        $this->artisan('carritos:recuperar')->assertSuccessful();
        Mail::assertNotSent(CarritoAbandonadoMail::class);
        $this->assertSame(0, $order->fresh()->cart_recovery_step);
    }

    public function test_not_sent_if_the_customer_bought_later(): void
    {
        $order = $this->pedido();
        $this->travel(10)->minutes();
        $nuevo = $this->pedido();
        $nuevo->forceFill(['payment_status' => 'paid', 'status' => 'processing'])->saveQuietly();

        $this->travel(61)->minutes();
        $this->cancelarYRecuperar();
        Mail::assertNotSent(CarritoAbandonadoMail::class);
        $this->assertSame(9, $order->fresh()->cart_recovery_step);
    }

    public function test_only_the_newest_abandoned_order_gets_the_sequence(): void
    {
        $viejo = $this->pedido();
        $this->travel(5)->minutes();
        $nuevo = $this->pedido();

        $this->travel(61)->minutes();
        $this->cancelarYRecuperar();
        Mail::assertSent(CarritoAbandonadoMail::class, 1);
        Mail::assertSent(CarritoAbandonadoMail::class, fn ($m) => $m->order->is($nuevo));
        $this->assertSame(9, $viejo->fresh()->cart_recovery_step);
    }

    public function test_not_sent_to_unsubscribed_or_team_emails(): void
    {
        MailUnsubscribe::create(['email' => self::EMAIL, 'source' => 'ventas']);
        $this->pedido();
        $this->pedido('prueba@fathermotosport.com');

        $this->travel(61)->minutes();
        $this->cancelarYRecuperar();
        Mail::assertNotSent(CarritoAbandonadoMail::class);
    }

    public function test_mail_renders_in_three_languages_with_restore_link_and_unsubscribe(): void
    {
        $botones = [
            'es' => ['Retomar mi compra', 'Elegir mi visera y comprar'],
            'en' => ['Complete my purchase', 'Choose my visor and buy'],
            'pt' => ['Retomar minha compra', 'Escolher minha viseira e comprar'],
        ];
        foreach ($botones as $locale => [$boton, $botonRegalo]) {
            $order = $this->pedido("c-{$locale}@example.com", $locale);
            foreach ([1, 2, 3] as $paso) {
                $html = html_entity_decode((new CarritoAbandonadoMail($order, $paso))->render(), ENT_QUOTES);
                $this->assertStringContainsString($paso === 3 ? $botonRegalo : $boton, $html);
                $this->assertStringContainsString('recuperar='.$order->id, $html);
                $this->assertStringContainsString('/ventas/unsubscribe/'.$order->id, $html);
                $this->assertStringContainsString('Casco Integral Prueba', $html);
                $this->assertStringNotContainsString('PayPal', $html);
            }
        }
    }

    public function test_restore_cart_needs_the_order_token(): void
    {
        $order = $this->pedido();

        $this->getJson("/api/v1/cart/restore/{$order->id}?t=otro")->assertForbidden();
        $this->getJson("/api/v1/cart/restore/{$order->id}?t={$order->access_token}")
            ->assertOk()
            ->assertJsonPath('data.0.quantity', 1)
            ->assertJsonPath('data.0.product.name', 'Casco Integral Prueba');
    }

    public function test_unsubscribe_link_is_signed_and_stops_the_sequence(): void
    {
        $order = $this->pedido();

        $this->get("/api/v1/ventas/unsubscribe/{$order->id}")->assertForbidden();
        $this->post(CorreosDeVentas::urlBaja($order))->assertNoContent();
        $this->assertTrue(CorreosDeVentas::dadoDeBaja(self::EMAIL));

        $this->travel(61)->minutes();
        $this->cancelarYRecuperar();
        Mail::assertNotSent(CarritoAbandonadoMail::class);
    }

    // ───────── Reseñas ─────────

    private function pedidoEntregado(int $diasDesdeLaEntrega): Order
    {
        $order = $this->pedido();
        $order->forceFill(['payment_status' => 'paid', 'status' => 'delivered'])->saveQuietly();
        Shipment::create([
            'order_id' => $order->id,
            'status' => 'delivered',
            'shipped_at' => now()->subDays($diasDesdeLaEntrega + 10),
            'delivered_at' => now()->subDays($diasDesdeLaEntrega),
        ]);

        return $order;
    }

    public function test_review_request_goes_3_days_after_delivery_once(): void
    {
        $order = $this->pedidoEntregado(2);
        $this->artisan('resenas:pedir')->assertSuccessful();
        Mail::assertNotSent(PedirResenaMail::class);

        $this->travel(1)->days();
        $this->artisan('resenas:pedir')->assertSuccessful();
        Mail::assertSent(PedirResenaMail::class, fn ($m) => $m->hasTo(self::EMAIL) && $m->hasFrom(config('mail.ventas.address')));

        $this->artisan('resenas:pedir')->assertSuccessful();
        Mail::assertSent(PedirResenaMail::class, 1);
        $this->assertNotNull($order->fresh()->review_requested_at);

        $html = html_entity_decode((new PedirResenaMail($order->fresh()))->render(), ENT_QUOTES);
        $this->assertStringContainsString('estrellas=5', $html);
        $this->assertStringContainsString('/review/'.$order->id, $html);
    }

    public function test_guest_can_review_with_the_order_token_once(): void
    {
        $order = $this->pedidoEntregado(5);
        $productId = $order->items()->first()->variant->product_id;

        $this->getJson("/api/v1/orders/{$order->id}/review-items?t={$order->access_token}")
            ->assertOk()
            ->assertJsonPath('data.products.0.reviewed', false);

        $this->postJson("/api/v1/orders/{$order->id}/reviews?t=malo", ['product_id' => $productId, 'rating' => 5])->assertForbidden();

        $this->postJson("/api/v1/orders/{$order->id}/reviews?t={$order->access_token}", [
            'product_id' => $productId, 'rating' => 5, 'comment' => 'Llegó perfecto',
        ])->assertCreated()
            ->assertJsonPath('data.user.name', 'Carla P.');

        $this->postJson("/api/v1/orders/{$order->id}/reviews?t={$order->access_token}", ['product_id' => $productId, 'rating' => 4])
            ->assertStatus(422)->assertJsonPath('code', 'already_reviewed');

        $review = Review::firstOrFail();
        $this->assertNull($review->user_id);
        $this->assertFalse($review->is_approved);
    }

    public function test_unpaid_orders_cannot_be_reviewed(): void
    {
        $order = $this->pedido();
        $productId = $order->items()->first()->variant->product_id;

        $this->postJson("/api/v1/orders/{$order->id}/reviews?t={$order->access_token}", ['product_id' => $productId, 'rating' => 5])
            ->assertForbidden();
    }

    // ───────── Visera de regalo (3.er correo) ─────────

    public function test_third_email_offers_the_free_visor_only_for_helmet_carts(): void
    {
        $conCasco = $this->pedido('a@example.com');
        $html = html_entity_decode((new CarritoAbandonadoMail($conCasco, 3))->render(), ENT_QUOTES);
        $this->assertStringContainsString('visera extra', mb_strtolower($html));
        $this->assertStringContainsString('regalo='.RegaloVisera::firma($conCasco), $html);

        $sinCasco = $this->pedido('b@example.com', casco: false);
        $html = html_entity_decode((new CarritoAbandonadoMail($sinCasco, 3))->render(), ENT_QUOTES);
        $this->assertStringNotContainsString('regalo=', $html);
    }

    public function test_free_visor_is_saved_on_the_new_order_once(): void
    {
        $abandonado = $this->pedido();
        $regalo = $this->regaloDe($abandonado);

        $nuevo = $this->pedido(regalo: $regalo);
        $this->assertNotNull($nuevo->gift_visor_color);
        $this->assertSame($abandonado->id, $nuevo->gift_from_order_id);
        $this->assertEquals(100, (float) $nuevo->subtotal);

        // Segundo uso del mismo regalo: rechazado.
        $this->pedido(regalo: $regalo, estado: 422);
    }

    public function test_free_visor_rejects_bad_signature_no_helmet_and_expired(): void
    {
        $abandonado = $this->pedido();
        $regalo = $this->regaloDe($abandonado);

        $this->pedido(regalo: [...$regalo, 'signature' => str_repeat('a', 64)], estado: 422);
        $this->pedido(casco: false, regalo: $regalo, estado: 422);

        $this->travel(RegaloVisera::DIAS_DE_VALIDEZ + 1)->days();
        $this->pedido(regalo: $regalo, estado: 422);
    }

    public function test_free_visor_needs_the_third_email_sent(): void
    {
        $abandonado = $this->pedido();
        $regalo = $this->regaloDe($abandonado);
        $abandonado->forceFill(['cart_recovery_step' => 2])->saveQuietly();

        $this->pedido(regalo: $regalo, estado: 422);
    }

    public function test_free_visor_must_fit_the_helmet_in_the_order(): void
    {
        $agv = VisorColor::create(['name' => 'AGV Dark Smoke', 'hex_color' => '#222', 'is_active' => true, 'sort_order' => 1]);
        $ruroc = VisorColor::create(['name' => 'Ruroc Gold Mirror', 'hex_color' => '#D4AF37', 'is_active' => true, 'sort_order' => 2]);
        $abandonado = $this->pedido();

        // El casco del pedido nuevo solo admite el visor AGV.
        $product = Product::factory()->create(['name' => 'Casco AGV', 'price' => 100, 'sale_price' => null, 'weight' => 1,
            'category_id' => PromoCascos::config()['categoria_id']]);
        $product->visorColors()->attach($agv->id);
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => 5]);
        $pedir = fn (string $visorId) => $this->postJson('/api/v1/orders', [
            'guest_email' => self::EMAIL,
            'gift_visor' => $this->regaloDe($abandonado, $visorId),
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
            'address' => ['full_name' => 'Carla Prueba', 'phone' => '76543210', 'country' => 'Bolivia', 'city' => 'Santa Cruz', 'address_line' => 'Av. Prueba 123'],
            'payment_method' => 'stripe',
        ]);

        $pedir($ruroc->id)->assertStatus(422);
        $pedir($agv->id)->assertCreated()->assertJsonPath('order.gift_visor_color', 'AGV Dark Smoke');
    }
}
