#!/bin/bash
# Despliega --cupon en pedidos:ofrecer-descuento (verifica md5 contra main previo) y muestra una vista previa.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/39c3b8a99b25f40b4220c092e4ee4e8dfe970071/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Console/Commands/OfrecerDescuento.php"]="cd05c332427abf1f216a9df78cb9bc22"
  ["app/Mail/OfertaRecuperacionMail.php"]="8117544e7253f623fb3463788d16ba83"
  ["lang/es/oferta_recuperacion.php"]="9a92ae9b2064de36f1c24b83039585fd"
  ["lang/en/oferta_recuperacion.php"]="1febded44df7791a749fb30c0d56e0ae"
  ["lang/pt/oferta_recuperacion.php"]="1f2ae544bddb594c9830955f018ba9a7"
  ["resources/views/emails/oferta-recuperacion.blade.php"]="31e001289a8d6ce071c36dcc759dd64d"
)
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "M| ABORTO: $f no coincide con main."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-n15" ] && cp "$g.bak-n15" "$g"; done; $PHP artisan optimize:clear >/dev/null; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-n15"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "M| FALLO descarga $f"; restaurar; exit 1; }
  case "$f" in *.blade.php) ;; *) $PHP -l "$f" >/dev/null || { echo "M| ERROR sintaxis $f"; restaurar; exit 1; } ;; esac
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null || { echo "M| FALLO config"; restaurar; exit 1; }; $PHP artisan route:cache >/dev/null
$PHP artisan pedidos:ofrecer-descuento FMS-0146 --cupon=NAVIDAD15 --ver 2>&1 | grep -E "Asunto|USD 15|De:|cupon=|ABORTO|vigente|Error" | sed -E 's/[A-Za-z0-9._%+-]+@gmail[^ ]*/[x]/g; s/^/M| /' | cut -c1-260
