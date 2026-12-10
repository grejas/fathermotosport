#!/bin/bash
# Oferta con fin (sale_ends_at) + cascos de 430 USD a 399 hasta el 13-dic-2026 23:00 hora de Bolivia (= 14-dic 03:00 UTC).
# Solo pisa los archivos si el servidor tiene la versión de main.
set -u
COMMIT="6c2ba14d661deb8e5c38228aa8e21c0e4257533f"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Product.php"]="3d3bfbafbb02853171937f8947b60cc3"
  ["app/Http/Resources/ProductResource.php"]="deeed953a72c1ecced9baf9003e9584d"
)
MIG="database/migrations/2026_12_09_100001_add_sale_ends_at_to_products.php"
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado. No se tocó nada."; exit 1; }
done
[ -e "$MIG" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-oferta" ] && cp "$g.bak-oferta" "$g"; done; rm -f "$MIG"; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-oferta"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
curl -fsSL "$RAW/$MIG" -o "$MIG" && $PHP -l "$MIG" >/dev/null || { echo "FALLO migración; restaurando"; restaurar; exit 1; }
$PHP artisan migrate --force --path="$MIG" 2>&1 | tail -2
$PHP artisan tinker --execute='
$n = DB::table("products")->where("price",430)->update(["sale_price"=>399,"sale_ends_at"=>"2026-12-14 03:00:00"]);
echo "ACTUALIZADOS=".$n.PHP_EOL;
'
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
curl -s https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-soleluna-2022 -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',p['price'],p['sale_price'],p['final_price'],p['discount_percent'],p['sale_ends_at'])"
echo "OK oferta cascos 399"
