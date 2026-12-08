<?php

namespace Tests\Feature;

use App\Models\PopupLead;
use App\Models\WhatsappEnvio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Campaña NAVIDAD20 por WhatsApp Cloud API a los contactos del popup. */
class WhatsappCampanaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-04 12:00:00');
        config(['whatsapp.token' => 't', 'whatsapp.phone_id' => '111', 'whatsapp.waba_id' => '222']);
    }

    private function lead(array $datos = []): PopupLead
    {
        return PopupLead::create(array_merge([
            'email' => Str::random(8).'@gmail.com', 'whatsapp' => '+591 7'.random_int(1000000, 9999999),
            'locale' => 'es', 'consent' => true, 'consent_at' => now(), 'percent' => 5,
        ], $datos));
    }

    private function fakeMeta(array $aprobadas = ['es', 'en', 'pt']): void
    {
        $data = array_map(fn ($i) => ['name' => 'fms_navidad20_cupon', 'language' => $i, 'status' => 'APPROVED'], $aprobadas);
        Http::fake([
            'graph.facebook.com/*/222/message_templates*' => Http::response(['data' => $data]),
            'graph.facebook.com/*/111/messages' => Http::sequence()->whenEmpty(Http::response(['messages' => [['id' => 'wamid.X']]])),
        ]);
    }

    public function test_envia_solo_a_contactos_validos_y_una_sola_vez(): void
    {
        $this->fakeMeta();
        $ok = $this->lead();
        $this->lead(['consent' => false]);
        $this->lead(['unsubscribed_at' => now()]);
        $this->lead(['whatsapp' => '7123456']); // sin código de país
        $this->lead(['whatsapp' => $ok->whatsapp]); // duplicado

        $this->artisan('whatsapp:campana navidad20')->assertSuccessful();
        $this->artisan('whatsapp:campana navidad20')->assertSuccessful();

        $this->assertSame(1, WhatsappEnvio::where('estado', 'enviado')->count());
        Http::assertSentCount(1 + 2); // 1 mensaje + 2 consultas de plantilla
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111/messages')
            && $r['to'] === preg_replace('/\D/', '', $ok->whatsapp)
            && $r['template']['name'] === 'fms_navidad20_cupon'
            && $r['template']['language']['code'] === 'es');
    }

    public function test_sin_plantilla_aprobada_no_envia_ese_idioma(): void
    {
        $this->fakeMeta(['es']);
        $this->lead(['locale' => 'en']);
        $this->lead(['locale' => 'es']);

        $this->artisan('whatsapp:campana navidad20')->assertSuccessful();

        $this->assertSame(['es'], WhatsappEnvio::pluck('idioma')->all());
    }

    public function test_simular_no_llama_a_meta_y_respeta_el_limite(): void
    {
        Http::fake();
        $this->lead();
        $this->lead();
        $this->lead();

        $this->artisan('whatsapp:campana navidad20 --simular --limite=2')
            ->expectsOutputToContain('enviados: 2')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(0, WhatsappEnvio::count());
    }

    public function test_no_envia_si_la_campana_vencio(): void
    {
        $this->fakeMeta();
        $this->lead();
        $this->travelTo('2026-12-11 08:00:00');

        $this->artisan('whatsapp:campana navidad20')->assertFailed();
        $this->assertSame(0, WhatsappEnvio::count());
    }

    public function test_crea_las_plantillas_que_faltan(): void
    {
        Http::fake([
            'graph.facebook.com/*/222/message_templates*' => Http::sequence()
                ->push(['data' => [['name' => 'fms_navidad20_cupon', 'language' => 'es', 'status' => 'PENDING']]])
                ->push(['id' => '1'])->push(['id' => '2'])
                ->push(['data' => []]),
        ]);

        $this->artisan('whatsapp:campana navidad20 --plantillas')->assertSuccessful();

        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['language'] === 'en' && $r['category'] === 'MARKETING');
        Http::assertNotSent(fn ($r) => $r->method() === 'POST' && $r['language'] === 'es');
        // Meta no acepta "pt": el portugués se crea como pt_BR.
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['language'] === 'pt_BR');
        Http::assertNotSent(fn ($r) => $r->method() === 'POST' && $r['language'] === 'pt');
    }

    public function test_portugues_aprobado_como_pt_br_se_envia_con_ese_codigo(): void
    {
        $this->fakeMeta(['es', 'pt_BR']);
        $this->lead(['locale' => 'pt']);

        $this->artisan('whatsapp:campana navidad20')->assertSuccessful();

        $this->assertSame(['pt'], WhatsappEnvio::where('estado', 'enviado')->pluck('idioma')->all());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/111/messages')
            && $r['template']['language']['code'] === 'pt_BR');
    }
}
