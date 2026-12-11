#!/bin/bash
# Oferta de recuperación (video del producto + 5 %, cupón de un uso 7 días) desde ventas@ a
# FMS-0161: débito de México rechazado por fondos insuficientes el 10-dic ~00:40 BO
# (sí de Gerson, cierre del 10-dic, 22:30 BO; mismo esquema que FMS-0151/0152).
# Frenos: no envía si el pedido ya está pagado, si el mismo correo pagó otro pedido después,
# o si esta noche (desde las 22:00 BO) ya se creó algún cupón VUELVE (otra sesión pudo haberle escrito).
# No imprime datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$o = App\Models\Order::where("order_number", "FMS-0161")->first();
if (! $o) { echo "FMS-0161: no existe".PHP_EOL; return; }
if ($o->payment_status === "paid") { echo "FMS-0161: ya está pagado, no se envía".PHP_EOL; return; }
$e = mb_strtolower(trim((string) $o->emailDelCliente()));
$pagoOtro = $e !== "" && App\Models\Order::where("created_at", ">", $o->created_at)->where("payment_status", "paid")->get()->contains(fn ($x) => mb_strtolower(trim((string) $x->emailDelCliente())) === $e);
if ($pagoOtro) { echo "FMS-0161: el cliente pagó otro pedido después, no se envía".PHP_EOL; return; }
$recientes = App\Models\Coupon::where("code", "like", "VUELVE%")->where("created_at", ">=", "2026-12-11 02:00:00")->count();
if ($recientes > 0) { echo "FMS-0161: esta noche ya se crearon {$recientes} cupones VUELVE; no se envía para no duplicar".PHP_EOL; return; }
Illuminate\Support\Facades\Artisan::call("pedidos:ofrecer-descuento", ["pedido" => ["FMS-0161"], "--pct" => 5, "--dias" => 7]);
echo trim(Illuminate\Support\Facades\Artisan::output()).PHP_EOL;
'
echo "== fin"
