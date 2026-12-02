#!/bin/bash
# Ruleta: el 10 % pasa de 5 % a 10 % de probabilidad (5 % queda en 90 %). Solo config/popup.php.
set -u
COMMIT="b5de92209eaf31fb60e6911e42de30a096321c5f"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
F="config/popup.php"
cd "$APP" || exit 1
[ "$(md5sum $F | cut -d' ' -f1)" = "38a71571e64420e28aec497eeeace7cd" ] || { echo "ABORTO: $F no coincide con lo desplegado. No se tocó nada."; exit 1; }
cp "$F" "$F.bak-10doble"
curl -fsSL "$RAW/$F" -o "$F.tmp" && mv "$F.tmp" "$F" || { echo "FALLO descarga"; exit 1; }
$PHP -l "$F" >/dev/null || { echo "ERROR de sintaxis; restaurando"; cp "$F.bak-10doble" "$F"; exit 1; }
echo "POPUP_WEIGHTS en .env: $(grep '^POPUP_WEIGHTS' .env || echo ninguno)"
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='echo json_encode(config("popup.weights"));' 2>/dev/null
