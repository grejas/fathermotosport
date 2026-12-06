#!/bin/bash
# Visera AGV GP RGP RR Corsa R: color transparente (AGV Clear) a 55 USD, demás colores al
# precio del producto (69.99), y 20 unidades disponibles.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan migrate --force --no-interaction 2>&1 | tail -3
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","visor-pista-agv-gp-rgp-rrcorsa-r")->firstOrFail();
$clear = $p->visorColors()->where("visor_colors.name","like","%Clear%")->get();
if ($clear->count() !== 1) { echo "ERROR: colores Clear encontrados=".$clear->count(); return; }
$p->visorColors()->updateExistingPivot($clear->first()->id, ["price"=>55]);
$p->visorColors()->where("visor_colors.id","!=",$clear->first()->id)->get()->each(fn($c)=>$p->visorColors()->updateExistingPivot($c->id, ["price"=>null]));
$v = $p->variants()->where("is_active",true)->get();
if ($v->count() !== 1) { echo "ERROR: variantes=".$v->count(); return; }
$v->first()->update(["stock"=>20]);
foreach ($p->fresh()->visorColors as $c) echo $c->name."=".($c->pivot->price ?? "69.99(producto)")." | ";
echo "STOCK=".$v->first()->fresh()->stock;
'
echo
