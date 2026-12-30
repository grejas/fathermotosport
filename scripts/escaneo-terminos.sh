#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$re="/compat|r[eé]plic|replica|primera l[ií]nea|primeira linha|first[- ]line|first[- ]class/iu";
$tot=[];
foreach (App\Models\Product::query()->get() as $p) {
  foreach ($p->getAttributes() as $k=>$v) { if (!is_string($v)||in_array($k,["id","slug"])) continue;
    if (preg_match_all("/.{0,45}(compat|r[eé]plic|replica|primera l[ií]nea|primeira linha|first[- ]line).{0,45}/iu",$v,$m)) foreach(array_slice($m[0],0,3) as $x){ $tot[$k]=($tot[$k]??0)+1; echo "P|".substr($p->id,0,6)."|".mb_substr($p->name,0,28)."|".$k."|".str_replace(["\n","\r"]," ",$x).PHP_EOL; } }
}
foreach ($tot as $k=>$n) echo "TOT|$k|$n".PHP_EOL;
foreach (App\Models\ProductVariant::query()->get() as $v) { $b=json_encode($v->getAttributes(),JSON_UNESCAPED_UNICODE); if(preg_match($re,$b)) echo "V|".substr($v->id,0,6)."|".mb_substr($b,0,160).PHP_EOL; }
foreach (App\Models\Category::query()->get() as $c) { $b=json_encode($c->getAttributes(),JSON_UNESCAPED_UNICODE); if(preg_match($re,$b)) echo "C|".mb_substr($b,0,200).PHP_EOL; }' 2>&1
