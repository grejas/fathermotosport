#!/bin/bash
# SOLO LECTURA: pedidos de las últimas 3 horas (estado, pago, método, total, país, productos, nombre de pila, teléfono).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\Order::where("created_at",">=",now()->subHours(3))->with("items.variant.product","address")->orderByDesc("created_at")->get() as $o) {
 $it=$o->items->map(fn($i)=>($i->variant?->product?->name ?? "?")." ".($i->size?"T.".$i->size:"")." x".$i->quantity)->implode("; ");
 echo "N| ".$o->order_number." ".$o->created_at->timezone("America/La_Paz")->format("d/m H:i")." pago=".$o->payment_status." estado=".$o->status." metodo=".($o->payment_method ?? "?")." total=".$o->currency." ".$o->total." pais=".($o->address?->country ?? "?")." nombre=".explode(" ",trim((string)($o->address?->full_name ?? "")))[0]." tel=".($o->address?->phone ?? "")." locale=".$o->locale." cupon=".($o->coupon_code ?? "-")." | ".$it.PHP_EOL; }' 2>&1 | grep -E "^N\| |Error" | sed 's/^/M| /' | cut -c1-400
