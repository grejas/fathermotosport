#!/bin/bash
# Activa USDT BEP20 con la misma dirección de BNB Smart Chain que ya cobra BTC BEP20
# (confirmado por Gerson el 1-dic-2026). Solo si el campo está vacío.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$c = App\Models\StoreConfig::current();
$dir = "0xc5e8d24ac1bd75ab530df46aeaa52d638a48d2d8";
if (filled($c->usdt_bep20_address)) { echo "Ya tenía dirección: ".substr($c->usdt_bep20_address,0,6)."…\n"; return; }
if (strtolower((string) $c->btc_bep20_address) !== $dir) { echo "ABORTO: la dirección BTC BEP20 del panel no es la confirmada.\n"; return; }
$c->usdt_bep20_address = $dir; $c->save();
echo "USDT BEP20 activo: ".substr($dir,0,6)."…".substr($dir,-4)."\n";
echo "Disponibles: ".json_encode(app(App\Services\Payments\ManualPaymentService::class)->disponibles())."\n";
'
