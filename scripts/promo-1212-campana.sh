#!/bin/bash
# Campaña 12.12 (pedido de Gerson, 10-dic-2026). Crea el borrador (idempotente), manda UNA prueba a ventas@
# y muestra cuántos la recibirían (sin imprimir correos). No envía a clientes: eso lo hace promo-1212-campana-enviar.sh.
# Audiencia: clientes con correo comprobado + contactos del popup con consentimiento; fuera quien ya pagó o tiene un pedido en curso.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
grep -q "excluir_compradores" app/Services/CampanaManual.php || { echo "ABORTO: falta el código de la API."; exit 1; }
cat > /tmp/promo1212_camp.php <<'PHPEOF'
<?php
use App\Models\MailCampaign;
use App\Services\CampanaManual;
$cuerpo = '<p>Por el 12.12 bajamos los precios en lo que más nos piden. Solo hasta el 12 de diciembre a la medianoche (13/12 a las 00:00, hora de Bolivia); después vuelven al precio normal.</p>'
  .'<p><strong>• Cascos seleccionados</strong>: USD 399 (antes USD 430)<br><strong>• Hoodies</strong>: 15% OFF<br><strong>• Guantes</strong>: 10% OFF<br><strong>• Repuestos para AGV Pista GP R</strong>: 10% OFF</p>'
  .'<p>Envío gratis a toda América y Europa. Si tienes una duda de talla, compatibilidad o pago, responde este correo o escríbenos por WhatsApp: te atiende una persona del equipo.</p>';
$payload = CampanaManual::limpiarPayload([
  "contenido" => ["es" => [
    "asunto" => "12.12: cascos a USD 399, hoodies -15%, guantes y repuestos -10%",
    "preheader" => "Solo hasta el 12 de diciembre. Envío gratis a toda América y Europa.",
    "titular" => "Ofertas 12.12",
    "cuerpo" => $cuerpo,
    "boton_texto" => "Ver ofertas 12.12",
    "boton_url" => "https://www.fathermotosport.com/catalog?on_sale=1&utm_source=email&utm_medium=panel&utm_campaign=promo-1212&utm_content=boton",
    "imagen_alt" => "Ofertas 12.12 · FatherMotoSport",
  ]],
  "imagen" => null,
  "incluir_popup" => true,
  "segmento" => ["excluir_compradores" => true],
]);
$c = MailCampaign::firstOrCreate(["dedupe_key" => "manual:promo-1212-2026"], [
  "type" => MailCampaign::TIPO_MANUAL, "status" => MailCampaign::BORRADOR, "name" => "12.12 · Ofertas (cascos 399, hoodies -15%, guantes y repuestos -10%)", "payload" => $payload,
]);
$s = app(CampanaManual::class);
echo "Campaña #".$c->id." · ".$c->status.PHP_EOL;
echo "Errores: ".(CampanaManual::errores($c) ? implode(" | ", CampanaManual::errores($c)) : "ninguno").PHP_EOL;
$r = $s->resumen($c);
echo "RESUMEN clientes=".$r["recibirian"]." popup=".$r["popup"]." caben_hoy=".$r["caben_hoy"]." por_dia=".$r["por_dia"].PHP_EOL;
Illuminate\Support\Facades\Mail::to(config("mail.ventas.address"))->send($s->correoDePrueba($c));
echo "Prueba enviada a ".config("mail.ventas.address").PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/promo1212_camp.php";' 2>&1 | head -20
rm -f /tmp/promo1212_camp.php
