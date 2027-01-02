#!/bin/bash
# Saludo de Año Nuevo 2027 (clientes:ano-nuevo). Modo: instalar.
# instalar = copia los 3 archivos nuevos (no pisa nada existente), simula y manda una muestra a ventas@.
# enviar   = envía a los clientes que pagaron en los últimos 3 meses (una vez por cliente).
set -u
COMMIT="76aa091ab6df045ec30180e4a0e31199a1467d2e"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
for F in app/Mail/AnoNuevoClienteMail.php app/Console/Commands/AnoNuevoClientes.php resources/views/emails/ano-nuevo-cliente.blade.php; do
  if [ -f "$F" ]; then
    curl -fsSL "$RAW/$F" -o "$F.nuevo" || { echo "FALLO descarga $F"; exit 1; }
    cmp -s "$F" "$F.nuevo" && rm -f "$F.nuevo" && continue
    echo "ABORTO: $F ya existe y es distinto. No se tocó nada."; rm -f "$F.nuevo"; exit 1
  fi
  curl -fsSL "$RAW/$F" -o "$F.nuevo" || { echo "FALLO descarga $F"; rm -f "$F.nuevo"; exit 1; }
  case "$F" in *.php) $PHP -l "$F.nuevo" >/dev/null || { echo "ERROR de sintaxis en $F"; rm -f "$F.nuevo"; exit 1; };; esac
  mv "$F.nuevo" "$F" && echo "OK $F"
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan clientes:ano-nuevo --simular 2>&1 | tail -15
$PHP artisan clientes:ano-nuevo --prueba=ventas@fathermotosport.com 2>&1 | tail -2
