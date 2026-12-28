#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$n=0;
foreach (App\Models\Product::query()->get() as $p) {
 $blob = json_encode([$p->name,$p->description ?? null, $p->short_description ?? null, $p->getAttributes()], JSON_UNESCAPED_UNICODE);
 if (!preg_match("/compatibl/i",$blob)) continue;
 $n++;
 foreach ($p->getAttributes() as $k=>$v) { if (is_string($v) && preg_match("/compatibl/i",$v)) { preg_match("/.{0,50}compatibl.{0,40}/iu",$v,$m); echo "N|".substr($p->id,0,8)."|".mb_substr($p->name,0,50)."|".$k."|".str_replace(["\n","\r"]," ",$m[0] ?? "").PHP_EOL; } }
}
echo "TOTAL|".$n.PHP_EOL;'
