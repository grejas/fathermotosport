#!/bin/bash
# Repara la tanda 3 (25-dic ~04:06 UTC): 107 cupones creados, 27 correos enviados (los primeros por id) y 80 fallidos.
# Desactiva los cupones de los 80 sin correo para que se reintenten. No envía nada.
set -u
COMMIT="08525a22df40caf6ab7112bf852797ec545dab06"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
curl -fsSL "$RAW/app/Console/Commands/CuponLeads48h.php" -o app/Console/Commands/CuponLeads48h.php.tmp && mv app/Console/Commands/CuponLeads48h.php.tmp app/Console/Commands/CuponLeads48h.php || { echo "N| FALLO descarga"; exit 1; }
curl -fsSL "$RAW/app/Mail/CorreoCuponLeads.php" -o app/Mail/CorreoCuponLeads.php.tmp && mv app/Mail/CorreoCuponLeads.php.tmp app/Mail/CorreoCuponLeads.php
$PHP artisan config:clear >/dev/null 2>&1
$PHP artisan tinker --execute='
$desde = Carbon\Carbon::parse("2026-12-25 04:00:00","UTC");
$cs = App\Models\Coupon::where("code","like","L48-%")->where("start_date",">=",$desde)->where("is_active",true)->get();
$leads = App\Models\PopupLead::whereIn("coupon_id",$cs->pluck("id"))->orderBy("id")->get();
echo "CUPONES=".$cs->count()." LEADS=".$leads->count()."\n";
if ($cs->count() !== 107 || $leads->count() !== 107) { echo "ABORTA: no coincide con 107\n"; return; }
$fallidos = $leads->slice(27);
$n = App\Models\Coupon::whereIn("id",$fallidos->pluck("coupon_id"))->update(["is_active"=>false]);
echo "DESACTIVADOS=".$n." CONSERVADOS=".($leads->count()-$fallidos->count())."\n";
' 2>&1 | sed 's/^/N| /'
