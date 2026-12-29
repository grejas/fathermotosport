#!/bin/bash
# Devuelve contacto de FMS-0179 y de los leads/pedidos de hoy CIFRADO con clave pública (los logs no muestran datos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
echo "LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUlJQklqQU5CZ2txaGtpRzl3MEJBUUVGQUFPQ0FROEFNSUlCQ2dLQ0FRRUFzcHVHaGo4L09IeVFFQ1JhSGJycApqc05BdHNhUHJhL0QxeTlUODJEdERuYmxxTS9NNDA4Z2FkQ3d1YnVIRXNGSW1zM0puc2JYL0xleEZLQ3FmSTMyCjlsbE9pUnV2TU1YdEZFZ0RPZi9OcHNwc0tVVUw4MkoyVnFvbmlVM3RQeVpQa245eTAzUlJlanhHbVRPWWg1b0kKeEpFMmZ3WitKSU9RelN4dUJDVk9Qank1T00zanVLTXBTcGRJS1V6TklBN29tSTFFVHgyK0h1VWRpTUNxR1BYTwpSR3pCdThZS1J2MWhoV2FCVDl4ZStmd2pUMmxSVVo0b21RVklHcEdVT0tQa3lhWHkwYVU5RU9RN2hyckNVakp0Ck13ZW02eWllVnlpZ2pRbithMmxHZzlkdzdudEtwRk9HdVl0dC9JV01EbVduNzgxUmwzNjZoZWlGcmhKVFA1bnYKSFFJREFRQUIKLS0tLS1FTkQgUFVCTElDIEtFWS0tLS0tCg==" | base64 -d > /tmp/fms_pub.pem
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$pub=file_get_contents("/tmp/fms_pub.pem"); $tz="America/La_Paz";
$cif=function($s) use ($pub){ openssl_public_encrypt($s,$out,$pub,OPENSSL_PKCS1_OAEP_PADDING); return base64_encode($out); };
$lin=function($o) use ($cif,$tz){ $d=json_encode(["pedido"=>$o->order_number,"nombre"=>App\Support\CorreosDeVentas::nombre($o),"tel"=>$o->address?->phone,"pais"=>$o->address?->country ?? $o->country,"email"=>$o->emailDelCliente(),"total"=>$o->total,"pago"=>$o->payment_status,"hora"=>$o->created_at->timezone($tz)->format("d/m H:i"),"items"=>$o->items->map(fn($i)=>($i->product_name ?? $i->name ?? optional($i->variant)->sku)." x".$i->quantity)->values()],JSON_UNESCAPED_UNICODE); echo "C| ".$cif(mb_strcut($d,0,180)).PHP_EOL; };
$o=App\Models\Order::with(["items","address"])->where("order_number","FMS-0179")->first(); $lin($o);
foreach(App\Models\Order::with(["items","address"])->where("created_at",">=",now($tz)->subHours(30))->where("order_number","!=","FMS-0179")->get() as $x){ $lin($x); }
foreach(App\Models\PopupLead::where("created_at",">=",now($tz)->subHours(30))->get() as $l){ echo "C| ".$cif(mb_strcut(json_encode(["popup"=>$l->id,"datos"=>collect($l->getAttributes())->except(["id","updated_at"])],JSON_UNESCAPED_UNICODE),0,180)).PHP_EOL; }' 2>&1 | grep '^C|'
rm -f /tmp/fms_pub.pem
true
