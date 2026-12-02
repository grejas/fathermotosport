#!/bin/bash
# Cambio de talla en el correo de recuperación (paso 2), PR #105.
set -u
COMMIT="a1d87033aeb78a77eee56e728ee49795ab220c85"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["lang/es/carrito_abandonado.php"]="8f25969bb07e261dfd658cbc3b6a6efa"
  ["lang/en/carrito_abandonado.php"]="574f0c077858327eede28eb6d573c268"
  ["lang/pt/carrito_abandonado.php"]="d371f93415f934777aed3647ad034de3"
)
for F in "${!BASE[@]}"; do
  [ "$(md5sum "$F" | cut -d' ' -f1)" = "${BASE[$F]}" ] || { echo "ABORTO: $F no coincide con main. No se tocó nada."; exit 1; }
done
for F in "${!BASE[@]}"; do
  cp "$F" "$F.bak-talla"
  curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.tmp" && mv "$F.tmp" "$F" && $PHP -l "$F" >/dev/null || { echo "FALLO $F"; for G in "${!BASE[@]}"; do [ -f "$G.bak-talla" ] && cp "$G.bak-talla" "$G"; done; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "Texto: $($PHP artisan tinker --execute='echo str_contains(__("carrito_abandonado.faq.a3",[],"es"),"cambiamos") ? "con cambio de talla" : "sin";' 2>/dev/null)"
echo "OK deploy texto talla"
