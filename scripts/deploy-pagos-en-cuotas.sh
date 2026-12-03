#!/bin/bash
# Pagos en cuotas (Affirm, Klarna, Scalapay). Solo pisa si el servidor tiene la versión de main.
set -u
COMMIT="3cac484027cc159ac6f651716df890ebeba20fcb"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
declare -A BASE=(
  ["app/Http/Controllers/Api/PaymentController.php"]="15f6b6abfddcf5ad08f7e04710137bb2"
  ["app/Services/Payments/StripeService.php"]="aa7866a1fb74bea1f44616a35021a5ec"
  ["app/Services/Payments/ManualPaymentService.php"]="c145b9a11fc83eab6597ab38da1d19e0"
)
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-cuotas" ] && cp "$g.bak-cuotas" "$g"; done; $PHP artisan optimize:clear >/dev/null 2>&1; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-cuotas"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
# Prueba en vivo sin cobro: crea un PaymentIntent de cada plan (sin confirmar) y lo cancela.
$PHP artisan tinker --execute '
$s = app(App\Services\Payments\StripeService::class);
foreach (["affirm" => null, "klarna" => null, "scalapay" => 100.00] as $modo => $eur) {
  try {
    $o = new App\Models\Order(["total" => 120.00, "order_number" => "PRUEBA-CUOTAS"]); $o->id = (string) Illuminate\Support\Str::uuid();
    $pi = $s->createPaymentIntent($o, false, $modo, $eur);
    $r = $pi["raw"];
    Illuminate\Support\Facades\Http::withToken((string) config("services.stripe.secret"))->asForm()->post("https://api.stripe.com/v1/payment_intents/".$pi["id"]."/cancel");
    echo $modo.": OK ".strtoupper($r["currency"])." ".($r["amount"]/100)." tipos=".implode(",", $r["payment_method_types"] ?? [])." (cancelado)\n";
  } catch (\Throwable $e) { echo $modo.": ERROR ".substr($e->getMessage(), 0, 300)."\n"; }
}'
echo "OK deploy pagos en cuotas"
