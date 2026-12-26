#!/bin/bash
# Quita de la galeria del visor Pista GP RR la tabla "RECOMMENDED FOR DAYTIME USE ONLY" (imagen pos 9).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::find("0a2b4948-353b-45c9-ab06-979ed48623c3");
$img = $p->images()->where("id","931526fa-224a-43b1-bbb1-2f02071eab7d")->first();
if (!$img) { echo "N|imagen no encontrada".PHP_EOL; return; }
echo "N|borrando ".($img->url ?? $img->path ?? "?").PHP_EOL;
$img->delete();
echo "N|imagenes restantes=".$p->images()->count().PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
echo "N|cache limpiada"
