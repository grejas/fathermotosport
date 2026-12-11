#!/bin/bash
# SOLO LECTURA: estado real en Mercado Pago de los pedidos MP de los últimos 14 días (pagos por external_reference) y webhooks recibidos en el log.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$tok=config("services.mercadopago.access_token"); echo "K| token: ".(str_starts_with((string)$tok,"APP_USR")?"produccion":(str_starts_with((string)$tok,"TEST")?"PRUEBA":"?"))." · webhook_secret: ".(filled(config("services.mercadopago.webhook_secret"))?"si":"NO").PHP_EOL;
$me=Illuminate\Support\Facades\Http::withToken($tok)->get("https://api.mercadopago.com/users/me")->json(); echo "K| cuenta: site=".($me["site_id"]??"?")." status=".json_encode($me["status"]??null)." tags=".json_encode($me["tags"]??null).PHP_EOL;
foreach (App\Models\Order::where("payment_method","like","mercadopago%")->where("created_at",">=",now()->subDays(14))->orderByDesc("created_at")->get() as $o) {
  $r=Illuminate\Support\Facades\Http::withToken($tok)->get("https://api.mercadopago.com/v1/payments/search",["external_reference"=>$o->id,"sort"=>"date_created","criteria"=>"desc"])->json();
  $ps=collect($r["results"]??[])->map(fn($p)=>($p["status"]??"?")."/".($p["status_detail"]??"?")."/".($p["payment_type_id"]??"?")."/".($p["payment_method_id"]??"?")."/".($p["transaction_amount"]??"")."/".($p["installments"]??""))->implode(", ");
  echo "O| ".$o->order_number." ".$o->created_at->timezone("America/La_Paz")->format("d/m H:i")." pedido=".$o->payment_status." MXN ".$o->payment_amount." | MP: ".($ps?:"sin pagos").PHP_EOL; }' 2>&1 | grep -E "^[KO]\| |Error|Exception" | sed 's/^/M| /' | cut -c1-300
echo "M| W| webhooks MP en log (7 días): $(grep -h -i 'mercadopago' storage/logs/laravel*.log 2>/dev/null | grep -c -i 'webhook')"
grep -h -i 'mercadopago' storage/logs/laravel*.log 2>/dev/null | grep -i -E 'webhook|firma|signature|error' | tail -6 | cut -c1-220 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g; s/^/M| W| /'
