#!/bin/bash
# Quita el spin 360° de los 3 cascos cuyo archivo en Sirv ya no existe (403/404): la
# galería mostraba un recuadro negro como foto principal (auditoría 24-dic-2026).
# Solo la columna spin_url; las fotos y videos no se tocan. Deja en el log el valor viejo
# para poder volver a ponerlo.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (["casco-shoei-x-fourtheen-bmw", "casco-agv-pista-gp-r-rossi-winter-test-2019-limited-edition", "casco-agv-pista-gp-r-italia-forgiato"] as $slug) {
    $p = App\Models\Product::where("slug", $slug)->first();
    if (! $p) { echo "NO ENCONTRADO|$slug".PHP_EOL; continue; }
    echo "ANTES|$slug|".($p->spin_url ?? "null").PHP_EOL;
    $p->update(["spin_url" => null]);
    echo "DESPUES|$slug|".($p->fresh()->spin_url ?? "null").PHP_EOL;
}
echo "N| REVALIDADO=".(app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "si" : "no").PHP_EOL;
'
$PHP artisan cache:clear >/dev/null
echo "OK spin rotos"
