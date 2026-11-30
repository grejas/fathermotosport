#!/bin/bash
# Solo lectura: qué productos aparecen en los pedidos desde el 23-nov (pagados y sin pagar). Sin datos personales.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$desde = Carbon\Carbon::parse("2026-11-23 00:00", "America/La_Paz")->utc();
$filas = App\Models\OrderItem::whereHas("order", fn ($q) => $q->where("created_at", ">=", $desde)->whereNull("upsell_of_order_id"))->with(["order", "variant.product"])->get();
foreach ($filas->groupBy(fn ($i) => $i->variant?->product?->name ?? "?") as $n => $g) {
  $pag = $g->filter(fn ($i) => $i->order->payment_status === "paid")->count();
  echo $g->count()." en pedidos · ".$pag." pagados · ".$n." · USD ".$g->first()->price.PHP_EOL;
}'
