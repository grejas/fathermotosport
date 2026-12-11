#!/bin/bash
# Oferta de recuperación (video del producto + 5 %, cupón de un uso 7 días) desde ventas@ a
# FMS-0171: USD 428,99 sin pagar desde el 11-dic ~13:11 BO (requires_payment_method en Stripe).
# Sí de Gerson, cierre del 11-dic (~18:50 BO); mismo esquema que FMS-0161.
# Frenos: no envía si el pedido ya está pagado, si el mismo correo pagó otro pedido después,
# o si hoy (desde las 18:00 BO) ya se creó algún cupón VUELVE (otra sesión pudo haberle escrito).
# No imprime datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$o = App\Models\Order::where("order_number", "FMS-0171")->first();
if (! $o) { echo "FMS-0171: no existe".PHP_EOL; return; }
echo "FMS-0171: ".$o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | ".$o->total." | ".($o->address?->country ?? "-").PHP_EOL;
if ($o->payment_status === "paid") { echo "FMS-0171: ya está pagado, no se envía".PHP_EOL; return; }
$e = mb_strtolower(trim((string) $o->emailDelCliente()));
if ($e === "") { echo "FMS-0171: sin correo, no se envía".PHP_EOL; return; }
$pagoOtro = App\Models\Order::where("created_at", ">", $o->created_at)->where("payment_status", "paid")->get()->contains(fn ($x) => mb_strtolower(trim((string) $x->emailDelCliente())) === $e);
if ($pagoOtro) { echo "FMS-0171: el cliente pagó otro pedido después, no se envía".PHP_EOL; return; }
$recientes = App\Models\Coupon::where("code", "like", "VUELVE%")->where("created_at", ">=", "2026-12-11 22:00:00")->count();
if ($recientes > 0) { echo "FMS-0171: hoy ya se crearon {$recientes} cupones VUELVE; no se envía para no duplicar".PHP_EOL; return; }
Illuminate\Support\Facades\Artisan::call("pedidos:ofrecer-descuento", ["pedido" => ["FMS-0171"], "--pct" => 5, "--dias" => 7]);
echo trim(Illuminate\Support\Facades\Artisan::output()).PHP_EOL;
'
echo "== fin"
