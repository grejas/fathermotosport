#!/bin/bash
# Quita PayPal (pago manual) del checkout: vacía el correo que recibe (vacío = no se ofrece)
# y refresca el sitio. Para reactivarlo, se vuelve a poner el correo en el panel.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\StoreConfig::current();
echo "Antes: paypal_manual=".(app(App\Services\Payments\ManualPaymentService::class)->disponibles($c)["paypal_manual"] ? "activo" : "inactivo")."\n";
$c->update(["pp_manual_email" => null, "pp_manual_link" => null]);
$c = App\Models\StoreConfig::current();
echo "Despues: paypal_manual=".(app(App\Services\Payments\ManualPaymentService::class)->disponibles($c)["paypal_manual"] ? "activo" : "inactivo")."\n";
app(App\Services\FrontendRevalidator::class)->revalidate(App\Models\StoreConfig::REVALIDATE_TAG);
echo "Sitio refrescado\n";
'
echo "Metodos manuales que expone la API: $(curl -s https://api.fathermotosport.com/api/v1/store/settings | grep -o '"manual_payment_methods":\[[^]]*\]')"
