#!/bin/bash
# SOLO LECTURA: estado de FMS-0160 y sus intentos de pago (sin correo ni dirección).
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$o = App\Models\Order::with(["address","items.variant.product","user","payments","coupons"])->where("order_number","FMS-0160")->first();
if (!$o) { echo "X| no existe".PHP_EOL; return; }
$e = strtolower((string)$o->emailDelCliente());
echo "O| ".$o->order_number." | ".strtok(trim((string)($o->user?->first_name ?: $o->address?->full_name))," ")." | ".($o->address?->phone ?? "-")." | ".($o->address?->country ?? "-")." | ".$o->status."/".$o->payment_status." | metodo ".($o->payment_method??"-")." | total ".$o->total." ".($o->currency??"")." | creado ".$o->created_at->setTimezone("America/La_Paz")." | vence ".($o->payment_expires_at?->setTimezone("America/La_Paz")??"-")." | huella ".substr(md5($e),0,6).PHP_EOL;
foreach ($o->items as $i) echo "I| ".$i->quantity."x ".($i->variant?->product?->name ?? "?")." ".($i->size??"")." ".$i->price.PHP_EOL;
foreach ($o->coupons ?? [] as $c) echo "K| ".($c->code ?? json_encode($c)).PHP_EOL;
foreach ($o->payments as $p) { $g = $p->gateway_response ?? []; $err = $g["last_payment_error"]["message"] ?? $g["error"]["message"] ?? $g["status_detail"] ?? $g["decline_code"] ?? ($g["last_payment_error"]["decline_code"] ?? null); echo "P| ".$p->created_at->setTimezone("America/La_Paz")." | ".$p->provider." | ".$p->status." | ".$p->amount." ".$p->currency." | pm ".json_encode($g["payment_method_types"] ?? ($g["payment_method_type"] ?? null))." | err ".json_encode($err)." | next ".json_encode($g["next_action"]["type"] ?? null).PHP_EOL; }
$prev = App\Models\Order::where("id","<>",$o->id)->where(fn($q)=>$q->whereRaw("LOWER(guest_email)=?",[$e])->orWhereRaw("LOWER(notification_email)=?",[$e]))->orderBy("id")->get(["order_number","status","payment_status","total"]);
foreach ($prev as $x) echo "H| ".$x->order_number." ".$x->status."/".$x->payment_status." ".$x->total.PHP_EOL;'
grep -h "FMS-0160" storage/logs/laravel*.log 2>/dev/null | tail -15 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/[email]/g' | cut -c1-400 | sed 's/^/L| /'
