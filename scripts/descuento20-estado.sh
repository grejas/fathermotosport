#!/bin/bash
# SOLO LECTURA: estado del cupón DESCUENTO20 (sin datos de clientes).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\Coupon::whereRaw("UPPER(code) = ?", ["DESCUENTO20"])->first();
if (!$c) { echo "N| NO existe".PHP_EOL; return; }
$f = fn($v) => $v ? $v->format("Y-m-d H:i") : "—";
echo "N| activo=".($c->is_active?"si":"no")." tipo=".$c->type." valor=".$c->value." min=".$c->minimum_amount." usos=".$c->used_count."/".($c->max_uses ?? "ilimitado")." start=".$f($c->start_date)." end=".$f($c->end_date)." expires=".$f($c->expires_at)." user_id=".($c->user_id ?? "ninguno")." valido=".($c->isValid()?"si":"no")." ahora=".now()->format("Y-m-d H:i T").PHP_EOL;
' 2>&1 | grep '^N|'
