#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$fix=function($s){
  $s=preg_replace("/(<strong>)?Compatibilidad:(<\/strong>)?/u","$1Para:$2",$s);
  $s=preg_replace("/verificando la compatibilidad con el modelo de casco/u","verificando que corresponda a tu modelo de casco",$s);
  $s=preg_replace("/\bcompatibilidad\b/iu","ajuste",$s);
  return $s; };
$n=0;
foreach (App\Models\Product::query()->whereIn("slug",["aleron-de-casco-agv-pista-gp-r-missano-2","visera-para-casco-agv-k1-k3-y-k5","bolts-agv-pista-gp-r-rr-corsa-corsa-r-pi"])->orWhere("slug","like","aleron-de-casco-agv%")->orWhere("slug","like","visera-para-casco-agv%")->orWhere("slug","like","bolts-agv%")->get() as $p) {
  $ch=false;
  foreach(["name","short_description","description","meta_title","meta_description"] as $f){ $v=$p->getAttribute($f); if(is_string($v)&&preg_match("/compatib/iu",$v)){ $p->setAttribute($f,$fix($v)); $ch=true; } }
  $sp=$p->specs; if(is_array($sp)){ $new=[]; foreach($sp as $k=>$v){ $nk=is_string($k)?$fix($k):$k; $nv=is_string($v)?$fix($v):$v; if($nk!==$k||$nv!==$v)$ch=true; $new[$nk]=$nv; } $p->specs=$new; }
  $tr=$p->translations; if(is_array($tr)){ array_walk_recursive($tr,function(&$v) use($fix,&$ch){ if(is_string($v)&&preg_match("/compatib/iu",$v)){ $v=$fix($v); $ch=true; } }); $p->translations=$tr; }
  if($ch){ $p->save(); $n++; echo $p->slug.PHP_EOL; }
}
echo "CAMBIADOS|".$n.PHP_EOL;'
$PHP artisan tinker --execute='Cache::flush(); echo "cache ok".PHP_EOL;'
