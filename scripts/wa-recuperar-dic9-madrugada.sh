#!/bin/bash
# WhatsApp de recuperación (plantilla fms_pedido_pendiente) a los checkouts sin pagar del 8-9 dic
# (pedido de Gerson). Respeta las exclusiones del servicio (ya compró, pedido más nuevo, baja,
# número inválido, ya recibió otro hoy). Primero 1 envío; si Meta lo rechaza, se detiene.
# Si falla, deja el pedido sin marcar para que la recuperación automática lo reintente.
# No imprime números ni nombres.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$wa = app(App\Services\WhatsApp\RecuperacionWhatsapp::class);
$aprob = collect($wa->estadoPlantilla())->filter(fn ($e) => is_string($e) && str_starts_with($e, "APPROVED"))->keys()->all();
$lista = ["FMS-0146","FMS-0148","FMS-0147","FMS-0145","FMS-0143","FMS-0144"];
$ok = 0;
foreach ($lista as $n) {
  $o = App\Models\Order::with(["address","user","items"])->where("order_number", $n)->first();
  if (! $o || $o->payment_status === "paid") { echo "$n: pagado o no existe".PHP_EOL; continue; }
  if ($o->whatsapp_recovery_sent_at && ! $o->whatsapp_recovery_error) { echo "$n: ya recibió el WhatsApp".PHP_EOL; continue; }
  if ($m = $wa->motivo($o)) { echo "$n: no se escribe ($m)".PHP_EOL; continue; }
  $idioma = $o->idioma();
  if (! in_array($idioma, $aprob, true)) { echo "$n: plantilla $idioma sin aprobar".PHP_EOL; continue; }
  $o->forceFill(["whatsapp_recovery_sent_at" => now(), "whatsapp_recovery_error" => null])->saveQuietly();
  $err = $wa->enviar($o, $idioma);
  if ($err) {
    $o->forceFill(["whatsapp_recovery_sent_at" => null, "whatsapp_recovery_error" => null])->saveQuietly();
    echo "$n: FALLÓ ($err). Se detiene el envío.".PHP_EOL;
    break;
  }
  $ok++;
  echo "$n: WhatsApp enviado ($idioma)".PHP_EOL;
  usleep(400000);
}
echo "ENVIADOS $ok".PHP_EOL;
'
echo "== fin"
