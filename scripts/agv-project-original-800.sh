#!/bin/bash
# AGV Pista GP R Project 2.0 46 Carbono 2017: es original -> sin "compatible" en el nombre y precio 800.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/ag.php <<'PHPEOF'
<?php
use App\Models\Product;
$p = Product::where("slug","casco-agv-pista-gp-r-project-20-46-carbono-2017")->firstOrFail();
$p->name = "Casco AGV Pista GP R Project 2.0 46 Carbono 2017";
$p->price = 800; $p->sale_price = null;
$p->save();
echo "NOMBRE=".$p->fresh()->name." PRECIO=".$p->fresh()->price;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/ag.php";'
echo
rm -f /tmp/ag.php
$PHP artisan cache:clear >/dev/null 2>&1
curl -s https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-project-20-46-carbono-2017 -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',p['name'],p['price'],p['final_price'])"
