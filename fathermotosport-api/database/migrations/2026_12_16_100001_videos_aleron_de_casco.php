<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Pedido de Gerson (16-dic-2026): video de presentación (7 s, sin sonido) para cada alerón
 * de casco, primero en la galería. Copia el MP4 y su póster de database/seed-assets/videos
 * al disco público y crea el elemento de galería; la portada del catálogo no cambia.
 * Idempotente: si el producto ya tiene su video, no hace nada.
 */
return new class extends Migration
{
    /** slug del producto => nombre base del archivo. */
    private const VIDEOS = [
        'aleron-de-casco-agv-pista-gp-r-winter-test' => 'aleron-winter-test',
        'aleron-de-casco-agv-pista-gp-r-soleluna-2022' => 'aleron-soleluna-2022',
        'aleron-de-casco-agv-pista-gp-r-missano-2-2021' => 'aleron-misano-2-2021',
        'aleron-de-casco-agv-pista-gp-r-gp-rr-corsa-r' => 'aleron-gp-r-gp-rr-corsa-r',
        'aleron-de-casco-agv-pista-gp-r-joan-mir' => 'aleron-joan-mir',
    ];

    public function up(): void
    {
        $disco = Storage::disk('public');
        $origen = database_path('seed-assets/videos');

        foreach (self::VIDEOS as $slug => $base) {
            $producto = Product::withTrashed()->where('slug', $slug)->first();
            $video = "products/videos/$base.mp4";
            if (! $producto || $producto->images()->where('url', $video)->exists()) {
                continue;
            }

            $disco->put($video, file_get_contents("$origen/$base.mp4"));
            $disco->put("products/videos/$base-poster.jpg", file_get_contents("$origen/$base-poster.jpg"));

            // Va primero: corre una posición todo lo demás.
            $producto->images()->increment('sort_order');
            $producto->images()->create([
                'url' => $video,
                'poster_url' => "products/videos/$base-poster.jpg",
                'sort_order' => 0,
                'is_primary' => false,
                'with_sound' => false,
            ]);
        }
    }

    public function down(): void
    {
        // No se borra automáticamente: el video se quita desde el panel.
    }
};
