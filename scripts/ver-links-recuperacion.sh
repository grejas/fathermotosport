#!/bin/bash
# SOLO LECTURA: links de retomar y productos de FMS-0179/0180, cupón del popup 232 (sin datos personales).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach(["FMS-0179","FMS-0180"] as $n){ $o=App\Models\Order::with("items.variant.product")->where("order_number",$n)->first();
 echo "M| $n pago=".$o->payment_status." link=https://api.fathermotosport.com/r/".App\Services\WhatsApp\RecuperacionWhatsapp::codigo($o).PHP_EOL;
 foreach($o->items as $i){ echo "M|   ".($i->variant?->product?->name ?? "?")." / ".($i->variant?->name ?? $i->variant?->sku ?? "")." x".$i->quantity." $".$i->price.PHP_EOL; } }
$l=App\Models\PopupLead::find(232); $c=App\Models\Coupon::find($l->coupon_id);
echo "M| popup cupon=".($c?->code)." tipo=".($c?->type)." valor=".($c?->value)." vence=".($c?->expires_at)." usado=".($c?->used_count).PHP_EOL;' 2>&1 | grep '^M|'
true
