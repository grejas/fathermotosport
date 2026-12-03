<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TraduccionesProductoTest extends TestCase
{
    use RefreshDatabase;

    private function producto(): Product
    {
        $this->seed(DatabaseSeeder::class);
        $p = Product::factory()->create([
            'name' => 'Casco Prueba Negro',
            'description' => '<p>Descripción en español</p>',
            'specs' => ['Calota:' => 'Poliamida'],
            'is_active' => true,
        ]);
        $p->update(['translations' => [
            'en' => ['name' => 'Test Helmet Black', 'description' => '<p>English description</p>', 'specs' => ['Shell:' => 'Polyamide']],
            'pt' => ['name' => 'Capacete Teste Preto'],
        ]]);

        return $p;
    }

    public function test_devuelve_el_idioma_pedido_por_cabecera_o_parametro(): void
    {
        $p = $this->producto();

        $this->getJson("/api/v1/products/{$p->slug}")
            ->assertJsonPath('data.name', 'Casco Prueba Negro');

        $this->withHeader('X-Locale', 'en')->getJson("/api/v1/products/{$p->slug}")
            ->assertJsonPath('data.name', 'Test Helmet Black')
            ->assertJsonPath('data.description', '<p>English description</p>')
            ->assertJsonPath('data.specs', ['Shell:' => 'Polyamide']);

        // Portugués sin descripción traducida: cae al español, campo por campo.
        $this->flushHeaders()->getJson("/api/v1/products/{$p->slug}?locale=pt")
            ->assertJsonPath('data.name', 'Capacete Teste Preto')
            ->assertJsonPath('data.description', '<p>Descripción en español</p>');
    }

    public function test_el_listado_tambien_sale_traducido(): void
    {
        $p = $this->producto();

        $nombres = collect($this->getJson('/api/v1/products?locale=en&per_page=100')->json('data'))->pluck('name');
        $this->assertContains('Test Helmet Black', $nombres);
        $this->assertSame('Casco Prueba Negro', $p->fresh()->name);
    }
}
