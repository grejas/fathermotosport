#!/bin/bash
# Solo lectura: productos cuyo nombre/traducciones mencionan T-GP Air.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (App\Models\Product::query()->get() as $p) {
    $j = json_encode([$p->name, $p->translations], JSON_UNESCAPED_UNICODE);
    if (stripos($j, "T-GP") !== false || stripos($j, "TGP Air") !== false) {
        echo "N|".$p->id."|".$p->slug."|".$p->name."|".json_encode(collect($p->translations)->map(fn($t)=>$t["name"] ?? null)->all(), JSON_UNESCAPED_UNICODE).PHP_EOL;
    }
}
'
