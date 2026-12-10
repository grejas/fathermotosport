#!/bin/bash
# Riñonera MM93 azul/roja: deja solo la foto frontal en fondo blanco 1000x1000 y quita las 4 fotos de tienda.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
STAGING=$(find -L /home/u206357267/domains -maxdepth 7 -name staging-rinonera-mm93-frontal.jpg 2>/dev/null | head -1)
cd "$APP" || exit 1
DEST="storage/app/public/products/rinonera-mm93-azul-frontal.jpg"
curl -fsSL https://api.fathermotosport.com/staging-rinonera-mm93-frontal.jpg -o "$DEST.tmp" || { echo "ABORTO: no se pudo bajar el staging"; exit 1; }
[ "$(md5sum "$DEST.tmp" | cut -d' ' -f1)" = "769f4c3ecc8ffa71edfa469ad723e425" ] || { rm -f "$DEST.tmp"; echo "ABORTO: md5 distinto"; exit 1; }
mv "$DEST.tmp" "$DEST"
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","rinonera-alpinestars-mm93-waist-bluered")->firstOrFail();
$ids = ["6e8d7378-7f78-42f0-afe6-cc76dd002630","7248ce16-6e7b-41d5-9e47-99ed7b1b6f2e","814873b3-1c5c-4cf1-8444-0ba52cb5b299","bcc7e4c6-48f5-4ea8-9942-c4d9c062b72b"];
$f = App\Models\ProductImage::where("product_id",$p->id)->where("id","edaf039a-94a0-42bc-9cbb-9d5a6e907a63")->firstOrFail();
$f->update(["url"=>"products/rinonera-mm93-azul-frontal.jpg","thumbnail_url"=>null]);
$borradas = 0;
foreach ($ids as $id) { $i = App\Models\ProductImage::where("product_id",$p->id)->where("id",$id)->first(); if ($i) { $i->delete(); $borradas++; } }
echo "FRONTAL=".$f->fresh()->url." BORRADAS=$borradas";
'
echo
[ -n "$STAGING" ] && rm -f "$STAGING" && echo "staging borrado" || echo "AVISO: staging no borrado"
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/rinonera-alpinestars-mm93-waist-bluered -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print([(i['sort_order'],i['type'],i['url'][-40:]) for i in p['images']])")"
