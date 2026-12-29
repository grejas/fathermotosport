#!/bin/bash
# Envía el WhatsApp de recuperación a FMS-0179 por ManyChat mostrando el error completo (sin teléfonos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
use App\Services\WhatsApp\RecuperacionWhatsapp as R;
$o=App\Models\Order::where("order_number","FMS-0179")->first();
if($o->payment_status==="paid"){ echo "M| ya pagado, no se envía".PHP_EOL; return; }
$mc=app(App\Services\WhatsApp\ManyChat::class); $campos=$mc->campos();
$h=fn()=>Illuminate\Support\Facades\Http::withToken(config("whatsapp.manychat.api_key"))->baseUrl("https://api.manychat.com")->acceptJson()->timeout(20);
$num=(string)R::numero($o->address?->phone,$o->address?->country ?? $o->country);
$nombre=App\Support\CorreosDeVentas::nombre($o) ?: "qué tal";
$id=$mc->contacto($num,mb_substr($nombre,0,40),$campos);
echo "M| contacto=".($id?"si":"no").PHP_EOL; if(!$id) return;
$info=$h()->get("/fb/subscriber/getInfo",["subscriber_id"=>$id])->json("data");
echo "M| wa_optin=".json_encode($info["optin_whatsapp"] ?? null)." status=".($info["status"]??"?")." last_interaction=".($info["last_interaction"]??"-").PHP_EOL;
$flujo=$mc->flujo($o->idioma());
$vals=["fms_telefono"=>"+".$num,"fms_nombre"=>$nombre,"fms_pedido"=>$o->order_number,"fms_codigo"=>R::codigo($o)];
$r1=$h()->post("/fb/subscriber/setCustomFields",["subscriber_id"=>$id,"fields"=>collect($vals)->filter(fn($v,$k)=>isset($campos[$k]))->map(fn($v,$k)=>["field_id"=>$campos[$k],"field_value"=>$v])->values()->all()]);
echo "M| campos ".$r1->status()." ".mb_substr(json_encode($r1->json()),0,200).PHP_EOL;
$r=$h()->post("/fb/sending/sendFlow",["subscriber_id"=>$id,"flow_ns"=>$flujo]);
echo "M| sendFlow ".$r->status()." ".mb_substr(json_encode($r->json()),0,400).PHP_EOL;
if($r->json("status")==="success"){ $o->forceFill(["whatsapp_recovery_sent_at"=>now(),"whatsapp_recovery_error"=>null])->saveQuietly(); echo "M| marcado enviado".PHP_EOL; }' 2>&1 | grep '^M|' | sed -E 's/\+?[0-9]{9,15}/<num>/g'
true
