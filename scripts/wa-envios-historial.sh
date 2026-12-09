#!/bin/bash
# Historial de WhatsApp (solo lectura, sin números) + limpia el archivo temporal de credenciales
# (~/.wa_env) que el workflow deja en cada script wa-* aunque el script no lo use.
set -u
rm -f ~/.wa_env && echo "~/.wa_env borrado"
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$f = fn ($d) => $d ? Illuminate\Support\Carbon::parse($d)->timezone("America/La_Paz")->format("m-d H:i") : "-";
echo "== Campañas (API)".PHP_EOL;
foreach (App\Models\WhatsappEnvio::selectRaw("campana, estado, count(*) n, max(updated_at) u")->groupBy("campana","estado")->get() as $e) echo $e->campana." ".$e->estado." x".$e->n." (último ".$f($e->u).")".PHP_EOL;
echo "== Recuperación por pedido".PHP_EOL;
foreach (App\Models\Order::whereNotNull("whatsapp_recovery_sent_at")->orderBy("whatsapp_recovery_sent_at")->get(["order_number","whatsapp_recovery_sent_at","whatsapp_recovery_error"]) as $o) echo $o->order_number." ".$f($o->whatsapp_recovery_sent_at)." ".($o->whatsapp_recovery_error ? mb_substr($o->whatsapp_recovery_error,0,60) : "salió por API").PHP_EOL;
'
echo "== fin"
