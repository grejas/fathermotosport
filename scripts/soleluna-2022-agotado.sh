#!/bin/bash
# Marca como agotado el casco AGV Pista GP R Soleluna 2022 (nuevo): stock 0 en todas las tallas. Sigue visible.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/sl_ag.php <<'PHPEOF'
<?php
$p = App\Models\Product::where("slug", "casco-agv-pista-gp-r-soleluna-2022")->first();
if (! $p) { echo "NO ENCONTRADO".PHP_EOL; return; }
$n = App\Models\ProductVariant::where("product_id", $p->id)->update(["stock" => 0]);
echo "variantes a stock 0: $n · activo=".(int)$p->is_active.PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/sl_ag.php";' 2>&1 | head -5
rm -f /tmp/sl_ag.php
$PHP artisan cache:clear >/dev/null
curl -s "https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-soleluna-2022" -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',[(v['size'],v['stock']) for v in p['variants']])"
