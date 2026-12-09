#!/bin/bash
# Alas LED de dragón con cadena: precio 79.99.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","alas-led-dragon-con-cadena")->firstOrFail();
$p->price = 79.99; $p->sale_price = null; $p->save();
echo "PRECIO=".$p->fresh()->price.PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
curl -s https://api.fathermotosport.com/api/v1/products/alas-led-dragon-con-cadena -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',p['name'],p['price'],p['final_price'])"
