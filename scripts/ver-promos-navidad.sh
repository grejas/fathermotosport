#!/bin/bash
# SOLO LECTURA: pedidos y usos de cupón desde el 24-dic (sin datos personales).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$desde=Carbon\Carbon::parse("2026-12-24 00:00","America/La_Paz")->utc();
$c=App\Models\Coupon::where("code","NAVIDAD5")->first();
echo "M| NAVIDAD5 usos=".($c->used_count??"?").PHP_EOL;
foreach(App\Models\Order::where("created_at",">=",$desde)->orderBy("created_at")->get() as $o){
 echo "M| ".$o->order_number." ".$o->created_at->timezone("America/La_Paz")->format("d/m H:i")." pago=".$o->payment_status." total=".$o->total." desc=".$o->discount." cupon=".($o->coupon_code ?? "-")." pais=".$o->country.PHP_EOL; }' 2>&1 | grep '^M|'
true
