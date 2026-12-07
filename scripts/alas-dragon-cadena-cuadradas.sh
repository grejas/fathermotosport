#!/bin/bash
# Alas LED de dragón con cadena: fotos de color en formato cuadrado 1:1 (la escena completa, sin recortes en tarjeta ni galería).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/d672c236757432b9e6b097ca01021697d79fdd2d/scripts/assets/alas-dragon-cadena-sq"
cd "$APP" || exit 1
TMP=$(mktemp -d)
curl -fsSL "$RAW/MD5SUMS" -o "$TMP/MD5SUMS" || { echo "ABORTO: sin MD5SUMS"; exit 1; }
while read -r sum f; do
  curl -fsSL "$RAW/$f" -o "$TMP/$f" || { echo "ABORTO: no baja $f"; exit 1; }
  [ "$(md5sum "$TMP/$f" | cut -d' ' -f1)" = "$sum" ] || { echo "ABORTO: md5 distinto $f"; exit 1; }
done < "$TMP/MD5SUMS"
for f in "$TMP"/*.jpg; do cp "$f" "storage/app/public/products/$(basename "$f")"; done
rm -rf "$TMP"
cat > /tmp/sq.php <<'PHPEOF'
<?php
use App\Models\{Product,ProductImage};
$p = Product::where("slug","alas-led-dragon-con-cadena")->firstOrFail();
$n = 0;
foreach (["celeste","azul","blanco","amarillo","verde","rojo"] as $c) {
  $im = ProductImage::where("product_id",$p->id)->where("url","products/alas-dragon-cadena-$c.jpg")->first();
  if ($im) { $im->url = "products/alas-dragon-cadena-1x1-$c.jpg"; $im->save(); $n++; }
}
echo "FOTOS_ACTUALIZADAS=$n";
PHPEOF
$PHP artisan tinker --execute='require "/tmp/sq.php";'
echo
rm -f /tmp/sq.php
$PHP artisan cache:clear >/dev/null 2>&1
curl -s https://api.fathermotosport.com/api/v1/products/alas-led-dragon-con-cadena -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',[i['url'].split('/')[-1] for i in p['images']])"
