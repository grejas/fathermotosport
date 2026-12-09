<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\MetaCatalogoController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * GET /api/v1/feeds/meta.csv: la lista que Meta Commerce Manager lee para el catálogo
 * de Facebook, Instagram y WhatsApp. Sale toda de la base, sin datos inventados.
 */
class MetaCatalogoFeedTest extends TestCase
{
    use RefreshDatabase;

    private Category $categoria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Cache::flush();
        config(['app.frontend_url' => 'https://www.fathermotosport.com']);

        $this->categoria = Category::create([
            'name' => 'Alas LED',
            'slug' => 'alas-led-'.Str::random(5),
            'is_active' => true,
        ]);
    }

    private function producto(array $atributos = [], array $fotos = ['products/a.jpg'], int $stock = 5, ?string $marca = 'FatherMotoSport'): Product
    {
        $product = Product::factory()->create($atributos + [
            'name' => 'Alas LED American',
            'category_id' => $this->categoria->id,
            'brand_id' => $marca ? Brand::firstOrCreate(['slug' => Str::slug($marca)], ['name' => $marca, 'is_active' => true])->id : null,
            'price' => 99.99,
            'sale_price' => null,
            'is_active' => true,
            'description' => '<p>Proyectan unas alas &amp; estrellas.</p><ul><li>Kit de 2 proyectores</li><li>12 V</li></ul>',
        ]);
        $product->images()->delete();
        $product->variants()->delete();
        foreach ($fotos as $i => $ruta) {
            ProductImage::create(['product_id' => $product->id, 'url' => $ruta, 'sort_order' => $i + 1, 'is_primary' => false]);
        }
        ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => $stock, 'is_active' => true]);

        return $product->fresh(['images', 'variants', 'brand', 'category']);
    }

    /** @return array<string, array<string, string>> filas por id */
    private function filas(): array
    {
        $respuesta = $this->get('/api/v1/feeds/meta.csv')->assertOk();
        $this->assertStringStartsWith('text/csv', $respuesta->headers->get('Content-Type'));

        // fgetcsv respeta los saltos de línea dentro de una descripción entre comillas.
        $flujo = fopen('php://temp', 'r+');
        fwrite($flujo, $respuesta->getContent());
        rewind($flujo);
        $lineas = [];
        while (($l = fgetcsv($flujo)) !== false) {
            $lineas[] = $l;
        }
        fclose($flujo);
        $cabecera = array_shift($lineas);
        $this->assertSame(MetaCatalogoController::COLUMNAS, $cabecera);

        $filas = [];
        foreach ($lineas as $l) {
            $fila = array_combine($cabecera, $l);
            $filas[$fila['id']] = $fila;
        }

        return $filas;
    }

    public function test_a_product_row_has_what_meta_needs(): void
    {
        $p = $this->producto([], ['products/alas-1.jpg', 'products/alas-2.jpg', 'products/video.mp4']);

        $fila = $this->filas()[$p->id];

        $this->assertSame('Alas LED American', $fila['title']);
        $this->assertSame('in stock', $fila['availability']);
        $this->assertSame('new', $fila['condition']);
        $this->assertSame('99.99 USD', $fila['price']);
        $this->assertSame('', $fila['sale_price']);
        $this->assertSame('5', $fila['inventory']);
        $this->assertSame('FatherMotoSport', $fila['brand']);
        $this->assertSame('Alas LED', $fila['product_type']);
        $this->assertStringStartsWith("https://www.fathermotosport.com/product/{$p->slug}?utm_source=meta", $fila['link']);
        $this->assertStringEndsWith('products/alas-1.jpg', $fila['image_link']);
        // El video no va entre las fotos.
        $this->assertStringEndsWith('products/alas-2.jpg', $fila['additional_image_link']);
        $this->assertStringNotContainsString('.mp4', $fila['additional_image_link']);
        // Texto plano, sin HTML ni entidades.
        $this->assertStringNotContainsString('<', $fila['description']);
        $this->assertStringContainsString('alas & estrellas', $fila['description']);
        $this->assertStringContainsString('• Kit de 2 proyectores', $fila['description']);
    }

    public function test_the_primary_photo_goes_first(): void
    {
        $p = $this->producto([], ['products/uno.jpg', 'products/dos.jpg']);
        $p->images()->where('url', 'products/dos.jpg')->update(['is_primary' => true]);

        $fila = $this->filas()[$p->id];

        $this->assertStringEndsWith('products/dos.jpg', $fila['image_link']);
        $this->assertStringEndsWith('products/uno.jpg', $fila['additional_image_link']);
    }

    public function test_a_discount_goes_in_sale_price(): void
    {
        $p = $this->producto(['price' => 100, 'sale_price' => 80]);

        $fila = $this->filas()[$p->id];

        $this->assertSame('100.00 USD', $fila['price']);
        $this->assertSame('80.00 USD', $fila['sale_price']);
    }

    public function test_without_stock_it_is_out_of_stock(): void
    {
        $p = $this->producto([], ['products/a.jpg'], 0);

        $this->assertSame('out of stock', $this->filas()[$p->id]['availability']);
    }

    public function test_inactive_products_and_products_without_photos_are_left_out(): void
    {
        $inactivo = $this->producto(['is_active' => false]);
        $sinFotos = $this->producto([], []);
        $soloVideo = $this->producto([], ['products/solo.mp4']);

        $filas = $this->filas();

        $this->assertArrayNotHasKey($inactivo->id, $filas);
        $this->assertArrayNotHasKey($sinFotos->id, $filas);
        $this->assertArrayNotHasKey($soloVideo->id, $filas);
    }

    public function test_compatible_is_not_published_as_a_brand(): void
    {
        $p = $this->producto([], ['products/a.jpg'], 5, 'Compatible');

        $this->assertSame('Genérico', $this->filas()[$p->id]['brand']);
    }

    public function test_brands_can_be_excluded_by_config(): void
    {
        config(['services.meta_catalogo.excluir_marcas' => ['compatible']]);
        $excluido = $this->producto([], ['products/a.jpg'], 5, 'Compatible');
        $incluido = $this->producto(['name' => 'Guantes X'], ['products/b.jpg'], 5, 'Alpinestars');

        $filas = $this->filas();

        $this->assertArrayNotHasKey($excluido->id, $filas);
        $this->assertArrayHasKey($incluido->id, $filas);
    }
}
