#!/bin/bash
# SOLO LECTURA: estado de las plantillas de WhatsApp en Meta y del número (sin enviar nada).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$w=app(App\Services\WhatsApp\RecuperacionWhatsapp::class);
try { foreach($w->estadoPlantilla() as $i=>$e) echo "T| recuperacion $i: ".($e??"no existe").PHP_EOL; } catch(Throwable $e){ echo "T| error: ".$e->getMessage().PHP_EOL; }
$h=Illuminate\Support\Facades\Http::withToken((string)config("whatsapp.token"))->acceptJson()->timeout(20);
$v=config("whatsapp.version");
$r=$h->get("https://graph.facebook.com/$v/".config("whatsapp.phone_id"),["fields"=>"verified_name,quality_rating,messaging_limit_tier,platform_type,status,code_verification_status,name_status,is_on_biz_app"]);
echo "T| numero ".$r->status()." ".substr(preg_replace("/\+?\d{9,}/","<num>",$r->body()),0,300).PHP_EOL;
$r=$h->get("https://graph.facebook.com/$v/".config("whatsapp.waba_id")."/message_templates",["fields"=>"name,language,status,category","limit"=>40]);
foreach((array)$r->json("data") as $t) echo "T| plantilla ".$t["name"]." ".$t["language"]." ".$t["status"]." ".$t["category"].PHP_EOL;
echo "T| enviados_alguna_vez=".App\Models\Order::whereNotNull("whatsapp_recovery_sent_at")->count().PHP_EOL;' 2>&1 | grep '^T|' | sed 's/^/M| /'
grep -h -i 'whatsapp' storage/logs/laravel*.log 2>/dev/null | grep -i -E 'error|fail|warn' | tail -5 | cut -c1-260 | sed -E 's/\+?[0-9]{9,}/<num>/g; s/^/M| L| /'
