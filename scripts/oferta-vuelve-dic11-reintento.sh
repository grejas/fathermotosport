#!/bin/bash
# Reintento de la oferta VUELVE a FMS-0166..0170: el envío de las 23:01 UTC falló por el límite de Resend
# (10/s). Desactiva los 5 cupones huérfanos de ese intento y envía uno por uno con pausa.
# Freno: aborta si desde las 23:05 UTC ya se creó algún cupón VUELVE. No imprime datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$n = App\Models\Coupon::where("code", "like", "VUELVE%")->where("created_at", ">=", "2026-12-11 23:05:00")->count();
if ($n > 0) { echo "Ya hay {$n} cupones VUELVE desde las 23:05 UTC; no se envía".PHP_EOL; return; }
$enviados = ["VUELVE5-L9LWO","VUELVE5-0AU6E","VUELVE5-FIFNF","VUELVE5-ABJNO","VUELVE5-AIJKS","VUELVE5-XWBF7","VUELVE5-UINA1","VUELVE5-TRKLM","VUELVE5-NT9J5","VUELVE5-PYTXR"];
$h = App\Models\Coupon::where("code", "like", "VUELVE%")->where("created_at", ">=", "2026-12-11 23:00:00")->whereNotIn("code", $enviados)->where("used_count", 0)->get();
foreach ($h as $c) { $c->is_active = false; $c->save(); }
echo "Cupones huérfanos desactivados: ".$h->count().PHP_EOL;
foreach (["FMS-0166","FMS-0167","FMS-0168","FMS-0169","FMS-0170"] as $num) {
  Illuminate\Support\Facades\Artisan::call("pedidos:ofrecer-descuento", ["pedido" => [$num], "--pct" => 5, "--dias" => 7]);
  echo trim(Illuminate\Support\Facades\Artisan::output()).PHP_EOL;
  sleep(2);
}
'
echo "== fin"
