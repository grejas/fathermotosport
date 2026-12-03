#!/bin/bash
# Solo lectura: métodos de pago que Mercado Pago México tiene activos en la cuenta (sin mostrar claves).
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='$r = Illuminate\Support\Facades\Http::withToken((string) config("services.mercadopago.access_token"))->acceptJson()->get("https://api.mercadopago.com/v1/payment_methods"); echo "HTTP ".$r->status().PHP_EOL; foreach ($r->json() ?? [] as $m) { if (in_array($m["payment_type_id"] ?? "", ["ticket","atm","bank_transfer","digital_currency","digital_wallet"])) echo ($m["payment_type_id"]).": ".($m["id"])." (".($m["name"] ?? "").") ".($m["status"] ?? "").PHP_EOL; }'
