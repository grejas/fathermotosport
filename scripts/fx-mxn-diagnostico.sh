#!/bin/bash
# SOLO LECTURA: tipo de cambio USD→MXN que usa la tienda vs. las fuentes, y lo cobrado en los
# pedidos de México recientes. No cambia nada. Sin datos de clientes.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
echo "Frankfurter (BCE): $(curl -s 'https://api.frankfurter.app/latest?from=USD&to=MXN')"
echo "open.er-api:       $(curl -s 'https://open.er-api.com/v6/latest/USD' | grep -oE '"MXN":[0-9.]+')"
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$c = Illuminate\Support\Facades\Cache::get("fx_usd_por_mxn");
echo "Caché tienda: ".($c ? round(1/$c, 4)." MXN por USD" : "vacía").PHP_EOL;
$s = app(App\Services\Payments\ManualPaymentService::class);
$t = $s->usdPorPesoMexicano();
echo "Tasa que usa hoy: ".($t ? round(1/$t, 4) : "null")." MXN por USD · comisión MP ".App\Services\Payments\ManualPaymentService::comisionMp()." % → MP cobra ".($t ? round(1/$t*(1+App\Services\Payments\ManualPaymentService::comisionMp()/100), 4) : "-")." por USD".PHP_EOL;
echo "MercadoPagoService (API) configurado: ".json_encode(App\Services\Payments\MercadoPagoService::configurado()).PHP_EOL;
echo "== Pedidos México desde el 6-dic: USD → monto cobrado".PHP_EOL;
foreach (App\Models\Order::with("address")->where("created_at", ">=", "2026-12-06")->get()->filter(fn($o) => in_array($o->address?->country ?? $o->country, ["México","Mexico","MX"])) as $o) {
  $p = App\Models\Payment::where("order_id",$o->id)->latest()->first();
  echo $o->order_number." | ".$o->created_at->timezone("America/La_Paz")->format("m-d H:i")." | ".($o->payment_method ?? "-")." | USD ".$o->total." | pedido: ".($o->payment_amount ? round($o->payment_amount,2)." ".$o->payment_currency." (".round($o->payment_amount/$o->total,3)."/USD)" : "-")." | pago: ".($p ? $p->provider." ".($p->amount ?? "-")." ".($p->currency ?? "")." ".$p->status : "-").PHP_EOL;
}
'
echo "== fin"
