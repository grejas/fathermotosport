#!/bin/bash
# SOLO LECTURA: checkouts sin pagar creados desde el 8-dic 18:00 (La Paz) hasta ahora,
# para que ventas les escriba por WhatsApp. Imprime nombre, teléfono, país, idioma,
# productos, total y huella corta del correo; nunca el correo ni la dirección.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$desde = Carbon\Carbon::parse("2026-12-10 04:00:00", "UTC");
$q = App\Models\Order::with(["address","items.variant.product","user"])->where("created_at", ">=", $desde)->orderBy("created_at");
foreach ($q->get() as $o) {
  if (in_array($o->payment_status, ["paid","refunded"])) { echo "P| ".$o->order_number." pagado".PHP_EOL; continue; }
  $e = strtolower((string)$o->emailDelCliente());
  $nombre = strtok(trim((string)($o->user?->first_name ?: $o->address?->full_name)), " ");
  $pagoDespues = $e ? App\Models\Order::paid()->where("created_at",">=",$o->created_at)->where(fn($q)=>$q->whereRaw("LOWER(guest_email)=?",[$e])->orWhereRaw("LOWER(notification_email)=?",[$e]))->exists() : false;
  $prod = $o->items->map(fn($i)=>$i->quantity."x ".mb_substr((string)($i->variant?->product?->name ?? "?"),0,40).($i->size?" (".$i->size.")":""))->implode(" + ");
  echo "C| ".$o->order_number." | ".$o->created_at->setTimezone("America/La_Paz")->format("d H:i")." | ".$nombre." | ".($o->address?->phone ?? "-")." | ".($o->address?->country ?? "-")." | ".$o->idioma()." | ".$o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | pagó después:".($pagoDespues?"SI":"no")." | wa:".($o->whatsapp_recovery_sent_at?"si":"no")." | ".substr(md5($e),0,6)." | ".$o->total." | ".$prod.PHP_EOL;
}'
