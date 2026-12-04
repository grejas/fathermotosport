#!/bin/bash
# Cupón de 5 USD (fijo, un solo uso, 7 días) para un cliente que cierra su compra por WhatsApp.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\Coupon::create([
  "code" => "FMS5-".strtoupper(Illuminate\Support\Str::random(5)),
  "type" => "fixed", "value" => 5, "minimum_amount" => 0,
  "max_uses" => 1, "used_count" => 0,
  "start_date" => now(), "end_date" => now()->addDays(7), "expires_at" => now()->addDays(7),
  "is_active" => true,
]);
echo "CUPON=".$c->code." valido=".($c->isValid()?"si":"no")." vence=".$c->end_date->toDateString();
'
echo
