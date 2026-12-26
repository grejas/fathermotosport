#!/bin/bash
# Deja WA10 vigente hasta el 27-dic-2026 23:59:59 hora de Bolivia. Idempotente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
$PHP artisan tinker --execute='
$c = \App\Models\Coupon::where("code","WA10")->first();
if (!$c) { echo "NO EXISTE"; return; }
$f = \Carbon\Carbon::parse("2026-12-27 23:59:59","America/La_Paz")->setTimezone(config("app.timezone"));
$c->update(["end_date"=>$f,"expires_at"=>$f,"is_active"=>true]);
$c->refresh();
echo "tz=".config("app.timezone")." ".$c->code." activo=".($c->is_active?"si":"no")." hasta ".$c->expires_at." usos ".$c->used_count."/".$c->max_uses;
' 2>&1 | sed 's/^/N| /' | tail -5
