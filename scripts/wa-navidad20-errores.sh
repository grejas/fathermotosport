#!/bin/bash
# SOLO LECTURA: motivos de fallo del envío NAVIDAD20, agrupados. Sin números ni nombres.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\WhatsappEnvio::where("campana","navidad20")->selectRaw("estado, idioma, error, count(*) n")->groupBy("estado","idioma","error")->get() as $r) echo $r->estado." | ".$r->idioma." | ".$r->n." | ".$r->error.PHP_EOL;
'
grep -h "WHATSAPP_PHONE_ID\|WHATSAPP_WABA_ID" .env | sed -E "s/=(.{4}).*/=\1…/"
