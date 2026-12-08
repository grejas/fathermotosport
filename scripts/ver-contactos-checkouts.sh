#!/bin/bash
# SOLO LECTURA: contacto de los checkouts sin pagar del 6 al 8-dic, para que ventas
# les escriba por WhatsApp. Imprime teléfono, país, idioma, productos, total y una
# huella corta del correo (para detectar al mismo cliente), nunca el correo ni la
# dirección. El log de la corrida se borra después de leerlo.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$nums = ["FMS-0123","FMS-0125","FMS-0129","FMS-0130","FMS-0131","FMS-0132","FMS-0133","FMS-0134","FMS-0137","FMS-0138","FMS-0139","FMS-0140","FMS-0141"];
foreach (App\Models\Order::with(["address","items.variant.product","user"])->whereIn("order_number",$nums)->orderBy("order_number")->get() as $o) {
  $e = strtolower((string)$o->emailDelCliente());
  $nombre = strtok(trim((string)($o->user?->first_name ?: $o->address?->full_name)), " ");
  $pagoDespues = $e ? App\Models\Order::paid()->where("created_at",">=",$o->created_at)->where(fn($q)=>$q->whereRaw("LOWER(guest_email)=?",[$e])->orWhereRaw("LOWER(notification_email)=?",[$e]))->exists() : false;
  $prod = $o->items->map(fn($i)=>$i->quantity."x ".mb_substr((string)($i->variant?->product?->name ?? "?"),0,40).($i->size?" (".$i->size.")":""))->implode(" + ");
  echo "C| ".$o->order_number." | ".$nombre." | ".($o->address?->phone ?? "-")." | ".($o->address?->country ?? "-")." | ".$o->idioma()." | ".$o->status."/".$o->payment_status." | pagó después:".($pagoDespues?"SI":"no")." | ".substr(md5($e),0,6)." | ".$o->total." | ".$prod.PHP_EOL;
}'
