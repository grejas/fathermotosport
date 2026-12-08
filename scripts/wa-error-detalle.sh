#!/bin/bash
# Un intento de NAVIDAD20 a 1 contacto pendiente, imprimiendo el error completo de Meta (sin el número).
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$t = config("whatsapp.token"); $p = config("whatsapp.phone_id"); $v = config("whatsapp.version");
$s = app(App\Services\WhatsApp\CampanaWhatsapp::class);
$lead = $s->destinatarios("navidad20")->first();
$num = App\Services\WhatsApp\CampanaWhatsapp::numero($lead->whatsapp);
$r = Illuminate\Support\Facades\Http::withToken($t)->acceptJson()->post("https://graph.facebook.com/$v/$p/messages", [
  "messaging_product" => "whatsapp", "to" => $num, "type" => "template",
  "template" => ["name" => "fms_navidad20_cupon", "language" => ["code" => "es"]]]);
echo "HTTP ".$r->status()." pais+".substr($num,0,3).PHP_EOL;
echo "RESP ".json_encode($r->json(), JSON_UNESCAPED_UNICODE).PHP_EOL;
$r2 = Illuminate\Support\Facades\Http::withToken($t)->acceptJson()->get("https://graph.facebook.com/$v/$p", ["fields" => "id,display_phone_number"]);
echo "PHONE_GET ".$r2->status().PHP_EOL;
echo "VERSION $v".PHP_EOL;
'
