<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OfertaConFinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_la_oferta_vigente_se_aplica_y_se_expone_su_fin(): void
    {
        $fin = Carbon::now()->addDay();
        $p = Product::factory()->create(['price' => 430, 'sale_price' => 399, 'sale_ends_at' => $fin, 'is_active' => true]);

        $this->getJson('/api/v1/products/'.$p->slug)
            ->assertOk()
            ->assertJsonPath('data.sale_price', '399.00')
            ->assertJsonPath('data.final_price', '399.00')
            ->assertJsonPath('data.sale_ends_at', $fin->toIso8601String());
    }

    public function test_la_oferta_vencida_vuelve_al_precio_de_lista(): void
    {
        $p = Product::factory()->create(['price' => 430, 'sale_price' => 399, 'sale_ends_at' => Carbon::now()->subMinute(), 'is_active' => true]);

        $this->getJson('/api/v1/products/'.$p->slug)
            ->assertOk()
            ->assertJsonPath('data.sale_price', null)
            ->assertJsonPath('data.final_price', '430.00')
            ->assertJsonPath('data.sale_ends_at', null);
    }

    public function test_sin_fecha_la_oferta_sigue_igual_que_antes(): void
    {
        $p = Product::factory()->create(['price' => 430, 'sale_price' => 399, 'sale_ends_at' => null, 'is_active' => true]);

        $this->getJson('/api/v1/products/'.$p->slug)->assertOk()->assertJsonPath('data.final_price', '399.00');
    }
}
