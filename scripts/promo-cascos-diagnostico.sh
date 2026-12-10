#!/bin/bash
# Solo lectura: cascos por categoría/precio y promos flash existentes.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (App\Models\Product::selectRaw("category_id, price, sale_price, is_active, count(*) n")->groupBy("category_id","price","sale_price","is_active")->orderBy("category_id")->get() as $r) echo "G|cat=".$r->category_id."|price=".$r->price."|sale=".($r->sale_price??"-")."|act=".(int)$r->is_active."|n=".$r->n.PHP_EOL;
foreach (App\Models\Category::whereIn("id",[1,2,3,4,5,6,7,8,9,10])->get(["id","slug","parent_id"]) as $c) echo "C|".$c->id."|".$c->slug."|".$c->parent_id.PHP_EOL;
echo "FP|".App\Models\FlashPromo::count()." promos en total".PHP_EOL;
foreach (App\Models\FlashPromo::latest()->take(3)->get() as $f) echo "F|".$f->id."|".$f->promo_text."|".$f->starts_at."|".$f->ends_at."|rec=".(int)$f->is_recurring.PHP_EOL;
' 2>&1 | head -60
