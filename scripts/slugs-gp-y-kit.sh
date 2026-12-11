#!/bin/bash
# Slugs de los cascos Pista GP (solo lectura) y envío del 10 % al carrito con solo el kit de botón.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\Product::where("name","like","Casco AGV Pista GP%")->where("is_active",1)->orderBy("name")->get() as $p) echo "S| ".$p->slug." | ".$p->name.PHP_EOL;' 2>&1 | grep -E "^S\| |Error" | sed 's/^/M| /' | cut -c1-200
bash "$(dirname "$0")/kit-boton-1212.sh"
