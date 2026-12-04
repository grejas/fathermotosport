#!/bin/bash
# Agrega a la galería del Casco Shoei X-Fourteen BMW el video subido por Gerson (staging en public/).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
STAGING=$(find /home/u206357267/domains/fathermotosport.com/public_html/api/public -maxdepth 1 -name staging-casco-xfourteen.mp4 | head -1)
[ -n "$STAGING" ] || { echo "ABORTO: no está el archivo de staging"; exit 1; }
cd "$APP" || exit 1
DEST="storage/app/public/products/videos/casco-xfourteen-bmw.mp4"
mkdir -p "$(dirname "$DEST")"
cp "$STAGING" "$DEST" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","casco-shoei-x-fourtheen-bmw")->firstOrFail();
if (App\Models\ProductImage::where("product_id",$p->id)->where("url","products/videos/casco-xfourteen-bmw.mp4")->exists()) { echo "YA_EXISTE"; return; }
App\Models\ProductImage::where("product_id",$p->id)->where("sort_order",">=",2)->increment("sort_order");
$m = App\Models\ProductImage::create(["product_id"=>$p->id,"url"=>"products/videos/casco-xfourteen-bmw.mp4","sort_order"=>2,"is_primary"=>false,"with_sound"=>false]);
echo "CREADO tipo=".$m->media_type." orden=".$m->sort_order;
'
echo
$PHP artisan media:optimizar-videos --limite=1
rm -f "$STAGING"
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/casco-shoei-x-fourtheen-bmw -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print([(i['sort_order'],i['type'],i['poster_url'] is not None) for i in p['images']])")"
ls -la "$DEST"
