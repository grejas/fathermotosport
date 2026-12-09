#!/bin/bash
# SOLO LECTURA: diagnóstico de permisos de WhatsApp Cloud API. No imprime el token.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$v=config("whatsapp.version"); $t=config("whatsapp.token"); $p=config("whatsapp.phone_id"); $w=config("whatsapp.waba_id");
$h=fn($u,$q=[])=>Illuminate\Support\Facades\Http::withToken($t)->get("https://graph.facebook.com/$v/$u",$q);
$r=$h($p,["fields"=>"display_phone_number,verified_name,status,platform_type,code_verification_status,name_status,quality_rating,messaging_limit_tier,is_on_biz_app,throughput"]); echo "D| phone: ".$r->status()." ".json_encode($r->json()).PHP_EOL;
$r=$h("me",["fields"=>"id,name"]); echo "D| me: ".json_encode($r->json()).PHP_EOL;
$r=$h("me/permissions"); echo "D| permisos: ".json_encode($r->json("data") ?? $r->json()).PHP_EOL;
$r=$h("$w",["fields"=>"id,name,account_review_status,business_verification_status"]); echo "D| waba: ".json_encode($r->json()).PHP_EOL;
$r=$h("$w/phone_numbers",["fields"=>"id,display_phone_number,platform_type,status"]); echo "D| numeros: ".json_encode($r->json("data") ?? $r->json()).PHP_EOL;
$r=$h("$w/subscribed_apps"); echo "D| apps suscritas: ".json_encode($r->json("data") ?? $r->json()).PHP_EOL;
echo "D| envíos campaña: ".json_encode(App\Models\WhatsappEnvio::query()->selectRaw("estado, count(*) c")->groupBy("estado")->pluck("c","estado")).PHP_EOL;
echo "D| error último envío campaña: ".mb_substr((string)App\Models\WhatsappEnvio::whereNotNull("error")->latest()->value("error"),0,150).PHP_EOL;'
