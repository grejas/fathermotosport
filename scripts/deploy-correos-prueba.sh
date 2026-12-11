#!/bin/bash
# Despliega: correos de prueba (example.com/.test/.invalid) cuentan como internos (PR #205).
# Verifica md5 contra main previo, respalda y restaura si algo falla. Luego prueba los 5 pedidos con --ver.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/50045eb2bc228ea2547b3c9e0663c15d4f770b66/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Support/CorreosDeVentas.php"]="7ee11629e070491700ae5812e1c3f3d6"
  ["config/mail.php"]="12f4e35d5c65445b8a2d5a81b9b4f91c"
)
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "M| ABORTO: $f no coincide con main."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-prueba" ] && cp "$g.bak-prueba" "$g"; done; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-prueba"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "M| FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "M| ERROR sintaxis $f"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null || { echo "M| FALLO config"; restaurar; exit 1; }; $PHP artisan route:cache >/dev/null
echo "M| desplegado"
$PHP artisan tinker --execute='echo "M| dominios_prueba: ".implode(",", config("mail.dominios_prueba")).PHP_EOL; echo "M| gmail interno? ".(App\Support\CorreosDeVentas::esInterno("cliente@gmail.com")?"si":"no")." · example interno? ".(App\Support\CorreosDeVentas::esInterno("x@example.com")?"si":"no").PHP_EOL;' 2>&1 | grep "^M|"
for o in FMS-0074 FMS-0073 FMS-0072 FMS-0069 FMS-0056; do $PHP artisan pedidos:ofrecer-descuento $o --cupon=NAVIDAD20 --ver 2>&1 | grep -iE "no se env|prueba|interno" | head -1 | sed 's/^/M| /' | cut -c1-120; done
curl -s -o /dev/null -w "M| API health %{http_code}\n" https://api.fathermotosport.com/api/products?per_page=1
