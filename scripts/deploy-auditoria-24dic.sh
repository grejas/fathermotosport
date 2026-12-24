#!/bin/bash
# Auditoría web 24-dic-2026 (API). md5-guardado; todo con respaldo y vuelta atrás.
#  1. BannerResource: manda video_preview_url / video_mobile_preview_url (clip del adelanto).
#  2. Order: el método btc_bep20 se llama «BTCB · BNB Smart Chain (BEP20)».
#  3. Clips del adelanto del hero (12 s, sin audio): fms-hero-720-adelanto.mp4 (~0,6 MB) y
#     fms-hero-m-adelanto.mp4 (~0,4 MB) junto a los videos enteros.
#  4. public/.htaccess: Cache-Control de 1 día para los .mp4 (antes sin caché).
set -u
REF="${REF:-main}"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$REF/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
api_ok() { [ "$(curl -s -o /dev/null -w '%{http_code}' 'https://api.fathermotosport.com/api/v1/banners')" = "200" ]; }

# --- 1 y 2: archivos PHP ---
desplegar() { # ruta md5_actual_esperado md5_nuevo
  local f="$1" viejo="$2" nuevo="$3" actual
  actual="$(md5sum "$f" | cut -d' ' -f1)"
  if [ "$actual" = "$nuevo" ]; then echo "YA ESTABA|$f"; return 0; fi
  [ "$actual" = "$viejo" ] || { echo "ABORTO: $f no coincide con main ($actual). No se tocó."; return 1; }
  cp "$f" "$f.bak-aud24"
  curl -fsSL "$RAW/$f" -o "$f.tmp" || { echo "FALLO descarga $f"; rm -f "$f.tmp"; return 1; }
  [ "$(md5sum "$f.tmp" | cut -d' ' -f1)" = "$nuevo" ] || { echo "ABORTO: $f descargado con otro md5"; rm -f "$f.tmp"; return 1; }
  $PHP -l "$f.tmp" >/dev/null || { echo "ERROR sintaxis $f"; rm -f "$f.tmp"; return 1; }
  mv "$f.tmp" "$f"; echo "OK|$f"
}
desplegar app/Http/Resources/BannerResource.php 714c5056d838383bea6868c6a68a593e 91ccc3339a3c2a6967d2066be0a231b3 || exit 1
desplegar app/Models/Order.php f4f7fb0ec4a2246cceca3b355f76972f 06b32f889c6df1e8d74fe88598c1eef8 || { cp app/Http/Resources/BannerResource.php.bak-aud24 app/Http/Resources/BannerResource.php 2>/dev/null; exit 1; }

# --- 3: clips del adelanto ---
D=storage/app/public/banners/videos
for par in "fms-hero-720-adelanto.mp4:860ce561ce73eed5de076040e9419dec" "fms-hero-m-adelanto.mp4:418814234bf70c1705f9e1a593542b27"; do
  n="${par%%:*}"; m="${par##*:}"
  curl -fsSL "$RAW/database/seed-assets/banners/$n" -o "$D/$n.tmp" || { echo "FALLO descarga $n"; exit 1; }
  [ "$(md5sum "$D/$n.tmp" | cut -d' ' -f1)" = "$m" ] || { echo "md5 distinto $n"; rm -f "$D/$n.tmp"; exit 1; }
  mv "$D/$n.tmp" "$D/$n"; echo "OK|$D/$n|$(stat -c %s "$D/$n") bytes"
done

# --- 4: caché de videos en .htaccess (se agrega una vez; si la API deja de responder, se revierte) ---
H=public/.htaccess
if grep -q "max-age=86400" "$H"; then echo "YA ESTABA|$H"; else
  cp "$H" "$H.bak-aud24"
  cat >> "$H" <<'HT'

# Videos (storage/…/*.mp4): caché de 1 día en el navegador. Antes salían sin Cache-Control
# y cada visita volvía a pedir el video de portada (auditoría 24-dic-2026). Un día y no más
# porque algunos videos se reemplazan con el mismo nombre (el ETag revalida después).
<IfModule mod_headers.c>
    <FilesMatch "\.(mp4|m4v|webm)$">
        Header set Cache-Control "public, max-age=86400"
    </FilesMatch>
</IfModule>
HT
  sleep 2
  if api_ok; then echo "OK|$H"; else cp "$H.bak-aud24" "$H"; echo "REVERTIDO|$H (la API no respondía 200)"; fi
fi

$PHP artisan optimize:clear >/dev/null; $PHP artisan route:cache >/dev/null
api_ok || { echo "ALERTA: API no responde 200; restaurando PHP"; cp app/Http/Resources/BannerResource.php.bak-aud24 app/Http/Resources/BannerResource.php; cp app/Models/Order.php.bak-aud24 app/Models/Order.php; $PHP artisan optimize:clear >/dev/null; exit 1; }
echo "N| REVALIDADO banners=$($PHP artisan tinker --execute='echo app(App\Services\FrontendRevalidator::class)->revalidate("banners") ? "si" : "no";')"
echo "N| hero: $(curl -s https://api.fathermotosport.com/api/v1/banners | grep -o '"video_mobile_preview_url":"[^"]*"')"
echo "N| cache mp4: $(curl -sI https://api.fathermotosport.com/storage/banners/videos/fms-hero-m.mp4 | grep -i cache-control)"
echo "OK auditoria 24-dic"
