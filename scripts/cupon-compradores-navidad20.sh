#!/bin/bash
# Despliega el comando clientes:cupon-compradores (archivos nuevos), extiende NAVIDAD20 al 13-dic 23:59 La Paz y lo envía a clientes con artículos > 100 USD.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/c9df69e6b6294dcf25a7cee6fc398448bc0b8620/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
NUEVOS="app/Mail/CuponClienteMail.php resources/views/emails/cupon-cliente.blade.php app/Console/Commands/CuponCompradores.php"
for f in $NUEVOS; do [ -e "$f" ] && { echo "M| ABORTO: $f ya existe"; exit 1; }; done
for f in $NUEVOS; do
  curl -fsSL "$RAW/$f" -o "$f" || { echo "M| FALLO descarga $f"; rm -f $NUEVOS; exit 1; }
  case "$f" in *.php) $PHP -l "$f" >/dev/null || { echo "M| ERROR sintaxis $f"; rm -f $NUEVOS; exit 1; };; esac
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "M| desplegado"
$PHP artisan tinker --execute='
$c=App\Models\Coupon::where("code","NAVIDAD20")->first();
$fin=Carbon\Carbon::parse("2026-12-13 23:59:59","America/La_Paz")->utc();
$c->forceFill(["end_date"=>$fin,"expires_at"=>$fin])->save();
echo "M| NAVIDAD20 vence ".$c->fresh()->end_date->timezone("America/La_Paz").PHP_EOL;' 2>&1 | grep '^M|'
$PHP artisan clientes:cupon-compradores --cupon=NAVIDAD20 --simular 2>&1 | sed 's/^/M| S| /'
$PHP artisan clientes:cupon-compradores --cupon=NAVIDAD20 2>&1 | sed 's/^/M| E| /'
grep -h "Cupón a cliente" storage/logs/laravel*.log 2>/dev/null | tail -3 | cut -c1-200 | sed 's/^/M| L| /'
curl -s -o /dev/null -w "M| API %{http_code}\n" https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-gloss-black
