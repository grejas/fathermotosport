#!/bin/bash
# Alas LED americanas -> 89.99 USD; alas LED dragón con cadena -> 75.99 USD.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (["alas-led-american" => 89.99, "alas-led-dragon-con-cadena" => 75.99] as $slug => $precio) {
    $p = App\Models\Product::where("slug", $slug)->first();
    if (!$p) { echo "N| $slug NO existe".PHP_EOL; continue; }
    $antes = $p->price; $p->update(["price" => $precio]); $p = $p->fresh();
    echo "N| $slug antes=$antes ahora=".$p->price." sale=".($p->sale_price ?? "null").PHP_EOL;
}
' 2>&1 | grep '^N|'
$PHP artisan cache:clear >/dev/null 2>&1
