#!/bin/bash
# Crea el cupón NAVIDAD20 (USD 20, mínimo USD 150, vence 10-dic 23:59 La Paz) y la campaña
# manual a clientes fiables + contactos del popup (incluir_popup), y la inicia. Idempotente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$vence = Carbon\Carbon::parse("2026-12-10 23:59:59", "America/La_Paz");
$cupon = App\Models\Coupon::firstOrCreate(["code" => "NAVIDAD20"], [
  "type" => "fixed", "value" => 20, "minimum_amount" => 150, "max_uses" => null, "used_count" => 0,
  "start_date" => now(), "end_date" => $vence, "expires_at" => $vence, "is_active" => true,
]);
echo "Cupon: ".$cupon->code." · ".$cupon->type." ".$cupon->value." · min ".$cupon->minimum_amount." · vence ".$cupon->expires_at->setTimezone("America/La_Paz")." · valido ".(app(App\Services\CouponService::class)->validateCoupon("NAVIDAD20", 200)["valid"] ? "si" : "no")." / con 100: ".(app(App\Services\CouponService::class)->validateCoupon("NAVIDAD20", 100)["valid"] ? "si" : "no").PHP_EOL;
$url = "https://www.fathermotosport.com/catalog?cupon=NAVIDAD20&utm_source=email&utm_medium=campana&utm_campaign=navidad20";
$payload = App\Services\CampanaManual::limpiarPayload([
  "contenido" => ["es" => [
    "asunto" => "🎄 USD 20 de regalo para tu compra de Navidad",
    "preheader" => "Cupón NAVIDAD20 · compras desde USD 150 · hasta el 10 de diciembre",
    "titular" => "Te guardamos USD 20 para Navidad",
    "cuerpo" => "<p>Hola:</p><p>Como nos dejaste tu correo en fathermotosport.com, te guardamos un regalo: <strong>USD 20 de descuento</strong> en tu compra de Navidad.</p><p>Tu código: <strong>NAVIDAD20</strong><br>Válido en compras desde USD 150 hasta el 10 de diciembre. No se suma a otras promociones: el carrito aplica el descuento que más te conviene.</p><ul><li>Envío gratis a América y Europa.</li><li>Antes de pagar ves la fecha estimada de llegada.</li><li>Pago seguro con tarjeta, Apple Pay o Google Pay; en EE. UU. también en 4 cuotas.</li></ul><p>¿Dudas con la talla o el modelo? Responde este correo y te ayudamos.</p>",
    "boton_texto" => "Usar mi cupón",
    "boton_url" => $url,
    "imagen_alt" => "",
  ]],
  "imagen" => null,
  "segmento" => [],
  "incluir_popup" => true,
]);
$campana = App\Models\MailCampaign::firstOrCreate(["dedupe_key" => "manual:navidad20-2026"], [
  "type" => App\Models\MailCampaign::TIPO_MANUAL, "name" => "Navidad 2026 · Cupón USD 20 (NAVIDAD20)",
  "payload" => $payload, "status" => App\Models\MailCampaign::BORRADOR,
]);
$s = app(App\Services\CampanaManual::class);
echo "Errores: ".json_encode(App\Services\CampanaManual::errores($campana)).PHP_EOL;
echo "Resumen: ".json_encode($s->resumen($campana)).PHP_EOL;
if ($campana->status === App\Models\MailCampaign::BORRADOR) { $campana = $s->programar($campana); }
$campana->refresh();
echo "Campana ".$campana->id.": ".$campana->status." · destinatarios ".$campana->total_count." · popup ".$campana->recipients()->whereNull("user_id")->count()." · clientes ".$campana->recipients()->whereNotNull("user_id")->count().PHP_EOL;
'
