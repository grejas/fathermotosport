<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Pedido de Gerson (21-dic-2026): las fotos de las sudaderas 444 estaban mal cortadas.
 * Se reemplazan por los nuevos recortes (la prenda llega a los bordes, sin cortes flotantes).
 * Idempotente: quita las fotos "hoodie-444-*" anteriores y agrega las nuevas en el mismo orden.
 */
return new class extends Migration
{
    private const FOTOS = [
        'sudadera-v2-reflective-hoodie-negroblanco' => ['v2_01_frente_444', 'v2_02_bordado_444', 'v2_03_manga_reflectiva', 'cuff_444_puno'],
        'sudadera-v3-reflective-hoodie-rojonegroblanco' => ['v3_01_frente_444', 'v3_02_manga_roja', 'cuff_444_puno'],
    ];

    public function up(): void
    {
        $disco = Storage::disk('public');
        $origen = database_path('seed-assets/products/hoodies-444');

        foreach (self::FOTOS as $slug => $archivos) {
            $producto = Product::where('slug', $slug)->first();
            if (! $producto) {
                continue;
            }
            foreach ($producto->images()->where('url', 'like', 'products/hoodie-444-%')->where('url', 'not like', '%-b.jpg')->get() as $vieja) {
                $disco->delete($vieja->url);
                $vieja->delete();
            }
            $orden = (int) $producto->images()->max('sort_order');
            foreach ($archivos as $base) {
                $ruta = "products/hoodie-444-{$slug}-{$base}-b.jpg";
                if ($producto->images()->where('url', $ruta)->exists()) {
                    continue;
                }
                $disco->put($ruta, file_get_contents("$origen/{$base}_b.jpg"));
                $producto->images()->create(['url' => $ruta, 'sort_order' => ++$orden, 'is_primary' => false]);
            }
        }
    }

    public function down(): void
    {
    }
};
