#!/bin/bash
# Recuperación de pagos: 3-D Secure sin terminar a los 15 min = abandono (recibe aviso);
# una ficha OXXO nunca lo es. Un archivo; verifica md5 contra main antes de reemplazar.
set -u
COMMIT="db88390f0edf71c4dacfa559f2d488b8db48e788"
F="app/Console/Commands/RecuperarPagosPendientes.php"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
[ "$(md5sum "$F" | cut -d' ' -f1)" = "3f9f641361e71f24b7e8a12e5ae87086" ] || { echo "ABORTO: $F no coincide con main. No se tocó nada."; exit 1; }
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.nuevo" || { echo "FALLO descarga"; rm -f "$F.nuevo"; exit 1; }
$PHP -l "$F.nuevo" >/dev/null || { echo "ERROR de sintaxis. No se tocó nada."; rm -f "$F.nuevo"; exit 1; }
cp "$F" "$F.bak-3ds" && mv "$F.nuevo" "$F" && echo "OK $F"
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan payments:recover-pending 2>&1 | tail -3
