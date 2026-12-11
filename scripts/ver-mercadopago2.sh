#!/bin/bash
# SOLO LECTURA: prueba el Access Token de Mercado Pago (sin cobrar nada) y busca errores de preferencias en el log.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$tok=(string)config("services.mercadopago.access_token"); echo "K| largo=".strlen($tok)." prefijo=".substr($tok,0,4)." public_key=".(filled(config("services.mercadopago.public_key"))?substr((string)config("services.mercadopago.public_key"),0,4):"no").PHP_EOL;
foreach(["/v1/payment_methods","/users/me","/v1/payments/search?limit=1"] as $u){ $r=Illuminate\Support\Facades\Http::withToken($tok)->get("https://api.mercadopago.com".$u); echo "K| GET ".$u." -> ".$r->status()." ".substr(preg_replace("/\s+/"," ",$r->body()),0,180).PHP_EOL; }
$r=Illuminate\Support\Facades\Http::withToken($tok)->get("https://api.mercadopago.com/v1/payments/search",["sort"=>"date_created","criteria"=>"desc","limit"=>10])->json(); foreach(($r["results"]??[]) as $p) echo "P| ".substr($p["date_created"]??"",0,16)." ".($p["status"]??"")."/".($p["status_detail"]??"")." ".($p["currency_id"]??"")." ".($p["transaction_amount"]??"")." ref=".substr((string)($p["external_reference"]??""),0,8).PHP_EOL;' 2>&1 | grep -E "^[KP]\| |Error|Exception" | sed 's/^/M| /' | cut -c1-300
grep -h -i -E 'preferenc|mercado ?pago|mercadopago' storage/logs/laravel*.log 2>/dev/null | grep -i -E 'error|fail|40[0-9]|exception' | tail -8 | cut -c1-260 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g; s/APP_USR-[A-Za-z0-9-]+/APP_USR-xxx/g; s/^/M| L| /'
