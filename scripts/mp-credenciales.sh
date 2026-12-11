#!/bin/bash
# Mercado Pago Checkout Pro: pasa al .env las credenciales que llegan de los secrets de GitHub
# (MERCADOPAGO_ACCESS_TOKEN / _PUBLIC_KEY / _WEBHOOK_SECRET) y verifica sin cobrar nada.
# Nunca imprime las claves: solo largos y prefijos de 4 caracteres.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
if [ -f ~/.wa_env ] && grep -q "^MERCADOPAGO_" ~/.wa_env; then
  cp .env ".env.bak-mp-$(date +%s)"; chmod 600 .env.bak-mp-*
  for k in MERCADOPAGO_ACCESS_TOKEN MERCADOPAGO_PUBLIC_KEY MERCADOPAGO_WEBHOOK_SECRET; do
    if grep -q "^$k=" ~/.wa_env; then
      v=$(grep "^$k=" ~/.wa_env | head -1 | cut -d= -f2-)
      grep -v "^$k=" .env > .env.tmp && cat .env.tmp > .env && rm -f .env.tmp
      printf '%s=%s\n' "$k" "$v" >> .env
      echo "M| $k guardado (largo ${#v})"
    fi
  done
else
  echo "M| no llegaron credenciales de Mercado Pago (¿faltan los secrets en GitHub?)"
fi
rm -f ~/.wa_env
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='
use Illuminate\Support\Facades\Http;
$tok=(string)config("services.mercadopago.access_token");
echo "M| configurado=".(App\Services\Payments\MercadoPagoService::configurado()?"si":"no")." prefijo=".substr($tok,0,4)." webhook_secret=".(filled(config("services.mercadopago.webhook_secret"))?"si":"no").PHP_EOL;
if($tok===""){ return; }
$me=Http::withToken($tok)->get("https://api.mercadopago.com/users/me");
echo "M| cuenta ".$me->status()." pais=".$me->json("site_id")." tipo=".$me->json("user_type")." estado=".json_encode($me->json("status.site_status")).PHP_EOL;
$pm=Http::withToken($tok)->get("https://api.mercadopago.com/v1/payment_methods")->json();
echo "M| metodos=".collect($pm)->where("status","active")->pluck("id")->implode(",").PHP_EOL;
$p=Http::withToken($tok)->post("https://api.mercadopago.com/checkout/preferences",["items"=>[["title"=>"Prueba sin cobro","quantity"=>1,"unit_price"=>1000,"currency_id"=>"MXN"]],"payment_methods"=>["installments"=>12],"expires"=>true,"expiration_date_to"=>now()->addMinutes(5)->toIso8601String()]);
echo "M| preferencia de prueba ".$p->status()." cuotas_max=".$p->json("payment_methods.installments")." link=".(filled($p->json("init_point"))?"si":"no").PHP_EOL;
echo "M| webhook_url=".url("/api/v1/webhooks/mercadopago").PHP_EOL;' 2>&1 | grep -E '^M\|' | sed -E 's/APP_USR-[A-Za-z0-9-]+/APP_USR-xxx/g'
echo "M| web: $(curl -s https://api.fathermotosport.com/api/v1/store/settings | grep -o '"gateways":{[^}]*}')"
