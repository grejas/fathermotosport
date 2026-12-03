#!/bin/bash
# NAVIDAD20: vencimiento a las 23:59:59 de La Paz del 10-dic (se guardó la hora sin convertir a UTC).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$v = Carbon\Carbon::parse("2026-12-10 23:59:59", "America/La_Paz")->setTimezone(config("app.timezone"));
App\Models\Coupon::where("code","NAVIDAD20")->update(["expires_at" => $v, "end_date" => $v]);
$c = App\Models\Coupon::where("code","NAVIDAD20")->first();
echo "app tz ".config("app.timezone")." · vence La Paz: ".$c->expires_at->copy()->setTimezone("America/La_Paz").PHP_EOL;
$m = App\Models\MailCampaign::where("dedupe_key","manual:navidad20-2026")->first();
echo "Campana: ".$m->status." · enviados ".$m->recipients()->where("status","enviado")->count()." · pendientes ".$m->recipients()->where("status","pendiente")->count()." · omitidos ".$m->recipients()->where("status","omitido")->count()." · fallidos ".$m->recipients()->where("status","fallido")->count().PHP_EOL;
echo "Motivos omision: ".json_encode($m->recipients()->where("status","omitido")->get()->groupBy("reason")->map->count()).PHP_EOL;
'
