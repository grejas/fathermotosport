#!/bin/bash
# SOLO LECTURA: seguimiento del pedido FMS-0103 (GP R + chaqueta MM93).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$o = App\Models\Order::with(["items.variant","shipments"])->where("order_number","FMS-0103")->first();
echo "N| ".$o->order_number." ".$o->status."/".$o->payment_status." ship=".$o->shipping_status.PHP_EOL;
foreach ($o->items as $i) echo "N| item: ".mb_substr(($i->variant?->product?->name ?? $i->product_name),0,45)." | ".json_encode($i->variant?->only(["size","color","name"]))." | ".json_encode($i->only(["size","color","variant_name","options"])).PHP_EOL;
foreach ($o->shipments as $s) echo "N| envio: ".json_encode($s->only(["carrier","tracking_number","tracking_url","status","shipped_at"])).PHP_EOL;
echo "N| nshipments=".$o->shipments->count();
'
