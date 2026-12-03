#!/bin/bash
# Despliega #128 (campañas con contactos del popup + botón WhatsApp en el panel).
# Verifica md5 de cada archivo contra lo esperado; si uno no coincide, no toca nada.
set -u
COMMIT="b46b6b8fef9118eaaf74a906b25f3e782759d263"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A MD5=(
  [app/Services/EnvioPromocional.php]=b8a1eeb359312f2a661e55f5f0675b38
  [app/Services/EnvioPorTandas.php]=997103a5e2d866b933771e08e5425cb4
  [app/Services/CampanaManual.php]=69680e1dea03f382f0f9cda05cefb1b9
  [app/Models/MailCampaign.php]=eafe278a10e0702304c80ae8e7d0084c
  [app/Filament/Resources/PopupLeadResource.php]=bf56f3a957ef5f9bc6a8f06ddbb3354e
  [config/popup.php]=a83114c806901fe7ce2c9b7b606a6f4b
)
NUEVOS="app/Mail/CorreoCampanaPopup.php"
for f in "${!MD5[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${MD5[$f]}" ] || { echo "ABORTO: $f no coincide con lo esperado. No se tocó nada."; exit 1; }
done
[ -e "$NUEVOS" ] && { echo "ABORTO: $NUEVOS ya existe."; exit 1; }
TMP=$(mktemp -d)
for f in "${!MD5[@]}" $NUEVOS; do
  mkdir -p "$TMP/$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$TMP/$f" || { echo "FALLO descarga $f"; rm -rf "$TMP"; exit 1; }
  $PHP -l "$TMP/$f" >/dev/null || { echo "ERROR sintaxis $f"; rm -rf "$TMP"; exit 1; }
done
for f in "${!MD5[@]}"; do cp "$f" "$f.bak-campana-popup"; done
for f in "${!MD5[@]}" $NUEVOS; do cp "$TMP/$f" "$f"; done
rm -rf "$TMP"
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan filament:optimize >/dev/null 2>&1 || true
$PHP artisan tinker --execute='echo "OK clase: ".(class_exists(App\Mail\CorreoCampanaPopup::class)?"si":"no").PHP_EOL; echo "Popup elegibles: ".app(App\Services\CampanaManual::class)->destinatariosPopup()->count().PHP_EOL; echo "Texto WA: ".(config("popup.whatsapp_texto")!==""?"si":"no").PHP_EOL;'
echo "DESPLEGADO"
