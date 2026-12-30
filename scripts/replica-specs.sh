#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/rep.php <<'PHPEOF'
$apply = getenv("APPLY")==="1";
$re = "/r[eé]plic|replica|primera l[ií]nea|primeira linha|first[- ]line/iu";
$fix = function($s){
  $s = preg_replace("/\b(?:R[eé]plica|Replica)\s+(?:exacta\s+|exata\s+|exact\s+)?(?:of the|of|del|de la|de los|de|do|da|dos)\s+(?:the\s+)?/iu","",$s);
  $s = preg_replace("/\b(?:R[eé]plica|Replica)\b\s*/iu","",$s);
  return mb_strtoupper(mb_substr($s,0,1)).mb_substr($s,1);
};
$walk = function(&$v,$path) use (&$walk,$re,$fix,&$hits,$pid){
  if (is_array($v)) { foreach ($v as $k=>&$x) $walk($x,$path."/".$k); return; }
  if (is_string($v) && preg_match($re,$v)) { $n=$fix($v); $hits[]=[$path,$v,$n]; $v=$n; }
};
$n=0;
foreach (App\Models\Product::query()->get() as $p) {
  if (stripos($p->name,"Dainese")!==false) continue;
  $upd=[]; $hits=[]; $pid=$p->id;
  foreach ($p->getAttributes() as $k=>$raw) {
    if (!is_string($raw) || in_array($k,["id","slug"])) continue;
    $d=json_decode($raw,true);
    if (is_array($d)) { $walk($d,$k); $new=json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); if ($new!==$raw && preg_match($re,$raw)===0 ? false : $new!==$raw) $upd[$k]=$new; }
    elseif (preg_match($re,$raw)) { $hits[]=[$k,$raw,$fix($raw)]; $upd[$k]=$fix($raw); }
  }
  foreach ($hits as $h) echo "H|".substr($p->id,0,6)."|".mb_substr($p->name,0,24)."|".$h[0]."|".mb_substr($h[1],0,90)." => ".mb_substr($h[2],0,90).PHP_EOL;
  if ($upd) { $n++; if ($apply) DB::table($p->getTable())->where("id",$p->id)->update($upd); }
}
echo "PRODUCTOS_CON_CAMBIO|$n|apply=".($apply?1:0).PHP_EOL;
if ($apply) Cache::flush();
PHPEOF
$PHP artisan tinker --execute="$(cat /tmp/rep.php)" 2>&1
