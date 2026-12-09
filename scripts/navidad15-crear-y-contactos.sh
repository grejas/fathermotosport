#!/bin/bash
# Crea el cupón NAVIDAD15 (USD 15 fijos, sin mínimo, válido 24 h desde ahora) si no existe,
# y lista los checkouts sin pagar FMS-0123..0155 (nombre, teléfono, país, total, productos,
# huella del correo) para escribirles por WhatsApp. No imprime correos ni direcciones.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$c = App\Models\Coupon::firstOrCreate(["code"=>"NAVIDAD15"], ["type"=>"fixed","value"=>15,"minimum_amount"=>0,"max_uses"=>null,"used_count"=>0,"start_date"=>now(),"end_date"=>now()->addHours(24),"expires_at"=>now()->addHours(24),"is_active"=>true]);
echo "K| ".$c->code." ".$c->type." ".$c->value." | ".$c->start_date." -> ".$c->expires_at." UTC | nuevo:".($c->wasRecentlyCreated?"si":"no").PHP_EOL;
echo "V| valido ahora: ".(App\Models\Coupon::valid()->where("code","NAVIDAD15")->exists()?"si":"no").PHP_EOL;
foreach (App\Models\Order::with(["address","items.variant.product","user"])->whereBetween("order_number",["FMS-0123","FMS-0155"])->orderBy("order_number")->get() as $o) {
  if (in_array($o->payment_status,["paid","refunded"])) { echo "P| ".$o->order_number." pagado".PHP_EOL; continue; }
  $e = strtolower((string)$o->emailDelCliente());
  $nombre = strtok(trim((string)($o->user?->first_name ?: $o->address?->full_name)), " ");
  $pago = $e ? App\Models\Order::paid()->where("created_at",">=",$o->created_at)->where(fn($q)=>$q->whereRaw("LOWER(guest_email)=?",[$e])->orWhereRaw("LOWER(notification_email)=?",[$e]))->exists() : false;
  $prod = $o->items->map(fn($i)=>$i->quantity."x ".mb_substr((string)($i->variant?->product?->name ?? "?"),0,38).($i->size?" (".$i->size.")":""))->implode(" + ");
  echo "C| ".$o->order_number." | ".$nombre." | ".($o->address?->phone ?? "-")." | ".($o->address?->country ?? "-")." | ".$o->idioma()." | ".$o->status." | pagó después:".($pago?"SI":"no")." | ".substr(md5($e),0,6)." | ".$o->total." | ".$prod.PHP_EOL;
}'
