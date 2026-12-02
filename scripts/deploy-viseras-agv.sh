#!/bin/bash
# Crea el producto "Visera para Casco AGV K1, K3 y K5" (Repuestos, USD 49,99, 15 colores x 20 uds).
set -u
COMMIT="de8b439a634f6bd6362ad17199cc95c12e87a847"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_02_100003_crear_visera_agv_k1_k3_k5.php"
DIR="database/seed-assets/products/viseras-agv"
P="visera-agv-k1-k3-k5-"
cd "$APP" || exit 1
[ -e "$MIG" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
mkdir -p "$DIR"
for n in portada plata-espejo ahumado-oscuro azul-espejo azul-hielo azul-cristal aurora-turquesa violeta-cristal magenta-oro rosa-oro rojo-fuego naranja-fuego naranja-cristal dorado-cristal verde-oro arcoiris; do
  curl -fsSL "$RAW/$DIR/$P$n.jpg" -o "$DIR/$P$n.jpg" || { echo "FALLO descarga $n"; exit 1; }
  [ -s "$DIR/$P$n.jpg" ] || { echo "ARCHIVO VACIO $n"; exit 1; }
done
curl -fsSL "$RAW/$MIG" -o "$MIG" || { echo "FALLO descarga migración"; exit 1; }
$PHP artisan migrate --path="$MIG" --force || { echo "FALLO migración"; rm -f "$MIG"; exit 1; }
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
curl -s "https://api.fathermotosport.com/api/v1/products/visera-para-casco-agv-k1-k3-y-k5?x=$RANDOM" | head -c 300; echo
