#!/bin/bash
# Alerón Alpinestars Supertech R10 (no original): nombre "compatible con Alpinestars" en es/en/pt y
# marca "Compatible" (pedido de Gerson, 7-dic-2026). Solo cambia el nombre, no el slug.
# Solo actualiza si el nombre actual coincide con el "antes"; MODO=revertir lo deshace
# (el nombre; la marca vuelve a Alpinestars).
set -u
REF="${REF:-datos/nombres-compatible-agv}"
MODO="${MODO:-aplicar}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/nombres-compatible-alpinestars-2026-12-07.json" -o storage/app/nombres-alpinestars.json || { echo "FALLO descarga"; exit 1; }
MODO="$MODO" $PHP artisan tinker --execute='
$filas = json_decode(file_get_contents(storage_path("app/nombres-alpinestars.json")), true);
$revertir = getenv("MODO") === "revertir";
$marca = $revertir
    ? App\Models\Brand::where("slug", "alpinestars")->firstOrFail()
    : App\Models\Brand::firstOrCreate(["slug" => "compatible"], ["name" => "Compatible", "is_active" => true]);
$ok = 0; $saltados = 0;
foreach ($filas as $f) {
    $p = App\Models\Product::withTrashed()->find($f["id"]);
    if (! $p) { echo "no existe ".$f["id"].PHP_EOL; $saltados++; continue; }
    [$desde, $hacia] = $revertir ? [$f["nuevo"], $f["antes"]] : [$f["antes"], $f["nuevo"]];
    if ($p->name !== $desde["es"]) { echo "nombre distinto, no se toca: ".$p->name.PHP_EOL; $saltados++; continue; }
    $t = $p->translations ?? [];
    foreach (["en", "pt"] as $l) { $t[$l] = $t[$l] ?? []; $t[$l]["name"] = $hacia[$l]; }
    $p->name = $hacia["es"]; $p->translations = $t; $p->brand_id = $marca->id; $p->save(); $ok++;
}
echo ($revertir ? "revertidos: " : "renombrados: ").$ok." | saltados: ".$saltados." | marca: ".$marca->name.PHP_EOL;
echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "revalidar falló").PHP_EOL;
'
rm -f storage/app/nombres-alpinestars.json
echo "OK alpinestars"
