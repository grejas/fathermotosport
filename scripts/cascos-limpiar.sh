#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
APPLY=${APPLY:-0}
export APPLY
$PHP artisan tinker --execute='
$apply = getenv("APPLY")==="1";
$clean = function($s,$field,$pid) use (&$log){
  $o=$s;
  // nombres: quitar "compatible"/"compatível"
  $s = preg_replace("/\s+compat[ií]vel$|\s+compatible$/iu","",$s);
  $s = preg_replace("/\b(compatible|compat[ií]vel)\s+(with|con|com)\s+/iu","",$s);
  // descripciones: quitar frases de réplica
  if (preg_match("/<\/?(p|li|ul|strong)\b/i",$s) || mb_strlen($s)>120) {
    $s = preg_replace_callback("/<(p|li)([^>]*)>(.*?)<\/(?:p|li)>/isu", function($m) use ($pid,$field){
      $in = preg_replace(["/\besta r[eé]plica\b/iu","/\bthis replica\b/iu"],["este casco","this helmet"],$m[3]);
      if (strpos($field,"pt.")===0) $in = preg_replace("/\bessa r[eé]plica\b|\besta r[eé]plica\b/iu","este capacete",$m[3]);
      $in = preg_replace(["/r[eé]plica exacta del casco de AGV/iu","/an exact replica of the AGV helmet/iu","/uma r[eé]plica exata do capacete AGV/iu","/(?:\s|&nbsp;)*(?:y|and|e)(?:\s|&nbsp;)+(?:el|the|o)(?:\s|&nbsp;)+(?:texto|text)[^.<]{0,16}RACING(?:\s|&nbsp;)+REPLICA[^.<]*/iu"],["casco de AGV","the AGV helmet","o capacete AGV",""],$in);
      $parts = preg_split("/(?<=[.!?])\s+/u", $in);
      $keep=[]; foreach($parts as $x){ if (preg_match("/r[eé]plic|replica/iu",strip_tags($x))) { echo "DEL|".$pid."|".$field."|".mb_substr(trim(strip_tags($x)),0,330).PHP_EOL; } else $keep[]=$x; }
      if (!$keep) return "";
      return "<".$m[1].$m[2].">".implode(" ",$keep)."</".$m[1].">";
    }, $s);
    // si quedó texto plano sin etiquetas con réplica
    if (!preg_match("/<p|<li/i",$s) && preg_match("/r[eé]plic|replica/iu",$s)) {
      $parts = preg_split("/(?<=[.!?])\s+/u",$s); $keep=[];
      foreach($parts as $x){ if (preg_match("/r[eé]plic|replica/iu",$x)) echo "DEL|".$pid."|".$field."|".mb_substr(trim($x),0,110).PHP_EOL; else $keep[]=$x; }
      $s=implode(" ",$keep);
    }
  }
  if ($s!==$o && mb_strlen($o)<=120) echo "REN|".$pid."|".$field."|".$o." => ".$s.PHP_EOL;
  return $s;
};
$cnt=0;
foreach (App\Models\Product::query()->where("name","like","Casco%")->get() as $p) {
  $pid=substr($p->id,0,6); $ch=false;
  foreach (["name","short_description","description","meta_title","meta_description"] as $f) {
    $v=$p->getAttribute($f); if (!is_string($v)||$v==="") continue;
    $n=$clean($v,$f,$pid); if ($n!==$v){ $p->setAttribute($f,$n); $ch=true; }
  }
  $tr=$p->translations; if (is_array($tr)) { foreach($tr as $l=>$t){ if(!is_array($t)) continue; foreach($t as $k=>$v){ if(!is_string($v)||$v==="") continue; if (in_array($k,["slug","color","sku"])) continue; $n=$clean($v,$l.".".$k,$pid); if($n!==$v){ $tr[$l][$k]=$n; $ch=true; } } } if($ch) $p->translations=$tr; }
  if ($ch) { $cnt++; if ($apply) $p->save(); }
}
echo "CAMBIADOS|".$cnt."|apply=".(int)$apply.PHP_EOL;'
if [ "$APPLY" = "1" ]; then $PHP artisan cache:clear >/dev/null 2>&1; echo "cache limpia"; fi
