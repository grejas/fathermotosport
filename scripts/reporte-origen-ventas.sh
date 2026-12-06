#!/bin/bash
# Reporte SOLO LECTURA: pedidos desde el 22-nov por origen (UTM) para cruzar con Meta Ads.
# No crea, cambia ni envía nada. No imprime nombres, correos, teléfonos ni direcciones.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$desde = "2026-11-22 00:00:00";
$q = App\Models\Order::where("created_at", ">=", $desde)->orderBy("created_at");
echo "== Pedidos desde 22-nov: ".(clone $q)->count()." · pagados: ".(clone $q)->where("payment_status","paid")->count().PHP_EOL;
$grupos = [];
foreach ((clone $q)->get() as $o) {
  $a = is_array($o->attribution) ? $o->attribution : [];
  $camp = $a["utm_campaign"] ?? $a["campaign"] ?? "(sin utm)";
  $src  = $a["utm_source"] ?? $a["source"] ?? "-";
  $k = $src." / ".$camp;
  $g = $grupos[$k] ?? ["n"=>0,"pagados"=>0,"total_pagado"=>0];
  $g["n"]++;
  if ($o->payment_status === "paid") { $g["pagados"]++; $g["total_pagado"] += (float)$o->total; }
  $grupos[$k] = $g;
}
echo "== Por origen (source / campaign): pedidos · pagados · total pagado (USD)".PHP_EOL;
foreach ($grupos as $k => $g) echo "   ".$k." · ".$g["n"]." · ".$g["pagados"]." · ".number_format($g["total_pagado"],2).PHP_EOL;
echo "== Detalle de pedidos con utm rmk-dic, fms-0 o meta/facebook/instagram:".PHP_EOL;
foreach ((clone $q)->get() as $o) {
  $a = is_array($o->attribution) ? $o->attribution : [];
  $s = strtolower(json_encode($a));
  if (!preg_match("/rmk-dic|fms-0|facebook|instagram|meta|fbclid|\bfb\b|\big\b/", $s)) continue;
  echo "   ".$o->order_number." · ".$o->created_at->timezone("America/La_Paz")->format("Y-m-d H:i")." · ".$o->payment_status." · ".$o->status." · total ".$o->total." ".($o->payment_currency ?? "")." · src=".($a["utm_source"] ?? "-")." med=".($a["utm_medium"] ?? "-")." camp=".($a["utm_campaign"] ?? "-")." cont=".($a["utm_content"] ?? "-").(isset($a["fbclid"]) ? " fbclid" : "").PHP_EOL;
}
echo "== Pedidos pagados desde 22-nov (todos):".PHP_EOL;
foreach ((clone $q)->where("payment_status","paid")->get() as $o) {
  $a = is_array($o->attribution) ? $o->attribution : [];
  echo "   ".$o->order_number." · ".$o->created_at->timezone("America/La_Paz")->format("Y-m-d H:i")." · total ".$o->total." ".($o->payment_currency ?? "")." · camp=".($a["utm_campaign"] ?? "(sin utm)")." src=".($a["utm_source"] ?? "-").PHP_EOL;
}
echo "== Claves de attribution vistas: ".collect((clone $q)->get())->flatMap(fn($o)=>array_keys(is_array($o->attribution)?$o->attribution:[]))->unique()->implode(", ").PHP_EOL;
'
