#!/bin/bash
# Solo lectura: pedidos "PRUEBA%" del 02-dic con su estado (no toca nada).
set -u
cd "/home/u206357267/domains/fathermotosport.com/api" || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\Order::where("created_at", ">=", "2026-12-02 00:00:00")->whereHas("address", fn ($q) => $q->where("full_name", "like", "PRUEBA%"))->get() as $o)
  echo "PEDIDO {$o->order_number} status={$o->status} pago={$o->payment_status} metodo={$o->payment_method} creado={$o->created_at}\n";
echo "FIN\n";'
