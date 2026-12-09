#!/bin/bash
# Oferta de recuperación (video del producto + 5 %, cupón de un uso 7 días) desde ventas@ a
# FMS-0151 y FMS-0152: tarjeta de México rechazada por el banco el 9-dic 01:15 BO (sí de Gerson,
# reporte de la mañana del 9-dic). Si los dos pedidos son del mismo correo, solo se escribe al
# más reciente. No imprime datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$os = App\Models\Order::whereIn("order_number", ["FMS-0151","FMS-0152"])->where("payment_status","!=","paid")->orderByDesc("created_at")->get();
$vistos = [];
foreach ($os as $o) {
  $e = mb_strtolower(trim((string) $o->emailDelCliente()));
  if ($e !== "" && isset($vistos[$e])) { echo $o->order_number.": mismo correo que ".$vistos[$e].", se omite".PHP_EOL; continue; }
  $vistos[$e] = $o->order_number;
  Illuminate\Support\Facades\Artisan::call("pedidos:ofrecer-descuento", ["pedido" => [$o->order_number], "--pct" => 5, "--dias" => 7]);
  echo trim(Illuminate\Support\Facades\Artisan::output()).PHP_EOL;
}
'
echo "== fin"
