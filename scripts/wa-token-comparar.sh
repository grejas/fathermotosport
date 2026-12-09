#!/bin/bash
# SOLO LECTURA: ¿cambió el token de WhatsApp? Compara .env con los respaldos (solo huellas, nunca
# el token) y lista los envíos de WhatsApp que sí salieron. Sin números ni nombres.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP="/opt/alt/php82/usr/bin/php"
for f in .env .env.bak-wa $(ls -1t .env.bak* 2>/dev/null | grep -v "^.env.bak-wa$" | head -5); do
  [ -f "$f" ] || continue
  for k in WHATSAPP_TOKEN WHATSAPP_PHONE_ID WHATSAPP_WABA_ID; do
    v=$(grep "^$k=" "$f" | tail -1 | cut -d= -f2- | tr -d '"')
    echo "$f · $k · md5:$(printf %s "$v" | md5sum | cut -c1-8) · largo:${#v} · fin:${v: -4}"
  done
  echo "$f · modificado $(date -r "$f" '+%F %T')"
done
$PHP artisan tinker --execute='
echo "== Envíos de WhatsApp que salieron (API)".PHP_EOL;
foreach (App\Models\WhatsappEnvio::where("estado","enviado")->orderBy("updated_at")->get(["campana","idioma","updated_at"]) as $e) echo "campaña ".$e->campana." ".$e->idioma." ".$e->updated_at->timezone("America/La_Paz")->format("m-d H:i").PHP_EOL;
foreach (App\Models\Order::whereNotNull("whatsapp_recovery_sent_at")->orderBy("whatsapp_recovery_sent_at")->get(["order_number","whatsapp_recovery_sent_at","whatsapp_recovery_error"]) as $o) echo "recuperación ".$o->order_number." ".$o->whatsapp_recovery_sent_at->timezone("America/La_Paz")->format("m-d H:i")." ".($o->whatsapp_recovery_error ? mb_substr($o->whatsapp_recovery_error,0,60) : "OK (salió por API)").PHP_EOL;
'
echo "== Log de WhatsApp de los últimos 2 días (sin números)"
grep -hE "$(date -u +%Y-%m-%d)|$(date -u -d yesterday +%Y-%m-%d)" storage/logs/laravel*.log 2>/dev/null | grep -i whatsapp | sed -E "s/[0-9]{8,}/<num>/g" | cut -c1-200 | tail -8
echo "== fin"
