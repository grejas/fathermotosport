#!/bin/bash
# Solo lectura: fotos y videos de los cascos más pedidos.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (["Gloss Black","Winter Test 2017 Tavullia","Misano 2 2021","Joan Mir World Champion","Misano 2019 Watermelon"] as $n) {
  foreach (App\Models\Product::where("name","like","%".$n."%")->get() as $p) {
    echo "## ".$p->name." · ".$p->slug.PHP_EOL;
    foreach ($p->images()->orderByDesc("is_primary")->get() as $i) echo "   ".$i->url.PHP_EOL;
  }
}'
