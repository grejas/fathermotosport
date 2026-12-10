#!/bin/bash
# Despliega: país obligatorio para canjear el premio de la ruleta (controlador y servicio del popup). md5-guardado.
set -u
COMMIT="7f67118b2bb63c936d5257b4417594c4c2b163e4"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Http/Controllers/Api/PopupLeadController.php"]="538880c9f17565da9134db2560ac133a"
  ["app/Services/PopupLeadService.php"]="7628ef889d4e42cfa38418313602d147"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-pais"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga; restaurando"; for g in "${!BASE[@]}"; do [ -e "$g.bak-pais" ] && cp "$g.bak-pais" "$g"; done; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis; restaurando"; for g in "${!BASE[@]}"; do [ -e "$g.bak-pais" ] && cp "$g.bak-pais" "$g"; done; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
# Prueba: sin país debe dar 422 (token falso: el país se valida primero).
curl -s -o /dev/null -w "sin país -> HTTP %{http_code}\n" -X POST https://api.fathermotosport.com/api/v1/popup/lead -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"email":"prueba-tecnica@example.com","whatsapp":"+591 70000000","spin_token":"x","consent":true}'
echo "OK ruleta país"
