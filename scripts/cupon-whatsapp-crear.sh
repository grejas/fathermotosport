#!/bin/bash
# Crea el cupón compartido WA10 (10 %, 48 h) para leads de WhatsApp. Idempotente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
$PHP artisan config:clear >/dev/null 2>&1
$PHP artisan tinker --execute='
$c = \App\Models\Coupon::where("code","WA10")->first();
if (!$c) {
  $f = now()->addHours(48);
  $c = \App\Models\Coupon::create(["user_id"=>null,"code"=>"WA10","type"=>"percentage","value"=>10,"minimum_amount"=>0,"max_uses"=>300,"used_count"=>0,"start_date"=>now(),"end_date"=>$f,"expires_at"=>$f,"is_active"=>true]);
  echo "CREADO ";
} else { echo "EXISTE "; }
echo $c->code." ".$c->value."% hasta ".$c->expires_at." usos ".$c->used_count."/".$c->max_uses;
' 2>&1 | sed 's/^/N| /' | tail -5
