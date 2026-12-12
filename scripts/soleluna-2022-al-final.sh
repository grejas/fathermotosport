#!/bin/bash
# Manda el casco AGV Pista GP R Soleluna 2022 (agotado) al final de la lista del catálogo (show_last).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug", "casco-agv-pista-gp-r-soleluna-2022")->first();
if (!$p) { echo "N| no existe".PHP_EOL; return; }
echo "N| antes show_last=".(int)$p->show_last.PHP_EOL;
$p->show_last = true; $p->save();
echo "N| después show_last=".(int)$p->fresh()->show_last.PHP_EOL;
' 2>&1 | grep '^N|'
$PHP artisan cache:clear >/dev/null 2>&1
