#!/bin/bash
# ALAS LED DECORATIVO ILUMINADO: precio 99.99 -> 75.00 USD.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$antes = $p->price;
$p->update(["price"=>75.00]);
echo "ANTES=$antes AHORA=".$p->fresh()->price." sale=".($p->fresh()->sale_price ?? "null");
'
echo
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/alas-led-decorativo-iluminado -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['price'],p['final_price'])")"
