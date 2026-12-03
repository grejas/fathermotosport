#!/bin/bash
# Cancela el pedido de prueba "PRUEBA Claude QA" (02-dic, ventas@, sin pagar). No toca pedidos pagados.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$q = App\Models\Order::where("guest_email","ventas@fathermotosport.com")
  ->whereDate("created_at","2026-12-02")
  ->where("payment_status","!=","paid");
foreach ($q->get() as $o) {
  echo $o->order_number." · antes: ".$o->status."/".$o->payment_status.PHP_EOL;
  if ($o->status !== "cancelled") { $o->update(["status"=>"cancelled"]); }
  echo $o->order_number." · ahora: ".$o->fresh()->status.PHP_EOL;
}
echo "Revisados: ".$q->count().PHP_EOL;
'
