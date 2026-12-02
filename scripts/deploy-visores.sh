#!/bin/bash
# Visera de regalo compatible con el casco (PR #107) y nombres de los visores Ruroc.
set -u
COMMIT="3be58ccf1906dfcde6829518a7bee1873d3c419e"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
F="app/Support/RegaloVisera.php"
[ "$(md5sum "$F" | cut -d' ' -f1)" = "734671c8ad9bd5ba95600bef5dbd38e5" ] || { echo "ABORTO: $F no coincide con main."; exit 1; }
cp "$F" "$F.bak-vis"
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.tmp" && mv "$F.tmp" "$F" && $PHP -l "$F" >/dev/null || { echo "FALLO; restaurando"; cp "$F.bak-vis" "$F"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='
$n = ["1a0b9585-8537-4aa0-939f-df85fa871b05" => "Ruroc Gold Mirror", "87150504-ba4e-44c7-b9fb-4fdc46742f1e" => "Ruroc Smoke Mirror", "cea09930-9810-40eb-a423-27a2e17ffda1" => "Ruroc Blue Mirror"];
foreach ($n as $id => $nombre) { $v = App\Models\VisorColor::find($id); if ($v) { $v->update(["name" => $nombre]); echo "renombrado: ".$nombre.PHP_EOL; } }
'
echo "OK deploy visores"
