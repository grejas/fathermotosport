#!/bin/bash
# Orden «Recomendados» (PR #109) y categoría «Sudaderas».
set -u
COMMIT="b433f3cd9a9a24beac510a5a2b3a15fcd0fbf535"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
F="app/Http/Controllers/Api/ProductController.php"
[ "$(md5sum "$F" | cut -d' ' -f1)" = "d7898897080bb9bd92355d8695ac1e82" ] || { echo "ABORTO: $F no coincide con main."; exit 1; }
cp "$F" "$F.bak-orden"
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.tmp" && mv "$F.tmp" "$F" && $PHP -l "$F" >/dev/null || { echo "FALLO; restaurando"; cp "$F.bak-orden" "$F"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='
$c = App\Models\Category::where("slug", "breathe-divinity")->first();
if ($c) { $c->update(["name" => "Sudaderas"]); echo "categoria: ".$c->name." (orden ".$c->sort_order.")".PHP_EOL; }
foreach (App\Models\Category::orderBy("sort_order")->get() as $x) echo "  ".$x->sort_order." ".$x->name.PHP_EOL;
'
echo "OK deploy cascos-primero"
