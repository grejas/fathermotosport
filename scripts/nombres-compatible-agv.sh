#!/bin/bash
# Agrega "compatible con AGV" al nombre (es/en/pt) de los productos que mencionan AGV.
# Decisión de Gerson (7-dic-2026): no se tocan los 4 cascos originales con factura
# (Winter Test 2019 N.º 0523, Misano 2 2021 N.º 1531, Corsa Tartaruga N.º 1444 e Italia Forgiato).
# Solo cambia el nombre; el slug (la URL) queda igual. Solo actualiza un producto si su
# nombre actual coincide con el "antes" del archivo, y guarda un respaldo para revertir.
# Revertir: MODO=revertir bash nombres-compatible-agv.sh
set -u
REF="${REF:-datos/nombres-compatible-agv}"
MODO="${MODO:-aplicar}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/nombres-compatible-agv-2026-12-07.json" -o storage/app/nombres-agv.json || { echo "FALLO descarga"; exit 1; }
MODO="$MODO" $PHP artisan tinker --execute='
$filas = json_decode(file_get_contents(storage_path("app/nombres-agv.json")), true);
$revertir = getenv("MODO") === "revertir";
$ok = 0; $saltados = 0;
foreach ($filas as $f) {
    $p = App\Models\Product::withTrashed()->find($f["id"]);
    if (! $p) { echo "no existe ".$f["id"].PHP_EOL; $saltados++; continue; }
    [$desde, $hacia] = $revertir ? [$f["nuevo"], $f["antes"]] : [$f["antes"], $f["nuevo"]];
    if ($p->name !== $desde["es"]) { echo "nombre distinto, no se toca: ".$p->name.PHP_EOL; $saltados++; continue; }
    $t = $p->translations ?? [];
    foreach (["en", "pt"] as $l) { $t[$l] = $t[$l] ?? []; $t[$l]["name"] = $hacia[$l]; }
    $p->name = $hacia["es"]; $p->translations = $t; $p->save(); $ok++;
}
echo ($revertir ? "revertidos: " : "renombrados: ").$ok." | saltados: ".$saltados.PHP_EOL;
echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "revalidar falló").PHP_EOL;
'
rm -f storage/app/nombres-agv.json
echo "OK nombres"
