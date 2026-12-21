#!/bin/bash
# Reemplaza las fotos de las sudaderas 444 (V2 y V3) por los nuevos recortes.
set -u
COMMIT="621322e67dd38d6119602fc134af671bc2827fbc"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
mkdir -p database/seed-assets/products/hoodies-444
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
for b in v2_01_frente_444 v2_02_bordado_444 v2_03_manga_reflectiva v3_01_frente_444 v3_02_manga_roja cuff_444_puno; do
  f database/seed-assets/products/hoodies-444/${b}_b.jpg
done
f database/migrations/2026_12_21_200001_fotos_hoodies_444_recorte.php
$PHP artisan migrate --force 2>&1 | tail -3
$PHP artisan optimize:clear >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='
foreach (["sudadera-v2-reflective-hoodie-negroblanco","sudadera-v3-reflective-hoodie-rojonegroblanco"] as $s) { $p = App\Models\Product::where("slug",$s)->first(); echo "N| $s fotos=".$p->images()->count().PHP_EOL; }
echo "N| REVALIDADO=".(app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "si" : "no").PHP_EOL;' 2>&1 | grep '^N|'
