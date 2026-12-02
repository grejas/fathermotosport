<?php

use App\Models\Banner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Pedido de Gerson (2-dic-2026): terminado Black Friday, el video del hero pasa a ser
 * "Camaleón y cascos" (sin sonido, en bucle).
 *
 * Dos cortes del mismo video vertical (720x1280): uno 16:9 para escritorio y tablet
 * (el vertical centrado con los costados desenfocados) y uno 18:25 para celular
 * (recorte con logo, camaleón y casco completos). Más el póster 16:9.
 *
 * Actualiza el banner del hero con Eloquent: el modelo borra los archivos viejos del
 * disco, acomoda el índice del MP4 y avisa a la web para que el cambio se vea ya.
 * Idempotente: si el banner ya usa este video, no hace nada.
 */
return new class extends Migration
{
    private const VIDEO = 'banners/videos/camaleon-hero-720.mp4';

    private const VIDEO_MOVIL = 'banners/videos/camaleon-hero-m.mp4';

    private const POSTER = 'banners/posters/camaleon-hero-poster.jpg';

    public function up(): void
    {
        $banner = Banner::query()->where('position', 'hero')->where('media_type', 'video')
            ->orderBy('sort_order')->orderBy('id')->first();
        if (! $banner || $banner->video_path === self::VIDEO) {
            return;
        }

        $disco = Storage::disk('public');
        $origen = database_path('seed-assets/banners');
        $disco->put(self::VIDEO, file_get_contents($origen.'/camaleon-hero-720.mp4'));
        $disco->put(self::VIDEO_MOVIL, file_get_contents($origen.'/camaleon-hero-m.mp4'));
        $disco->put(self::POSTER, file_get_contents($origen.'/camaleon-hero-poster.jpg'));

        $banner->update([
            'title' => 'Colección de cascos de competición',
            'video_path' => self::VIDEO,
            'video_mobile_path' => self::VIDEO_MOVIL,
            'poster_path' => self::POSTER,
            'video_with_sound' => false,
            // Black Friday terminó: el botón lleva al catálogo.
            'link_url' => '/catalog?utm_source=web&utm_medium=hero_video&utm_campaign=camaleon_cascos',
            'button_text' => 'Ver colección de cascos',
        ]);
    }

    public function down(): void
    {
        // No se revierte automáticamente: el video se cambia desde el panel.
    }
};
