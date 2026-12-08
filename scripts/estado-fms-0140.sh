#!/bin/bash
# SOLO LECTURA: estado de FMS-0140 y FMS-0125 para la recuperación del 8-dic.
# No crea, cambia ni envía nada. No imprime nombre, correo, teléfono ni dirección.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (["FMS-0140","FMS-0125"] as $n) {
  $o = App\Models\Order::with(["items.variant.product.images"])->where("order_number",$n)->first();
  if (!$o) { echo "$n: no existe".PHP_EOL; continue; }
  echo "$n | ".$o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | total ".$o->total." | idioma ".$o->idioma()." | email:".($o->emailDelCliente()?"si":"no")." | att:".($o->attention_reason?"si":"no")." | vence:".($o->payment_expires_at?->timezone("America/La_Paz")->format("m-d H:i") ?? "-").PHP_EOL;
  foreach ($o->items as $i) {
    $p = $i->variant?->product;
    echo "  item: ".$i->quantity."x ".($p?->name ?? "?")." | talla ".($i->size ?? "-")." | slug ".($p?->slug ?? "-")." | precio ".($i->price ?? "-").PHP_EOL;
    foreach (($p?->images ?? collect())->where("media_type","video") as $m) echo "    video: ".$m->url.PHP_EOL;
  }
}
'
echo "== fin"
