#!/bin/bash
# Comisión del link de Mercado Pago México: 7 % → 4 % (pedido de Gerson 9-dic). Solo cambia
# store_config.mp_link_fee_percent; aplica a los pedidos nuevos. Muestra antes/después.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$c = App\Models\StoreConfig::current();
$antes = App\Services\Payments\ManualPaymentService::comisionMp($c);
$c->forceFill(["mp_link_fee_percent" => 4])->save();
$c = App\Models\StoreConfig::current();
$ahora = App\Services\Payments\ManualPaymentService::comisionMp($c);
$t = app(App\Services\Payments\ManualPaymentService::class)->usdPorPesoMexicano();
echo "Comisión MP: $antes % -> $ahora %".PHP_EOL;
echo "Tipo de cambio base: ".round(1/$t, 4)." · MP cobra ahora ".round(1/$t*(1+$ahora/100), 4)." MXN por USD".PHP_EOL;
echo "Ejemplo USD 75.99 -> ".number_format(75.99/$t*(1+$ahora/100), 2)." MXN (antes ".number_format(75.99/$t*(1+$antes/100), 2).")".PHP_EOL;
'
echo "== fin"
