#!/bin/bash
# El cupón FMS5-RWO44 vence hoy a las 23:59 (hora de Bolivia, UTC-4).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\Coupon::where("code","FMS5-RWO44")->firstOrFail();
$f = Carbon\Carbon::parse("2026-12-04 23:59:59","America/La_Paz")->setTimezone(config("app.timezone"));
$c->update(["end_date"=>$f,"expires_at"=>$f]);
$c->refresh();
echo "CUPON=".$c->code." valido=".($c->isValid()?"si":"no")." vence_utc=".$c->end_date->copy()->utc()->toDateTimeString();
'
echo
