#!/bin/bash
# Cascos AGV de más de USD 800 (100 % fibra de carbono): certificación ECE 22.06.
# Decisión de Gerson, 2-dic-2026. Solo cambia la certificación si sigue siendo la anterior.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$cambios = [
    "0c10c460-beb9-4cfc-8068-44b5d5db2e55" => ["ECE 22.05", "ECE 22.06"],
    "9b68e99b-c20f-4169-a12c-14856144b641" => ["ECE 22.05 · FIM", "ECE 22.06 · FIM"],
    "da31b563-fe54-4aaf-89ab-adc66721f0e2" => ["ECE 22.05", "ECE 22.06"],
];
foreach ($cambios as $id => [$antes, $despues]) {
    $p = App\Models\Product::find($id);
    if (! $p) { echo "no existe: ".$id.PHP_EOL; continue; }
    if ($p->certification !== $antes) { echo "saltado (".$p->certification."): ".$p->name.PHP_EOL; continue; }
    $p->update(["certification" => $despues]);
    echo "ok: ".$p->name.PHP_EOL;
}
'
$PHP artisan cache:clear >/dev/null 2>&1
echo "OK certificacion AGV carbono"
