#!/bin/bash
# Despliega en Hostinger (API) el panel instalable en el celular + notificaciones push
# (pedido nuevo / pedido pagado). Sin paquetes de Composer nuevos: solo PHP + OpenSSL.
# Uso: workflow «Deploy API a Hostinger» con script=deploy-notificaciones-panel.sh
set -u
REF="main"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$REF/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }

# Respaldo de lo que se modifica (lo demás son archivos nuevos).
STAMP=$(date +%Y%m%d%H%M)
for a in app/Providers/AppServiceProvider.php config/services.php routes/web.php; do
  cp "$a" "$a.bak-$STAMP"
done

mkdir -p app/Services/Push app/Observers app/Http/Controllers/Panel app/Console/Commands \
  resources/views/filament/widgets public/admin-icons
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
f database/migrations/2026_12_02_100001_create_push_subscriptions_table.php
f app/Models/PushSubscription.php
f app/Services/Push/WebPush.php
f app/Services/Push/AvisosDelPanel.php
f app/Observers/OrderPushObserver.php
f app/Http/Controllers/Panel/SuscripcionPushController.php
f app/Console/Commands/PushVapid.php
f app/Console/Commands/PushProbar.php
f app/Filament/Widgets/NotificacionesCelularWidget.php
f resources/views/filament/widgets/notificaciones-celular.blade.php
f public/admin.webmanifest
f public/admin-sw.js
f public/admin-push.js
for i in icon-192 icon-512 icon-maskable-512 apple-touch-icon badge-96; do f "public/admin-icons/$i.png"; done
f app/Providers/AppServiceProvider.php
f config/services.php
f routes/web.php
echo "Archivos descargados ($REF)"

$PHP artisan migrate --force
$PHP artisan push:vapid --write          # solo crea las claves si faltan; nunca las pisa
$PHP artisan optimize:clear
$PHP artisan route:cache
$PHP artisan route:list --path=admin/push
$PHP artisan tinker --execute="echo 'VAPID configurado: '.(App\Services\Push\WebPush::desdeConfig()->configurado() ? 'SI' : 'NO').PHP_EOL;"

echo "Comprobación pública:"
for u in admin.webmanifest admin-sw.js admin-push.js admin-icons/icon-192.png admin/login; do
  echo "  /$u -> $(curl -s -o /dev/null -w '%{http_code}' "https://api.fathermotosport.com/$u")"
done
