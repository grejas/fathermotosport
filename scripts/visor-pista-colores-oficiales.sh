#!/bin/bash
# Agrega los acabados oficiales AGV Race 3 que faltaban: Light Smoke, Iridium Blue, Light Blue, Rainbow.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::find("0a2b4948-353b-45c9-ab06-979ed48623c3");
$eb = App\Models\VisorColor::find("5fd911a4-92c1-4400-bd2d-459c797dddd6");
$tq = App\Models\VisorColor::find("c59bdcac-4dca-47bd-ba72-05bf4c50bc94");
$defs = [
 ["AGV Light Smoke","#8a8a8a",null],
 ["AGV Iridium Blue","#1f4fd8",$eb->image_url],
 ["AGV Iridium Light Blue","#4cc3f0",$tq->image_url],
 ["AGV Iridium Rainbow","#3aa6a0",null],
];
$ids=[];
foreach ($defs as [$n,$h,$img]) {
  $c = App\Models\VisorColor::firstOrCreate(["name"=>$n], ["hex_color"=>$h,"image_url"=>$img,"is_active"=>true,"sort_order"=>0]);
  $ids[$c->id]=["price"=>null]; echo "N|".$n." id=".$c->id.PHP_EOL;
}
$p->visorColors()->syncWithoutDetaching($ids);
echo "N|total=".$p->visorColors()->count().": ".$p->visorColors()->pluck("name")->implode(", ").PHP_EOL;'
$PHP artisan cache:clear >/dev/null 2>&1
