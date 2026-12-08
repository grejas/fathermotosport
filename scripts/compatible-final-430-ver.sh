#!/bin/bash
# Solo lectura: cascos de 430 USD y sus nombres (es/en/pt).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$ps = App\Models\Product::where("price",430)->get();
echo "TOTAL430=".$ps->count().PHP_EOL;
foreach ($ps as $p) { echo "ROW|".$p->id."|".($p->is_active?1:0)."|".$p->name."|".json_encode($p->translations["en"]["name"]??null)."|".json_encode($p->translations["pt"]["name"]??null).PHP_EOL; }
'
