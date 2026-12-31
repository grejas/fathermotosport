#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$fix=function($s){ $s=preg_replace("/R[eé]plica del [uú]ltimo casco especial de /u","Último casco especial de ",$s); $s=preg_replace("/R[eé]plica del casco (de|del) /u","Casco $1 ",$s); return $s; };
$n=0;
foreach (App\Models\Product::query()->where("name","like","Casco%")->get() as $p) {
  $ch=false;
  $sp=$p->specs;
  if (is_array($sp)) { foreach($sp as $k=>$v){ if(is_string($v)&&preg_match("/r[eé]plica/iu",$v)){ $nv=$fix($v); if($nv!==$v){ $sp[$k]=$nv; $ch=true; echo substr($p->id,0,6)."|specs|".$nv.PHP_EOL; } } } if($ch) $p->specs=$sp; }
  $tr=$p->translations; $ct=false;
  if (is_array($tr)) { array_walk_recursive($tr,function(&$v,$k) use($fix,&$ct){ if(is_string($v)&&preg_match("/r[eé]plica|replica/iu",$v)){ $nv=$fix($v); if($nv!==$v){$v=$nv;$ct=true;} } }); if($ct){ $p->translations=$tr; $ch=true; echo substr($p->id,0,6)."|translations".PHP_EOL; } }
  if($ch){ $p->save(); $n++; }
}
echo "CAMBIADOS|".$n.PHP_EOL;'
$PHP artisan tinker --execute='Cache::flush(); echo "cache ok".PHP_EOL;'
