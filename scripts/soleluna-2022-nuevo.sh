#!/bin/bash
# Producto nuevo: AGV Pista GP R Soleluna 2022 (fotos propias sobre fondo blanco). Copia ficha, precio y descripción del Soleluna 2022 existente. Tallas M/L/XL/XXL, 10 u. c/u.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/a82a2ca88d977172ea359376ffb19908a88e7add/scripts/assets/soleluna-2022-nuevo"
cd "$APP" || exit 1
TMP=$(mktemp -d)
curl -fsSL "$RAW/MD5SUMS" -o "$TMP/MD5SUMS" || { echo "ABORTO: sin MD5SUMS"; exit 1; }
while read -r sum f; do
  curl -fsSL "$RAW/$f" -o "$TMP/$f" || { echo "ABORTO: no baja $f"; exit 1; }
  [ "$(md5sum "$TMP/$f" | cut -d' ' -f1)" = "$sum" ] || { echo "ABORTO: md5 distinto $f"; exit 1; }
done < "$TMP/MD5SUMS"
for f in "$TMP"/soleluna-2022-original-*.jpg; do cp "$f" "storage/app/public/products/$(basename "$f")"; done
rm -rf "$TMP"
cat > /tmp/sn.php <<'PHPEOF'
<?php
use App\Models\{Product,ProductVariant,ProductImage};
$src = Product::where("slug","casco-pista-gp-r-soleluna-2022")->firstOrFail();
$slug = "casco-agv-pista-gp-r-soleluna-2022";
$p = Product::where("slug",$slug)->first() ?? new Product();
$p->fill(["brand_id"=>$src->brand_id,"category_id"=>$src->category_id,"sku"=>"FMS-AGV-SOLELUNA-2022-B","name"=>$src->name,"slug"=>$slug,"color"=>$src->color,"description"=>$src->description,"price"=>$src->price,"sale_price"=>null,"cost"=>$src->cost,"weight"=>$src->weight,"minimum_stock"=>$src->minimum_stock,"is_active"=>true,"is_new"=>true,"specs"=>$src->specs,"translations"=>$src->translations]);
$p->save();
foreach (["M","L","XL","XXL"] as $t) {
  $v = ProductVariant::firstOrNew(["product_id"=>$p->id,"size"=>$t]);
  if (!$v->exists) $v->sku = ProductVariant::skuFor($p->sku,$t);
  $v->stock = 10; $v->is_active = true; $v->save();
}
ProductImage::where("product_id",$p->id)->get()->each->delete();
foreach ([1,2] as $i) ProductImage::create(["product_id"=>$p->id,"url"=>"products/soleluna-2022-original-$i.jpg","sort_order"=>$i-1,"is_primary"=>$i==1,"with_sound"=>false]);
echo "PRODUCTO name=".$p->name." price=".$p->price." cat=".$p->category_id." imgs=".ProductImage::where("product_id",$p->id)->count()." vars=".ProductVariant::where("product_id",$p->id)->count();
PHPEOF
$PHP artisan tinker --execute='require "/tmp/sn.php";'
echo
rm -f /tmp/sn.php
$PHP artisan cache:clear >/dev/null 2>&1
curl -s https://api.fathermotosport.com/api/v1/products/$(echo casco-agv-pista-gp-r-soleluna-2022) -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',p['name'],p['price'],p['final_price'],[(v['size'],v['stock']) for v in p['variants']],[i['url'].split('/')[-1] for i in p['images']])"
