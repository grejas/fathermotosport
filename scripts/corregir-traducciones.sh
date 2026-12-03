#!/bin/bash
# Reemplazos puntuales en las traducciones guardadas (en/pt) de los productos.
set -u
REF="${REF:-traducciones-y-fichas}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/correcciones-traducciones-2026-12-03.json" -o storage/app/correcciones-trad.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
$reglas = json_decode(file_get_contents(storage_path("app/correcciones-trad.json")), true); $n = 0;
foreach (App\Models\Product::withTrashed()->whereNotNull("translations")->get() as $p) {
    $t = $p->translations; $antes = json_encode($t, JSON_UNESCAPED_UNICODE);
    foreach ($reglas as [$l, $de, $a]) {
        if (! isset($t[$l])) continue;
        $j = str_replace($de, $a, json_encode($t[$l], JSON_UNESCAPED_UNICODE));
        $t[$l] = json_decode($j, true);
    }
    if (json_encode($t, JSON_UNESCAPED_UNICODE) !== $antes) { $p->translations = $t; $p->save(); $n++; }
}
echo "corregidos: ".$n.PHP_EOL;
echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "revalidar falló").PHP_EOL;
'
rm -f storage/app/correcciones-trad.json
echo "OK correcciones"
