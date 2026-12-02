<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pedido de Gerson (2-dic-2026): nuevo ítem "Visera para Casco AGV K1, K3 y K5" en Repuestos,
 * USD 49,99, con 15 colores y 20 unidades de cada uno.
 *
 * El color es una opción (variante) del producto, como en los otros productos con diseños:
 * el cliente elige el color y la galería salta a su foto, que se reconoce por el nombre del
 * archivo (…-azul-espejo.jpg ↔ opción "Azul Espejo"). La primera foto es la portada con
 * el casco y seis colores. Idempotente: si el SKU ya existe, no hace nada.
 */
return new class extends Migration
{
    private const SKU = 'FMS-AGV-VISERA-K1K3K5';

    private const PRECIO = 49.99;

    private const STOCK_POR_COLOR = 20;

    /** Opción => archivo (sin prefijo ni extensión). Es el orden de la galería. */
    private const COLORES = [
        'Plata Espejo' => 'plata-espejo',
        'Ahumado Oscuro' => 'ahumado-oscuro',
        'Azul Espejo' => 'azul-espejo',
        'Azul Hielo' => 'azul-hielo',
        'Azul Cristal' => 'azul-cristal',
        'Aurora Turquesa' => 'aurora-turquesa',
        'Violeta Cristal' => 'violeta-cristal',
        'Magenta Oro' => 'magenta-oro',
        'Rosa Oro' => 'rosa-oro',
        'Rojo Fuego' => 'rojo-fuego',
        'Naranja Fuego' => 'naranja-fuego',
        'Naranja Cristal' => 'naranja-cristal',
        'Dorado Cristal' => 'dorado-cristal',
        'Verde Oro' => 'verde-oro',
        'Arcoíris' => 'arcoiris',
    ];

    public function up(): void
    {
        if (Product::withTrashed()->where('sku', self::SKU)->exists()) {
            return;
        }

        // En una base nueva (tests, entorno local) aún no existen la categoría ni la marca: no hay nada que crear.
        $categoria = Category::where('slug', 'repuestos')->first();
        $marca = Brand::where('slug', 'agv')->first();
        if (! $categoria || ! $marca) {
            return;
        }

        $disco = Storage::disk('public');
        $origen = database_path('seed-assets/products/viseras-agv');
        $prefijo = 'visera-agv-k1-k3-k5-';
        $archivos = array_merge(['portada'], array_values(self::COLORES));
        foreach ($archivos as $archivo) {
            $disco->put('products/'.$prefijo.$archivo.'.jpg', file_get_contents($origen.'/'.$prefijo.$archivo.'.jpg'));
        }

        DB::transaction(function () use ($categoria, $marca, $archivos, $prefijo) {
            $producto = Product::create([
                'brand_id' => $marca->id,
                'category_id' => $categoria->id,
                'sku' => self::SKU,
                'name' => 'Visera para Casco AGV K1, K3 y K5',
                'slug' => 'visera-para-casco-agv-k1-k3-y-k5',
                'short_description' => 'Visera de repuesto compatible con AGV K1, K3 SV y K5. 15 colores: espejo, iridio, cristal y ahumada.',
                'description' => $this->descripcion(),
                'price' => self::PRECIO,
                'minimum_stock' => 3,
                'is_active' => true,
                'is_new' => true,
                'specs' => [
                    'Compatibilidad:' => 'Cascos integrales AGV K1, K3 SV y K5',
                    'Material:' => 'Policarbonato (PC)',
                    'Protección:' => 'Filtro UV',
                    'Acabados:' => '15 colores: espejo, iridio, cristal y ahumada',
                    'Contenido:' => '1 visera',
                ],
            ]);

            foreach (self::COLORES as $color => $archivo) {
                ProductVariant::create([
                    'product_id' => $producto->id,
                    'size' => $color,
                    'sku' => ProductVariant::skuFor(self::SKU, $color),
                    'stock' => self::STOCK_POR_COLOR,
                    'is_active' => true,
                ]);
            }

            foreach ($archivos as $i => $archivo) {
                $producto->images()->create([
                    'url' => 'products/'.$prefijo.$archivo.'.jpg',
                    'sort_order' => $i,
                    'is_primary' => $i === 0,
                ]);
            }
        });
    }

    private function descripcion(): string
    {
        return '<p>Visera de repuesto compatible con los cascos integrales <strong>AGV K1, K3 SV y K5</strong>. Renueva el look de tu casco con un acabado espejo o iridio, o cámbiala cuando la tuya esté rayada o dañada.</p>'
            .'<ul>'
            .'<li>Fabricada en policarbonato (PC) con protección UV.</li>'
            .'<li>Fácil de instalar y de retirar en el casco.</li>'
            .'<li>15 colores: espejo, iridio, cristal y ahumada. Elige el tuyo arriba y la foto cambia al instante.</li>'
            .'<li>Se vende una visera por unidad.</li>'
            .'</ul>'
            .'<p><strong>Compatibilidad:</strong> AGV K1, K3 SV y K5 (casco integral). Si tienes dudas sobre tu modelo o tu talla, escríbenos por WhatsApp antes de comprar y lo confirmamos contigo.</p>'
            .'<p><strong>Importante:</strong> las viseras de espejo, iridio y color reducen la luz que llega al ojo. Úsalas solo de día; para rodar de noche o en túneles, usa una visera transparente.</p>';
    }

    public function down(): void
    {
        // No se borra automáticamente: el producto se gestiona desde el panel.
    }
};
