#!/bin/bash
# Reseñas por WhatsApp (invitaciones). Solo pisa si el servidor tiene la versión anterior de main.
set -u
COMMIT="753d757a62c27a399248d2f7b09e20fe14d1a9c1"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
declare -A BASE=(
  ["app/Http/Resources/ReviewResource.php"]="897dda7c56fcf0e4b9b11c678d9b070f"
  ["app/Models/Review.php"]="a57f3e4cf8c1b459b26e3c36f53ac2b5"
  ["routes/api.php"]="7069720115474b2164816575f41434fb"
)
NUEVOS="database/migrations/2026_12_03_120001_create_review_invitations.php app/Models/ReviewInvitation.php app/Http/Controllers/Api/InvitacionResenaController.php app/Filament/Resources/ReviewInvitationResource.php app/Filament/Resources/ReviewInvitationResource/Pages/ManageReviewInvitations.php"
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main."; exit 1; }; done
for f in $NUEVOS; do [ -e "$f" ] && { echo "ABORTO: $f ya existe."; exit 1; }; done
mkdir -p app/Filament/Resources/ReviewInvitationResource/Pages
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-resinv" ] && cp "$g.bak-resinv" "$g"; done; for g in $NUEVOS; do rm -f "$g"; done; $PHP artisan route:cache >/dev/null 2>&1; }
for f in "${!BASE[@]}" $NUEVOS; do
  [ -e "$f" ] && cp "$f" "$f.bak-resinv"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f"; restaurar; exit 1; }
done
$PHP artisan migrate --force --path=database/migrations/2026_12_03_120001_create_review_invitations.php 2>&1 | tail -1
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "Ruta: $(curl -s -o /dev/null -w '%{http_code}' "https://api.fathermotosport.com/api/v1/review-invitations/aaaaaaaaaaaaaaaaaaaaaaaa")  (404 esperado)"
echo "Reseñas: $(curl -s "https://api.fathermotosport.com/api/v1/reviews?per_page=1" | grep -o '"verified":[a-z]*' | head -1)"
echo "Panel: $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/admin/review-invitations) (302 = pide login)"
echo "OK deploy resenas whatsapp"
