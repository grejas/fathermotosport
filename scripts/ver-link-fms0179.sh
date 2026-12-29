#!/bin/bash
# SOLO LECTURA: link "Retomar mi pedido" de FMS-0179 y productos (sin datos personales).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$o=App\Models\Order::with("items")->where("order_number","FMS-0179")->first();
echo "M| link=".rtrim(config("app.frontend_url") ?: "https://fathermotosport.com","/")."/r/".App\Services\WhatsApp\RecuperacionWhatsapp::codigo($o).PHP_EOL;
foreach($o->items as $i){ echo "M| item ".json_encode(collect($i->getAttributes())->only(["product_name","variant_name","name","quantity","price"]),JSON_UNESCAPED_UNICODE).PHP_EOL; }' 2>&1 | grep '^M|'
true
