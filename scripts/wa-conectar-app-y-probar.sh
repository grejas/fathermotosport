#!/bin/bash
# Conecta la app del token (father_son_store) a la WABA (POST subscribed_apps; reversible con DELETE,
# no toca a ManyChat) y prueba NAVIDAD20 con 1 solo envío. Sin datos personales en la salida.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP="/opt/alt/php82/usr/bin/php"
$PHP artisan tinker --execute='
$t = config("whatsapp.token"); $w = config("whatsapp.waba_id"); $v = config("whatsapp.version");
$r = Illuminate\Support\Facades\Http::withToken($t)->acceptJson()->post("https://graph.facebook.com/$v/$w/subscribed_apps");
echo "SUSCRIBIR ".$r->status()." ".json_encode($r->json()).PHP_EOL;
$l = Illuminate\Support\Facades\Http::withToken($t)->acceptJson()->get("https://graph.facebook.com/$v/$w/subscribed_apps")->json("data");
echo "APPS ".collect($l)->pluck("whatsapp_business_api_data.name")->implode(", ").PHP_EOL;
'
$PHP artisan whatsapp:campana navidad20 --limite=1
$PHP artisan tinker --execute='
foreach (App\Models\WhatsappEnvio::where("campana","navidad20")->where("updated_at", ">=", now()->subMinutes(3))->get(["estado","idioma","error"]) as $e) echo "PRUEBA ".$e->estado." | ".$e->idioma." | ".$e->error.PHP_EOL;
'
