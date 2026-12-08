#!/bin/bash
# SOLO LECTURA: estado del cupón DESCUENTO15 y del pedido FMS-0135 (sin datos personales).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\Coupon::whereRaw("UPPER(code)=?",["DESCUENTO15"])->first();
echo $c ? "CUPON: ".$c->code." | tipo ".$c->type." | valor ".$c->value." | min ".$c->minimum_amount." | usos ".$c->used_count."/".($c->max_uses ?? "∞")." | activo ".($c->is_active?"si":"no")." | inicio ".($c->start_date ?? "-")." | fin ".($c->end_date ?? "-")." | expira ".($c->expires_at ?? "-")." | user ".($c->user_id ? "si" : "no").PHP_EOL : "CUPON: no existe".PHP_EOL;
$o = App\Models\Order::where("order_number","FMS-0135")->first();
echo "PEDIDO: ".$o->status."/".$o->payment_status." | subtotal ".$o->subtotal." | desc ".$o->discount." | total ".$o->total." | MXN ".$o->payment_amount." | vence ".$o->payment_expires_at.PHP_EOL;
'
