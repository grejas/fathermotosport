#!/bin/bash
# Despliega pedidos:ofrecer-descuento (solo archivos nuevos, no pisa nada existente).
set -u
COMMIT="b521b569a2005656c6682faea31a39f12982af3f"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
FILES=(
  "app/Console/Commands/OfrecerDescuento.php"
  "app/Mail/OfertaRecuperacionMail.php"
  "resources/views/emails/oferta-recuperacion.blade.php"
  "lang/es/oferta_recuperacion.php"
  "lang/en/oferta_recuperacion.php"
  "lang/pt/oferta_recuperacion.php"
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
$PHP artisan list pedidos | grep -q "pedidos:ofrecer-descuento" && echo "Comando registrado: sí" || { echo "Comando NO registrado; quitando"; quitar; $PHP artisan optimize:clear >/dev/null; exit 1; }
echo "API (espera 200): $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
echo "OK deploy ofrecer-descuento"
echo "== Vista previa (no envía ni crea cupón)"
$PHP artisan pedidos:ofrecer-descuento FMS-0140 --pct=5 --ver
