#!/bin/bash
# ManyChat: guarda la clave (secret MANYCHAT_API_KEY) en el .env, crea los campos fms_* y
# lista los flujos para ubicar "FMS Recuperar checkout". No imprime la clave ni teléfonos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
if [ -f ~/.wa_env ] && grep -q "^MANYCHAT_API_KEY=" ~/.wa_env; then
  cp .env .env.bak-mc; chmod 600 .env.bak-mc
  v=$(grep "^MANYCHAT_API_KEY=" ~/.wa_env | cut -d= -f2-)
  grep -v "^MANYCHAT_API_KEY=" .env > .env.tmp && mv .env.tmp .env
  printf 'MANYCHAT_API_KEY=%s\n' "$v" >> .env
  echo "C| clave de ManyChat guardada en .env"
else
  echo "C| no llegó MANYCHAT_API_KEY (¿falta el secret en GitHub?)"
fi
rm -f ~/.wa_env
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null
$PHP artisan tinker --execute='
$m = app(App\Services\WhatsApp\ManyChat::class);
if (! $m->configurado()) { echo "C| ManyChat sin clave".PHP_EOL; return; }
try { echo "C| campos: ".json_encode($m->campos(true)).PHP_EOL; } catch (Throwable $e) { echo "C| error campos: ".$e->getMessage().PHP_EOL; }
Cache::forget("manychat.flujos");
try { echo "C| flujo es: ".($m->flujo("es") ?? "NO EXISTE")." · en: ".($m->flujo("en") ?? "-")." · pt: ".($m->flujo("pt") ?? "-").PHP_EOL; } catch (Throwable $e) { echo "C| error flujos: ".$e->getMessage().PHP_EOL; }'
$PHP artisan whatsapp:recuperar --simular 2>&1 | sed 's/^/C| /' | tail -4
