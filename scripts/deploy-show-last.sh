#!/bin/bash
# Campo "Mostrar al final" en productos + Pista GP R Gloss Black al final de cascos.
set -u
COMMIT="9747c0d82fb9936c7bd9fb6973c5193ad4ced998"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_03_110001_add_show_last_to_products.php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Product.php"]="0e3142a1768d05966b0acefbbf282bd7"
  ["app/Filament/Resources/ProductResource.php"]="6e12ca583aa478f4096643f176fc9443"
  ["app/Http/Controllers/Api/ProductController.php"]="62928957b699778ccd9adddf24810590"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
[ -e "$MIG" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
curl -fsSL "$RAW/$MIG" -o "$MIG" || { echo "FALLO descarga migración"; exit 1; }
$PHP artisan migrate --path="$MIG" --force || { echo "FALLO migración"; rm -f "$MIG"; exit 1; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-showlast"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f; restaurando"; cp "$f.bak-showlast" "$f"; exit 1; }
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
echo "OK"
