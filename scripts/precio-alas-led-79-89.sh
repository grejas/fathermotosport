#!/bin/bash
# Pedido de Gerson (30-dic): ALAS LED DECORATIVO ILUMINADO -> 79.99 USD; Alas LED de dragón con cadena -> 89.99 USD.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (["alas-led-decorativo-iluminado"=>79.99, "alas-led-dragon-con-cadena"=>89.99] as $slug=>$precio) {
  $p = App\Models\Product::where("slug",$slug)->firstOrFail();
  $antes = $p->price;
  $p->update(["price"=>$precio]);
  $f = $p->fresh();
  echo "$slug ANTES=$antes AHORA={$f->price} sale=".($f->sale_price ?? "null").PHP_EOL;
}
'
$PHP artisan cache:clear >/dev/null 2>&1
for s in alas-led-decorativo-iluminado alas-led-dragon-con-cadena; do
  echo "API $s: $(curl -s https://api.fathermotosport.com/api/v1/products/$s -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['price'],p['final_price'])")"
done
