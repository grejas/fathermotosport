#!/bin/bash
# Leads web de AYER (La Paz) sin compra: pedidos sin pagar + popup leads. Contactos CIFRADOS.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
echo "LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUlJQklqQU5CZ2txaGtpRzl3MEJBUUVGQUFPQ0FROEFNSUlCQ2dLQ0FRRUFzcHVHaGo4L09IeVFFQ1JhSGJycApqc05BdHNhUHJhL0QxeTlUODJEdERuYmxxTS9NNDA4Z2FkQ3d1YnVIRXNGSW1zM0puc2JYL0xleEZLQ3FmSTMyCjlsbE9pUnV2TU1YdEZFZ0RPZi9OcHNwc0tVVUw4MkoyVnFvbmlVM3RQeVpQa245eTAzUlJlanhHbVRPWWg1b0kKeEpFMmZ3WitKSU9RelN4dUJDVk9Qank1T00zanVLTXBTcGRJS1V6TklBN29tSTFFVHgyK0h1VWRpTUNxR1BYTwpSR3pCdThZS1J2MWhoV2FCVDl4ZStmd2pUMmxSVVo0b21RVklHcEdVT0tQa3lhWHkwYVU5RU9RN2hyckNVakp0Ck13ZW02eWllVnlpZ2pRbithMmxHZzlkdzdudEtwRk9HdVl0dC9JV01EbVduNzgxUmwzNjZoZWlGcmhKVFA1bnYKSFFJREFRQUIKLS0tLS1FTkQgUFVCTElDIEtFWS0tLS0tCg==" | base64 -d > /tmp/fms_pub.pem
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$pub=file_get_contents("/tmp/fms_pub.pem"); $tz="America/La_Paz"; $a=now($tz)->subDay()->startOfDay(); $b=now($tz)->subDay()->endOfDay();
$enc=function($d) use($pub){ $j=json_encode($d,JSON_UNESCAPED_UNICODE); openssl_public_encrypt(substr($j,0,180),$x,$pub,OPENSSL_PKCS1_OAEP_PADDING); echo "C| ".base64_encode($x).PHP_EOL; };
foreach(App\Models\Order::whereIn("order_number",["FMS-0179","FMS-0180"])->get() as $o) echo "M| estado ".$o->order_number." pago=".$o->payment_status.PHP_EOL;
$ord=App\Models\Order::with(["items.variant.product","address"])->whereBetween("created_at",[$a,$b])->whereNull("upsell_of_order_id")->orderBy("created_at")->get();
echo "M| pedidos_ayer=".$ord->count()." pagados=".$ord->where("payment_status","paid")->count().PHP_EOL;
foreach($ord->where("payment_status","!=","paid") as $o){
 if(App\Support\CorreosDeVentas::esInterno((string)$o->emailDelCliente())) { echo "M| ".$o->order_number." interno".PHP_EOL; continue; }
 $enc(["p"=>$o->order_number,"n"=>App\Support\CorreosDeVentas::nombre($o),"t"=>$o->address?->phone,"c"=>$o->address?->country ?? $o->country]);
 echo "M| ".$o->order_number." ".$o->created_at->timezone($tz)->format("d/m H:i")." total=".$o->total." estado=".$o->status." rec_mail=".$o->cart_recovery_step." wa=".($o->whatsapp_recovery_sent_at?"si":"no")." link=https://api.fathermotosport.com/r/".App\Services\WhatsApp\RecuperacionWhatsapp::codigo($o)." items=".$o->items->map(fn($i)=>($i->variant?->product?->name ?? "?")." ".preg_replace("/.*-/","",(string)$i->variant?->sku))->implode(" + ").PHP_EOL; }
$pl=App\Models\PopupLead::whereBetween("created_at",[$a,$b])->get();
echo "M| popup_leads=".$pl->count()." campos=".implode(",",array_keys($pl->first()?->getAttributes() ?? [])).PHP_EOL;
foreach($pl as $l){ $at=$l->getAttributes(); $enc(["L"=>$l->id,"w"=>$at["whatsapp"]??null,"c"=>$at["country"]??null]);
 echo "M| lead ".$l->id." ".$l->created_at->timezone($tz)->format("d/m H:i")." pais=".($at["country"]??"?")." wa=".(!empty($at["whatsapp"])?"si":"no")." cupon=".($at["coupon_code"]??$at["code"]??"?").PHP_EOL; }' 2>&1 | grep -E '^(C|M)\|'
rm -f /tmp/fms_pub.pem
true
