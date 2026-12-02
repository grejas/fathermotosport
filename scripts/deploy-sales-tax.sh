#!/bin/bash
# Sales tax EE. UU. (Stripe Tax) + configuración de Stripe Tax. Solo pisa si el servidor tiene la versión de main.
set -u
COMMIT="15398c6fbbaf9e9d4624538952436d9f371cd6de"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Order.php"]="0b8ea2be903f9c6cf594604230c43d03"
  ["app/Services/OrderService.php"]="a59c486751d97ddbdaa4dddd989cf907"
  ["config/services.php"]="a5add0984e7270a3e21b7219124af72f"
  ["routes/api.php"]="737cb161a8953f01b764db198e223752"
  ["resources/views/emails/order-received.blade.php"]="bd2d03d7f411183c2a4913535e1774de"
  ["resources/views/emails/order-confirmed.blade.php"]="ec00ee3a32d46c42bb98717b45b9566c"
)
NUEVOS="app/Http/Controllers/Api/TaxController.php app/Services/Payments/StripeTaxService.php database/migrations/2026_12_02_200001_add_stripe_tax_to_orders.php"
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
for f in $NUEVOS; do [ -e "$f" ] && { echo "ABORTO: $f ya existe."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-tax" ] && cp "$g.bak-tax" "$g"; done; for g in $NUEVOS; do rm -f "$g"; done; }
for f in "${!BASE[@]}" $NUEVOS; do
  [ -e "$f" ] && cp "$f" "$f.bak-tax"
  mkdir -p "$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  case "$f" in *.php) $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f; restaurando"; restaurar; exit 1; };; esac
done
$PHP artisan migrate --force --path=database/migrations/2026_12_02_200001_add_stripe_tax_to_orders.php 2>&1 | tail -2
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; $PHP artisan view:clear >/dev/null
# Configuración de Stripe Tax: domicilio de la LLC, precios sin impuesto incluido, bienes en general.
$PHP artisan tinker --execute='
$r = Illuminate\Support\Facades\Http::withToken(config("services.stripe.secret"))->asForm()->post("https://api.stripe.com/v1/tax/settings", [
  "head_office" => ["address" => ["line1" => "30 N Gould St", "line2" => "Ste R", "city" => "Sheridan", "state" => "WY", "postal_code" => "82801", "country" => "US"]],
  "defaults" => ["tax_behavior" => "exclusive", "tax_code" => "txcd_99999999"],
]);
echo "Stripe Tax: ".$r->status()." estado=".$r->json("status")." faltan=".json_encode($r->json("status_details.pending.missing_fields"))." error=".$r->json("error.message")."\n";
$q = app(App\Services\Payments\StripeTaxService::class)->calcular([["reference" => "Prueba", "amount" => 100.0, "quantity" => 1]], 0, ["line1" => "350 5th Ave", "city" => "New York", "state" => "NY", "postal_code" => "10118", "country" => "US"]);
echo "Cálculo de prueba NY (100 USD, sin registro): tax=".$q["tax"]." calc=".($q["calculation_id"] ? "ok" : "no")."\n";
$reg = Illuminate\Support\Facades\Http::withToken(config("services.stripe.secret"))->get("https://api.stripe.com/v1/tax/registrations", ["limit" => 50]);
echo "Registros activos: ".count($reg->json("data") ?? [])."\n";
' 2>&1 | grep -E "Stripe Tax|Cálculo|Registros|Error|error"
echo "Quote público BO: $(curl -s -X POST https://api.fathermotosport.com/api/v1/tax/quote -H 'Accept: application/json' -d 'amount=100&country=BO')"
echo "OK deploy tax"
