#!/bin/bash
# ALAS LED DECORATIVO ILUMINADO: agrega las opciones de alas de ángel y alas de dragón con cadena (20 u. cada una)
# y la foto del proyector al final de la galería.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
DEST="storage/app/public/products/alas-led-proyector.jpg"
curl -fsSL https://api.fathermotosport.com/staging-alas-led-proyector.jpg -o "$DEST.tmp" || { echo "ABORTO: no se pudo bajar el staging"; exit 1; }
[ "$(md5sum "$DEST.tmp" | cut -d' ' -f1)" = "b9da1636f4e75d2ee73078bce39ed27e" ] || { rm -f "$DEST.tmp"; echo "ABORTO: md5 distinto"; exit 1; }
mv "$DEST.tmp" "$DEST"
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$opciones = [];
foreach (["Amarillo","Verde","Blanco","Rojo","Azul"] as $c) $opciones[] = "Alas de ángel - $c";
foreach (["Naranja","Amarillo","Verde","Blanco","Azul","Rosado"] as $c) $opciones[] = "Alas de dragón con cadena - $c";
$creadas = 0;
foreach ($opciones as $o) {
  $v = App\Models\ProductVariant::firstOrNew(["product_id"=>$p->id,"size"=>$o]);
  if (! $v->exists) { $v->sku = App\Models\ProductVariant::skuFor($p->sku,$o); $creadas++; }
  $v->stock = 20; $v->is_active = true; $v->save();
}
$url = "products/alas-led-proyector.jpg";
if (! App\Models\ProductImage::where("product_id",$p->id)->where("url",$url)->exists()) {
  $max = (int) App\Models\ProductImage::where("product_id",$p->id)->max("sort_order");
  App\Models\ProductImage::create(["product_id"=>$p->id,"url"=>$url,"sort_order"=>$max+1,"is_primary"=>false,"with_sound"=>false]);
}
echo "VARIANTES_CREADAS=$creadas";
'
echo
rm -f "$(find -L /home/u206357267/domains -maxdepth 7 -name staging-alas-led-proyector.jpg 2>/dev/null | head -1)" && echo "staging borrado"
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/alas-led-decorativo-iluminado -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print([(v['size'],v['stock']) for v in p['variants']]);print([i['url'].rsplit('/',1)[-1] for i in p['images']][-2:])")"
