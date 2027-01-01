<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PaymentController;
use App\Mail\OrderConfirmedMail;
use App\Mail\OrderReceivedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreConfig;
use App\Services\Payments\ManualPaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Transferencia SEPA, USDT (TRC20 / BEP20) y BTC: el cliente paga por fuera con un monto
 * cotizado en vivo, y el equipo confirma el ingreso desde el panel.
 */
class ManualPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private const IBAN = 'ES9121000418450200051332';

    private const TRC20 = 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf';

    private const BEP20 = '0x8894E0a0c962CB723c1976a4421c95949bE2D4E3';

    private const BTC = 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Cache::flush();
    }

    private function configurar(): void
    {
        StoreConfig::current()->update([
            'sepa_beneficiary' => 'Fatherson Import',
            'sepa_iban' => self::IBAN,
            'sepa_bic' => 'CAIXESBBXXX',
            'sepa_bank_name' => 'CaixaBank',
            'usdt_trc20_address' => self::TRC20,
            'usdt_bep20_address' => self::BEP20,
            'btc_address' => self::BTC,
            'btc_bep20_address' => self::BEP20,
            'binance_pay_url' => 'https://app.binance.com/uni-qr/JvKpbhpc',
            'binance_pay_name' => 'fathersons Imp LLC',
        ]);
    }

    private function variante(int $stock = 5): ProductVariant
    {
        $product = Product::factory()->create(['price' => 215, 'sale_price' => null, 'weight' => 1]);

        return ProductVariant::factory()->for($product)->create(['size' => 'M', 'stock' => $stock]);
    }

    private int $ipPedido = 0;

    private function pedir(string $metodo, ?ProductVariant $variant = null, string $pais = 'España')
    {
        $variant ??= $this->variante();

        // Muchos pedidos en un test: cada uno desde otra IP para no chocar con el límite
        // de 10 pedidos por minuto y por IP (throttle:pedidos).
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.'.(++$this->ipPedido % 250 + 1)]);

        return $this->postJson('/api/v1/orders', [
            'guest_email' => 'cliente@example.com',
            'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
            'address' => [
                'full_name' => 'Cliente Prueba', 'phone' => '612345678', 'country' => $pais,
                'city' => 'Madrid', 'address_line' => 'Calle Prueba 1',
            ],
            'payment_method' => $metodo,
        ]);
    }

    private function fakeCotizaciones(float $eurPorUsd = 0.9, float $btcUsd = 100000): void
    {
        Http::fake([
            'api.frankfurter.app/*' => Http::response(['rates' => ['EUR' => $eurPorUsd]]),
            'api.coingecko.com/*' => Http::response(['bitcoin' => ['usd' => $btcUsd]]),
        ]);
    }

    public function test_methods_are_hidden_until_configured(): void
    {
        $this->getJson('/api/v1/store/settings')
            ->assertJsonPath('data.payment_methods.sepa', false)
            ->assertJsonPath('data.payment_methods.btc', false);

        $this->pedir('sepa')->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $this->assertSame(0, Order::count());

        $this->configurar();

        $this->getJson('/api/v1/store/settings')
            ->assertJsonPath('data.payment_methods.sepa', true)
            ->assertJsonPath('data.payment_methods.usdt_trc20', true)
            ->assertJsonPath('data.payment_methods.usdt_bep20', true)
            ->assertJsonPath('data.payment_methods.btc', true);
    }

    public function test_sepa_order_gets_live_eur_amount_and_instructions(): void
    {
        $this->configurar();
        $this->fakeCotizaciones(0.9);

        $res = $this->pedir('sepa')->assertCreated();

        // 430 USD × 0,9 EUR/USD = 387,00 EUR.
        $res->assertJsonPath('order.manual_payment.currency', 'EUR')
            ->assertJsonPath('order.manual_payment.amount', '387.00')
            ->assertJsonPath('order.manual_payment.iban', 'ES91 2100 0418 4502 0005 1332')
            ->assertJsonPath('order.manual_payment.beneficiary', 'Fatherson Import')
            ->assertJsonPath('order.manual_payment.reference', $res->json('order.order_number'))
            ->assertJsonPath('payment.next_step', 'manual');

        $order = Order::findOrFail($res->json('order.id'));
        $this->assertEqualsWithDelta(72, now()->diffInHours($order->payment_expires_at), 1);
        Mail::assertSent(OrderReceivedMail::class);
    }

    public function test_us_bank_transfer_is_hidden_until_configured_and_charges_usd_as_is(): void
    {
        $this->configurar();
        $this->getJson('/api/v1/store/settings')->assertJsonPath('data.payment_methods.us_bank', false);
        $this->pedir('us_bank', pais: 'Estados Unidos')->assertStatus(422)->assertJsonValidationErrors('payment_method');

        // Datos de prueba (routing público de ejemplo), no los de la cuenta real.
        StoreConfig::current()->update([
            'usbank_beneficiary' => 'FATHERSON IMP LLC',
            'usbank_bank_name' => 'Banco de prueba',
            'usbank_account_number' => '1234567890',
            'usbank_routing_number' => '021000021',
            'usbank_account_type' => 'Checking',
        ]);
        Cache::flush();
        Http::fake(); // USD no consulta ninguna cotización.

        $this->getJson('/api/v1/store/settings')->assertJsonPath('data.payment_methods.us_bank', true);

        $res = $this->pedir('us_bank', pais: 'Estados Unidos')->assertCreated();
        $res->assertJsonPath('order.manual_payment.currency', 'USD')
            ->assertJsonPath('order.manual_payment.amount', '430.00')
            ->assertJsonPath('order.manual_payment.routing_number', '021000021')
            ->assertJsonPath('order.manual_payment.account_number', '1234567890')
            ->assertJsonPath('order.manual_payment.beneficiary', 'FATHERSON IMP LLC')
            ->assertJsonPath('order.manual_payment.reference', $res->json('order.order_number'))
            ->assertJsonPath('payment.next_step', 'manual');

        $order = Order::findOrFail($res->json('order.id'));
        $this->assertEqualsWithDelta(96, now()->diffInHours($order->payment_expires_at), 1);
        Http::assertNothingSent();
        Mail::assertSent(OrderReceivedMail::class);
    }

    public function test_us_routing_and_account_validation(): void
    {
        $this->assertTrue(ManualPaymentService::routingValido('021000021'));
        $this->assertFalse(ManualPaymentService::routingValido('021000022'));
        $this->assertFalse(ManualPaymentService::routingValido('12345678'));
        $this->assertTrue(ManualPaymentService::cuentaUsValida('1234567890'));
        $this->assertFalse(ManualPaymentService::cuentaUsValida('12AB'));
    }

    public function test_usdt_is_one_to_one_and_btc_rounds_up(): void
    {
        $this->configurar();
        $this->fakeCotizaciones(btcUsd: 100000);

        $this->pedir('usdt_trc20')->assertCreated()
            ->assertJsonPath('order.manual_payment.amount', '430.00')
            ->assertJsonPath('order.manual_payment.network', 'TRON (TRC20)')
            ->assertJsonPath('order.manual_payment.address', self::TRC20);

        $this->pedir('usdt_bep20')->assertCreated()
            ->assertJsonPath('order.manual_payment.address', self::BEP20);

        // 430 / 100000 = 0,0043 BTC exacto; nunca se redondea hacia abajo.
        $this->pedir('btc')->assertCreated()
            ->assertJsonPath('order.manual_payment.currency', 'BTC')
            ->assertJsonPath('order.manual_payment.amount', '0.00430000');

        // Bitcoin en BSC: misma cotización, dirección 0x… y red BEP20.
        $this->pedir('btc_bep20')->assertCreated()
            ->assertJsonPath('order.manual_payment.currency', 'BTC')
            ->assertJsonPath('order.manual_payment.amount', '0.00430000')
            ->assertJsonPath('order.manual_payment.network', 'BNB Smart Chain (BEP20)')
            ->assertJsonPath('order.manual_payment.address', self::BEP20);

        // Binance Pay: monto en USDT 1:1, enlace del QR y nombre de la cuenta.
        $this->pedir('binance_pay')->assertCreated()
            ->assertJsonPath('order.manual_payment.currency', 'USDT')
            ->assertJsonPath('order.manual_payment.amount', '430.00')
            ->assertJsonPath('order.manual_payment.pay_url', 'https://app.binance.com/uni-qr/JvKpbhpc')
            ->assertJsonPath('order.manual_payment.merchant_name', 'fathersons Imp LLC')
            ->assertJsonPath('order.manual_payment.accepted_currencies', ['USDT', 'USDC', 'BTC']);

        $this->assertSame('0.00430001', ManualPaymentService::montoAPagar(430.0001, ['moneda' => 'BTC', 'tasa' => 100000]));
    }

    public function test_falls_back_to_second_source_and_refuses_without_quote(): void
    {
        $this->configurar();

        Http::fake([
            'api.frankfurter.app/*' => Http::response('caído', 500),
            'open.er-api.com/*' => Http::response(['rates' => ['EUR' => 0.8]]),
        ]);
        $this->pedir('sepa')->assertCreated()->assertJsonPath('order.manual_payment.amount', '344.00');

        Cache::flush();
        Http::fake([
            'api.coingecko.com/*' => Http::response('caído', 500),
            'api.kraken.com/*' => Http::response('caído', 500),
        ]);
        $antes = Order::count();
        $this->pedir('btc')->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $this->assertSame($antes, Order::count(), 'sin cotización no se crea el pedido');
    }

    public function test_manual_orders_wait_for_their_own_expiry_before_cancelling(): void
    {
        $this->configurar();
        $this->fakeCotizaciones();

        $id = $this->pedir('sepa')->assertCreated()->json('order.id');
        DB::table('orders')->where('id', $id)->update(['created_at' => now()->subHours(3)]);

        $this->artisan('orders:cancel-abandoned', ['--apply' => true, '--minutes' => 30])->assertSuccessful();
        $this->assertSame('pending', Order::find($id)->status, 'una transferencia no se cancela a los 30 minutos');

        DB::table('orders')->where('id', $id)->update(['payment_expires_at' => now()->subMinute()]);
        $this->artisan('orders:cancel-abandoned', ['--apply' => true, '--minutes' => 30])->assertSuccessful();
        $this->assertSame('cancelled', Order::find($id)->status);
    }

    public function test_admin_confirmation_marks_paid_once_and_rejects_reused_reference(): void
    {
        $this->configurar();
        $this->fakeCotizaciones();
        $variant = $this->variante(5);

        $order = Order::findOrFail($this->pedir('usdt_trc20', $variant)->json('order.id'));
        $otro = Order::findOrFail($this->pedir('usdt_trc20', $variant)->json('order.id'));

        $controller = app(PaymentController::class);
        $controller->confirmarPagoManual($order, 'abc123hash');
        $controller->confirmarPagoManual($order, 'abc123hash'); // doble clic: no repite nada

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);
        $this->assertSame(3, $variant->fresh()->stock, 'stock descontado una sola vez');
        Mail::assertSent(OrderConfirmedMail::class, 1);

        $this->expectException(\InvalidArgumentException::class);
        $controller->confirmarPagoManual($otro, 'abc123hash');
    }

    public function test_panel_validators(): void
    {
        $this->assertTrue(ManualPaymentService::ibanValido('ES91 2100 0418 4502 0005 1332'));
        $this->assertFalse(ManualPaymentService::ibanValido('ES92 2100 0418 4502 0005 1332'));
        $this->assertTrue(ManualPaymentService::bicValido('CAIXESBBXXX'));
        $this->assertTrue(ManualPaymentService::direccionValida('usdt_trc20', self::TRC20));
        $this->assertFalse(ManualPaymentService::direccionValida('usdt_trc20', self::BEP20));
        $this->assertTrue(ManualPaymentService::direccionValida('usdt_bep20', self::BEP20));
        $this->assertTrue(ManualPaymentService::direccionValida('btc', self::BTC));
        $this->assertFalse(ManualPaymentService::direccionValida('btc', self::TRC20));
        $this->assertTrue(ManualPaymentService::direccionValida('btc_bep20', self::BEP20));
        $this->assertFalse(ManualPaymentService::direccionValida('btc_bep20', self::BTC));
        $this->assertTrue(ManualPaymentService::direccionValida('binance_pay', 'https://app.binance.com/uni-qr/JvKpbhpc'));
        $this->assertFalse(ManualPaymentService::direccionValida('binance_pay', 'https://binance.com.phishing.io/uni-qr/x'));
        $this->assertFalse(ManualPaymentService::direccionValida('binance_pay', 'javascript:alert(1)'));
    }

    public function test_mercadopago_link_is_retired_by_default(): void
    {
        // Retirado del checkout el 15-dic-2026: aunque el link esté cargado no se ofrece.
        StoreConfig::current()->update([
            'mp_link_url' => 'https://link.mercadopago.com.mx/bolimex',
            'mp_link_name' => 'Bolimex Group',
        ]);
        Http::fake(['api.frankfurter.app/*' => Http::response(['rates' => ['MXN' => 19.5]])]);

        $this->getJson('/api/v1/store/settings')->assertJsonPath('data.payment_methods.mercadopago_mx', false);
        $this->pedir('mercadopago_mx', pais: 'México')->assertStatus(422)->assertJsonValidationErrors('payment_method');
    }

    public function test_mercadopago_link_charges_mxn_at_todays_rate(): void
    {
        config(['services.mercadopago.link_mx_activo' => true]);
        $this->getJson('/api/v1/store/settings')->assertJsonPath('data.payment_methods.mercadopago_mx', false);
        $this->pedir('mercadopago_mx', pais: 'México')->assertStatus(422)->assertJsonValidationErrors('payment_method');

        StoreConfig::current()->update([
            'mp_link_url' => 'https://link.mercadopago.com.mx/bolimex',
            'mp_link_name' => 'Bolimex Group',
        ]);
        Http::fake(['api.frankfurter.app/*' => Http::response(['rates' => ['MXN' => 19.5]])]);

        $this->getJson('/api/v1/store/settings')->assertJsonPath('data.payment_methods.mercadopago_mx', true);

        // 430 USD × 19,5 MXN/USD = 8.385,00 MXN + 7 % del cambista = 8.971,95 MXN.
        $res = $this->pedir('mercadopago_mx', pais: 'México')->assertCreated()
            ->assertJsonPath('order.manual_payment.method', 'mercadopago_mx')
            ->assertJsonPath('order.manual_payment.currency', 'MXN')
            ->assertJsonPath('order.manual_payment.amount', '8971.95')
            ->assertJsonPath('order.manual_payment.subtotal', '8385.00')
            ->assertJsonPath('order.manual_payment.fee_amount', '586.95')
            ->assertJsonPath('order.manual_payment.pay_url', 'https://link.mercadopago.com.mx/bolimex')
            ->assertJsonPath('order.manual_payment.merchant_name', 'Bolimex Group')
            ->assertJsonPath('payment.next_step', 'manual');

        $order = Order::findOrFail($res->json('order.id'));
        $this->assertSame('MXN', $order->payment_currency);
        $this->assertEqualsWithDelta(48, now()->diffInHours($order->payment_expires_at), 1);
        Mail::assertSent(OrderReceivedMail::class);
    }

    public function test_paypal_manual_charges_usd_plus_fee(): void
    {
        $this->getJson('/api/v1/store/settings')->assertJsonPath('data.payment_methods.paypal_manual', false);

        StoreConfig::current()->update([
            'pp_manual_email' => 'pagos@example.com',
            'pp_manual_link' => 'https://paypal.me/fathermotosport',
            'pp_manual_name' => 'FatherMotoSport',
            'pp_manual_fee_percent' => 5,
        ]);

        // 430 USD + 5 % = 451,50 USD; el link de PayPal.me lleva el monto.
        $this->pedir('paypal_manual')->assertCreated()
            ->assertJsonPath('order.manual_payment.currency', 'USD')
            ->assertJsonPath('order.manual_payment.amount', '451.50')
            ->assertJsonPath('order.manual_payment.subtotal', '430.00')
            ->assertJsonPath('order.manual_payment.fee_amount', '21.50')
            ->assertJsonPath('order.manual_payment.email', 'pagos@example.com')
            ->assertJsonPath('order.manual_payment.pay_url', 'https://paypal.me/fathermotosport/451.50USD')
            ->assertJsonPath('payment.next_step', 'manual');

        // Sin FEE: el total en USD tal cual y sin desglose.
        StoreConfig::current()->update(['pp_manual_fee_percent' => 0, 'pp_manual_link' => null]);
        $this->pedir('paypal_manual')->assertCreated()
            ->assertJsonPath('order.manual_payment.amount', '430.00')
            ->assertJsonPath('order.manual_payment.fee_amount', null)
            ->assertJsonPath('order.manual_payment.pay_url', null);
        Mail::assertSent(OrderReceivedMail::class);
    }

    public function test_mercadopago_link_validation(): void
    {
        $this->assertTrue(ManualPaymentService::direccionValida('mercadopago_mx', 'https://link.mercadopago.com.mx/bolimex'));
        $this->assertTrue(ManualPaymentService::direccionValida('mercadopago_mx', 'https://mpago.la/2AbCdE'));
        $this->assertFalse(ManualPaymentService::direccionValida('mercadopago_mx', 'https://link.mercadopago.com.mx.evil.io/x'));
        $this->assertFalse(ManualPaymentService::direccionValida('mercadopago_mx', 'http://link.mercadopago.com.mx/bolimex'));
    }

    public function test_methods_only_for_buyers_in_their_countries(): void
    {
        config(['services.mercadopago.link_mx_activo' => true]);
        StoreConfig::current()->update([
            'mp_link_url' => 'https://link.mercadopago.com.mx/bolimex',
            'usbank_beneficiary' => 'FATHERSON IMP LLC',
            'usbank_bank_name' => 'Banco de prueba',
            'usbank_account_number' => '1234567890',
            'usbank_routing_number' => '021000021',
            'pp_manual_email' => 'pagos@example.com',
        ]);
        $this->configurar();
        Cache::flush();
        Http::fake(['api.frankfurter.app/*' => Http::response(['rates' => ['MXN' => 19.5]])]);

        // Mercado Pago MXN: solo México (por nombre o por código del envío).
        $this->pedir('mercadopago_mx', pais: 'United Kingdom')->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $this->pedir('mercadopago_mx', pais: 'Estados Unidos')->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $this->pedir('mercadopago_mx', pais: 'Mexico')->assertCreated();

        // Transferencia de EE. UU.: solo EE. UU.
        $this->pedir('us_bank', pais: 'Reino Unido')->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $this->pedir('us_bank', pais: 'México')->assertStatus(422);
        $this->pedir('us_bank', pais: 'United States')->assertCreated();

        // Transferencia SEPA: solo los países de Europa a los que enviamos.
        $this->pedir('sepa', pais: 'Alemania')->assertCreated();
        $this->pedir('sepa', pais: 'United Kingdom')->assertCreated();
        $this->pedir('sepa', pais: 'Estados Unidos')->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $this->pedir('sepa', pais: 'Bolivia')->assertStatus(422);
        $this->assertTrue(ManualPaymentService::disponibleEnPais('sepa', 'es'));
        $this->assertFalse(ManualPaymentService::disponibleEnPais('sepa', 'MX'));

        // País que no se reconoce: los métodos con país no se ofrecen.
        $this->pedir('us_bank', pais: 'Narnia')->assertStatus(422);

        // PayPal manual y cripto: en todos los países.
        foreach (['Reino Unido', 'México', 'Estados Unidos', 'Bolivia', 'Narnia'] as $pais) {
            $this->pedir('paypal_manual', pais: $pais)->assertCreated();
            $this->pedir('usdt_trc20', pais: $pais)->assertCreated();
        }

        // El mensaje sale en el idioma de la tienda.
        $this->withHeader('X-Locale', 'en')->pedir('us_bank', pais: 'Reino Unido')
            ->assertStatus(422)
            ->assertJsonPath('errors.payment_method.0', __('pagos.no_disponible_en_pais', [], 'en'));
        $this->assertStringContainsString('available in your country', __('pagos.no_disponible_en_pais', [], 'en'));
        $this->assertTrue(ManualPaymentService::disponibleEnPais('us_bank', 'us'));
        $this->assertFalse(ManualPaymentService::disponibleEnPais('us_bank', null));
        $this->assertTrue(ManualPaymentService::disponibleEnPais('btc', null));
    }

    public function test_country_rules_match_the_web(): void
    {
        // Misma regla que PAYMENT_METHOD_COUNTRIES en fathermotosport-web/lib/data/paymentMethods.ts.
        $ts = file_get_contents(base_path('../fathermotosport-web/lib/data/paymentMethods.ts'));
        if ($ts === false) {
            $this->markTestSkipped('Sin el repo de la web al lado.');
        }
        foreach (ManualPaymentService::PAISES as $metodo => $paises) {
            $lista = implode(', ', array_map(fn ($p) => "\"{$p}\"", $paises));
            $this->assertStringContainsString("{$metodo}: [{$lista}]", $ts);
        }
        // SEPA se arma en las dos con la lista de países de Europa a los que se envía.
        $this->assertStringContainsString('sepa: EUROPE_COUNTRIES.map', $ts);
    }

    public function test_lists_stay_in_sync(): void
    {
        $this->assertEqualsCanonicalizing(
            array_keys(ManualPaymentService::METODOS),
            Order::METODOS_CON_COORDINACION_MANUAL,
        );
    }
}
