<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\User;
use App\Observers\OrderPushObserver;
use App\Services\Push\WebPush;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificacionesPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $claves = WebPush::generarClaves();
        config([
            'services.webpush.public_key' => $claves['public'],
            'services.webpush.private_key' => $claves['private'],
        ]);
        $this->app->forgetInstance(WebPush::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@fathermotosport.com')->firstOrFail();
    }

    /** Suscripción con claves reales de navegador (P-256), como la manda el celular. */
    private function suscripcionDeNavegador(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array
    {
        $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $ec = openssl_pkey_get_details($k)['ec'];

        return [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => WebPush::b64e("\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT)),
                'auth' => WebPush::b64e(random_bytes(16)),
            ],
        ];
    }

    public function test_el_panel_es_instalable_y_carga_el_script_de_push(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee('/admin.webmanifest', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('/admin-push.js', false)
            ->assertSee(config('services.webpush.public_key'), false)
            ->assertSee('Notificaciones en este dispositivo');

        $this->assertFileExists(public_path('admin.webmanifest'));
        $this->assertFileExists(public_path('admin-sw.js'));
        $this->assertFileExists(public_path('admin-icons/icon-192.png'));
    }

    public function test_el_personal_activa_y_desactiva_su_dispositivo(): void
    {
        $sub = $this->suscripcionDeNavegador();

        $this->actingAs($this->admin())->postJson('/admin/push/suscribir', $sub)->assertOk();
        $this->actingAs($this->admin())->postJson('/admin/push/suscribir', $sub)->assertOk(); // idempotente
        $this->assertSame(1, PushSubscription::count());

        $this->actingAs($this->admin())->postJson('/admin/push/baja', ['endpoint' => $sub['endpoint']])->assertOk();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_el_boton_probar_envia_solo_a_mis_dispositivos(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $this->actingAs($this->admin())->postJson('/admin/push/suscribir', $this->suscripcionDeNavegador())->assertOk();

        $this->actingAs($this->admin())->postJson('/admin/push/probar')
            ->assertOk()
            ->assertJson(['ok' => true, 'entregados' => 1]);
    }

    public function test_un_invitado_o_cliente_no_puede_suscribirse(): void
    {
        $this->postJson('/admin/push/suscribir', $this->suscripcionDeNavegador())->assertUnauthorized();

        $cliente = User::whereHas('role', fn ($q) => $q->where('slug', 'cliente'))->first()
            ?? User::factory()->create();
        if (! $cliente->isStaff()) {
            $this->actingAs($cliente)->postJson('/admin/push/suscribir', $this->suscripcionDeNavegador())->assertForbidden();
        }
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_pedido_nuevo_y_pagado_avisan_y_se_limpian_dispositivos_vencidos(): void
    {
        Http::fake([
            'fcm.googleapis.com/*' => Http::response('', 201),
            'web.push.apple.com/*' => Http::response('', 410),
        ]);

        $admin = $this->admin();
        $this->actingAs($admin)->postJson('/admin/push/suscribir', $this->suscripcionDeNavegador())->assertOk();
        $this->actingAs($admin)->postJson('/admin/push/suscribir', $this->suscripcionDeNavegador('https://web.push.apple.com/vencido'))->assertOk();

        $order = Order::create([
            'user_id' => $admin->id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'subtotal' => 349,
            'total' => 349,
            'country' => 'MX',
        ]);

        $this->assertSame(1, OrderPushObserver::avisar($order->id, 'nuevo'));
        $this->assertSame(1, PushSubscription::count(), 'el dispositivo con 410 se borra');

        Http::assertSent(function ($r) {
            return str_starts_with($r->url(), 'https://fcm.googleapis.com/')
                && $r->hasHeader('Content-Encoding', 'aes128gcm')
                && str_starts_with($r->header('Authorization')[0], 'vapid t=');
        });

        $this->assertSame(1, OrderPushObserver::avisar($order->id, 'pagado'));
        $this->assertStringContainsString('$349.00', OrderPushObserver::resumen($order->fresh()));
    }

    public function test_si_el_servicio_push_falla_el_pedido_se_crea_igual(): void
    {
        Http::fake(fn () => throw new \RuntimeException('sin red'));
        $this->actingAs($this->admin())->postJson('/admin/push/suscribir', $this->suscripcionDeNavegador())->assertOk();

        $order = Order::create(['status' => 'pending', 'payment_status' => 'pending', 'subtotal' => 10, 'total' => 10, 'country' => 'BO']);

        $this->assertSame(0, OrderPushObserver::avisar($order->id, 'nuevo'));
        $this->assertNotNull($order->fresh());
    }
}
