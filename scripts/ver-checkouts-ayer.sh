#!/bin/bash
# SOLO LECTURA: checkouts de ayer sin pagar y estado de la recuperación (sin correos ni teléfonos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$tz="America/La_Paz"; $a=now($tz)->subDay()->startOfDay(); $b=now($tz)->subDay()->endOfDay();
$os=App\Models\Order::with("items","address")->whereBetween("created_at",[$a,$b])->orderBy("created_at")->get();
echo "M| pedidos_ayer=".$os->count().PHP_EOL;
foreach($os as $o){
 $wa=App\Services\WhatsApp\RecuperacionWhatsapp::numero($o->address?->phone,$o->address?->country ?? $o->country);
 echo "M| ".$o->order_number." ".$o->created_at->timezone($tz)->format("H:i")." st=".$o->status." pago=".$o->payment_status." metodo=".$o->payment_method." total=".$o->total." pais=".($o->address?->country ?? $o->country)." idioma=".$o->idioma()." email=".($o->emailDelCliente()?"si":"no")." wa=".($wa?"si":"no")." wa_enviado=".($o->whatsapp_recovery_sent_at?$o->whatsapp_recovery_sent_at->timezone($tz)->format("d H:i"):"no")." wa_error=".mb_substr((string)$o->whatsapp_recovery_error,0,60)." items=".$o->items->map(fn($i)=>mb_substr($i->product_name ?? $i->name ?? "?",0,30))->implode("; ").PHP_EOL;
}
$m=new App\Services\WhatsApp\RecuperacionWhatsapp; foreach($os as $o){ echo "M| motivo ".$o->order_number.": ".($m->motivo($o) ?? "elegible").PHP_EOL; }' 2>&1 | grep '^M|'
grep -h "whatsapp:recuperar" storage/logs/laravel-$(date +%Y-%m-%d).log 2>/dev/null | tail -3 | cut -c1-200 | sed 's/^/M| L| /'
true
