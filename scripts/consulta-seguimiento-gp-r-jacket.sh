#!/bin/bash
# SOLO LECTURA: seguimiento de pedidos con AGV Pista GP R (watermelon, M) y jacket M93.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$q = App\Models\Order::with(["items.variant.product"])->where("created_at",">=","2026-10-01")->orderByDesc("created_at")->get();
foreach ($q as $o) {
  $txt = strtolower($o->items->map(fn($i)=>($i->variant?->product?->name ?? $i->product_name ?? "")." ".json_encode($i->toArray()))->implode(" "));
  if ((str_contains($txt,"watermelon")||str_contains($txt,"watermel")||str_contains($txt,"sandia")) || str_contains($txt,"m93")) {
    echo "N| ".$o->order_number." | ".$o->status."/".$o->payment_status." | ".$o->created_at->format("m-d")." | ".json_encode(collect($o->getAttributes())->filter(fn($v,$k)=>str_contains($k,"track")||str_contains($k,"carrier")||str_contains($k,"shipp"))->all())." | ".$o->items->map(fn($i)=>mb_substr(($i->variant?->product?->name ?? $i->product_name ?? "?"),0,40)." x".$i->quantity)->implode(" + ").PHP_EOL;
  }
}
'
