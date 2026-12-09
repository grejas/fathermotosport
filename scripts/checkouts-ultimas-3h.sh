#!/bin/bash
# SOLO LECTURA: pedidos de las últimas 4 h y su recuperación. Sin nombres, correos, teléfonos ni direcciones.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\Order::with(["items.variant.product.images","address","user"])->where("created_at", ">=", now()->subHours(4))->orderBy("created_at")->get() as $o) {
  $prod = $o->items->map(fn($i) => $i->quantity."x ".mb_substr((string)($i->variant?->product?->name ?? "?"), 0, 40)." (".($i->size ?? "-").")".($i->variant?->product?->images?->contains("media_type","video") ? " [video]" : ""))->implode(" + ");
  $e = $o->emailDelCliente();
  echo $o->order_number." | ".$o->created_at->timezone("America/La_Paz")->format("m-d H:i")." | ".$o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | ".$o->total." | ".($o->address?->country ?? $o->country ?? "-")." | ".$o->idioma()." | email:".($e ? (App\Support\CorreosDeVentas::esInterno($e) ? "interno" : "si") : "no")." baja:".(App\Support\CorreosDeVentas::dadoDeBaja($e, $o->user) ? "si" : "no")." tel:".($o->address?->phone ? "si" : "no")." | aviso5m:".($o->recovery_email_sent_at ? $o->recovery_email_sent_at->timezone("America/La_Paz")->format("H:i") : "no")." paso:".($o->cart_recovery_step ?? 0)." | wa:".($o->whatsapp_recovery_sent_at ? "si(".mb_substr((string)$o->whatsapp_recovery_error,0,40).")" : "no")." | att:".($o->attention_reason ? "si" : "no")." | ".$prod.PHP_EOL;
}
'
echo "== fin"
