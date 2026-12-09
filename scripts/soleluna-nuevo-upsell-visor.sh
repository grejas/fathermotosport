#!/bin/bash
# El Soleluna 2022 nuevo también ofrece el visor al 20 % tras comprar el casco.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\Product::where("slug","casco-agv-pista-gp-r-soleluna-2022")->firstOrFail();
$v = App\Models\Product::where("name","like","Visor%Pista GP R%")->orderBy("created_at")->firstOrFail();
$r = App\Models\UpsellRule::updateOrCreate(["trigger_product_id"=>$c->id,"trigger_category_id"=>null,"offer_product_id"=>$v->id,"offer_category_id"=>null],["discount_percent"=>20,"last_chance_discount_percent"=>null,"priority"=>50,"upsell_group"=>null,"is_active"=>true]);
echo "REGLA #".$r->id." ".$r->discount_percent."% activa=".(int)$r->is_active.PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
