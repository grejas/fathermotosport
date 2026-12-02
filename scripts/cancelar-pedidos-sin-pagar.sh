#!/bin/bash
# Cancela pedidos puntuales sin pagar (pruebas del 1-dic y FMS-0099, duplicado de la venta FMS-0103).
# Solo toca los que siguen sin pagar; los pagados no se tocan.
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (["FMS-0089","FMS-0093","FMS-0094","FMS-0095","FMS-0096","FMS-0099"] as $n) {
  $o = App\Models\Order::where("order_number", $n)->first();
  if (! $o) { echo "$n no existe\n"; continue; }
  if ($o->payment_status === "paid") { echo "$n PAGADO, no se toca\n"; continue; }
  $o->update(["status" => "cancelled"]);
  echo "$n ".$o->payment_method." -> ".$o->fresh()->status."\n";
}'
