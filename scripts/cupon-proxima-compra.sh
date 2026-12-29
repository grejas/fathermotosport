#!/bin/bash
# Crea cupones 5% "próxima compra" (inactivos) para FMS-0179 y FMS-0180; se activan cuando el pedido quede pagado.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$fin=now("America/La_Paz")->addDays(90)->endOfDay()->utc();
foreach(["FMS-0179"=>"GRACIAS0179","FMS-0180"=>"GRACIAS0180"] as $p=>$code){
 $o=App\Models\Order::where("order_number",$p)->first();
 $c=App\Models\Coupon::firstOrNew(["code"=>$code]);
 $c->forceFill(["user_id"=>null,"type"=>"percentage","value"=>5,"minimum_amount"=>0,"max_uses"=>1,"used_count"=>$c->used_count??0,"start_date"=>now()->subMinute(),"end_date"=>$fin,"expires_at"=>$fin,"is_active"=>$o && $o->payment_status==="paid"])->save();
 echo "M| ".$code." pedido=".$p." pago=".($o?->payment_status)." activo=".($c->is_active?"si":"no")." vence=".$c->expires_at->timezone("America/La_Paz")->format("d/m/Y").PHP_EOL; }' 2>&1 | grep '^M|'
