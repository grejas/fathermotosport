#!/bin/bash
# Panel: pestañas Inglés/Portugués en el editor del blog. Solo pisa si el servidor
# tiene la versión de main anterior (fe33a57).
set -u
COMMIT="ada774cc2d3453e94722e4148eae3caebebe124e"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
F=app/Filament/Resources/PostResource.php
[ "$(md5sum "$F" | cut -d' ' -f1)" = "fe33a57c5363e4cb9a036161e87c8338" ] || { echo "ABORTO: $F no coincide con lo desplegado. No se tocó nada."; exit 1; }
cp "$F" "$F.bak-panel"
curl -fsSL "$RAW/$F" -o "$F.tmp" && mv "$F.tmp" "$F" || { echo "FALLO descarga; restaurando"; cp "$F.bak-panel" "$F"; exit 1; }
$PHP -l "$F" >/dev/null || { echo "ERROR de sintaxis; restaurando"; cp "$F.bak-panel" "$F"; exit 1; }
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan filament:cache-components >/dev/null 2>&1 || true
rm -f "$F.bak-panel"
echo "Formulario con traducciones: $($PHP artisan tinker --execute='echo str_contains(file_get_contents(app_path("Filament/Resources/PostResource.php")), "translations.{\$idioma}.content") ? "sí" : "no";' 2>/dev/null)"
echo "Panel responde: $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/admin/login)"
echo "OK deploy panel blog"
