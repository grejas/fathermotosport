#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (App\Models\Product::query()->where(function($q){$q->where("name","like","%visor%")->orWhere("name","like","%visera%");})->get() as $p) {
 echo "N|".$p->id."|".$p->name."|".$p->price."|act=".(int)$p->is_active."|var=".$p->variants->count()."|vp=".$p->variants->whereNotNull("price")->count()."|cols=".$p->visorColors()->count().PHP_EOL; }'
