<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Services\CouponService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cupón DESCUENTO20: USD 20 fijos, solo sobre productos con precio unitario mayor a USD 100. */
class CuponPrecioMinimoItemTest extends TestCase
{
    use RefreshDatabase;

    private function cupon(): Coupon
    {
        return Coupon::create(['code' => 'DESCUENTO20', 'type' => 'fixed', 'value' => 20, 'minimum_amount' => 0, 'min_item_price' => 100, 'is_active' => true]);
    }

    public function test_aplica_con_un_producto_de_mas_de_100(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->cupon();

        $r = $this->postJson('/api/v1/coupons/validate', ['code' => 'DESCUENTO20', 'amount' => 130, 'items' => [['price' => 130, 'quantity' => 1]]]);

        $r->assertOk()->assertJson(['valid' => true, 'discount' => 20]);
    }

    public function test_no_aplica_si_ningun_producto_supera_100(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->cupon();

        // Dos productos de 80: el carrito suma 160 pero ninguno pasa de 100.
        $r = $this->postJson('/api/v1/coupons/validate', ['code' => 'DESCUENTO20', 'amount' => 160, 'items' => [['price' => 80, 'quantity' => 2]]]);
        $r->assertStatus(422)->assertJson(['valid' => false]);

        // Exactamente 100 tampoco: tiene que ser mayor.
        $this->postJson('/api/v1/coupons/validate', ['code' => 'DESCUENTO20', 'amount' => 100, 'items' => [['price' => 100, 'quantity' => 1]]])->assertStatus(422);
    }

    public function test_sin_detalle_de_productos_no_se_acepta(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->cupon();

        $this->postJson('/api/v1/coupons/validate', ['code' => 'DESCUENTO20', 'amount' => 500])->assertStatus(422);
    }

    public function test_el_descuento_nunca_supera_lo_elegible(): void
    {
        $this->assertSame(150.0, CouponService::subtotalElegible([['price' => 150, 'quantity' => 1], ['price' => 40, 'quantity' => 3]], 100));
        $this->assertSame(0.0, CouponService::subtotalElegible([['price' => 99.99, 'quantity' => 5]], 100));
    }

    public function test_los_cupones_sin_regla_siguen_igual(): void
    {
        $this->seed(DatabaseSeeder::class);
        Coupon::create(['code' => 'OTRO10', 'type' => 'fixed', 'value' => 10, 'minimum_amount' => 0, 'is_active' => true]);

        $this->postJson('/api/v1/coupons/validate', ['code' => 'OTRO10', 'amount' => 30])->assertOk()->assertJson(['discount' => 10]);
    }
}
