<?php

namespace Tests\Feature;

use App\Filament\Resources\PostResource\Pages\CreatePost;
use App\Filament\Resources\PostResource\Pages\EditPost;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Artículos del blog con traducción escrita a mano (translations) y sin ella. */
class PostTraduccionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function crearPost(array $extra = []): Post
    {
        return Post::create(array_merge([
            'title' => 'Cómo cambiar el alerón',
            'slug' => 'como-cambiar-el-aleron',
            'excerpt' => 'Resumen en español',
            'content' => '<p>Contenido en español</p>',
            'author_id' => User::query()->value('id'),
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ], $extra));
    }

    public function test_devuelve_la_traduccion_escrita_en_el_idioma_pedido(): void
    {
        $this->crearPost(['translations' => [
            'en' => ['title' => 'How to replace the spoiler', 'excerpt' => 'English summary', 'content' => '<p>English content</p>'],
        ]]);

        $this->getJson('/api/v1/posts/como-cambiar-el-aleron?locale=en')
            ->assertOk()
            ->assertJsonPath('data.title', 'How to replace the spoiler')
            ->assertJsonPath('data.content', '<p>English content</p>')
            ->assertJsonPath('data.translated', true);

        $this->getJson('/api/v1/posts/como-cambiar-el-aleron', ['X-Locale' => 'en'])
            ->assertJsonPath('data.title', 'How to replace the spoiler');
    }

    public function test_sin_traduccion_devuelve_el_espanol_y_avisa_que_no_esta_traducido(): void
    {
        $this->crearPost();

        $this->getJson('/api/v1/posts/como-cambiar-el-aleron?locale=pt')
            ->assertOk()
            ->assertJsonPath('data.title', 'Cómo cambiar el alerón')
            ->assertJsonPath('data.translated', false);
    }

    public function test_en_espanol_siempre_el_original(): void
    {
        $this->crearPost(['translations' => ['en' => ['title' => 'X', 'content' => 'Y']]]);

        $this->getJson('/api/v1/posts/como-cambiar-el-aleron')
            ->assertJsonPath('data.title', 'Cómo cambiar el alerón')
            ->assertJsonPath('data.translated', true);

        $this->getJson('/api/v1/posts?locale=en')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'X');
    }

    public function test_el_panel_guarda_y_muestra_las_traducciones(): void
    {
        $this->actingAs(User::where('email', 'admin@fathermotosport.com')->firstOrFail());

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Guía de tallas',
                'slug' => 'guia-de-tallas',
                'content' => '<p>Contenido</p>',
                'status' => 'published',
                'translations.en.title' => 'Size guide',
                'translations.en.content' => '<p>Content</p>',
                'translations.pt.title' => 'Guia de tamanhos',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'guia-de-tallas')->firstOrFail();
        $this->assertSame('Size guide', $post->translations['en']['title']);
        $this->assertSame('<p>Content</p>', $post->translations['en']['content']);
        $this->assertTrue($post->tieneTraduccion('en'));
        // Portugués sin contenido: la web lo seguirá traduciendo automáticamente.
        $this->assertFalse($post->tieneTraduccion('pt'));

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->assertFormSet(['translations.en.title' => 'Size guide'])
            ->fillForm(['translations.en.title' => 'Helmet size guide'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Helmet size guide', $post->fresh()->translations['en']['title']);
        $this->getJson('/api/v1/posts/guia-de-tallas?locale=en')->assertJsonPath('data.title', 'Helmet size guide');
    }

    public function test_titulo_y_descripcion_para_google_por_idioma(): void
    {
        $this->crearPost(['translations' => [
            'es' => ['seo_title' => 'Título SEO', 'seo_description' => 'Descripción SEO'],
            'en' => ['seo_title' => 'SEO title'],
        ]]);

        $this->getJson('/api/v1/posts/como-cambiar-el-aleron')
            ->assertJsonPath('data.title', 'Cómo cambiar el alerón')
            ->assertJsonPath('data.seo_title', 'Título SEO')
            ->assertJsonPath('data.seo_description', 'Descripción SEO');

        $this->getJson('/api/v1/posts/como-cambiar-el-aleron?locale=en')
            ->assertJsonPath('data.seo_title', 'SEO title')
            ->assertJsonPath('data.seo_description', null)
            // Sin título ni contenido en inglés, sigue contando como no traducido.
            ->assertJsonPath('data.translated', false);
    }
}
