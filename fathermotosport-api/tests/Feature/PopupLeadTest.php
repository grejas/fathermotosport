<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\PopupLead;
use App\Services\CouponService;
use App\Services\PopupLeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Popup de la web: email a cambio de un cupón de 5 o 10 % (ruleta), un solo uso, sin dueño.
 */
class PopupLeadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Las pruebas de canje necesitan un giro con premio: sin el 0 («gracias por participar»).
        config(['popup.weights' => [5 => 90, 10 => 10]]);
    }

    private function tokenRuleta(string $clave = 'test'): string
    {
        return $this->postJson('/api/v1/popup/spin', ['device' => $clave])->assertOk()->json('token');
    }

    private function enviar(array $datos = [], string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/v1/popup/lead', array_merge([
            'email' => 'cliente@gmail.com',
            'whatsapp' => '+52 55 1234 5678',
            'country' => 'mx',
            'locale' => 'es',
            'consent' => true,
            'spin_token' => $this->tokenRuleta(),
            'source' => ['utm_source' => 'tiktok', 'page' => '/catalog'],
        ], $datos));
    }

    public function test_sin_pais_no_se_canjea_el_premio(): void
    {
        $this->enviar(['country' => null])->assertStatus(422)->assertJsonValidationErrors('country');
        $this->enviar(['country' => ''], '10.0.0.2')->assertStatus(422)->assertJsonValidationErrors('country');
        $this->assertSame(0, \App\Models\PopupLead::count());
    }

    public function test_entrega_un_cupon_valido_de_5_o_10(): void
    {
        $res = $this->enviar()->assertCreated()->assertJsonPath('status', 'new');

        $this->assertMatchesRegularExpression('/^WEB-[A-Z0-9]{6}$/', $res->json('code'));
        $this->assertContains($res->json('percent'), [5, 10]);

        $cupon = Coupon::where('code', $res->json('code'))->firstOrFail();
        $this->assertSame('percentage', $cupon->type);
        $this->assertSame(1, $cupon->max_uses);
        $this->assertNull($cupon->user_id, 'Debe servir en compras sin cuenta');
        $this->assertTrue($cupon->isValid());
        $this->assertTrue($cupon->expires_at->between(now()->addDays(6), now()->addDays(8)));

        $lead = PopupLead::firstOrFail();
        $this->assertSame('MX', $lead->country);
        $this->assertSame('tiktok', $lead->source['utm_source']);
        $this->assertTrue($lead->consent);
        $this->assertNotSame('10.0.0.1', $lead->ip_hash, 'No se guarda la IP en claro');
    }

    public function test_el_cupon_sirve_sin_sesion_en_la_validacion(): void
    {
        $code = $this->enviar()->json('code');

        $this->postJson('/api/v1/coupons/validate', ['code' => $code, 'amount' => 200])
            ->assertOk()
            ->assertJsonPath('valid', true);
    }

    public function test_mismo_email_recibe_el_mismo_cupon_y_no_otro_porcentaje(): void
    {
        $primero = $this->enviar(['email' => 'Cliente@Gmail.com'])->json();
        $segundo = $this->enviar(['email' => 'cliente@gmail.com'])->assertOk()->json();

        $this->assertSame('existing', $segundo['status']);
        $this->assertSame($primero['code'], $segundo['code']);
        $this->assertSame($primero['percent'], $segundo['percent']);
        $this->assertSame(1, PopupLead::count());
    }

    public function test_si_ya_uso_su_cupon_no_recibe_otro(): void
    {
        $code = $this->enviar()->json('code');
        Coupon::where('code', $code)->update(['used_count' => 1]);

        $this->enviar()->assertStatus(409)->assertJsonPath('status', 'already_used');
        $this->assertSame(1, Coupon::where('code', 'like', 'WEB-%')->count());
    }

    public function test_limite_de_registros_nuevos_por_ip(): void
    {
        config(['popup.max_per_ip_per_day' => 2]);

        $this->enviar(['email' => 'a@gmail.com'])->assertCreated();
        $this->enviar(['email' => 'b@gmail.com'])->assertCreated();
        $this->enviar(['email' => 'c@gmail.com'])->assertStatus(429)->assertJsonPath('status', 'limited');
        $this->enviar(['email' => 'd@gmail.com'], '10.0.0.2')->assertCreated();
    }

    public function test_exige_consentimiento_y_rechaza_bots(): void
    {
        $this->enviar(['consent' => false])->assertUnprocessable();
        $this->enviar(['website' => 'http://spam'])->assertUnprocessable();
        $this->enviar(['email' => 'no-es-email'])->assertUnprocessable();
        $this->assertSame(0, PopupLead::count());
    }

    public function test_los_pesos_respetan_los_porcentajes_configurados(): void
    {
        config(['popup.weights' => [25 => 1]]);
        $this->assertSame(25, app(PopupLeadService::class)->sortearPorcentaje());

        config(['popup.weights' => [5 => 90, 10 => 10]]);
        $vistos = [];
        for ($i = 0; $i < 400; $i++) {
            $vistos[app(PopupLeadService::class)->sortearPorcentaje()] = true;
        }
        $this->assertEqualsCanonicalizing([5, 10], array_keys($vistos));
    }

    public function test_cupon_del_popup_tiene_prefijo_propio(): void
    {
        $cupon = app(CouponService::class)->generatePopupCoupon(15, 7);
        $this->assertStringStartsWith('WEB-', $cupon->code);
        $this->assertEquals(15, $cupon->value);
    }

    public function test_default_odds_are_45_sin_premio_50_y_5(): void
    {
        // Lo que trae config/popup.php sin POPUP_WEIGHTS en el entorno.
        $pesos = (require base_path('config/popup.php'))['weights'];
        $this->assertSame([0 => 45, 5 => 50, 10 => 5], $pesos);
        config(['popup.weights' => $pesos]);

        // 20.000 sorteos: cada premio cae cerca de su probabilidad.
        $conteo = array_fill_keys([0, 5, 10], 0);
        $servicio = app(PopupLeadService::class);
        for ($i = 0; $i < 20000; $i++) {
            $conteo[$servicio->sortearPorcentaje()]++;
        }
        $this->assertEqualsWithDelta(0.45, $conteo[0] / 20000, 0.015);
        $this->assertEqualsWithDelta(0.50, $conteo[5] / 20000, 0.015);
        $this->assertEqualsWithDelta(0.05, $conteo[10] / 20000, 0.01);
    }

    public function test_el_giro_sin_premio_no_entrega_cupon(): void
    {
        config(['popup.weights' => [0 => 1]]);
        $giro = $this->postJson('/api/v1/popup/spin', ['device' => 'sin-premio'])->assertOk()->json();
        $this->assertSame(0, $giro['percent']);

        $this->enviar(['spin_token' => $giro['token']])->assertStatus(422)->assertJsonPath('status', 'no_prize');
        $this->assertSame(0, PopupLead::count());
        $this->assertSame(0, Coupon::count());
    }

    public function test_la_ruleta_repite_el_resultado_y_el_canje_exige_token_y_whatsapp(): void
    {
        $a = $this->postJson('/api/v1/popup/spin', ['device' => 'abc'])->assertOk()->json();
        $b = $this->postJson('/api/v1/popup/spin', ['device' => 'abc'])->assertOk()->json();
        $this->assertSame($a['percent'], $b['percent']);

        $this->enviar(['spin_token' => 'falso'])->assertStatus(422)->assertJsonPath('status', 'spin_required');
        $this->enviar(['whatsapp' => ''])->assertUnprocessable();
        $this->enviar(['spin_token' => $a['token']])->assertCreated()->assertJsonPath('percent', $a['percent']);
    }
}
