#!/bin/bash
# Precio por color de visor: sube los archivos de la API (solo si el servidor tiene la versión anterior),
# migra y deja AGV Clear a 55 USD con 20 unidades.
set -u
COMMIT="7c8aa51e5e355957fc6b3f3349a91c649b67fe97"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Product.php"]="24a4339b97f9b23dac6ac9c0afafe83c"
  ["app/Http/Resources/VisorColorResource.php"]="7f8eca4422afefd5d0f3288264ccba91"
  ["app/Services/PrecioFinal.php"]="3a3fe03df3a4b7f0a39ddcf5fdf7ec80"
  ["app/Services/OrderService.php"]="1f3c744839650f5334cabd538a4b8fdd"
  ["app/Http/Controllers/Api/CartController.php"]="11ebfb4c04ede92b6c560c0531e1944e"
)
MIG="database/migrations/2026_12_06_100001_add_price_to_product_visor_colors.php"
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado ($actual). No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-color" ] && cp "$g.bak-color" "$g"; done; rm -f "$MIG"; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-color"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
curl -fsSL "$RAW/$MIG" -o "$MIG" || { echo "FALLO descarga migración; restaurando"; restaurar; exit 1; }
$PHP -l "$MIG" >/dev/null || { echo "ERROR migración; restaurando"; restaurar; exit 1; }
$PHP artisan migrate --force --no-interaction 2>&1 | tail -3
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
bash ~/visor-agv-clear-55.sh
echo "OK deploy precio-color-visor"
