#!/bin/bash
# Oferta VUELVE (video + 5 %, cupón de un uso 7 días) desde ventas@ a los pedidos sin pagar del
# 9 al 11-dic (FMS-0153 a FMS-0170, 15 aptos). Sí de Gerson, 11-dic ~19:10 BO.
# Frenos: aborta si desde las 23:00 UTC del 11-dic ya se creó algún cupón VUELVE (evita doble envío);
# por pedido, no envía si el mismo correo pagó otro pedido después. El comando además salta
# pagados, de prueba, en revisión, sin correo y dados de baja. No imprime datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$n = App\Models\Coupon::where("code", "like", "VUELVE%")->where("created_at", ">=", "2026-12-11 23:00:00")->count();
if ($n > 0) { echo "Ya hay {$n} cupones VUELVE desde las 23:00 UTC; no se envía para no duplicar".PHP_EOL; return; }
$lista = ["FMS-0153","FMS-0154","FMS-0155","FMS-0157","FMS-0158","FMS-0159","FMS-0160","FMS-0162","FMS-0164","FMS-0165","FMS-0166","FMS-0167","FMS-0168","FMS-0169","FMS-0170"];
$pagados = App\Models\Order::where("payment_status","paid")->get();
$enviar = [];
foreach ($lista as $num) {
  $o = App\Models\Order::where("order_number", $num)->first();
  if (! $o) { echo "{$num}: no existe".PHP_EOL; continue; }
  $e = mb_strtolower(trim((string) $o->emailDelCliente()));
  if ($e !== "" && $pagados->contains(fn ($x) => $x->created_at > $o->created_at && mb_strtolower(trim((string) $x->emailDelCliente())) === $e)) { echo "{$num}: el cliente pagó otro pedido, no se envía".PHP_EOL; continue; }
  $enviar[] = $num;
}
if ($enviar) {
  Illuminate\Support\Facades\Artisan::call("pedidos:ofrecer-descuento", ["pedido" => $enviar, "--pct" => 5, "--dias" => 7]);
  echo trim(Illuminate\Support\Facades\Artisan::output()).PHP_EOL;
}
'
echo "== fin"
