<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FiltroEnOfertaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_on_sale_lista_solo_las_ofertas_vigentes(): void
    {
        $vigente = Product::factory()->create(['price' => 129, 'sale_price' => 109.65, 'sale_ends_at' => Carbon::now()->addDay(), 'is_active' => true]);
        $sinFecha = Product::factory()->create(['price' => 100, 'sale_price' => 90, 'sale_ends_at' => null, 'is_active' => true]);
        Product::factory()->create(['price' => 100, 'sale_price' => 90, 'sale_ends_at' => Carbon::now()->subMinute(), 'is_active' => true]);
        Product::factory()->create(['price' => 100, 'sale_price' => null, 'is_active' => true]);

        $slugs = collect($this->getJson('/api/v1/products?on_sale=1&per_page=60')->assertOk()->json('data'))->pluck('slug')->all();

        $this->assertEqualsCanonicalizing([$vigente->slug, $sinFecha->slug], $slugs);
    }
}
