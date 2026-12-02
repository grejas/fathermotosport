<?php

use App\Models\Banner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Corrige 2026_12_02_100001: aquella migración tomó el primer banner de video del hero por
 * orden, que era uno inactivo (id 5), y no el que la web muestra. Esta apunta al banner
 * ACTIVO del hero. Los archivos ya están en el disco; se vuelven a escribir por si faltan.
 * Idempotente.
 */
return new class extends Migration
{
    private const VIDEO = 'banners/videos/camaleon-hero-720.mp4';

    private const VIDEO_MOVIL = 'banners/videos/camaleon-hero-m.mp4';

    private const POSTER = 'banners/posters/camaleon-hero-poster.jpg';

    public function up(): void
    {
        $banner = Banner::query()->active()->position('hero')->where('media_type', 'video')
            ->orderBy('sort_order')->orderBy('id')->first();
        if (! $banner || $banner->video_path === self::VIDEO) {
            return;
        }

        $disco = Storage::disk('public');
        $origen = database_path('seed-assets/banners');
        foreach ([self::VIDEO => 'camaleon-hero-720.mp4', self::VIDEO_MOVIL => 'camaleon-hero-m.mp4', self::POSTER => 'camaleon-hero-poster.jpg'] as $destino => $archivo) {
            if (! $disco->exists($destino)) {
                $disco->put($destino, file_get_contents($origen.'/'.$archivo));
            }
        }

        $banner->update([
            'title' => 'Colección de cascos de competición',
            'video_path' => self::VIDEO,
            'video_mobile_path' => self::VIDEO_MOVIL,
            'poster_path' => self::POSTER,
            'video_with_sound' => false,
            'link_url' => '/catalog?utm_source=web&utm_medium=hero_video&utm_campaign=camaleon_cascos',
            'button_text' => 'Ver colección de cascos',
        ]);
    }

    public function down(): void
    {
        // No se revierte automáticamente: el video se cambia desde el panel.
    }
};
