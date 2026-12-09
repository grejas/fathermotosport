#!/bin/bash
# SOLO LECTURA: estado de los cupones NAVIDAD15/NAVIDAD20 y de los pedidos FMS-0142..0153.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\Coupon::whereIn("code",["NAVIDAD15","NAVIDAD20","DESCUENTO15"])->get() as $c) echo "K| ".$c->code." | ".$c->type." ".$c->value." | min ".$c->minimum_amount." | uso ".$c->used_count."/".($c->max_uses??"-")." | ".($c->start_date?->toDateTimeString()??"-")." -> ".($c->end_date?->toDateTimeString()??"-")." | exp ".($c->expires_at?->toDateTimeString()??"-")." | activo ".($c->is_active?1:0)." | user ".($c->user_id??"-").PHP_EOL;
foreach (App\Models\Order::where("order_number",">=","FMS-0142")->orderBy("order_number")->get() as $o) echo "O| ".$o->order_number." | ".$o->status."/".$o->payment_status." | ".$o->total.PHP_EOL;'
