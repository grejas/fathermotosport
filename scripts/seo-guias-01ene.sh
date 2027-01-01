#!/bin/bash
# SEO 1-ene-2027: título y descripción para Google de las guías de certificación y de tallas
# (es/en/pt). Solo agrega las claves seo_title y seo_description dentro de translations;
# no toca título, extracto ni contenido. Respaldo en storage/app/respaldo-seo-guias-2027-01-01.json.
set -u
REF="${REF:-main}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/seo-guias-2027-01-01.json" -o storage/app/seo-guias.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
$d = json_decode(file_get_contents(storage_path("app/seo-guias.json")), true); $respaldo = [];
foreach ($d as $id => $porIdioma) {
    $p = App\Models\Post::find($id);
    if (! $p) { echo "no existe ".$id.PHP_EOL; continue; }
    $respaldo[] = ["id" => $p->id, "translations" => $p->translations];
    $t = $p->translations ?? [];
    foreach ($porIdioma as $idioma => $campos) { $t[$idioma] = array_merge($t[$idioma] ?? [], $campos); }
    $p->translations = $t; $p->save();
    echo "listo: ".$p->slug.PHP_EOL;
}
file_put_contents(storage_path("app/respaldo-seo-guias-2027-01-01.json"), json_encode($respaldo, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
'
rm -f storage/app/seo-guias.json
echo "OK seo-guias"
