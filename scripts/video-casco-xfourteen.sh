#!/bin/bash
# Agrega a la galería del Casco Shoei X-Fourteen BMW el video subido por Gerson (staging en public/).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
STAGING=$(find -L /home/u206357267/domains -maxdepth 7 -name staging-casco-xfourteen.mp4 2>/dev/null | head -1)
echo "staging: ${STAGING:-no encontrado}"
cd "$APP" || exit 1
DEST="storage/app/public/products/videos/casco-xfourteen-bmw.mp4"
mkdir -p "$(dirname "$DEST")"
curl -fsSL https://api.fathermotosport.com/staging-casco-xfourteen.mp4 -o "$DEST.tmp" || { echo "ABORTO: no se pudo bajar el staging"; exit 1; }
[ "$(stat -c%s "$DEST.tmp")" = "10526356" ] || { rm -f "$DEST.tmp"; echo "ABORTO: tamaño distinto"; exit 1; }
mv "$DEST.tmp" "$DEST"
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","casco-shoei-x-fourtheen-bmw")->firstOrFail();
if (App\Models\ProductImage::where("product_id",$p->id)->where("url","products/videos/casco-xfourteen-bmw.mp4")->exists()) { echo "YA_EXISTE"; return; }
App\Models\ProductImage::where("product_id",$p->id)->where("sort_order",">=",2)->increment("sort_order");
$m = App\Models\ProductImage::create(["product_id"=>$p->id,"url"=>"products/videos/casco-xfourteen-bmw.mp4","sort_order"=>2,"is_primary"=>false,"with_sound"=>false]);
echo "CREADO tipo=".$m->media_type." orden=".$m->sort_order;
'
echo
$PHP artisan media:optimizar-videos --limite=1
[ -n "$STAGING" ] && rm -f "$STAGING" && echo "staging borrado" || echo "AVISO: staging no borrado"
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/casco-shoei-x-fourtheen-bmw -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print([(i['sort_order'],i['type'],i['poster_url'] is not None) for i in p['images']])")"
ls -la "$DEST"
