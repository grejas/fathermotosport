#!/bin/bash
# SOLO LECTURA: diagnóstico del pago con Mercado Pago México (link de cobro del intermediario).
# No cambia nada. Sin datos de clientes.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP="/opt/alt/php82/usr/bin/php"
$PHP artisan tinker --execute='
$c = App\Models\StoreConfig::current();
echo "LINK ".($c->mp_link_url ?? "(vacío)")." | nombre: ".($c->mp_link_name ?? "-")." | comisión: ".App\Services\Payments\ManualPaymentService::comisionMp($c)." %".PHP_EOL;
$s = app(App\Services\Payments\ManualPaymentService::class);
echo "DISPONIBLE ".json_encode($s->disponibles()["mercadopago_mx"] ?? null).PHP_EOL;
echo "== Pedidos MP MX desde el 1-dic".PHP_EOL;
$q = App\Models\Order::where("payment_method","mercadopago_mx")->where("created_at", ">=", "2026-12-01")->orderBy("created_at")->get();
foreach ($q as $o) echo $o->order_number." | ".$o->created_at->timezone("America/La_Paz")->format("m-d H:i")." | ".$o->status."/".$o->payment_status." | USD ".$o->total." | ".$o->payment_amount." ".$o->payment_currency." | vence ".($o->payment_expires_at?->timezone("America/La_Paz")->format("m-d H:i") ?? "-").PHP_EOL;
echo "TOTAL ".$q->count()." · pagados ".$q->where("payment_status","paid")->count().PHP_EOL;
echo "== Todos los pagados desde el 1-dic por método".PHP_EOL;
foreach (App\Models\Order::where("payment_status","paid")->where("created_at", ">=", "2026-12-01")->get()->groupBy("payment_method") as $m => $g) echo $m.": ".$g->count().PHP_EOL;
'
echo "== El link de cobro desde el servidor"
L=$($PHP artisan tinker --execute='echo App\Models\StoreConfig::current()->mp_link_url;' 2>/dev/null | tail -1)
curl -s -L -o /tmp/mp.html -w "HTTP %{http_code} · final %{url_effective}\n" -A "Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)" "$L"
grep -oiE "<title>[^<]*</title>" /tmp/mp.html | head -1
grep -oiE "(no disponible|inactiv|expir|deshabilit|pausad|no existe|not found|error)[^<\"]{0,60}" /tmp/mp.html | sort -u | head -5
rm -f /tmp/mp.html
echo "== Errores de pago en el log de hoy (sin datos personales)"
grep -h "$(date -u +%Y-%m-%d)" storage/logs/laravel*.log 2>/dev/null | grep -iE "mercado|mxn|cotiz|frankfurter|er-api" | sed -E "s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g" | cut -c1-200 | tail -8
echo "== fin"
