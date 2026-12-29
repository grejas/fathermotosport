#!/bin/bash
# Pedidos sin pagar de las últimas 36 h: datos de contacto CIFRADOS + link de retomar.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
echo "LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUlJQklqQU5CZ2txaGtpRzl3MEJBUUVGQUFPQ0FROEFNSUlCQ2dLQ0FRRUFzcHVHaGo4L09IeVFFQ1JhSGJycApqc05BdHNhUHJhL0QxeTlUODJEdERuYmxxTS9NNDA4Z2FkQ3d1YnVIRXNGSW1zM0puc2JYL0xleEZLQ3FmSTMyCjlsbE9pUnV2TU1YdEZFZ0RPZi9OcHNwc0tVVUw4MkoyVnFvbmlVM3RQeVpQa245eTAzUlJlanhHbVRPWWg1b0kKeEpFMmZ3WitKSU9RelN4dUJDVk9Qank1T00zanVLTXBTcGRJS1V6TklBN29tSTFFVHgyK0h1VWRpTUNxR1BYTwpSR3pCdThZS1J2MWhoV2FCVDl4ZStmd2pUMmxSVVo0b21RVklHcEdVT0tQa3lhWHkwYVU5RU9RN2hyckNVakp0Ck13ZW02eWllVnlpZ2pRbithMmxHZzlkdzdudEtwRk9HdVl0dC9JV01EbVduNzgxUmwzNjZoZWlGcmhKVFA1bnYKSFFJREFRQUIKLS0tLS1FTkQgUFVCTElDIEtFWS0tLS0tCg==" | base64 -d > /tmp/fms_pub.pem
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$pub=file_get_contents("/tmp/fms_pub.pem"); $tz="America/La_Paz";
foreach(App\Models\Order::with(["items.variant.product","address"])->where("created_at",">=",now()->subHours(36))->where("payment_status","!=","paid")->orderBy("created_at")->get() as $o){
 $d=json_encode(["p"=>$o->order_number,"n"=>App\Support\CorreosDeVentas::nombre($o),"t"=>$o->address?->phone,"c"=>$o->address?->country ?? $o->country,"h"=>$o->created_at->timezone($tz)->format("d/m H:i"),"$"=>$o->total,"i"=>$o->idioma()],JSON_UNESCAPED_UNICODE);
 openssl_public_encrypt($d,$x,$pub,OPENSSL_PKCS1_OAEP_PADDING); echo "C| ".base64_encode($x).PHP_EOL;
 echo "M| ".$o->order_number." link=https://api.fathermotosport.com/r/".App\Services\WhatsApp\RecuperacionWhatsapp::codigo($o)." items=".$o->items->map(fn($i)=>($i->variant?->product?->name ?? "?")." ".preg_replace("/.*-/","",(string)$i->variant?->sku))->implode(" + ").PHP_EOL; }' 2>&1 | grep -E '^(C|M)\|'
rm -f /tmp/fms_pub.pem
true
