#!/bin/bash
# Guantes vuelven al 10 % de la promo 12.12 (pedido de Gerson, 10-dic): se apaga el descuento de
# categoría de Guantes (id 2) que estaba en 15 %. Queda el precio de oferta propio de cada guante
# (10 %, puesto por promo-1212-precios.sh). Chaquetas (id 5, 10 %) no se toca. Sin correos ni avisos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\Category::find(2);
if (!$c || $c->slug !== "guantes") { echo "G| ABORTO: la categoría 2 no es guantes. No se tocó nada.".PHP_EOL; return; }
$c->update(["discount_active" => false, "discount_percent" => 10]);
$c->refresh();
echo "G| Guantes categoría: ".($c->discount_active?"activo":"apagado")." ".$c->discount_percent."% · vigente=".($c->descuentoVigente()?"sí":"no").PHP_EOL;
$pf = app(App\Services\PrecioFinal::class);
$ps = App\Models\Product::whereIn("category_id", App\Models\Category::idsConDescendientes(2))->where("is_active", true)->get();
$res = $ps->groupBy(fn($p) => ($pf->de($p)["discount_source"] ?? "sin descuento")." ".$pf->de($p)["discount_percent"]."%")->map->count();
foreach ($res as $k => $n) echo "G| guantes $k: $n".PHP_EOL;
$ej = $ps->first(); if ($ej) echo "G| ej. ".$ej->name.": ".$ej->price." → ".$pf->de($ej)["final_price"].PHP_EOL;
$ch = App\Models\Category::find(5);
echo "G| Chaquetas: ".($ch->discount_active?"activo":"apagado")." ".$ch->discount_percent."% hasta ".$ch->discount_ends_at." UTC · vigente=".($ch->descuentoVigente()?"sí":"no").PHP_EOL;
' 2>&1 | grep '^G|'
$PHP artisan optimize:clear >/dev/null 2>&1
echo "G| API $(curl -s -o /dev/null -w '%{http_code}' 'https://api.fathermotosport.com/api/v1/products?category=2')"
