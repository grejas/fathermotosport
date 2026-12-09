#!/bin/bash
# SOLO LECTURA: estado de la plantilla de recuperación en Meta, simulación y envíos hechos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='foreach (app(App\Services\WhatsApp\RecuperacionWhatsapp::class)->estadoPlantilla() as $i => $e) echo "S| plantilla $i: ".($e ?? "no existe").PHP_EOL;'
$PHP artisan whatsapp:recuperar --simular 2>&1 | sed 's/^/S| /' | tail -15
$PHP artisan tinker --execute='$q=App\Models\Order::whereNotNull("whatsapp_recovery_sent_at")->where("whatsapp_recovery_sent_at",">=",now()->subDays(2)); echo "S| enviados auto (48h): ".(clone $q)->where(fn($x)=>$x->whereNull("whatsapp_recovery_error")->orWhere("whatsapp_recovery_error","not like","contactado a mano%"))->count()." · errores: ".(clone $q)->whereNotNull("whatsapp_recovery_error")->where("whatsapp_recovery_error","not like","contactado a mano%")->pluck("whatsapp_recovery_error","order_number")->map(fn($e,$n)=>"$n=".mb_substr($e,0,80))->implode(" | ").PHP_EOL;
echo "S| pagados desde ayer: ".App\Models\Order::paid()->where("paid_at",">=",now()->subDay())->pluck("order_number")->implode(", ").PHP_EOL;'
