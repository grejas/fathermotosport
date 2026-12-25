<?php

namespace Tests\Feature;

use App\Mail\CuponClienteMail;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CuponNavidadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['mail.dominios_prueba' => []]);
        $fin = now()->addHours(48);
        Coupon::create(['code' => 'NAVIDAD5', 'type' => 'fixed', 'value' => 5, 'minimum_amount' => 50, 'used_count' => 0,
            'start_date' => now()->subMinute(), 'end_date' => $fin, 'expires_at' => $fin, 'is_active' => true]);
    }

    private function pedido(string $email, string $pago, int $diasAtras, bool $whatsapp = false, string $locale = 'es'): Order
    {
        $address = Address::create(['full_name' => 'Ana Pérez', 'phone' => '5588109111', 'country' => 'México', 'city' => 'CDMX', 'state' => 'CDMX', 'address_line' => 'Calle 1']);
        $order = Order::create(['address_id' => $address->id, 'guest_email' => $email, 'status' => $pago === 'paid' ? 'processing' : 'pending',
            'subtotal' => 100, 'discount' => 0, 'shipping' => 0, 'tax' => 0, 'total' => 100, 'payment_status' => $pago,
            'shipping_status' => 'pending', 'payment_method' => 'stripe', 'country' => 'México', 'locale' => $locale]);
        $order->forceFill(['created_at' => now()->subDays($diasAtras), 'whatsapp_recovery_sent_at' => $whatsapp ? now()->subDays($diasAtras) : null])->save();

        return $order;
    }

    public function test_pedidos_recientes_y_whatsapp_de_recuperacion_reciben_una_vez(): void
    {
        Mail::fake();
        $this->pedido('ana@cliente.com', 'paid', 10);
        $this->pedido('ana@cliente.com', 'paid', 40);                 // mismo cliente
        $this->pedido('luis@cliente.com', 'pending', 5);              // pidió sin pagar
        $this->pedido('eva@cliente.com', 'pending', 200, true, 'pt'); // viejo pero recibió WhatsApp
        $this->pedido('viejo@cliente.com', 'paid', 200);              // fuera de los 90 días
        $this->pedido('equipo@fathermotosport.com', 'paid', 3);       // interno

        $this->artisan('clientes:cupon-navidad --cupon=NAVIDAD5')->assertSuccessful();
        $this->artisan('clientes:cupon-navidad --cupon=NAVIDAD5')->assertSuccessful();

        Mail::assertSent(CuponClienteMail::class, 3);
        Mail::assertNotSent(CuponClienteMail::class, fn ($m) => $m->hasTo('viejo@cliente.com'));
        Mail::assertSent(CuponClienteMail::class, fn ($m) => $m->hasTo('ana@cliente.com')
            && $m->hasFrom(config('mail.ventas.address'))
            && str_contains($m->envelope()->subject, 'Feliz Navidad')
            && str_contains($m->render(), 'NAVIDAD5') && str_contains($m->render(), 'USD 5'));
        Mail::assertSent(CuponClienteMail::class, fn ($m) => $m->hasTo('eva@cliente.com') && str_contains($m->envelope()->subject, 'Feliz Natal'));
    }
}
