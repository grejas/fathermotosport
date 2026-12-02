#!/bin/bash
# SEPA solo para envíos a Europa. Solo pisa si el servidor tiene la versión de main.
set -u
COMMIT="504138439fc7f9ab27faf709de3f734eadddf16e"
F="app/Services/Payments/ManualPaymentService.php"
BASE="62a56c98e4ee183e9db39dfc9f2317c2"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
[ "$(md5sum "$F" | cut -d' ' -f1)" = "$BASE" ] || { echo "ABORTO: $F no coincide con main. No se tocó nada."; exit 1; }
cp "$F" "$F.bak-sepa"
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.tmp" && mv "$F.tmp" "$F" || { echo "FALLO descarga"; cp "$F.bak-sepa" "$F"; exit 1; }
$PHP -l "$F" >/dev/null || { echo "ERROR de sintaxis; restaurando"; cp "$F.bak-sepa" "$F"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "SEPA en ES: $($PHP artisan tinker --execute='echo App\Services\Payments\ManualPaymentService::disponibleEnPais("sepa","ES") ? "si" : "no";' 2>/dev/null) · en US: $($PHP artisan tinker --execute='echo App\Services\Payments\ManualPaymentService::disponibleEnPais("sepa","US") ? "si" : "no";' 2>/dev/null)"
echo "OK deploy sepa"
