#!/bin/bash
# SOLO LECTURA: estado de configuración de las pasarelas (sin imprimir ningún secreto, solo modo/prefijo y si hay valor).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = fn($v, $n = 8) => filled($v) ? substr((string)$v, 0, $n) : "VACIO";
$s = config("services.stripe");
echo "N| stripe key=".$p($s["key"],8)." secret=".$p($s["secret"],8)." webhook=".(filled($s["webhook_secret"])?"si":"NO")." moneda=".$s["currency"]." tax=".var_export($s["tax_enabled"],true).PHP_EOL;
$pp = config("services.paypal");
echo "N| paypal modo=".$pp["mode"]." client_id=".(filled($pp["client_id"])?"si":"NO")." secret=".(filled($pp["secret"])?"si":"NO")." webhook_id=".(filled($pp["webhook_id"])?"si":"NO").PHP_EOL;
$m = config("services.mercadopago");
echo "N| mercadopago token=".$p($m["access_token"],7)." public=".$p($m["public_key"],7)." webhook=".(filled($m["webhook_secret"])?"si":"NO").PHP_EOL;
echo "N| resend=".(filled(config("services.resend.key")??env("RESEND_API_KEY"))?"si":"NO")." mailer=".config("mail.default")." from=".config("mail.from.address")." ventas=".config("mail.ventas").PHP_EOL;
echo "N| app_env=".config("app.env")." debug=".var_export(config("app.debug"),true)." url=".config("app.url").PHP_EOL;
' 2>&1 | grep '^N|'
echo "N| pagos 7 dias:"
$PHP artisan tinker --execute='
foreach (App\Models\Payment::where("created_at",">=",now()->subDays(7))->selectRaw("provider,status,count(*) c")->groupBy("provider","status")->get() as $r) echo "N|   ".$r->provider." ".$r->status." ".$r->c.PHP_EOL;
echo "N| pedidos 7d por metodo/estado:".PHP_EOL;
foreach (App\Models\Order::where("created_at",">=",now()->subDays(7))->selectRaw("payment_method,payment_status,count(*) c")->groupBy("payment_method","payment_status")->get() as $r) echo "N|   ".($r->payment_method ?? "-")." ".$r->payment_status." ".$r->c.PHP_EOL;
' 2>&1 | grep '^N|'
echo "N| webhooks/errores recientes en log:"
F=$(ls -t storage/logs/*.log | head -2 | tr "\n" " ")
grep -hiE "stripe|paypal|mercado ?pago|webhook" $F 2>/dev/null | grep -E "ERROR|WARNING" | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g' | tail -8 | cut -c1-260
