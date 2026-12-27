#!/bin/bash
# SOLO LECTURA: estado de cupones (WA10, NAVIDAD5, L48-) y de los leads del popup. Sin datos personales.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (["WA10","NAVIDAD5","NAVIDAD20"] as $k) { $c=\App\Models\Coupon::where("code",$k)->first();
 echo "N| $k ".($c ? "activo=".($c->is_active?"si":"no")." vence=".$c->expires_at." usos=".$c->used_count."/".$c->max_uses." tipo=".$c->type." valor=".$c->value : "no existe").PHP_EOL; }
$l = \App\Models\Coupon::where("code","like","L48-%");
echo "N| L48 total=".(clone $l)->count()." usados=".(clone $l)->where("used_count",">",0)->count()." vigentes=".(clone $l)->where("expires_at",">",now())->count()." primero=".(clone $l)->min("created_at")." ultimo=".(clone $l)->max("created_at").PHP_EOL;
$p = \App\Models\PopupLead::query();
echo "N| popup total=".(clone $p)->count()." consent=".(clone $p)->where("consent",true)->whereNull("unsubscribed_at")->count()." con_wa=".(clone $p)->where("consent",true)->whereNull("unsubscribed_at")->whereNotNull("whatsapp")->where("whatsapp","!=","")->count()." bajas=".(clone $p)->whereNotNull("unsubscribed_at")->count()." con_L48=".(clone $p)->whereIn("coupon_id",\App\Models\Coupon::where("code","like","L48-%")->pluck("id"))->count().PHP_EOL;
echo "N| wa_api=".(env("WHATSAPP_TOKEN")&&env("WHATSAPP_PHONE_ID") ? "si":"no")." manychat=".(env("MANYCHAT_API_KEY")?"si":"no")." mail_ventas=".(config("mail.ventas.address") ?? config("mail.ventas") ? "si":"no").PHP_EOL;
' 2>&1 | grep "^N|"
$PHP artisan leads:cupon-48h --simular 2>&1 | sed 's/^/N| simular48h /' | tail -3
true
