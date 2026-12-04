#!/bin/bash
# Póster del video del Casco Shoei X-Fourteen BMW (staging subido por URL).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
STAGING=$(find -L /home/u206357267/domains -maxdepth 7 -name staging-casco-poster.jpg 2>/dev/null | head -1)
cd "$APP" || exit 1
DEST="storage/app/public/products/videos/posters/casco-xfourteen-bmw.jpg"
mkdir -p "$(dirname "$DEST")"
curl -fsSL https://api.fathermotosport.com/staging-casco-poster.jpg -o "$DEST.tmp" || { echo "ABORTO: no se pudo bajar"; exit 1; }
[ "$(stat -c%s "$DEST.tmp")" = "95433" ] || { rm -f "$DEST.tmp"; echo "ABORTO: tamaño distinto"; exit 1; }
mv "$DEST.tmp" "$DEST"
$PHP artisan tinker --execute='
$n = App\Models\ProductImage::where("url","products/videos/casco-xfourteen-bmw.mp4")->update(["poster_url"=>"products/videos/posters/casco-xfourteen-bmw.jpg"]);
echo "ACTUALIZADOS=$n";
'
echo
[ -n "$STAGING" ] && rm -f "$STAGING" && echo "staging borrado"
$PHP artisan cache:clear >/dev/null 2>&1
echo "API poster: $(curl -s https://api.fathermotosport.com/api/v1/products/casco-shoei-x-fourtheen-bmw -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['images'][1]['poster_url'])")"
