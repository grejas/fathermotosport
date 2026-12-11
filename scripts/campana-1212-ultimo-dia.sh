#!/bin/bash
# 12.12 · Último día.
# 1) Lista (solo números de pedido) a quienes dejaron un casco Pista GP en el carrito y no compraron.
# 2) Si MODO=enviar: programa "12.12 · Último día" (copia de la #10, misma audiencia) para el 12/12
#    13:00 UTC con 75 envíos ese día, y manda a los del casco GP la oferta con NAVIDAD20
#    más la visera al 50 % por WhatsApp.
set -u
MODO="${MODO:-enviar}"
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP=/opt/alt/php82/usr/bin/php
$PHP artisan tinker --execute='
[, $compradores] = App\Services\CampanaManual::compradores();
$ped = App\Models\Order::query()->where("payment_status","!=","paid")->where("created_at",">=",now()->subDays(45))
  ->whereHas("items.variant.product", fn($q)=>$q->where("name","like","Casco%Pista GP%"))->with("items.variant.product","user")->orderByDesc("created_at")->get();
$vistos=[]; $sel=[];
foreach ($ped as $o) { $e=mb_strtolower(trim((string)$o->emailDelCliente())); if(!$e||isset($vistos[$e])) continue; $vistos[$e]=1;
  if (in_array($e,$compradores,true)) { echo "G| ".$o->order_number." omitido: ya compró o tiene pedido en curso".PHP_EOL; continue; }
  $sel[]=$o->order_number; }
echo "G| casco GP: ".count($sel)." -> ".implode(" ",$sel).PHP_EOL;
file_put_contents("/tmp/gp1212.txt", implode(" ",$sel));' 2>&1 | grep -E "^G\| " | sed 's/^/M| /'
GP=$(cat /tmp/gp1212.txt 2>/dev/null); rm -f /tmp/gp1212.txt
[ "$MODO" = "enviar" ] || exit 0
$PHP artisan tinker --execute='
$base = App\Models\MailCampaign::findOrFail(10);
if (App\Models\MailCampaign::where("name","12.12 · Último día")->exists()) { echo "C| ya existe, no se crea otra".PHP_EOL; return; }
$p = $base->payload;
$p["contenido"]["es"]["asunto"] = "Hoy termina el 12.12: cascos a USD 399 + USD 20 extra con NAVIDAD20";
$p["contenido"]["es"]["preheader"] = "Último día. Termina hoy a la medianoche. Envío gratis a toda América y Europa.";
$p["contenido"]["es"]["titular"] = "Último día del 12.12";
$p["contenido"]["es"]["cuerpo"] = "<p>Las ofertas del 12.12 terminan <strong>hoy, 12 de diciembre, a la medianoche</strong> (hora de Bolivia; 10:00 p. m. en México). Después vuelven al precio normal.</p><p><strong>• Cascos seleccionados</strong>: USD 399 (antes USD 430)<br><strong>• Hoodies</strong>: 15% OFF<br><strong>• Guantes</strong>: 10% OFF<br><strong>• Repuestos para AGV Pista GP R</strong>: 10% OFF</p><p>Y si tu compra es de USD 150 o más, usa el cupón <strong>NAVIDAD20</strong> en el checkout: USD 20 menos sobre el precio de oferta.</p><p>Envío gratis a toda América y Europa. Si tienes una duda de talla, compatibilidad o pago, responde este correo o escríbenos por WhatsApp: te atiende una persona del equipo.</p>";
$p["contenido"]["es"]["boton_url"] = str_replace("utm_content=boton","utm_content=ultimo-dia",$p["contenido"]["es"]["boton_url"]);
$c = App\Models\MailCampaign::create(["type"=>App\Models\MailCampaign::TIPO_MANUAL,"name"=>"12.12 · Último día","dedupe_key"=>"manual:".Illuminate\Support\Str::uuid(),"payload"=>$p,"status"=>App\Models\MailCampaign::BORRADOR,"scheduled_at"=>Carbon\Carbon::parse("2026-12-12 13:00:00","UTC")]);
$c = app(App\Services\CampanaManual::class)->programar($c);
echo "C| campaña #".$c->id." ".$c->status." para ".$c->scheduled_at." UTC".PHP_EOL;
// Cupo de Resend (100/día, compartido con los automáticos): 75 promocionales el 12 (día de La Paz) y nada el 13.
foreach (["promos:enviados:2026-12-12"=>25, "promos:enviados:2026-12-13"=>100] as $k=>$v) { Illuminate\Support\Facades\Cache::put($k, max($v,(int)Illuminate\Support\Facades\Cache::get($k,0)), 345600); echo "C| ".$k." = ".Illuminate\Support\Facades\Cache::get($k).PHP_EOL; }' 2>&1 | grep -E "^C\| |Error|Exception" | sed 's/^/M| /' | cut -c1-300
if [ -n "$GP" ]; then
  for o in $GP; do
    $PHP artisan pedidos:ofrecer-descuento $o --cupon=NAVIDAD20 --nota="Y por el 12.12: después de comprar tu casco con el cupón, tu visera extra va con 50% de descuento. Escríbenos por WhatsApp al +591 68736384 con tu número de pedido y te la cobramos a mitad de precio." 2>&1 | sed 's/^/M| /' | cut -c1-170
    sleep 2
  done
fi
