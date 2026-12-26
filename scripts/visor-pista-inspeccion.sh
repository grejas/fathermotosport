#!/bin/bash
# Solo lectura: visor Pista GP RR - variantes, colores de visor, imagenes.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::find("0a2b4948-353b-45c9-ab06-979ed48623c3");
echo "N|attrs=".json_encode(collect($p->getAttributes())->only(["colors","color","specs","has_visor_colors","stock"])->all(), JSON_UNESCAPED_UNICODE).PHP_EOL;
foreach ($p->variants as $v) { echo "N|VAR ".$v->id." color=".($v->color??"")." size=".($v->size??"")." finish=".($v->finish??"")." stock=".$v->stock." act=".(int)$v->is_active.PHP_EOL; }
foreach ($p->visorColors as $c) { echo "N|VC ".$c->id." ".json_encode($c->only(["name","slug","stock","is_active"]), JSON_UNESCAPED_UNICODE)." pivot=".$c->pivot->price.PHP_EOL; }
echo "N|TODOS VC: ".App\Models\VisorColor::query()->get()->map(fn($c)=>$c->id.":".$c->name)->implode(", ").PHP_EOL;
foreach ($p->images as $i) { echo "N|IMG ".$i->id." pos=".($i->sort_order ?? $i->position ?? "")." ".substr($i->url ?? $i->path ?? "",0,110).PHP_EOL; }
'
