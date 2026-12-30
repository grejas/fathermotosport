#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
APPLY=${APPLY:-0}; export APPLY
$PHP artisan tinker --execute='
$apply = getenv("APPLY")==="1";
$C="compatible|compatibles|compat[ií]vel|compat[ií]veis";
$clean = function($s,$field,$pid,$isName) use ($C){
  $o=$s; if (preg_match("/Alpinestars/i",$s)) return $s;
  if ($isName) {
    $s = preg_replace("/\s+($C)\s+(con|with|com)\s+/iu"," ",$s);
    $s = preg_replace("/\b($C)\s+(con|with|com)\s+/iu","",$s);
    $s = preg_replace("/\s+($C)$/iu","",$s);
  } else {
    $s = preg_replace("/(^|[>.!?]\s*)(Compatible|Compat[ií]vel)\s+con\s+/u","$1Para ",$s);
    $s = preg_replace("/(^|[>.!?]\s*)Compatible\s+with\s+/u","$1For ",$s);
    $s = preg_replace("/(^|[>.!?]\s*)(Compat[ií]vel)\s+com\s+/u","$1Para ",$s);
    $s = preg_replace("/\b(compatibles?|compat[ií]veis|compat[ií]vel)\s+con\s+/iu","para ",$s);
    $s = preg_replace("/\bcompatible\s+with\s+/iu","for ",$s);
    $s = preg_replace("/\b(compat[ií]vel|compat[ií]veis)\s+com\s+/iu","para ",$s);
    $s = preg_replace("/\s+(compatibles|compatible|compat[ií]veis|compat[ií]vel)(?=[\s,.;:<])/iu","",$s);
    $s = preg_replace("/\s+compat(ible|ibles)\s+(AGV|Shoei)/iu"," $2",$s);
  }
  if ($s!==$o) echo "CHG|".$pid."|".$field."|".mb_substr(trim(strip_tags(preg_replace("/^.*?(.{0,60}compat.{0,70}).*$/isu","$1",$o))),0,140)." => ".mb_substr(trim(strip_tags(preg_replace("/^.*?(.{0,30}(para|for|AGV|Shoei).{0,80}).*$/isu","$1",$s))),0,0).PHP_EOL;
  return $s;
};
$cnt=0;
foreach (App\Models\Product::query()->get() as $p) {
  $pid=substr($p->id,0,6)."/".mb_substr($p->name,0,30); $ch=false;
  foreach (["name"=>1,"short_description"=>0,"description"=>0,"meta_title"=>1,"meta_description"=>0] as $f=>$isName) {
    $v=$p->getAttribute($f); if (!is_string($v)||$v==="") continue;
    $n=$clean($v,$f,$pid,$isName&&mb_strlen($v)<150); if ($n!==$v){ $p->setAttribute($f,$n); $ch=true; }
  }
  $tr=$p->translations; $c2=false;
  if (is_array($tr)) { foreach($tr as $l=>$t){ if(!is_array($t)) continue; foreach($t as $k=>$v){ if(!is_string($v)||$v===""||in_array($k,["slug","color","sku"])) continue; $n=$clean($v,$l.".".$k,$pid,in_array($k,["name","meta_title"])&&mb_strlen($v)<150); if($n!==$v){ $tr[$l][$k]=$n; $c2=true; } } } if($c2){ $p->translations=$tr; $ch=true; } }
  if ($ch) { $cnt++; if ($apply) $p->save(); }
}
echo "CAMBIADOS|".$cnt."|apply=".(int)$apply.PHP_EOL;
foreach (App\Models\Product::query()->get() as $p) { $b=json_encode([$p->name,$p->short_description,$p->description,$p->translations],JSON_UNESCAPED_UNICODE); if (preg_match_all("/.{0,50}compat.{0,50}/iu",$b,$m)) foreach(array_slice($m[0],0,2) as $x) echo "QUEDA|".substr($p->id,0,6)."|".$x.PHP_EOL; }'
if [ "$APPLY" = "1" ]; then $PHP artisan cache:clear >/dev/null 2>&1; echo "cache limpia"; fi
