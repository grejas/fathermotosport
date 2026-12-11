#!/bin/bash
# SOLO LECTURA: pedidos con correo @example.com (¿pruebas?): fecha, origen, si tienen teléfono. Sin datos personales.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$q = App\Models\Order::query()->where(fn($w)=>$w->where("notification_email","like","%@example.com")->orWhere("guest_email","like","%@example.com")->orWhereHas("user", fn($u)=>$u->where("email","like","%@example.com")));
echo "X| total pedidos example.com: ".$q->count()." · pagados: ".(clone $q)->where("payment_status","paid")->count().PHP_EOL;
foreach ((clone $q)->with("address","user")->orderBy("created_at")->get() as $o) { $tel=preg_replace("/\D/","",(string)($o->address?->phone ?? "")); $nom=(string)($o->address?->full_name ?? $o->user?->first_name ?? "");
 echo "X| ".$o->order_number." ".$o->created_at->format("Y-m-d H:i")." pago=".$o->payment_status." pais=".($o->address?->country ?? "?")." tel=".(strlen($tel)?substr($tel,0,4)."…(".strlen($tel).")":"no")." nombre_test=".(preg_match("/test|prueba|claude|qa/i",$nom.$o->emailDelCliente())?"si":"no")." user=".($o->user_id?"si":"no").PHP_EOL; }' 2>&1 | grep -E "^X\| |Error|Exception" | sed 's/^/M| /' | cut -c1-200
