#!/bin/bash
# Pedido de Gerson (30-dic): Alas LED American -> 109.99 USD. Luego invalida la caché de productos de la web.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","alas-led-american")->firstOrFail();
$antes = $p->price;
$p->update(["price"=>109.99]);
$f = $p->fresh();
echo "alas-led-american ANTES=$antes AHORA={$f->price} sale=".($f->sale_price ?? "null").PHP_EOL;
echo "REVALIDADO=".(app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "si" : "no").PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
