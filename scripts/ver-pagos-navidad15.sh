#!/bin/bash
# SOLO LECTURA: ¿alguno de los 26 pedidos (o su cliente) ya pagó? Solo números de pedido.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$nums=["FMS-0123","FMS-0125","FMS-0126","FMS-0127","FMS-0128","FMS-0130","FMS-0131","FMS-0132","FMS-0133","FMS-0134","FMS-0135","FMS-0136","FMS-0137","FMS-0138","FMS-0139","FMS-0140","FMS-0141","FMS-0142","FMS-0144","FMS-0145","FMS-0146","FMS-0147","FMS-0149","FMS-0150","FMS-0154","FMS-0155"];
foreach (App\Models\Order::whereIn("order_number",$nums)->orderBy("order_number")->get() as $o) {
  $e = strtolower((string)$o->emailDelCliente());
  $p = $e ? App\Models\Order::paid()->where("created_at",">=",$o->created_at)->where(fn($q)=>$q->whereRaw("LOWER(guest_email)=?",[$e])->orWhereRaw("LOWER(notification_email)=?",[$e]))->pluck("order_number")->implode(",") : "";
  if ($o->payment_status==="paid" || $p) echo "P| ".$o->order_number." pagó ".($p?:$o->order_number).PHP_EOL;
}
echo "P| fin".PHP_EOL;'
