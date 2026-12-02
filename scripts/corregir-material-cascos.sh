#!/bin/bash
# Corrige material y certificaciones de los cascos de USD 800 o menos (no Ruroc):
# calota de aleación de poliamida, fibra de vidrio y kevlar; sin sello ni menciones de
# ECE/DOT/SNELL/FIM ni pesos oficiales. Decisión de Gerson, 2-dic-2026.
# Solo toca un producto si su descripción sigue igual a la que se revisó (md5); guarda
# un respaldo de lo anterior en storage/app/respaldo-cascos-2026-12-02.json.
set -u
REF="${REF:-correccion-material-cascos}"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/cascos-material-2026-12-02.json" -o storage/app/cascos-material.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
$datos = json_decode(file_get_contents(storage_path("app/cascos-material.json")), true);
$respaldo = []; $ok = 0; $saltados = [];
foreach ($datos as $d) {
    $p = App\Models\Product::find($d["id"]);
    if (! $p) { $saltados[] = $d["name"]." (no existe)"; continue; }
    if (md5((string) $p->description) !== $d["md5"]) { $saltados[] = $d["name"]." (cambió desde la revisión)"; continue; }
    $respaldo[] = ["id" => $p->id, "description" => $p->description, "specs" => $p->specs, "certification" => $p->certification];
    $p->update(["description" => $d["description"], "specs" => $d["specs"], "certification" => null]);
    $ok++;
}
file_put_contents(storage_path("app/respaldo-cascos-2026-12-02.json"), json_encode($respaldo, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
echo "actualizados: ".$ok.PHP_EOL;
foreach ($saltados as $s) echo "saltado: ".$s.PHP_EOL;
'
rm -f storage/app/cascos-material.json
# Originales (Alpinestars Supertech R10) sin ficha: especificaciones oficiales del fabricante.
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/specs-originales-2026-12-02.json" -o storage/app/specs-originales.json && $PHP artisan tinker --execute='
foreach (json_decode(file_get_contents(storage_path("app/specs-originales.json")), true) as $d) {
    $p = App\Models\Product::find($d["id"]);
    if ($p && empty($p->specs)) { $p->update(["specs" => $d["specs"]]); echo "specs oficiales: ".$p->name.PHP_EOL; }
}
'
rm -f storage/app/specs-originales.json
echo "OK correccion material"
