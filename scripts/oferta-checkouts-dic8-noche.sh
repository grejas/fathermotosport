#!/bin/bash
# Oferta de recuperación (video de las alas LED + 5 %, cupón de un uso 7 días) desde ventas@ a los
# checkouts sin pagar del 8-dic noche (pedido de Gerson). Si dos pedidos son del mismo correo,
# solo se escribe al más reciente. No imprime datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$os = App\Models\Order::whereIn("order_number", ["FMS-0142","FMS-0143","FMS-0144"])->where("payment_status","!=","paid")->orderByDesc("created_at")->get();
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
