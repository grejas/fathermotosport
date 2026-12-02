#!/bin/bash
# Solo lectura: país de la cuenta de Stripe conectada y estado de Afterpay. No imprime claves.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$h=Illuminate\Support\Facades\Http::withToken((string)config("services.stripe.secret"))->acceptJson();
$a=$h->get("https://api.stripe.com/v1/account")->json();
echo "cuenta: pais=".($a["country"]??"?")." moneda=".($a["default_currency"]??"?")." cobros=".(($a["charges_enabled"]??false)?"si":"no")." nombre=".($a["settings"]["dashboard"]["display_name"]??"?")."\n";
$c=$h->get("https://api.stripe.com/v1/payment_method_configurations",["limit"=>10])->json();
foreach(($c["data"]??[]) as $p){ echo "config ".$p["id"]." default=".(($p["is_default"]??false)?"si":"no")." afterpay=".json_encode($p["afterpay_clearpay"]??null)."\n"; }
echo "moneda web: ".config("services.stripe.currency","usd")."\n";'
