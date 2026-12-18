#!/bin/bash
# Casco AGV Pista GP RR Black Carbon: precio -> 950 USD.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","casco-agv-pista-gp-rr-black-carbon")->firstOrFail();
$antes = $p->price;
$p->update(["price"=>950.00]);
echo "N| ANTES=$antes AHORA=".$p->fresh()->price." sale=".($p->fresh()->sale_price ?? "null");
'
echo
$PHP artisan cache:clear >/dev/null 2>&1
echo "N| API: $(curl -s https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-rr-black-carbon -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['price'],p.get('final_price'))")"
