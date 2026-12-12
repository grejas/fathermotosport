#!/bin/bash
# SOLO LECTURA: ¿FMS-0143 quedó en 3-D Secure o con ficha OXXO? Sin datos personales.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$s = app(App\Services\Payments\StripeService::class);
foreach (["FMS-0143"] as $n) {
  $o = App\Models\Order::with("payments")->where("order_number", $n)->first();
  echo $n." | ".$o->status."/".$o->payment_status." | creado ".$o->created_at->timezone("America/La_Paz")->format("d/m H:i").PHP_EOL;
  foreach ($o->payments as $p) {
    $i = $p->transaction_id ? $s->confirmPayment($p->transaction_id) : [];
    $na = $i["next_action"]["type"] ?? "-";
    $tipos = implode(",", $i["payment_method_types"] ?? []);
    $pm = $i["payment_method"] ?? null; $pmt = is_array($pm) ? ($pm["type"] ?? "-") : "-";
    echo "  pago ".$p->provider." ".$p->status." ".$p->currency." | intent ".($i["status"] ?? "-")." | next_action ".$na." | tipos ".$tipos." | metodo ".$pmt.PHP_EOL;
  }
  $f = App\Support\FichaOxxo::vigente($o, $s);
  echo "  ficha OXXO vigente: ".($f ? "si, vence ".$f["vence"]->timezone("America/La_Paz")->format("d/m H:i") : "no").PHP_EOL;
}' 2>&1 | grep -v "^$"
