#!/bin/bash
# NAVIDAD20: la base guarda en UTC. 12-dic 23:59 en Bolivia (UTC-4) = 2026-12-13 03:59:59 UTC.
# Solo toca el cupón NAVIDAD20. No envía mensajes. Sin datos de clientes.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
echo "N| zona de la app: ".config("app.timezone").PHP_EOL;
$c = App\Models\Coupon::whereRaw("UPPER(code) = ?", ["NAVIDAD20"])->first();
if (!$c) { echo "N| no existe".PHP_EOL; return; }
$n = "2026-12-13 03:59:59";
if ($c->end_date) $c->end_date = $n;
if ($c->expires_at) $c->expires_at = $n;
$c->save(); $c->refresh();
echo "N| ahora: activo=".($c->is_active?"sí":"no")." end_date=".$c->end_date?->format("Y-m-d H:i")." expires_at=".$c->expires_at?->format("Y-m-d H:i").PHP_EOL;
' 2>&1 | grep '^N|'
