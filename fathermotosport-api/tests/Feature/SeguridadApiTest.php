<?php

namespace Tests\Feature;

use App\Filament\Resources\UpsellRuleResource;
use App\Mail\ResetPasswordMail;
use App\Models\EmailVerificationCode;
use App\Models\Role;
use App\Models\User;
use App\Services\ResolverMx;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Arreglos de la revisión de seguridad de la API (dic-2026): límites por IP en el
 * checkout, intentos del código de 6 dígitos, respuestas que no revelan qué correos
 * tienen cuenta, cierre de otras sesiones al cambiar contraseña o correo, cabeceras y
 * acceso al recurso de venta cruzada del panel.
 */
class SeguridadApiTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'nuevo.cliente@gmail.com';

    private const CLAVE = 'Segura#2026';

    private int $ip = 1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Http::fake(['www.google.com/recaptcha/*' => Http::response(['success' => true])]);
        $this->app->instance(ResolverMx::class, new class extends ResolverMx
        {
            public function tieneMx(string $dominio): bool
            {
                return true;
            }
        });
    }

    /** Cada petición desde otra IP, para probar el límite por correo sin chocar con el de IP. */
    private function otraIp(): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.($this->ip++)]);
    }

    private function cliente(string $email = 'cliente@gmail.com'): User
    {
        return User::create([
            'role_id' => Role::where('slug', 'cliente')->firstOrFail()->id,
            'first_name' => 'Cliente', 'last_name' => 'Test', 'email' => $email,
            'password' => Hash::make(self::CLAVE), 'status' => 'active', 'email_verified_at' => now(),
        ]);
    }

    private function registrar(string $codigo)
    {
        return $this->otraIp()->postJson('/api/v1/auth/verify-and-register', [
            'email' => self::EMAIL, 'code' => $codigo, 'first_name' => 'Nuevo', 'last_name' => 'Cliente',
            'country' => 'BO', 'phone' => '+591 76543210', 'adult_confirmed' => true,
            'password' => self::CLAVE, 'password_confirmation' => self::CLAVE,
        ]);
    }

    private function pedirCodigo(): string
    {
        $this->otraIp()->postJson('/api/v1/auth/send-verification-code', [
            'email' => self::EMAIL, 'recaptcha_token' => 'ok',
        ])->assertOk();

        return EmailVerificationCode::where('email', self::EMAIL)->latest('id')->firstOrFail()->code;
    }

    private function codigoErroneo(string $codigo): string
    {
        return $codigo === '111111' ? '222222' : '111111';
    }

    // 1. Límites por IP ------------------------------------------------------------

    public function test_crear_pedidos_tiene_limite_de_10_por_minuto_y_por_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/orders', [])->assertStatus(422);
        }
        $this->postJson('/api/v1/orders', [])->assertStatus(429);
        // PayPal Express comparte el límite de pedidos.
        $this->postJson('/api/v1/orders/paypal-express', [])->assertStatus(429);

        // Otra IP no se ve afectada.
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->postJson('/api/v1/orders', [])->assertStatus(422);
    }

    public function test_validar_cupones_tiene_limite_de_20_por_minuto_y_por_ip(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->assertNotSame(429, $this->postJson('/api/v1/coupons/validate', ['code' => 'NOEXISTE'.$i])->status());
        }
        $this->postJson('/api/v1/coupons/validate', ['code' => 'OTRO'])->assertStatus(429);
    }

    public function test_escrituras_del_carrito_tienen_limite_por_ip(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->assertNotSame(429, $this->deleteJson('/api/v1/cart')->status());
        }
        $this->postJson('/api/v1/cart/items', [])->assertStatus(429);
        // La lectura del carrito no lleva este límite.
        $this->assertNotSame(429, $this->getJson('/api/v1/cart')->status());
    }

    // 2. Código de 6 dígitos ---------------------------------------------------------

    public function test_el_codigo_se_invalida_tras_5_intentos_fallidos_por_correo(): void
    {
        $codigo = $this->pedirCodigo();
        $malo = $this->codigoErroneo($codigo);

        for ($i = 0; $i < 4; $i++) {
            $this->registrar($malo)->assertStatus(422)
                ->assertJsonPath('errors.code.0', 'El código es inválido o ha expirado.');
        }
        $this->registrar($malo)->assertStatus(422)
            ->assertJsonPath('errors.code.0', 'Demasiados intentos con este código. Pide un código nuevo.');

        // Ni el código correcto sirve ya, aunque llegue desde otra IP.
        $this->registrar($codigo)->assertStatus(422);
        $this->assertDatabaseMissing('users', ['email' => self::EMAIL]);

        // Un código nuevo empieza de cero y funciona.
        $nuevo = $this->pedirCodigo();
        $this->registrar($this->codigoErroneo($nuevo))->assertStatus(422);
        $this->registrar($nuevo)->assertCreated();
        $this->assertDatabaseHas('users', ['email' => self::EMAIL]);
    }

    public function test_menos_de_5_fallos_no_bloquean_el_codigo_correcto(): void
    {
        $codigo = $this->pedirCodigo();
        for ($i = 0; $i < 4; $i++) {
            $this->registrar($this->codigoErroneo($codigo))->assertStatus(422);
        }
        $this->registrar($codigo)->assertCreated();
    }

    public function test_la_verificacion_del_correo_de_la_cuenta_tambien_cuenta_intentos(): void
    {
        $user = $this->cliente('sinverificar@gmail.com');
        $user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/v1/user/email/send-code')->assertOk();
        $codigo = EmailVerificationCode::where('email', $user->email)->latest('id')->firstOrFail()->code;

        // 5 por minuto y por usuario en la ruta: se avanza el reloj para llegar a 5 fallos.
        for ($i = 0; $i < 5; $i++) {
            $this->travel(61)->seconds();
            $this->postJson('/api/v1/user/email/verify', ['code' => $this->codigoErroneo($codigo)])->assertStatus(422);
        }
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/user/email/verify', ['code' => $codigo])->assertStatus(422);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    // 3. No revelar qué correos tienen cuenta ----------------------------------------

    public function test_olvide_mi_contrasena_responde_igual_exista_o_no_el_correo(): void
    {
        $this->cliente('existe@gmail.com');

        $existe = $this->otraIp()->postJson('/api/v1/auth/forgot-password', ['email' => 'existe@gmail.com']);
        $noExiste = $this->otraIp()->postJson('/api/v1/auth/forgot-password', ['email' => 'noexiste@gmail.com']);
        // Segundo pedido seguido para la cuenta que existe (Laravel lo frena): tampoco se nota.
        $repetido = $this->otraIp()->postJson('/api/v1/auth/forgot-password', ['email' => 'existe@gmail.com']);

        $existe->assertOk();
        $this->assertSame($existe->status(), $noExiste->status());
        $this->assertSame($existe->json(), $noExiste->json());
        $this->assertSame($existe->status(), $repetido->status());
        $this->assertSame($existe->json(), $repetido->json());

        Mail::assertSent(ResetPasswordMail::class, 1);
    }

    public function test_restablecer_responde_igual_con_correo_inexistente_que_con_enlace_invalido(): void
    {
        $this->cliente('existe@gmail.com');
        $datos = ['token' => 'falso', 'password' => self::CLAVE, 'password_confirmation' => self::CLAVE];

        $noExiste = $this->otraIp()->postJson('/api/v1/auth/reset-password', $datos + ['email' => 'noexiste@gmail.com']);
        $tokenMalo = $this->otraIp()->postJson('/api/v1/auth/reset-password', $datos + ['email' => 'existe@gmail.com']);

        $noExiste->assertStatus(422);
        $this->assertSame($tokenMalo->status(), $noExiste->status());
        $this->assertSame($tokenMalo->json(), $noExiste->json());
    }

    public function test_restablecer_con_enlace_valido_sigue_funcionando(): void
    {
        $user = $this->cliente('existe@gmail.com');
        $token = Password::createToken($user);

        $this->otraIp()->postJson('/api/v1/auth/reset-password', [
            'email' => 'existe@gmail.com', 'token' => $token,
            'password' => 'Nueva#Clave9', 'password_confirmation' => 'Nueva#Clave9',
        ])->assertOk();

        $this->assertTrue(Hash::check('Nueva#Clave9', $user->fresh()->password));
    }

    // 4. Cambio de contraseña o correo -------------------------------------------------

    public function test_cambiar_contrasena_cierra_las_demas_sesiones_y_conserva_la_actual(): void
    {
        $user = $this->cliente();
        $actual = $user->createToken('auth');
        $otro = $user->createToken('auth');

        $this->withToken($actual->plainTextToken)->putJson('/api/v1/user/password', [
            'current_password' => self::CLAVE,
            'password' => 'Nueva#Clave9', 'password_confirmation' => 'Nueva#Clave9',
        ])->assertOk();

        $this->assertNotNull(PersonalAccessToken::find($actual->accessToken->id));
        $this->assertNull(PersonalAccessToken::find($otro->accessToken->id));
    }

    public function test_cambiar_correo_cierra_las_demas_sesiones_y_conserva_la_actual(): void
    {
        $user = $this->cliente();
        $actual = $user->createToken('auth');
        $otro = $user->createToken('auth');

        $this->withToken($actual->plainTextToken)->putJson('/api/v1/user/email', [
            'current_password' => self::CLAVE, 'email' => 'nuevo.correo@gmail.com',
        ])->assertOk();

        $this->assertNotNull(PersonalAccessToken::find($actual->accessToken->id));
        $this->assertNull(PersonalAccessToken::find($otro->accessToken->id));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_un_cambio_rechazado_no_cierra_sesiones(): void
    {
        $user = $this->cliente();
        $actual = $user->createToken('auth');
        $user->createToken('auth');

        $this->withToken($actual->plainTextToken)->putJson('/api/v1/user/password', [
            'current_password' => 'incorrecta',
            'password' => 'Nueva#Clave9', 'password_confirmation' => 'Nueva#Clave9',
        ])->assertStatus(422);

        $this->assertSame(2, $user->tokens()->count());
    }

    public function test_la_contrasena_nueva_sigue_la_regla_del_registro(): void
    {
        $user = $this->cliente();
        $this->actingAs($user, 'sanctum');

        foreach (['solominusculas1!', 'SinSimbolo123', 'Sin#Numero', 'Co#1'] as $debil) {
            $this->putJson('/api/v1/user/password', [
                'current_password' => self::CLAVE, 'password' => $debil, 'password_confirmation' => $debil,
            ])->assertStatus(422)->assertJsonValidationErrors('password');
        }

        $this->putJson('/api/v1/user/password', [
            'current_password' => self::CLAVE, 'password' => 'Nueva#Clave9', 'password_confirmation' => 'Nueva#Clave9',
        ])->assertOk();
    }

    // 5. Cabeceras -------------------------------------------------------------------

    public function test_cabeceras_de_seguridad_en_la_api_y_sin_x_powered_by(): void
    {
        Route::get('/api/v1/prueba-cabeceras', fn () => response()->json(['ok' => true])->header('X-Powered-By', 'PHP/8.3'));

        $this->getJson('/api/v1/prueba-cabeceras')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_cabeceras_de_seguridad_en_respuestas_reales(): void
    {
        $this->getJson('/api/v1/store/settings')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
            ->assertHeader('Permissions-Policy');
    }

    // 6. Panel -----------------------------------------------------------------------

    public function test_venta_cruzada_del_panel_solo_para_admin_o_empleado(): void
    {
        $this->assertFalse(UpsellRuleResource::canAccess());

        $this->actingAs($this->cliente());
        $this->assertFalse(UpsellRuleResource::canAccess());

        $empleado = $this->cliente('empleado@fms.test');
        $empleado->forceFill(['role_id' => Role::where('slug', 'empleado')->firstOrFail()->id])->save();
        $this->actingAs($empleado->fresh());
        $this->assertTrue(UpsellRuleResource::canAccess());

        $admin = $this->cliente('admin@fms.test');
        $admin->forceFill(['role_id' => Role::where('slug', 'administrador')->firstOrFail()->id])->save();
        $this->actingAs($admin->fresh());
        $this->assertTrue(UpsellRuleResource::canAccess());
    }
}
