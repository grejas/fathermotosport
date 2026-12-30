#!/bin/bash
# Agrega la foto de etiqueta Breathe Divinity (ya en storage) a 3 hoodies nuevos. Idempotente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$u="products/6af7060885c46_etiqueta_breathe_divinity_original.jpg";
foreach(["bear-divinity-pullover-hoodie","sudadera-tarnished-dragon-soul","sudadera-v5-reflective-hoodie-purple"] as $s){
 $p=App\Models\Product::where("slug",$s)->first(); if(!$p){echo "NO $s\n";continue;}
 if($p->images()->where("url","like","%etiqueta_breathe%")->exists()){echo "YA $s\n";continue;}
 $p->images()->create(["url"=>$u,"sort_order"=>($p->images()->max("sort_order")+1),"is_primary"=>false]);
 echo "OK $s\n";
}
Cache::flush(); echo "cache ok\n";' 2>&1
