#!/bin/bash
# SOLO LECTURA: carritos y checkouts de ayer (sin correos ni teléfonos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$tz="America/La_Paz"; $a=now($tz)->subDay()->startOfDay(); $b=now($tz)->subDay()->endOfDay();
$cs=App\Models\Cart::withCount("items")->whereBetween("updated_at",[$a,$b])->get()->filter(fn($c)=>$c->items_count>0);
echo "M| carritos_con_items_ayer=".$cs->count()." con_usuario=".$cs->whereNotNull("user_id")->count().PHP_EOL;
foreach($cs as $c){ $tot=App\Models\CartItem::where("cart_id",$c->id)->get(); echo "M|  carrito ".$c->id." usuario=".($c->user_id?"si":"no")." items=".$tot->sum("quantity")." valor=".round($tot->sum(fn($i)=>$i->price*$i->quantity),2).PHP_EOL; }
foreach(App\Models\Order::with("address")->whereBetween("created_at",[$a,$b])->get() as $o){
 echo "M| pedido ".$o->order_number." ".$o->created_at->timezone($tz)->format("H:i")." st=".$o->status." pago=".$o->payment_status." metodo=".$o->payment_method." total=".$o->total." pais=".($o->address?->country ?? $o->country)." email=".($o->emailDelCliente()?"si":"no")." wa_enviado=".($o->whatsapp_recovery_sent_at?"si":"no")." wa_error=".mb_substr((string)$o->whatsapp_recovery_error,0,70).PHP_EOL;
 try { echo "M|   motivo_wa=".((new App\Services\WhatsApp\RecuperacionWhatsapp)->motivo($o) ?? "elegible").PHP_EOL; } catch (Throwable $e) { echo "M|   motivo_wa=error ".get_class($e).PHP_EOL; }
}
echo "M| popup_leads_ayer=".App\Models\PopupLead::whereBetween("created_at",[$a,$b])->count().PHP_EOL;' 2>&1 | grep '^M|'
true
