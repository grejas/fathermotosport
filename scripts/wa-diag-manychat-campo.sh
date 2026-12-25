#!/bin/bash
# SOLO LECTURA: ¿ya se ubican por fms_telefono los contactos de FMS-0177/0178? (no imprime teléfonos)
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$mc=app(App\Services\WhatsApp\ManyChat::class); $campos=$mc->campos();
$h=fn()=>Illuminate\Support\Facades\Http::withToken(config("whatsapp.manychat.api_key"))->baseUrl("https://api.manychat.com")->acceptJson()->timeout(20);
foreach(["FMS-0177","FMS-0178"] as $n){
 $o=App\Models\Order::where("order_number",$n)->first();
 $num=(string)App\Services\WhatsApp\RecuperacionWhatsapp::numero($o->address?->phone,$o->address?->country ?? $o->country);
 $r=$h()->get("/fb/subscriber/findByCustomField",["field_id"=>$campos["fms_telefono"],"field_value"=>"+".$num]);
 echo "M| $n encontrado=".(!empty($r->json("data.0.id"))?"si":"no")." (".$r->status().")".PHP_EOL;
}' 2>&1 | grep '^M|'
true
