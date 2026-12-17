#!/bin/bash
# Crea las botas Supertech R LE Flyte (talla 43, 1 unidad).
set -u
COMMIT="f4da8f6f493f7c7d03900ca92b6dccad68934818"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
mkdir -p database/seed-assets/products/botas-le-flyte
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
for n in 1 2 3 4; do f database/seed-assets/products/botas-le-flyte/botas-supertech-r-le-flyte-$n.jpg; done
f database/migrations/2026_12_17_100001_crear_botas_supertech_r_le_flyte.php
$PHP artisan migrate --force 2>&1 | tail -3
$PHP artisan optimize:clear >/dev/null; $PHP artisan route:cache >/dev/null
echo "N| listo"
