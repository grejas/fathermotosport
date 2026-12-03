<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Orden "recommended" del catálogo: por el orden de las categorías (Cascos primero). */
class CatalogoRecomendadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommended_puts_the_first_category_first_and_newest_inside(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cascos = Category::create(['name' => 'Cascos T', 'slug' => 'cascos-t', 'sort_order' => -2, 'is_active' => true]);
        $guantes = Category::create(['name' => 'Guantes T', 'slug' => 'guantes-t', 'sort_order' => -1, 'is_active' => true]);

        $crear = function (string $nombre, Category $c, ?string $lanzamiento) {
            $p = Product::factory()->create(['name' => $nombre, 'category_id' => $c->id, 'released_at' => $lanzamiento]);
            ProductVariant::factory()->for($p)->create(['stock' => 3]);
        };
        $crear('Guante nuevo', $guantes, '2026-12-01');
        $crear('Casco viejo', $cascos, '2019-01-01');
        $crear('Casco nuevo', $cascos, '2022-01-01');

        $nombres = collect($this->getJson('/api/v1/products?sort=recommended&per_page=10')->assertOk()->json('data'))
            ->pluck('name')->filter(fn ($n) => in_array($n, ['Guante nuevo', 'Casco viejo', 'Casco nuevo']))->values()->all();

        $this->assertSame(['Casco nuevo', 'Casco viejo', 'Guante nuevo'], $nombres);
    }

    public function test_show_last_sends_a_product_to_the_end_of_its_category(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cascos = Category::create(['name' => 'Cascos L', 'slug' => 'cascos-l', 'sort_order' => -2, 'is_active' => true]);
        $guantes = Category::create(['name' => 'Guantes L', 'slug' => 'guantes-l', 'sort_order' => -1, 'is_active' => true]);

        $crear = function (string $nombre, Category $c, ?string $lanzamiento, bool $alFinal = false) {
            $p = Product::factory()->create(['name' => $nombre, 'category_id' => $c->id, 'released_at' => $lanzamiento, 'show_last' => $alFinal]);
            ProductVariant::factory()->for($p)->create(['stock' => 3]);
        };
        $crear('Casco ultimo', $cascos, '2026-06-01', true);
        $crear('Casco viejo', $cascos, '2019-01-01');
        $crear('Casco nuevo', $cascos, '2022-01-01');
        $crear('Guante L', $guantes, '2026-12-01');
        $filtro = ['Casco ultimo', 'Casco viejo', 'Casco nuevo', 'Guante L'];

        $nuevos = collect($this->getJson('/api/v1/products?sort=newest&per_page=10')->assertOk()->json('data'))
            ->pluck('name')->filter(fn ($n) => in_array($n, $filtro))->values()->all();
        $this->assertSame(['Casco nuevo', 'Casco viejo', 'Casco ultimo'], array_slice($nuevos, 0, 3) === $nuevos ? $nuevos : array_values(array_intersect($nuevos, ['Casco nuevo', 'Casco viejo', 'Casco ultimo'])));

        $rec = collect($this->getJson('/api/v1/products?sort=recommended&per_page=10')->json('data'))
            ->pluck('name')->filter(fn ($n) => in_array($n, $filtro))->values()->all();
        $this->assertSame(['Casco nuevo', 'Casco viejo', 'Casco ultimo', 'Guante L'], $rec);
    }
}
