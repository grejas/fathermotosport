#!/bin/bash
# ALAS LED DECORATIVO ILUMINADO: quita de la galería las fotos de Lobo Lila, Dragón Azul y Fénix Amarillo.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$b = 0;
foreach (["258fc2d9-a170-40d8-a3c4-c1875d80c3ba","32c20f84-ed37-41ea-b586-e9ea9ada2f45","3a899692-8acb-480c-bb6f-ac31704e4c44"] as $id) {
  $i = App\Models\ProductImage::where("product_id",$p->id)->where("id",$id)->first();
  if ($i) { $i->delete(); $b++; }
}
echo "BORRADAS=$b";
'
echo
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/alas-led-decorativo-iluminado -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print([i['url'].rsplit('/',1)[-1] for i in p['images']])")"
