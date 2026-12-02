<?php

namespace Tests\Feature;

use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerHeroCamaleonTest extends TestCase
{
    use RefreshDatabase;

    private function migracion(): object
    {
        return require database_path('migrations/2026_12_02_100001_banner_hero_video_camaleon.php');
    }

    public function test_reemplaza_el_video_del_hero_y_es_idempotente(): void
    {
        Storage::fake('public');
        $banner = Banner::create([
            'title' => 'VSL', 'position' => 'hero', 'media_type' => 'video', 'is_active' => true,
            'video_path' => 'banners/videos/vsl-bf2-720.mp4', 'video_mobile_path' => 'banners/videos/vsl-bf2-480.mp4',
            'poster_path' => 'banners/posters/vsl-bf2-poster.jpg', 'video_with_sound' => true,
            'link_url' => '/black-friday', 'button_text' => 'Ver ofertas Black Friday',
        ]);

        $this->migracion()->up();
        $banner->refresh();

        $this->assertSame('banners/videos/camaleon-hero-720.mp4', $banner->video_path);
        $this->assertSame('banners/videos/camaleon-hero-m.mp4', $banner->video_mobile_path);
        $this->assertSame('banners/posters/camaleon-hero-poster.jpg', $banner->poster_path);
        $this->assertFalse($banner->video_with_sound);
        $this->assertStringStartsWith('/catalog', $banner->link_url);
        Storage::disk('public')->assertExists('banners/videos/camaleon-hero-m.mp4');

        $this->migracion()->up(); // segunda vez: no cambia nada ni falla
        $this->assertSame(1, Banner::where('position', 'hero')->count());
    }

    public function test_sin_banner_de_video_no_hace_nada(): void
    {
        Storage::fake('public');
        $this->migracion()->up();
        $this->assertSame(0, Banner::count());
    }
}
