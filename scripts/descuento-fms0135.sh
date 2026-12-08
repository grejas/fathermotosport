#!/bin/bash
# Descuento manual de USD 15 al pedido FMS-0135 (Mercado Pago MX), válido 24 h.
# Solo si sigue pendiente, sin descuento y con total 782. Recalcula los pesos con la
# misma cotización ya fijada. No imprime datos del cliente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$o = App\Models\Order::where("order_number","FMS-0135")->first();
if (!$o || $o->status !== "pending" || $o->payment_status !== "pending" || (float)$o->discount != 0.0 || (float)$o->total != 782.0) { echo "ABORTO: el pedido no está como se esperaba (".$o?->status."/".$o?->payment_status." total ".$o?->total." desc ".$o?->discount."). No se tocó nada.".PHP_EOL; return; }
$antes = $o->payment_amount;
$total = 767.00;
$mxn = App\Services\Payments\ManualPaymentService::montoAPagar($total, ["moneda" => "MXN", "tasa" => (float)$o->payment_rate]);
$o->forceFill([
  "discount" => 15.00,
  "total" => $total,
  "payment_amount" => $mxn,
  "payment_expires_at" => now()->addHours(24),
  "notes" => trim(($o->notes ? $o->notes."\n" : "")."[".now()->timezone("America/La_Paz")->format("d/m H:i")."] Descuento DESCUENTO15: USD 15 (782 → 767), válido 24 h. Pedido por Gerson."),
])->save();
$o->refresh();
echo "OK: total ".$o->total." (desc ".$o->discount.") | MXN ".$antes." → ".$o->payment_amount." | vence ".$o->payment_expires_at->timezone("America/La_Paz")->format("d/m H:i")." La Paz".PHP_EOL;
'
