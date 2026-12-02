<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ViseraAgvK1K3K5Test extends TestCase
{
    use RefreshDatabase;

    private function migracion(): object
    {
        return require database_path('migrations/2026_12_02_100003_crear_visera_agv_k1_k3_k5.php');
    }

    public function test_crea_la_visera_con_15_colores_de_20_unidades_a_49_99(): void
    {
        Storage::fake('public');
        Category::create(['name' => 'Repuestos', 'slug' => 'repuestos']);
        Brand::create(['name' => 'AGV', 'slug' => 'agv']);

        $this->migracion()->up();

        $p = Product::where('sku', 'FMS-AGV-VISERA-K1K3K5')->firstOrFail();
        $this->assertSame('49.99', (string) $p->price);
        $this->assertSame('repuestos', $p->category->slug);
        $this->assertCount(15, $p->variants);
        $this->assertTrue($p->variants->every(fn ($v) => $v->stock === 20 && $v->is_active));
        $this->assertSame(16, $p->images()->count());
        $this->assertSame(1, $p->images()->where('is_primary', true)->count());
        Storage::disk('public')->assertExists('products/visera-agv-k1-k3-k5-azul-espejo.jpg');

        $this->migracion()->up(); // idempotente
        $this->assertSame(1, Product::where('sku', 'FMS-AGV-VISERA-K1K3K5')->count());
    }
}
