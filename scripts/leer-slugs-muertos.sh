#!/bin/bash
# Solo lectura: para cada slug de producto que hoy da 404 (Search Console: "Duplicada sin canónica"),
# muestra nombre, estado y el producto activo con el mismo nombre. No cambia nada.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
$PHP artisan tinker --execute='
$slugs = ["agv-pista-gp-r-black","agv-pista-gp-r-en-la-grafica","agv-pista-gp-r-misano-2015-pop","agv-pista-gp-r-performante-carbonred","agv-pista-gp-rossi-project-46-0","agv-pista-gp-rr-black-carbon","agv-pista-gpr-gold","alpinestars-kanga-v2-waist-bag-black-gold","alpinestars-kanga-v2-waist-bag-redfluo","alpinestars-mm93-twin-ring-v2","alpinestars-supertch-r10-arius-rojo","casco-agv-carbono-iridiscente","casco-agv-pista-gp-r-joan-mir-world-champion-2020","casco-agv-pista-gp-r-rossi-winter-test-2021","casco-agv-pista-gp-rr-black-brillante","guantes-alpinestars-gp-pro-r4","rinonera-alpinestars-kanga-v2-waist-bag-black-gold","rinonera-alpinestars-mm9-waist-bag-bluered","ruroc-atlas-40-x-serpiente-rheon","shoei-x-fourteen-marquez-6-tc-1"];
foreach ($slugs as $s) {
  $p = App\Models\Product::withTrashed()->where("slug", $s)->first();
  if (! $p) { echo $s." | NO EXISTE".PHP_EOL; continue; }
  $gem = App\Models\Product::where("is_active", true)->where("id", "!=", $p->id)->where(function($q) use ($p) { $q->where("name", $p->name)->orWhere("sku", $p->sku); })->pluck("slug")->implode(",");
  echo $s." | ".$p->name." | activo=".(int)$p->is_active." borrado=".($p->trashed()?1:0)." | sku=".$p->sku." | gemelo=".$gem.PHP_EOL;
}'
