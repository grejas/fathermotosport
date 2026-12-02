#!/bin/bash
# Cancela los pedidos de prueba de Afterpay (destinatario "PRUEBA AFTERPAY FMS", sin pagar).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$q = App\Models\Order::whereHas("address", fn($a) => $a->where("full_name", "PRUEBA AFTERPAY FMS"))->where("payment_status", "!=", "paid");
foreach ($q->get() as $o) { echo $o->order_number." ".$o->payment_status." ".$o->status." -> cancelled\n"; $o->update(["status" => "cancelled"]); }
echo "Pagados con ese nombre (no se tocan): ".App\Models\Order::whereHas("address", fn($a) => $a->where("full_name", "PRUEBA AFTERPAY FMS"))->where("payment_status", "paid")->count()."\n";
'
