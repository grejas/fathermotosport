#!/bin/bash
# Solo lectura: pedidos pagados y creados desde el 1-dic (número, método, monto, hora). Sin datos de clientes.
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (App\Models\Order::where("created_at", ">=", "2026-12-01")->orderBy("created_at")->get() as $o) {
  echo "PED ".$o->order_number." ".$o->payment_method." ".$o->payment_status." ".$o->status." $".$o->total." ".$o->created_at->toDateTimeString()." paid=".optional($o->paid_at)->toDateTimeString()."\n";
}'
