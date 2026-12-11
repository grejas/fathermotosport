#!/bin/bash
# Despliega la regla de cupón "solo productos de más de X" + migración + crea DESCUENTO20 (USD 20 fijo, hasta 12-dic 23:59 Bolivia, para todos). md5-guardado.
set -u
COMMIT="5f3c0aeec2fa479f238bf4e267dd2fe8cc70fe73"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Services/CouponService.php"]="bc3e975275a0cabb711f70e68fdf13d9"
  ["app/Services/OrderService.php"]="ed6a3374afe5a4f3245cdee0d8626c94"
  ["app/Http/Controllers/Api/CouponController.php"]="29677ed8195c97c89c8f8b51bf5dcd8f"
  ["app/Models/Coupon.php"]="2f2522ef96ec852ef8148fe11563f15a"
  ["app/Filament/Resources/CouponResource.php"]="4ff848043b4261aaeb1191ee5ed770e1"
  ["lang/es/cupones.php"]="ee96cbd2697ed368bcf8b1a813d0cdb9"
  ["lang/en/cupones.php"]="f02767f1b328035217fb8f6c9381a0f8"
  ["lang/pt/cupones.php"]="42b2ac9d7851ccfc7a316ba47a3f3c86"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-cpm" ] && cp "$g.bak-cpm" "$g"; done; rm -f database/migrations/2026_12_11_150001_add_min_item_price_to_coupons.php; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-cpm"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
M=database/migrations/2026_12_11_150001_add_min_item_price_to_coupons.php
curl -fsSL "$RAW/$M" -o "$M" || { echo "FALLO migración; restaurando"; restaurar; exit 1; }
$PHP artisan migrate --force 2>&1 | tail -3
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='
$fin = Illuminate\Support\Carbon::parse("2026-12-12 23:59:59", "America/La_Paz")->utc();
$c = App\Models\Coupon::whereRaw("UPPER(code) = ?", ["DESCUENTO20"])->first();
if ($c) { echo "N| ya existía; no se toca".PHP_EOL; return; }
$c = App\Models\Coupon::create(["code" => "DESCUENTO20", "type" => "fixed", "value" => 20, "minimum_amount" => 0, "min_item_price" => 100, "max_uses" => null, "start_date" => now()->subMinute(), "end_date" => $fin, "expires_at" => $fin, "is_active" => true]);
echo "N| creado DESCUENTO20 hasta ".$c->end_date->format("Y-m-d H:i")." UTC".PHP_EOL;
' 2>&1 | grep '^N|'
H='-H Accept:application/json -H Content-Type:application/json'
echo "N| 130 en un producto -> $(curl -s -X POST https://api.fathermotosport.com/api/v1/coupons/validate $H -d '{"code":"DESCUENTO20","amount":130,"items":[{"price":130,"quantity":1}]}' | head -c 120)"
echo "N| 2 x 80 -> $(curl -s -X POST https://api.fathermotosport.com/api/v1/coupons/validate $H -d '{"code":"DESCUENTO20","amount":160,"items":[{"price":80,"quantity":2}]}' | head -c 120)"
echo "N| NAVIDAD20 sigue -> $(curl -s -X POST https://api.fathermotosport.com/api/v1/coupons/validate $H -d '{"code":"NAVIDAD20","amount":160}' | head -c 80)"
echo "N| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/products?per_page=1)"
