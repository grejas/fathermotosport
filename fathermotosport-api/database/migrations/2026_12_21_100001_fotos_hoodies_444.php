<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Pedido de Gerson (21-dic-2026): fotos reales de las sudaderas 444 (1000x1000, fondo blanco
 * en las de prenda completa). V2 Negro/Blanco: 3 fotos; V3 Rojo/Negro/Blanco: 2 fotos;
 * la foto del puño bordado 444 va en las dos. Se agregan al final de la galería.
 * Idempotente: no repite una foto que ya esté en el producto.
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
            $orden = (int) $producto->images()->max('sort_order');
            foreach ($archivos as $base) {
                $ruta = "products/hoodie-444-{$slug}-{$base}.jpg";
                if ($producto->images()->where('url', $ruta)->exists()) {
                    continue;
                }
                $disco->put($ruta, file_get_contents("$origen/$base.jpg"));
                $producto->images()->create(['url' => $ruta, 'sort_order' => ++$orden, 'is_primary' => false]);
            }
        }
    }

    public function down(): void
    {
        // Las fotos se gestionan desde el panel.
    }
};
