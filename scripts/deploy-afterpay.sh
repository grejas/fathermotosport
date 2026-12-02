#!/bin/bash
# Afterpay para clientes de EE. UU. Solo pisa si el servidor tiene la versión de main (ec29bbf).
set -u
COMMIT="3e3dcae515973c2da3651c2fdff45ceff844174f"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Services/Payments/StripeService.php"]="c4526093179c9e22e079e845fd5ad7d8"
  ["app/Http/Controllers/Api/PaymentController.php"]="658c30721118c5529ed64db358fed25d"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-afterpay" ] && cp "$g.bak-afterpay" "$g"; done; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-afterpay"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
echo "Config solo Afterpay: $($PHP artisan tinker --execute="echo app(App\Services\Payments\StripeService::class)->configuracionSoloAfterpay() ? 'lista' : 'NO';" 2>/dev/null)"
echo "Rechazo fuera de US (espera 422/401/404): $(curl -s -o /dev/null -w '%{http_code}' -X POST https://api.fathermotosport.com/api/v1/payments/stripe/intent -H 'Accept: application/json' -d 'order_id=0&mode=afterpay')"
echo "OK deploy afterpay"
