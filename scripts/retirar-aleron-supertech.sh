#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$n=DB::table("products")->where("name","like","Alerón Alpinestars Supertech R10%")->update(["is_active"=>false]);
echo "DESACTIVADOS|$n".PHP_EOL;
foreach (DB::table("products")->where("name","like","%Supertech R10%")->get() as $p) echo "P|".mb_substr($p->name,0,45)."|activo=".$p->is_active.PHP_EOL;
Cache::flush();' 2>&1
