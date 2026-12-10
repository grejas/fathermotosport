#!/bin/bash
# Quita la 2.ª imagen del casco AGV Pista GP R Soleluna 2022 (nuevo). Solo la fila de la base; el archivo no se borra.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/sl_img.php <<'PHPEOF'
<?php
$p = App\Models\Product::where("slug", "casco-agv-pista-gp-r-soleluna-2022")->first();
if (! $p) { echo "NO ENCONTRADO".PHP_EOL; return; }
$imgs = App\Models\ProductImage::where("product_id", $p->id)->orderByDesc("is_primary")->orderBy("sort_order")->orderBy("id")->get();
foreach ($imgs as $i) echo "ANTES|".$i->id."|prim=".(int)$i->is_primary."|orden=".$i->sort_order.PHP_EOL;
if ($imgs->count() < 2) { echo "SIN 2da imagen, no se toca".PHP_EOL; return; }
$segunda = $imgs[1];
$segunda->delete();
App\Models\ProductImage::where("product_id", $p->id)->orderByDesc("is_primary")->orderBy("sort_order")->orderBy("id")->get()->each(fn ($i, $k) => $i->update(["sort_order" => $k]));
foreach (App\Models\ProductImage::where("product_id", $p->id)->orderBy("sort_order")->get() as $i) echo "DESPUES|".$i->id."|prim=".(int)$i->is_primary."|orden=".$i->sort_order.PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/sl_img.php";' 2>&1 | head -20
rm -f /tmp/sl_img.php
$PHP artisan cache:clear >/dev/null
echo "OK imagen 2 quitada"
