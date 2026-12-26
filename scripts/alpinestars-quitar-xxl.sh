#!/bin/bash
# Chaquetas Alpinestars: talla XXL agotada -> stock 0 e inactiva (reversible). Pedido de Gerson, 26-dic-2026.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$n = 0;
foreach (App\Models\Product::query()->where("name", "like", "%Alpinestars%")->get() as $p) {
    if (! preg_match("/(chaqueta|jaqueta|jacket)/i", $p->name)) { continue; }
    foreach ($p->variants as $v) {
        if (preg_match("/^(xxl|2xl)$/i", trim((string) $v->size))) {
            echo "N|".$p->name."|".$v->size."|stock=".$v->stock."|activa=".(int)$v->is_active.PHP_EOL;
            $v->update(["stock" => 0, "is_active" => false]);
            $n++;
        }
    }
}
echo "N|TOTAL variantes XXL cerradas: ".$n.PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
echo "OK xxl"
