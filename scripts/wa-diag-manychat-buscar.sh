#!/bin/bash
# SOLO LECTURA: prueba formas de ubicar en ManyChat los contactos de FMS-0177/0178 (no imprime teléfonos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$h=fn()=>Illuminate\Support\Facades\Http::withToken(config("whatsapp.manychat.api_key"))->baseUrl("https://api.manychat.com")->acceptJson()->timeout(20);
foreach(["FMS-0177","FMS-0178"] as $n){
 $o=App\Models\Order::where("order_number",$n)->first(); if(!$o){echo "M| $n no existe".PHP_EOL; continue;}
 $num=(string)App\Services\WhatsApp\RecuperacionWhatsapp::numero($o->address?->phone,$o->address?->country ?? $o->country);
 echo "M| $n digitos=".strlen($num)." pais=".substr($num,0,2).PHP_EOL;
 foreach([["phone","+".$num],["phone",$num],["whatsapp_phone","+".$num],["whatsapp_phone",$num]] as [$k,$v]){
  $r=$h()->get("/fb/subscriber/findBySystemField",[$k=>$v]);
  echo "M|   findBySystemField $k ".(str_starts_with($v,"+")?"+":"")." -> ".$r->status()." ".($r->json("status")??"")." id=".($r->json("data.id")?"si":"no")." ".mb_substr((string)$r->json("message"),0,80).PHP_EOL;
 }
 $c=$h()->post("/fb/subscriber/createSubscriber",["first_name"=>"x","whatsapp_phone"=>"+".$num,"consent_phrase"=>"diag"]);
 echo "M|   create -> ".$c->status()." ".mb_substr(json_encode($c->json()),0,300).PHP_EOL;
}' 2>&1 | grep '^M|' | sed -E 's/\+?[0-9]{9,15}/<num>/g'
true
