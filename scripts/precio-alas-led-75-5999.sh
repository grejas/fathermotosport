#!/bin/bash
# ALAS LED: dragón con cadena 63.99 -> 75.00 USD; ALAS LED DECORATIVO ILUMINADO 42.99 -> 59.99 USD.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (["alas-led-dragon-con-cadena"=>75.00,"alas-led-decorativo-iluminado"=>59.99] as $slug=>$precio) {
  $p = App\Models\Product::where("slug",$slug)->firstOrFail();
  $antes = $p->price;
  $p->update(["price"=>$precio]);
  echo "N| $slug ANTES=$antes AHORA=".$p->fresh()->price." sale=".($p->fresh()->sale_price ?? "null")."\n";
}
'
echo
$PHP artisan cache:clear >/dev/null 2>&1
for s in alas-led-dragon-con-cadena alas-led-decorativo-iluminado; do
echo "N| API $s: $(curl -s https://api.fathermotosport.com/api/v1/products/$s -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['price'],p.get('final_price'))")"
done
