<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreConfig;
use App\Services\PromoCascos;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Promo "2 o más cascos": 15% a todos los cascos, gana sobre un cupón menor. */
class PromoCascosTest extends TestCase
{
    use RefreshDatabase;

    private int $cascos;

    private int $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Cache::flush();
        $this->cascos = Category::create(['name' => 'Cascos T', 'slug' => 'cascos-t', 'is_active' => true])->id;
        $this->otra = Category::create(['name' => 'Guantes T', 'slug' => 'guantes-t', 'is_active' => true])->id;
        StoreConfig::current()->update([
            'promo_cascos_activa' => true, 'promo_cascos_porcentaje' => 15, 'promo_cascos_minimo' => 2,
            'promo_cascos_categoria_id' => $this->cascos, 'promo_cascos_hasta' => null,
            'usdt_trc20_address' => 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf',
        ]);
    }

    private function variante(int $categoria, float $precio): ProductVariant
    {
        $p = Product::factory()->create(['category_id' => $categoria, 'price' => $precio, 'sale_price' => null, 'weight' => 1]);

        return ProductVariant::factory()->for($p)->create(['size' => 'M', 'stock' => 9]);
    }

    private function pedir(array $items, ?string $cupon = null)
    {
        return $this->postJson('/api/v1/orders', array_filter([
            'guest_email' => 'c@example.com',
            'items' => $items,
            'address' => ['full_name' => 'C P', 'phone' => '2125550123', 'country' => 'México', 'city' => 'CDMX', 'state' => 'CDMX', 'postal_code' => '01000', 'address_line' => 'Calle 1'],
            'payment_method' => 'usdt_trc20',
            'coupon_code' => $cupon,
        ]));
    }

    public function test_two_helmets_get_15_percent_on_helmets_only(): void
    {
        $a = $this->variante($this->cascos, 400);
        $b = $this->variante($this->cascos, 300);
        $g = $this->variante($this->otra, 100);
        $o = Order::findOrFail($this->pedir([
            ['variant_id' => $a->id, 'quantity' => 1], ['variant_id' => $b->id, 'quantity' => 1], ['variant_id' => $g->id, 'quantity' => 1],
        ])->assertCreated()->json('order.id'));

        $this->assertEqualsWithDelta(105.00, (float) $o->discount, 0.001); // 15% de 700
        $this->assertEqualsWithDelta(800 - 105, (float) $o->total - (float) $o->shipping, 0.001);
    }

    public function test_same_helmet_twice_counts(): void
    {
        $a = $this->variante($this->cascos, 400);
        $o = Order::findOrFail($this->pedir([['variant_id' => $a->id, 'quantity' => 2]])->assertCreated()->json('order.id'));
        $this->assertEqualsWithDelta(120.00, (float) $o->discount, 0.001);
    }

    public function test_one_helmet_no_discount(): void
    {
        $a = $this->variante($this->cascos, 400);
        $g = $this->variante($this->otra, 100);
        $o = Order::findOrFail($this->pedir([['variant_id' => $a->id, 'quantity' => 1], ['variant_id' => $g->id, 'quantity' => 3]])->assertCreated()->json('order.id'));
        $this->assertSame(0.0, (float) $o->discount);
    }

    public function test_inactive_or_expired_promo_does_nothing(): void
    {
        $a = $this->variante($this->cascos, 400);
        StoreConfig::current()->update(['promo_cascos_hasta' => now()->subDay()->toDateString()]);
        $this->assertSame(0.0, PromoCascos::descuento([['category_id' => $this->cascos, 'quantity' => 2, 'subtotal' => 800]]));
        StoreConfig::current()->update(['promo_cascos_hasta' => null, 'promo_cascos_activa' => false]);
        $o = Order::findOrFail($this->pedir([['variant_id' => $a->id, 'quantity' => 2]])->assertCreated()->json('order.id'));
        $this->assertSame(0.0, (float) $o->discount);
    }

    public function test_bigger_discount_wins_and_coupon_is_not_consumed(): void
    {
        $a = $this->variante($this->cascos, 400);
        $cupon = Coupon::create(['code' => 'DIEZ', 'type' => 'percentage', 'value' => 10, 'is_active' => true, 'minimum_amount' => 0]);
        $o = Order::findOrFail($this->pedir([['variant_id' => $a->id, 'quantity' => 2]], 'DIEZ')->assertCreated()->json('order.id'));
        $this->assertEqualsWithDelta(120.00, (float) $o->discount, 0.001);
        $this->assertSame(0, (int) $cupon->fresh()->used_count);
    }

    public function test_settings_expose_the_promo(): void
    {
        StoreConfig::current()->update(['promo_cascos_activa' => true]);
        Cache::flush();
        $this->getJson('/api/v1/store/settings')->assertOk()
            ->assertJsonPath('data.promos.helmet_bundle.active', true)
            ->assertJsonPath('data.promos.helmet_bundle.min_qty', 2)
            ->assertJsonPath('data.promos.helmet_bundle.category_id', $this->cascos);
    }
}
