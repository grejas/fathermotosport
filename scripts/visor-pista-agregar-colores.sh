#!/bin/bash
# Agrega al visor Pista GP RR los colores de visor que aparecen en sus fotos (sin quitar los 5 actuales).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::find("0a2b4948-353b-45c9-ab06-979ed48623c3");
$ids = ["5fd911a4-92c1-4400-bd2d-459c797dddd6","32698d5a-c320-46c8-a278-18652178d1e5","c59bdcac-4dca-47bd-ba72-05bf4c50bc94","c949900d-3e5d-4756-98c0-c52de5517dbf","e044f672-a0e5-4284-8d87-a3c92f92ca27"];
foreach ($ids as $id) { $c = App\Models\VisorColor::find($id); echo "N|nuevo ".$c->name." img=".(int)!empty($c->image_url ?? $c->image)." activo=".(int)$c->is_active.PHP_EOL; }
$p->visorColors()->syncWithoutDetaching(collect($ids)->mapWithKeys(fn($i)=>[$i=>["price"=>null]])->all());
echo "N|total colores=".$p->visorColors()->count().": ".$p->visorColors()->pluck("name")->implode(", ").PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
echo "N|cache limpiada"
