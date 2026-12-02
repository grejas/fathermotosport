#!/bin/bash
# AGV Corsa Tartaruga: calota de aleación de poliamida, fibra de vidrio y kevlar, sin
# certificación, y datos de diseño del fabricante (AGV Corsa). Decisión de Gerson, 2-dic-2026.
set -u
REF="${REF:-corsa-tartaruga}"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/corsa-tartaruga-2026-12-02.json" -o storage/app/corsa-tartaruga.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
foreach (json_decode(file_get_contents(storage_path("app/corsa-tartaruga.json")), true) as $d) {
    $p = App\Models\Product::find($d["id"]);
    if (! $p) { echo "no existe".PHP_EOL; continue; }
    if (md5((string) $p->description) !== $d["md5"]) { echo "saltado: cambió desde la revisión".PHP_EOL; continue; }
    file_put_contents(storage_path("app/respaldo-corsa-tartaruga-2026-12-02.json"), json_encode(["description" => $p->description, "specs" => $p->specs, "certification" => $p->certification], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
    $p->update(["description" => $d["description"], "specs" => $d["specs"], "certification" => null]);
    echo "ok: ".$p->name.PHP_EOL;
}
'
rm -f storage/app/corsa-tartaruga.json
$PHP artisan cache:clear >/dev/null 2>&1
echo "OK corsa tartaruga"
