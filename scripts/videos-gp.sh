#!/bin/bash
# SOLO LECTURA: URL y tamaño del video de catálogo de cada casco Pista GP activo.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\Product::where("name","like","Casco AGV Pista GP%")->where("is_active",1)->with("images")->orderBy("name")->get() as $p) { $v=$p->images->firstWhere("media_type",App\Models\ProductImage::VIDEO); if(!$v) continue; $f=public_path("storage/".$v->url); echo "V| ".$p->slug." | ".App\Models\ProductImage::publicUrl($v->url)." | ".(is_file($f)?round(filesize($f)/1048576,1)."MB":"?").PHP_EOL; }' 2>&1 | grep -E "^V\| |Error" | sed 's/^/M| /' | cut -c1-260
