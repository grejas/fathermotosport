#!/bin/bash
# Visor compatible AGV Pista GP R / GP RR / Corsa R: precio 45,99 USD. Pedido de Gerson, 25-dic-2026.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::find("0a2b4948-353b-45c9-ab06-979ed48623c3");
if (! $p) { echo "saltado".PHP_EOL; exit; }
$antes = $p->price;
$p->update(["price" => 45.99]);
$nv = 0;
foreach ($p->variants as $v) { if ($v->price !== null) { $v->update(["price" => 45.99]); $nv++; } }
$p->refresh();
echo "N|".$p->name."|antes=".$antes."|ahora=".$p->price."|variantes_con_precio=".$nv."/".$p->variants->count().PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
echo "OK visera precio"
