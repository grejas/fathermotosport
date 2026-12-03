#!/bin/bash
# Carga traducciones en/pt, fichas técnicas, pesos y correcciones de datos de los productos.
# Solo toca un producto si su descripción sigue igual a la que se tradujo (md5).
# Respaldo de lo anterior en storage/app/respaldo-traducciones-2026-12-03.json.
set -u
REF="${REF:-traducciones-y-fichas}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/catalogo-traducciones-2026-12-03.json" -o storage/app/catalogo-traducciones.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
if (! Illuminate\Support\Facades\Schema::hasColumn("products", "translations")) { echo "FALTA la columna translations".PHP_EOL; return; }
$datos = json_decode(file_get_contents(storage_path("app/catalogo-traducciones.json")), true);
$respaldo = []; $ok = 0; $saltados = [];
foreach ($datos as $d) {
    $p = App\Models\Product::withTrashed()->find($d["id"]);
    if (! $p) { $saltados[] = $d["name_es_actual"]." (no existe)"; continue; }
    if (md5((string) $p->description) !== $d["md5"]) { $saltados[] = $p->name." (descripción cambió)"; continue; }
    $respaldo[] = ["id" => $p->id] + $p->only(["name", "color", "description", "specs", "weight", "brand_id", "translations"]);
    $p->fill($d["set"]);
    $p->translations = $d["translations"];
    $p->save();
    $ok++;
}
file_put_contents(storage_path("app/respaldo-traducciones-2026-12-03.json"), json_encode($respaldo, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
echo "actualizados: ".$ok.PHP_EOL;
foreach ($saltados as $s) echo "saltado: ".$s.PHP_EOL;
echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "revalidar falló").PHP_EOL;
'
rm -f storage/app/catalogo-traducciones.json
echo "OK carga"
