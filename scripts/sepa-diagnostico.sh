#!/bin/bash
# Solo lectura: ¿SEPA está configurada y disponible por país? (sin imprimir datos bancarios)
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
echo "md5 ManualPaymentService: $(md5sum app/Services/Payments/ManualPaymentService.php | cut -d' ' -f1)"
$PHP artisan tinker --execute='
$c = App\Models\StoreConfig::current();
echo "SEPA_beneficiario=".(filled($c->sepa_beneficiary)?"si":"NO")." SEPA_iban=".(filled($c->sepa_iban)?"si":"NO")." bic=".(filled($c->sepa_bic)?"si":"no").PHP_EOL;
foreach (["ES","FR","DE","IT","PT","NL","GB","CH"] as $p) echo $p."=".(App\Services\Payments\ManualPaymentService::disponibleEnPais("sepa",$p)?"si":"no")." ";
echo PHP_EOL."paises_sepa=".implode(",",array_keys(App\Support\ShippingCountries::EUROPE)).PHP_EOL;
' 2>&1 | head -20
