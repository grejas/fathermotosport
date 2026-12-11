#!/bin/bash
# Despliega PR #208: ficha OXXO a las 2 h, aviso de pedido sin pagar a los 10 min, 12 cuotas MP.
# Verifica md5 contra main previo, respalda y restaura si algo falla.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/96eb04e33bd7c015fac1419a148ff267d29853d3/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Console/Commands/RecordarPagosPendientes.php"]="e537383504f282fa38f100ef39b3c5cd"
  ["routes/console.php"]="9b21aa7a875ae8726ddff8c885ef8b15"
  ["app/Services/Payments/MercadoPagoService.php"]="6b62903999ef705979de15e6787b7544"
)
NUEVO="app/Console/Commands/AvisarPedidosSinPagar.php"
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "M| ABORTO: $f no coincide con main."; exit 1; }; done
[ -e "$NUEVO" ] && { echo "M| ABORTO: $NUEVO ya existe."; exit 1; }
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-pr208" ] && cp "$g.bak-pr208" "$g"; done; rm -f "$NUEVO"; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; }
for f in "${!BASE[@]}" "$NUEVO"; do
  [ -e "$f" ] && cp "$f" "$f.bak-pr208"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "M| FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "M| ERROR sintaxis $f"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null || { echo "M| FALLO config"; restaurar; exit 1; }; $PHP artisan route:cache >/dev/null
echo "M| desplegado"
$PHP artisan schedule:list 2>/dev/null | grep -E "avisar-sin-pagar|recordar-pendientes" | sed 's/^/M| /' | cut -c1-140
$PHP artisan pedidos:avisar-sin-pagar --dry-run 2>&1 | sed 's/^/M| /' | cut -c1-120
$PHP artisan pagos:recordar-pendientes --dry-run 2>&1 | sed 's/^/M| /' | cut -c1-120
$PHP artisan tinker --execute='echo "M| suscripciones push del equipo: ".App\Models\PushSubscription::count()." · push configurado: ".(app(App\Services\Push\WebPush::class)->configurado()?"si":"no").PHP_EOL; echo "M| cache: ".config("cache.default").PHP_EOL;' 2>&1 | grep "^M|"
grep -h "Recordatorio de pago: falló" storage/logs/laravel*.log 2>/dev/null | tail -3 | cut -c1-200 | sed 's/^/M| L| /'
curl -s -o /dev/null -w "M| API %{http_code}\n" https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-gloss-black
