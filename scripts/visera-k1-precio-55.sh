#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::find("287ee6fa-a8e6-43de-bed2-bbaa39b95c89");
$a=$p->price; $p->update(["price"=>55.00]);
echo "N|".$p->name."|antes=".$a."|ahora=".$p->fresh()->price.PHP_EOL;'
$PHP artisan cache:clear >/dev/null 2>&1
