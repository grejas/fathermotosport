#!/bin/bash
# WhatsApp (plantilla aprobada fms_pedido_pendiente, vía ManyChat) a 3 pedidos OXXO de México que vencieron sin pago
# y ya recibieron por correo el cupón del 10 %. Respeta las reglas de recuperacion (baja, ya compró, pedido más nuevo).
# Salida: solo número de pedido y resultado.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$wa = app(App\Services\WhatsApp\RecuperacionWhatsapp::class);
if (! $wa->configurado()) { echo "N|WhatsApp sin configurar".PHP_EOL; return; }
echo "N|plantilla ".json_encode($wa->estadoPlantilla()).PHP_EOL;
foreach (["FMS-0159","FMS-0165","FMS-0166"] as $n) {
  $o = App\Models\Order::with(["address","user","items"])->where("order_number",$n)->first();
  if (! $o) { echo "N|$n no existe".PHP_EOL; continue; }
  if ($o->payment_status === "paid") { echo "N|$n ya pagado".PHP_EOL; continue; }
  $previo = $o->whatsapp_recovery_sent_at ? "si" : "no";
  if ($m = $wa->motivo($o)) { echo "N|$n no se envía: $m (recordatorio previo: $previo)".PHP_EOL; continue; }
  $err = $wa->enviar($o, $o->locale ?: "es");
  if ($err === null) { $o->forceFill(["whatsapp_recovery_sent_at" => now()])->save(); }
  echo "N|$n ".($err === null ? "enviado" : "error: $err")." (recordatorio previo: $previo)".PHP_EOL;
}
' 2>&1 | grep -E "^N\||Error|Exception" | head -20
