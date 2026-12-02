#!/bin/bash
# Recuperación de carritos (3 correos) y pedido de reseña (PR #102).
# Pisa solo archivos que coinciden con main anterior; si algo falla, restaura todo.
set -u
COMMIT="0dc3f06068957c71588acd40ff444613abcf3ba3"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Http/Resources/ReviewResource.php"]="8cd9c885f44359b3d4008440bba1f954"
  ["app/Models/Order.php"]="ff2d111607e3858d52b856b7f7f9ad45"
  ["app/Models/Review.php"]="5ac2a4c99c4fbe687f0a08d5dce3131c"
  ["lang/en/payment_recovery.php"]="75100c84679e7efb2d1a6381c2336ecc"
  ["lang/es/payment_recovery.php"]="8f05c99a8be49bfabc607965ccf44728"
  ["lang/pt/payment_recovery.php"]="c1c6bcfc9f6b53db886afc1bb1bb12e7"
  ["resources/views/popup-baja.blade.php"]="661a1e60fad03d754877a2bea9a7b7cc"
  ["routes/api.php"]="8644d8ad5de60b29e411a2dfab5e7445"
  ["routes/console.php"]="b4f0072f10ab6644df8507d8401f318a"
)
NUEVOS=(
  app/Console/Commands/PedirResenas.php
  app/Console/Commands/RecuperarCarritos.php
  app/Http/Controllers/Api/VentasController.php
  app/Mail/CarritoAbandonadoMail.php
  app/Mail/PedirResenaMail.php
  app/Support/CorreosDeVentas.php
  app/Support/EntregaNavidad.php
  database/migrations/2026_12_02_230001_add_recovery_and_order_reviews.php
  lang/en/carrito_abandonado.php lang/es/carrito_abandonado.php lang/pt/carrito_abandonado.php
  lang/en/pedir_resena.php lang/es/pedir_resena.php lang/pt/pedir_resena.php
  resources/views/emails/carrito-abandonado.blade.php
  resources/views/emails/pedir-resena.blade.php
)
for F in "${!BASE[@]}"; do
  [ "$(md5sum "$F" | cut -d' ' -f1)" = "${BASE[$F]}" ] || { echo "ABORTO: $F no coincide con main. No se tocó nada."; exit 1; }
done
for F in "${NUEVOS[@]}"; do [ -e "$F" ] && { echo "ABORTO: $F ya existe. No se tocó nada."; exit 1; }; done

restaurar() {
  for F in "${!BASE[@]}"; do [ -f "$F.bak-rr" ] && cp "$F.bak-rr" "$F"; done
  for F in "${NUEVOS[@]}"; do rm -f "$F"; done
  $PHP artisan optimize:clear >/dev/null 2>&1
}
bajar() {
  mkdir -p "$(dirname "$1")"
  curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$1" -o "$1.tmp" && mv "$1.tmp" "$1"
}
for F in "${!BASE[@]}"; do cp "$F" "$F.bak-rr"; done
for F in "${!BASE[@]}" "${NUEVOS[@]}"; do
  bajar "$F" || { echo "FALLO descarga $F; restaurando"; restaurar; exit 1; }
  case "$F" in *.php) $PHP -l "$F" >/dev/null || { echo "ERROR de sintaxis en $F; restaurando"; restaurar; exit 1; } ;; esac
done

$PHP artisan migrate --force 2>&1 | tail -3 || { echo "FALLO migración; restaurando"; restaurar; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "Rutas: $($PHP artisan route:list --path=cart/restore 2>/dev/null | grep -c restore) restore · $($PHP artisan route:list --name=ventas.unsubscribe 2>/dev/null | grep -c unsubscribe) baja"
echo "Programados: $($PHP artisan schedule:list 2>/dev/null | grep -cE 'carritos:recuperar|resenas:pedir') de 2"
echo "Simulación carritos: $($PHP artisan carritos:recuperar --dry-run 2>/dev/null | grep -c 'saldría') saldrían ahora"
echo "Simulación reseñas: $($PHP artisan resenas:pedir --dry-run 2>/dev/null | grep -c 'saldría') saldrían hoy"
echo "OK deploy recuperacion-resenas"
