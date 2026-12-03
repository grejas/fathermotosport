#!/bin/bash
# Resto de guantes y chaquetas: ficha con materiales y certificación CE del original (3-dic-2026).
# Decisión de Gerson, 3-dic-2026. Además quita la "Certificación S2201" (inexistente) de los GP Pro SR.
set -u
REF="${REF:-fichas-originales-2}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/fichas-originales-2-2026-12-03.json" -o storage/app/fichas-originales.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
$respaldo = []; $n = 0;
foreach (json_decode(file_get_contents(storage_path("app/fichas-originales.json")), true) as $d) {
    $p = App\Models\Product::withTrashed()->find($d["id"]);
    if (! $p) { echo "no existe: ".$d["name"].PHP_EOL; continue; }
    $respaldo[] = ["id" => $p->id] + $p->only(["specs", "certification", "description", "translations"]);
    $t = $p->translations ?? [];
    foreach (["en", "pt"] as $l) { $t[$l]["specs"] = $d["specs"][$l]; }
    $p->specs = $d["specs"]["es"];
    if ($d["certification"]) $p->certification = $d["certification"];
    $p->translations = $t;
    $p->save(); $n++;
}
foreach (App\Models\Product::withTrashed()->where("description", "like", "%S2201%")->get() as $p) {
    $respaldo[] = ["id" => $p->id] + $p->only(["description", "translations"]);
    $limpiar = fn ($s) => is_string($s) ? preg_replace("/\s*[^.>]*S2201[^.<]*\.?/u", "", $s) : $s;
    $p->description = $limpiar($p->description);
    $t = $p->translations ?? [];
    foreach (["en", "pt"] as $l) { if (isset($t[$l]["description"])) $t[$l]["description"] = $limpiar($t[$l]["description"]); }
    $p->translations = $t; $p->save();
    echo "sin S2201: ".$p->name.PHP_EOL;
}
file_put_contents(storage_path("app/respaldo-fichas-originales-2-2026-12-03.json"), json_encode($respaldo, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
echo "fichas: ".$n.PHP_EOL;
echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "revalidar falló").PHP_EOL;
'
rm -f storage/app/fichas-originales.json
echo "OK fichas originales"
