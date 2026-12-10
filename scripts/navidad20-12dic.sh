#!/bin/bash
# NAVIDAD20 hasta el 12-dic (sí de Gerson, 9-dic): despliega config de WhatsApp y popup,
# mueve la fecha del cupón en la base, corrige el texto del popup si está en el .env y crea en Meta
# la plantilla nueva fms_navidad20_12dic (queda en revisión). NO envía mensajes. Sin datos de clientes.
set -u
COMMIT="262a9b3cf7c350b0ad8ea6641fad4f1c023f47ab"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["config/whatsapp.php"]="0dabb7ba05acfc48e852cfe5c230e5b1"
  ["config/popup.php"]="20a2d9d77b1a02b879f212a05b209911"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "N| ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-n12" ] && cp "$g.bak-n12" "$g"; done; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-n12"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "N| FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "N| ERROR de sintaxis en $f"; restaurar; exit 1; }
done
# Texto del popup en .env (si existe la variable con la fecha vieja)
if grep -q '^POPUP_WHATSAPP_TEXTO=.*10 de diciembre' .env; then
  cp .env .env.bak-n12 && sed -i '/^POPUP_WHATSAPP_TEXTO=/s/10 de diciembre/12 de diciembre/' .env && echo "N| .env: texto del popup corregido"
else echo "N| .env: sin fecha vieja en POPUP_WHATSAPP_TEXTO"; fi
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null || { echo "N| FALLO config:cache; restaurando"; restaurar; exit 1; }
echo "N| plantilla: $($PHP artisan tinker --execute='echo config("whatsapp.campanas.navidad20.plantilla")." · vence ".config("whatsapp.campanas.navidad20.vence");' 2>/dev/null)"
# Cupón en la base: solo se mueven las fechas que ya tenía
$PHP artisan tinker --execute='
$c = App\Models\Coupon::whereRaw("UPPER(code) = ?", ["NAVIDAD20"])->first();
if (!$c) { echo "N| cupón NAVIDAD20 NO existe en la base".PHP_EOL; return; }
$f = fn($v) => $v ? $v->format("Y-m-d H:i") : "—";
echo "N| antes: activo=".($c->is_active?"sí":"no")." end_date=".$f($c->end_date)." expires_at=".$f($c->expires_at)." usos=".$c->used_count.PHP_EOL;
$n = "2026-12-12 23:59:59";
if ($c->end_date) $c->end_date = $n;
if ($c->expires_at) $c->expires_at = $n;
$c->save(); $c->refresh();
echo "N| después: activo=".($c->is_active?"sí":"no")." end_date=".$f($c->end_date)." expires_at=".$f($c->expires_at).PHP_EOL;
' 2>&1 | grep '^N|'
echo "N| == Plantillas en Meta (crea la nueva, no envía):"
$PHP artisan whatsapp:campana navidad20 --plantillas 2>&1 | sed 's/^/N| /' | tail -8
echo "N| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
