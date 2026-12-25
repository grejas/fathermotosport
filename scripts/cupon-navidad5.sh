#!/bin/bash
# Despliega clientes:cupon-navidad, crea NAVIDAD5 (USD 5, desde USD 50, hasta 26-dic 23:59 La Paz) y envía la felicitación.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/689b0f77ca4b47dcb0351fea2b6a5b2865729887/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
MOD="app/Mail/CuponClienteMail.php"; NUEVO="app/Console/Commands/CuponNavidad.php"
[ "$(md5sum $MOD | cut -d' ' -f1)" = "536dcfb4a1623fb61c5506156badeecd" ] || { echo "M| ABORTO: $MOD no coincide con main anterior"; exit 1; }
[ -e "$NUEVO" ] && { echo "M| ABORTO: $NUEVO ya existe"; exit 1; }
TS=$(date +%Y%m%d%H%M%S); cp "$MOD" "$MOD.bak-$TS"
for f in $MOD $NUEVO; do curl -fsSL "$RAW/$f" -o "$f.new" && $PHP -l "$f.new" >/dev/null || { echo "M| FALLO $f"; rm -f "$MOD.new" "$NUEVO.new"; exit 1; }; done
mv "$MOD.new" "$MOD"; mv "$NUEVO.new" "$NUEVO"
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan list 2>/dev/null | grep -q "clientes:cupon-navidad" || { echo "M| comando no carga: restauro"; cp "$MOD.bak-$TS" "$MOD"; rm -f "$NUEVO"; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; exit 1; }
echo "M| desplegado"
$PHP artisan tinker --execute='
$fin=Carbon\Carbon::parse("2026-12-26 23:59:59","America/La_Paz")->utc();
$c=App\Models\Coupon::firstOrNew(["code"=>"NAVIDAD5"]);
$c->forceFill(["user_id"=>null,"type"=>"fixed","value"=>5,"minimum_amount"=>50,"start_date"=>now()->subMinute(),"end_date"=>$fin,"expires_at"=>$fin,"is_active"=>true,"used_count"=>$c->used_count??0])->save();
echo "M| NAVIDAD5 ".$c->type." ".$c->value." min ".$c->minimum_amount." vence ".$c->fresh()->expires_at->timezone("America/La_Paz").PHP_EOL;' 2>&1 | grep '^M|'
$PHP artisan clientes:cupon-navidad --cupon=NAVIDAD5 --simular 2>&1 | grep -v "saldría" | sed 's/^/M| S| /'
$PHP artisan clientes:cupon-navidad --cupon=NAVIDAD5 2>&1 | grep -vE "enviado desde" | sed 's/^/M| E| /'
grep -h "Cupón de Navidad" storage/logs/laravel*.log 2>/dev/null | tail -3 | cut -c1-200 | sed 's/^/M| L| /'
curl -s -o /dev/null -w "M| API %{http_code}\n" https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-gloss-black
