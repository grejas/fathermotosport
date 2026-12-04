<?php

namespace Tests\Feature;

use App\Filament\Resources\ReviewInvitationResource\Pages\ManageReviewInvitations;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewInvitation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pedido de reseña por WhatsApp a quien compró fuera de la web: el panel crea el enlace
 * y el mensaje; el cliente reseña una sola vez, sin cuenta, y queda pendiente de aprobar.
 */
class InvitacionResenaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@fathermotosport.com')->firstOrFail();
    }

    private function invitacion(array $extra = []): ReviewInvitation
    {
        $product = Product::factory()->create(['name' => 'Casco Prueba', 'price' => 100, 'sale_price' => null, 'weight' => 1]);

        return ReviewInvitation::create([
            'product_id' => $product->id,
            'customer_name' => 'juan pérez',
            'customer_country' => 'bo',
            'customer_phone' => '71234567',
            ...$extra,
        ]);
    }

    public function test_crea_enlace_y_mensaje_de_whatsapp(): void
    {
        $inv = $this->invitacion();

        $this->assertSame(24, strlen($inv->token));
        $this->assertSame('BO', $inv->customer_country);
        $this->assertStringEndsWith("/r/{$inv->token}", $inv->link());
        $this->assertStringContainsString('¡Hola, Juan!', $inv->mensaje());
        $this->assertStringContainsString('Casco Prueba', $inv->mensaje());
        $this->assertStringStartsWith('https://wa.me/59171234567?text=', $inv->enlaceWhatsapp());
        $this->assertTrue($inv->expires_at->between(now()->addDays(59), now()->addDays(61)));
    }

    public function test_mensaje_en_portugues_con_prefijo_en_el_enlace(): void
    {
        $inv = $this->invitacion(['locale' => 'pt', 'customer_country' => 'BR', 'customer_phone' => '+55 11 91234-5678']);

        $this->assertStringContainsString('/pt/r/', $inv->link());
        $this->assertStringContainsString('Olá, Juan!', $inv->mensaje());
        $this->assertStringStartsWith('https://wa.me/5511912345678?text=', $inv->enlaceWhatsapp());
    }

    public function test_el_cliente_resena_una_sola_vez_y_queda_pendiente(): void
    {
        $inv = $this->invitacion();

        $this->getJson("/api/v1/review-invitations/{$inv->token}")
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Juan')
            ->assertJsonPath('data.status', 'pendiente')
            ->assertJsonPath('data.product.name', 'Casco Prueba');

        $this->postJson("/api/v1/review-invitations/{$inv->token}", ['rating' => 5, 'comment' => 'Excelente casco, llegó perfecto.'])
            ->assertCreated()
            ->assertJsonPath('data.verified', true);

        $review = Review::where('review_invitation_id', $inv->id)->firstOrFail();
        $this->assertFalse($review->is_approved);
        $this->assertSame('Juan P.', $review->author_name);
        $this->assertSame('BO', $review->author_country);
        $this->assertNull($review->user_id);
        $this->assertNotNull($inv->fresh()->used_at);

        $this->postJson("/api/v1/review-invitations/{$inv->token}", ['rating' => 1])
            ->assertStatus(422)->assertJsonPath('code', 'already_reviewed');
        $this->assertSame(1, Review::where('product_id', $inv->product_id)->count());
        $this->getJson("/api/v1/review-invitations/{$inv->token}")->assertJsonPath('data.status', 'usada');
    }

    public function test_enlace_vencido_o_inexistente(): void
    {
        $inv = $this->invitacion();
        $inv->forceFill(['expires_at' => now()->subDay()])->save();

        $this->postJson("/api/v1/review-invitations/{$inv->token}", ['rating' => 5])
            ->assertStatus(422)->assertJsonPath('code', 'expired');
        $this->getJson('/api/v1/review-invitations/'.str_repeat('a', 24))->assertNotFound();
        $this->assertSame(0, Review::count() - Review::whereNull('review_invitation_id')->count());
    }

    public function test_valida_la_calificacion(): void
    {
        $inv = $this->invitacion();

        $this->postJson("/api/v1/review-invitations/{$inv->token}", ['rating' => 9])->assertStatus(422);
        $this->assertNull($inv->fresh()->used_at);
    }

    public function test_el_panel_crea_el_pedido_de_resena(): void
    {
        $product = Product::factory()->create(['name' => 'Guantes Prueba', 'price' => 50, 'sale_price' => null, 'weight' => 1]);
        $this->actingAs($this->admin());

        $this->get('/admin/review-invitations')->assertOk();

        Livewire::test(ManageReviewInvitations::class)
            ->callAction('create', data: [
                'product_id' => $product->id,
                'customer_name' => 'Ana Gómez',
                'customer_country' => 'MX',
                'locale' => 'es',
                'channel' => 'whatsapp',
            ])
            ->assertHasNoActionErrors();

        $inv = ReviewInvitation::where('product_id', $product->id)->firstOrFail();
        $this->assertSame($this->admin()->id, $inv->created_by);
        $this->assertSame('Ana G.', $inv->autor());
    }

    public function test_invitacion_con_cupon_marca_la_resena_como_incentivada(): void
    {
        $inv = $this->invitacion(['incentivized' => true]);

        $this->postJson("/api/v1/review-invitations/{$inv->token}", ['rating' => 4, 'comment' => 'Buen casco, la talla me quedó justa.'])
            ->assertCreated()
            ->assertJsonPath('data.incentivized', true)
            ->assertJsonPath('data.verified', true);

        $this->assertTrue(Review::firstOrFail()->incentivized);
    }

    public function test_invitacion_sin_cupon_no_marca_la_resena(): void
    {
        $inv = $this->invitacion();

        $this->postJson("/api/v1/review-invitations/{$inv->token}", ['rating' => 5, 'comment' => 'Excelente casco, llegó perfecto.'])
            ->assertCreated()
            ->assertJsonPath('data.incentivized', false);
    }
}
