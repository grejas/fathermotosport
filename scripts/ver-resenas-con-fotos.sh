#!/bin/bash
# SOLO LECTURA: inventario de reseñas (origen, fotos, aprobación). Sin nombres ni textos completos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$q = App\Models\Review::query();
echo "R| total ".(clone $q)->count()." · aprobadas ".(clone $q)->where("is_approved",true)->count()." · con fotos ".(clone $q)->has("images")->count()." · aprobadas con fotos ".(clone $q)->where("is_approved",true)->has("images")->count().PHP_EOL;
echo "R| con pedido ".(clone $q)->whereNotNull("order_id")->count()." · con invitación ".(clone $q)->whereNotNull("review_invitation_id")->count()." · con usuario ".(clone $q)->whereNotNull("user_id")->count()." · incentivadas ".(clone $q)->where("incentivized",true)->count().PHP_EOL;
foreach (App\Models\Review::with(["images","product"])->where("is_approved",true)->has("images")->latest()->limit(40)->get() as $r) {
  $pagado = $r->order_id ? (App\Models\Order::whereKey($r->order_id)->value("payment_status")) : "-";
  echo "R| #".$r->id." ".$r->created_at->format("Y-m-d")." ★".$r->rating." fotos:".$r->images->count()." pedido:".($r->order_id ? "si(".$pagado.")" : "no")." inv:".($r->review_invitation_id?"si":"no")." user:".($r->user_id?"si":"no")." inc:".($r->incentivized?"si":"no")." · ".mb_substr((string)$r->product?->name,0,40)." · ".($r->author_country ?? "-").PHP_EOL;
}'
