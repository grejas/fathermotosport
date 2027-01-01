<?php

namespace Tests\Feature;

use App\Mail\AnoNuevoClienteMail;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AnoNuevoClientesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['mail.dominios_prueba' => []]);
    }

    private function pedido(string $email, string $pago = 'paid', ?\DateTimeInterface $pagado = null, string $locale = 'es'): Order
    {
        $address = Address::create(['full_name' => 'Ana Pérez', 'phone' => '5588109111', 'country' => 'México', 'city' => 'CDMX', 'state' => 'CDMX', 'address_line' => 'Calle 1']);
        $order = Order::create(['address_id' => $address->id, 'guest_email' => $email, 'status' => 'processing',
            'subtotal' => 100, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 100, 'payment_status' => $pago,
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'México', 'locale' => $locale]);
        if ($pago === 'paid') {
            Payment::forceCreate(['order_id' => $order->id, 'amount' => 100, 'currency' => 'USD', 'status' => 'succeeded',
                'provider' => 'stripe', 'transaction_id' => 'pi_'.uniqid(), 'paid_at' => $pagado ?? now()->subDays(10)]);
        }

        return $order;
    }

    public function test_un_saludo_por_cliente_que_pago_en_3_meses_y_solo_una_vez(): void
    {
        Mail::fake();
        $this->pedido('ana@cliente.com');
        $this->pedido('ana@cliente.com', 'paid', now()->subDays(40));
        $this->pedido('tom@cliente.com', 'paid', now()->subDays(5), 'en');
        $this->pedido('vieja@cliente.com', 'paid', now()->subMonths(5));  // pagó hace más de 3 meses
        $this->pedido('eva@cliente.com', 'pending');                      // no pagó
        $this->pedido('equipo@fathermotosport.com');                      // interno

        $this->artisan('clientes:ano-nuevo --simular')->assertSuccessful();
        Mail::assertNothingSent();

        $this->artisan('clientes:ano-nuevo')->assertSuccessful();
        $this->artisan('clientes:ano-nuevo')->assertSuccessful();  // segunda corrida: nadie repite

        Mail::assertSent(AnoNuevoClienteMail::class, 2);
        Mail::assertSent(AnoNuevoClienteMail::class, fn ($m) => $m->hasTo('ana@cliente.com')
            && $m->hasFrom(config('mail.ventas.address'))
            && str_contains($m->envelope()->subject, 'Feliz Año Nuevo, Ana')
            && str_contains($m->render(), 'utm_campaign=ano_nuevo_2027'));
        Mail::assertSent(AnoNuevoClienteMail::class, fn ($m) => $m->hasTo('tom@cliente.com')
            && str_contains($m->envelope()->subject, 'Happy New Year'));
    }

    public function test_muestra_solo_a_correo_del_equipo(): void
    {
        Mail::fake();
        $this->pedido('ana@cliente.com');

        $this->artisan('clientes:ano-nuevo --prueba=ana@cliente.com')->assertFailed();
        Mail::assertNothingSent();

        $this->artisan('clientes:ano-nuevo --prueba=ventas@fathermotosport.com')->assertSuccessful();
        Mail::assertSent(AnoNuevoClienteMail::class, fn ($m) => $m->hasTo('ventas@fathermotosport.com'));
        Mail::assertSent(AnoNuevoClienteMail::class, 1);
    }

    public function test_con_cupon_lo_muestra_y_sin_cupon_vigente_no_envia(): void
    {
        Mail::fake();
        $this->pedido('ana@cliente.com');

        $this->artisan('clientes:ano-nuevo --cupon=NOEXISTE')->assertFailed();
        Mail::assertNothingSent();

        Coupon::forceCreate(['code' => 'ANONUEVO5', 'type' => 'percentage', 'value' => 5, 'minimum_amount' => 0,
            'used_count' => 0, 'is_active' => true, 'start_date' => now()->subMinute(),
            'end_date' => now()->addDays(2), 'expires_at' => now()->addDays(2)]);

        $this->artisan('clientes:ano-nuevo --cupon=anonuevo5')->assertSuccessful();
        Mail::assertSent(AnoNuevoClienteMail::class, fn ($m) => $m->hasTo('ana@cliente.com')
            && str_contains($m->render(), 'ANONUEVO5')
            && str_contains($m->render(), '5 % de descuento'));
    }
}
