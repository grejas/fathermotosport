#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$ps = App\Models\Product::query()->where("name","like","Casco%")->get();
echo "CASCOS|".$ps->count().PHP_EOL;
$seen=[];
foreach ($ps as $p) {
 $texts = ["name"=>$p->name, "short"=>$p->short_description ?? "", "desc"=>$p->description ?? ""];
 foreach (($p->translations ?? []) as $l=>$t) { if (is_array($t)) foreach ($t as $k=>$v) if (is_string($v)) $texts[$l.".".$k]=$v; }
 foreach ($texts as $k=>$v) {
  if (preg_match_all("/[^<>.]{0,60}(compatib|r[eé]plica|replica|r[eé]plic|imita|no oficial|unofficial|not official|n[aã]o oficial)[^<>]{0,80}/iu",$v,$m)) foreach ($m[0] as $s) { $key=preg_replace("/\s+/"," ",$k.":".$s); $c=$seen[$key]=($seen[$key]??0)+1; if($c==1 && count($seen)<80) echo "S|".substr($p->id,0,6)."|".$k."|".trim(preg_replace("/\s+/"," ",$s)).PHP_EOL; }
 }
}
echo "KEYS|".json_encode(array_keys($ps->first()->getAttributes())).PHP_EOL;'
