#!/bin/bash
# Correos: el envío no es gratis a Sudamérica (pedido de Gerson, 1-ene-2027).
# Solo cambia textos: pie, bienvenida, cupones y carrito abandonado (es/en/pt).
# Verifica que cada archivo del servidor sea idéntico a main antes de pisarlo, y que lo
# descargado sea lo esperado. Si algo falla, no toca nada o vuelve atrás (.bak-envio-sud).
# No envía correos.
set -u
COMMIT="e1733ed54e8ed36253bd0666f93ab63907231e92"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }

# archivo | md5 en main | md5 nuevo
ARCHIVOS=(
  "app/Mail/CuponClienteMail.php|2376433eeb35f9f42bda0cf38212333d|ae542e74c94a6ff9b7d2e76a35f0aa8e"
  "app/Support/PieDeCorreo.php|36c02a5741519a1a25f53eee13bdda26|81bb2b6e3c99689e204946b0f591a6a7"
  "lang/en/carrito_abandonado.php|b3512232ea2b0dde920bd496f8a2d943|5e832d58ca3f443b5c9e77182fdf3c76"
  "lang/en/marketing.php|ed534e5d505f1ddfcb07c49f5fdfa88d|58573b9503b51338a82fe44f004cfde6"
  "lang/es/carrito_abandonado.php|64cfeb7717c84f9d190f90bf114616d0|44ef37f9f9b0e30228c20ef8ae3ddc5d"
  "lang/es/marketing.php|1e357464daf207ee6fb23357f8f719e5|439d68130417042943301d5282208e13"
  "lang/pt/carrito_abandonado.php|df12cfaa3d0f3a908780d624fcc169f0|a180e783e8da7021341077e6c117f040"
  "lang/pt/marketing.php|da6a5031385dd6760388080b4275496c|2be65058766d783e393ffe7d2a6a9690"
  "resources/views/emails/welcome.blade.php|f3d346bf26652adc62119fa590167f46|e7a506d1473c7b337907a57e67566570"
)
suma() { md5sum "$1" 2>/dev/null | cut -d' ' -f1; }
TMP=$(mktemp -d) || exit 1
trap 'rm -rf "$TMP"' EXIT

malos=0
for a in "${ARCHIVOS[@]}"; do
  IFS='|' read -r f base nuevo <<< "$a"
  actual=$(suma "$f")
  [ "$actual" = "$base" ] || { echo "DISTINTO: $f (servidor $actual, main $base)"; malos=1; }
done
[ "$malos" = 0 ] || { echo "ABORTO: el servidor no coincide con main. No se tocó nada."; exit 1; }

for a in "${ARCHIVOS[@]}"; do
  IFS='|' read -r f base nuevo <<< "$a"
  mkdir -p "$TMP/$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$TMP/$f" && [ "$(suma "$TMP/$f")" = "$nuevo" ] || { echo "ABORTO: descarga incorrecta de $f. No se tocó nada."; exit 1; }
  $PHP -l "$TMP/$f" >/dev/null || { echo "ABORTO: sintaxis en $f. No se tocó nada."; exit 1; }
done
echo "Servidor = main y descargas correctas (${#ARCHIVOS[@]} archivos). Desplegando…"

volver() {
  for a in "${ARCHIVOS[@]}"; do f="${a%%|*}"; [ -f "$f.bak-envio-sud" ] && cp "$f.bak-envio-sud" "$f"; done
  $PHP artisan view:clear >/dev/null 2>&1
  echo "VUELTA ATRÁS hecha."; exit 1
}
for a in "${ARCHIVOS[@]}"; do f="${a%%|*}"; cp "$f" "$f.bak-envio-sud" || { echo "ABORTO: sin copia de $f"; exit 1; }; done
for a in "${ARCHIVOS[@]}"; do f="${a%%|*}"; cat "$TMP/$f" > "$f" || volver; done

$PHP artisan view:clear >/dev/null || volver
$PHP artisan queue:restart >/dev/null 2>&1 || true
salida=$($PHP artisan tinker --execute='foreach (["es","en","pt"] as $l) { echo $l.": ".__("carrito_abandonado.faq.a1", [], $l).PHP_EOL; }') || volver
echo "$salida"
[ "$(grep -c '89[.,]99' <<< "$salida")" = 3 ] || volver
for a in "${ARCHIVOS[@]}"; do IFS='|' read -r f base nuevo <<< "$a"; [ "$(suma "$f")" = "$nuevo" ] || volver; done
echo "API: HTTP $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/payments/stripe/config)"
echo "OK correos envío Sudamérica"
