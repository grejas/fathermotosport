#!/bin/bash
# SEO 30-dic-2026: traduce la bota Supertech R LE Flyte Martinator (en/pt) y desactiva la
# ficha duplicada del Soleluna 2022 (la web redirige su slug a la original con 301).
# Reversible: respaldo en storage/app/respaldo-seo-datos-2026-12-30.json.
set -u
REF="${REF:-seo/datos-30dic}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/seo-datos-2026-12-30.json" -o storage/app/seo-datos.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
$d = json_decode(file_get_contents(storage_path("app/seo-datos.json")), true); $respaldo = [];
foreach ($d["traducir"] as $t) {
    $p = App\Models\Product::find($t["id"]);
    if (! $p) { echo "no existe ".$t["id"].PHP_EOL; continue; }
    if (md5((string) $p->description) !== $t["md5"]) { echo "saltado (descripción cambió): ".$p->name.PHP_EOL; continue; }
    $respaldo[] = ["id" => $p->id, "translations" => $p->translations];
    $p->translations = $t["translations"]; $p->save();
    echo "traducido: ".$p->name.PHP_EOL;
}
foreach ($d["desactivar"] as $x) {
    $p = App\Models\Product::find($x["id"]);
    if (! $p || $p->slug !== $x["slug"]) { echo "no coincide ".$x["slug"].PHP_EOL; continue; }
    $queda = App\Models\Product::where("slug", $x["queda"])->where("is_active", true)->first();
    if (! $queda) { echo "la original no está activa: no se desactiva ".$x["slug"].PHP_EOL; continue; }
    $respaldo[] = ["id" => $p->id, "is_active" => $p->is_active];
    $p->is_active = false; $p->save();
    echo "desactivado: ".$x["slug"]." (queda ".$x["queda"].")".PHP_EOL;
}
file_put_contents(storage_path("app/respaldo-seo-datos-2026-12-30.json"), json_encode($respaldo, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "revalidar falló").PHP_EOL;
'
rm -f storage/app/seo-datos.json
echo "OK seo-datos"
