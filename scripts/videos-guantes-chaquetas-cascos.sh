#!/bin/bash
# SOLO LECTURA: productos activos (guantes, chaquetas/camperas, cascos que no son Pista GP) con su video de catálogo.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\Product::where("is_active",1)->where(fn($q)=>$q->where("name","like","%guante%")->orWhere("name","like","%chaqueta%")->orWhere("name","like","%campera%")->orWhere("name","like","%chamarra%")->orWhere("name","like","%jacket%")->orWhere(fn($w)=>$w->where("name","like","%casco%")->where("name","not like","%Pista GP%")))->with("images")->orderBy("name")->get() as $p) { $v=$p->images->firstWhere("media_type",App\Models\ProductImage::VIDEO); echo "V| ".$p->slug." | ".($v?App\Models\ProductImage::publicUrl($v->url):"SIN VIDEO")." | ".$p->name.PHP_EOL; }' 2>&1 | grep "V|" | sed 's/^/M| /' | cut -c1-260
