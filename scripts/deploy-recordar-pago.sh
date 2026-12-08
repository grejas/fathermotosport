#!/bin/bash
# Despliega pedidos:recordar-pago (solo archivos nuevos, no pisa nada existente).
set -u
COMMIT="06c579821bee32232ffde464cae7f0f9663e33c4"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
FILES=(
  "app/Console/Commands/RecordarPago.php"
  "app/Mail/RecordarPagoMail.php"
  "resources/views/emails/recordar-pago.blade.php"
  "lang/es/recordar_pago.php"
  "lang/en/recordar_pago.php"
  "lang/pt/recordar_pago.php"
)
for f in "${FILES[@]}"; do [ -e "$f" ] && { echo "ABORTO: $f ya existe en el servidor. No se tocó nada."; exit 1; }; done
quitar() { for g in "${FILES[@]}"; do rm -f "$g"; done; }
for f in "${FILES[@]}"; do
  curl -fsSL "$RAW/$f" -o "$f" || { echo "FALLO descarga $f; quitando"; quitar; exit 1; }
  case "$f" in *.blade.php) ;; *.php) $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; quitando"; quitar; exit 1; } ;; esac
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan list pedidos | grep -q "pedidos:recordar-pago" && echo "Comando registrado: sí" || { echo "Comando NO registrado; quitando"; quitar; $PHP artisan optimize:clear >/dev/null; exit 1; }
echo "API (espera 200): $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
echo "OK deploy recordar-pago"
