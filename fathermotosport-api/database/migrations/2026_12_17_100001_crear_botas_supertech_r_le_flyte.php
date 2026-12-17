<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pedido de Gerson (17-dic-2026): botas Alpinestars Supertech R LE Flyte Martinator Ventiladas
 * (púrpura, rojo y negro), original, USD 949, una sola unidad en talla 43.
 * Idempotente: si el SKU ya existe, no hace nada.
 */
return new class extends Migration
{
    private const SKU = 'FMS-ALPINESTARS-SUPERTECH-R-LE-FLYTE';

    public function up(): void
    {
        if (Product::withTrashed()->where('sku', self::SKU)->exists()) {
            return;
        }

        $categoria = Category::where('slug', 'botas')->first();
        $marca = Brand::where('slug', 'alpinestars')->first();
        if (! $categoria || ! $marca) {
            return;
        }

        $disco = Storage::disk('public');
        $origen = database_path('seed-assets/products/botas-le-flyte');
        $fotos = [];
        foreach ([1, 2, 3, 4] as $n) {
            $archivo = "botas-supertech-r-le-flyte-$n.jpg";
            $disco->put("products/$archivo", file_get_contents("$origen/$archivo"));
            $fotos[] = "products/$archivo";
        }

        DB::transaction(function () use ($categoria, $marca, $fotos) {
            $producto = Product::create([
                'brand_id' => $marca->id,
                'category_id' => $categoria->id,
                'sku' => self::SKU,
                'name' => 'Botas Alpinestars Supertech R LE Flyte Martinator Ventiladas Púrpura Rojo Negro',
                'slug' => 'botas-alpinestars-supertech-r-le-flyte-martinator-ventiladas-purpura-rojo-negro',
                'color' => 'Púrpura Rojo Negro',
                'short_description' => 'Edición limitada Flyte de las Supertech R Ventiladas: la bota de competición de Alpinestars, original. Última unidad en talla 43.',
                'description' => $this->descripcion(),
                'price' => 949.00,
                'weight' => 2.50,
                'minimum_stock' => 0,
                'is_active' => true,
                'is_new' => true,
                'certification' => 'CE EN 13634:2017',
                'specs' => [
                    'Modelo:' => 'Supertech R LE Flyte Ventiladas (edición limitada)',
                    'Colores:' => 'Púrpura, rojo y negro',
                    'Material:' => 'Microfibra perforada',
                    'Protección:' => 'Placa de espinilla de TPU con slider reemplazable, sliders rojos reforzados en talón y puntera',
                    'Cierre:' => 'Trinquete micro-ajustable',
                    'Interior:' => 'Bota interior biomecánica de malla 3D',
                    'Certificación:' => 'CE EN 13634:2017',
                    'Talla disponible:' => '43 (una unidad)',
                    'Autenticidad:' => 'Producto original Alpinestars',
                ],
            ]);

            ProductVariant::create([
                'product_id' => $producto->id,
                'size' => '43',
                'sku' => ProductVariant::skuFor(self::SKU, '43'),
                'stock' => 1,
                'is_active' => true,
            ]);

            foreach ($fotos as $i => $url) {
                $producto->images()->create(['url' => $url, 'sort_order' => $i, 'is_primary' => $i === 0]);
            }
        });
    }

    private function descripcion(): string
    {
        return '<p>Las <strong>Alpinestars Supertech R LE Flyte Ventiladas</strong> son la edición limitada de la bota de competición de Alpinestars, la misma línea que usan campeones de MotoGP y WorldSBK, en un diseño púrpura, rojo y negro que no pasa desapercibido en pista ni en la calle.</p>'
            .'<ul>'
            .'<li>Construcción en microfibra perforada para máxima ventilación en clima cálido.</li>'
            .'<li>Placa de espinilla de TPU con mayor absorción de impacto y slider de espinilla reemplazable.</li>'
            .'<li>Sliders rojos reforzados en talón y puntera para mayor resistencia a la abrasión.</li>'
            .'<li>Cierre de trinquete micro-ajustable y bota interior biomecánica de malla 3D, para un ajuste preciso y cómodo.</li>'
            .'<li>Certificación CE EN 13634:2017.</li>'
            .'</ul>'
            .'<p><strong>Producto 100% original Alpinestars. Edición limitada: solo queda una unidad, en talla 43.</strong></p>'
            .'<p>¿Dudas sobre la talla o el envío? Escríbenos por WhatsApp antes de comprar y lo confirmamos contigo.</p>';
    }

    public function down(): void
    {
        // No se borra automáticamente: el producto se gestiona desde el panel.
    }
};
