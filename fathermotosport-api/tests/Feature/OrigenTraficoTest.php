<?php

namespace Tests\Feature;

use App\Filament\Pages\OrigenTraficoPage;
use App\Models\Order;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Visitas con su origen (Google, Instagram, TikTok…) y la página "Origen del tráfico". */
class OrigenTraficoTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_la_visita_limpia(): void
    {
        $this->postJson('/api/v1/visits', [
            'channel' => 'redes_sociales', 'source' => 'Instagram', 'campaign' => '<b>bio</b>', 'landing' => '/es',
            'referrer' => 'l.instagram.com', 'device' => 'mobile', 'country' => 'mx', 'otro' => 'x',
        ])->assertNoContent();

        $v = Visit::sole();
        $this->assertSame(['redes_sociales', 'instagram', 'bio', 'MX', 'mobile', null],
            [$v->channel, $v->source, $v->campaign, $v->country, $v->device, $v->visitor_id]);
    }

    public function test_rechaza_canal_desconocido(): void
    {
        $this->postJson('/api/v1/visits', ['channel' => 'inventado', 'source' => 'x'])->assertUnprocessable();
        $this->assertSame(0, Visit::count());
    }

    public function test_limite_por_visitante_reenviado_por_la_web(): void
    {
        RateLimiter::clear('visita:1.2.3.4');
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/v1/visits', ['channel' => 'directo', 'source' => 'directo'], ['X-Visitor-Ip' => '1.2.3.4'])->assertNoContent();
        }
        $this->postJson('/api/v1/visits', ['channel' => 'directo', 'source' => 'directo'], ['X-Visitor-Ip' => '1.2.3.4'])->assertStatus(429);
        // Otro visitante (misma IP de Vercel) sigue pasando.
        $this->postJson('/api/v1/visits', ['channel' => 'directo', 'source' => 'directo'], ['X-Visitor-Ip' => '5.6.7.8'])->assertNoContent();
    }

    public function test_el_pedido_guarda_canal_y_primer_origen(): void
    {
        $this->assertSame(
            ['utm_source' => 'google', 'channel' => 'busqueda_organica', 'source' => 'google', 'first_source' => 'tiktok'],
            Order::origenLimpio(['utm_source' => 'google', 'channel' => 'busqueda_organica', 'source' => 'google', 'first_source' => 'tiktok', 'x' => 'y'])
        );
    }

    public function test_origen_de_pedidos_antiguos(): void
    {
        $this->assertSame('busqueda_pagada', OrigenTraficoPage::origenDePedido(['gclid' => 'a'])['canal']);
        $this->assertSame('redes_sociales', OrigenTraficoPage::origenDePedido(['utm_source' => 'instagram'])['canal']);
        $this->assertSame('directo', OrigenTraficoPage::origenDePedido(null)['fuente']);
        $this->assertSame('video', OrigenTraficoPage::origenDePedido(['utm_source' => 'YouTube'])['canal']);
    }

    public function test_la_pagina_muestra_canales_fuentes_y_ventas(): void
    {
        $this->seed(DatabaseSeeder::class);
        Visit::create(['channel' => 'busqueda_organica', 'source' => 'google', 'landing_path' => '/en/agv-pista-gp-r-spoiler', 'country' => 'US', 'device' => 'mobile']);
        Visit::create(['channel' => 'video', 'source' => 'youtube', 'campaign' => 'review-pista', 'country' => 'MX']);
        Visit::create(['channel' => 'redes_sociales', 'source' => 'tiktok']);

        $admin = User::where('email', 'admin@fathermotosport.com')->firstOrFail();
        $this->actingAs($admin)->get('/admin/origen-trafico')
            ->assertOk()
            ->assertSee('Búsqueda orgánica')
            ->assertSee('YouTube')
            ->assertSee('review-pista')
            ->assertSee('/en/agv-pista-gp-r-spoiler')
            ->assertSee('Generador de enlaces con UTM');
    }

    public function test_solo_administradores(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/admin/origen-trafico')->assertRedirect('/admin/login');
    }
}
