#!/bin/bash
# Recuperación de pagos: OXXO vigente no se cancela + pagos:recordar-pendientes (cada 15 min).
# Solo pisa si el servidor tiene exactamente la versión de main. Sin migraciones.
set -u
COMMIT="5eff70f86669024ce32ef4b36f54c270cef78b96"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Console/Commands/CancelAbandonedOrders.php"]="789b82ca19296439db064b1b3fdf80da"
  ["app/Console/Commands/RecordarPago.php"]="5545d5ff9e8049a752e33f90fbf70961"
  ["app/Mail/RecordarPagoMail.php"]="a8bea54b8ab9cc1151cd708541d4c0b1"
  ["lang/en/recordar_pago.php"]="734fcc6a9a5a895b25f46947be5d524a"
  ["lang/es/recordar_pago.php"]="e798c34fa538ef0b7a828aa9b20d9396"
  ["lang/pt/recordar_pago.php"]="e19da5995ef2569ff8cbbb648bb5b31b"
  ["resources/views/emails/recordar-pago.blade.php"]="b1201a509a9e40690ae84b0e6166b463"
  ["routes/console.php"]="4caca103564079cf63850b3533ac1a06"
)
NUEVOS=(
  "app/Console/Commands/RecordarPagosPendientes.php"
  "app/Support/FichaOxxo.php"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
for f in "${NUEVOS[@]}"; do [ -e "$f" ] && { echo "ABORTO: $f ya existe. No se tocó nada."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-recup" ] && cp "$g.bak-recup" "$g"; done; for g in "${NUEVOS[@]}"; do rm -f "$g"; done; $PHP artisan optimize:clear >/dev/null; }
for f in "${NUEVOS[@]}" "${!BASE[@]}"; do
  [ -e "$f" ] && cp "$f" "$f.bak-recup"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  case "$f" in *.blade.php) ;; *.php) $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; } ;; esac
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan list pagos | grep -q "pagos:recordar-pendientes" && echo "Comando registrado: sí" || { echo "Comando NO registrado; restaurando"; restaurar; exit 1; }
$PHP artisan schedule:list 2>/dev/null | grep -E "recordar-pendientes|cancel-abandoned" | sed 's/  */ /g'
# Los 5 pedidos de Mercado Pago que ya recibieron el recordatorio manual hoy: marca para no repetirlo.
$PHP artisan tinker --execute='echo "Marcados: ".App\Models\Order::whereIn("order_number",["FMS-0126","FMS-0127","FMS-0128","FMS-0135","FMS-0136"])->where("payment_status","pending")->where("cart_recovery_step",0)->update(["cart_recovery_step"=>1]).PHP_EOL;'
echo "== Simulación (no envía):"
$PHP artisan pagos:recordar-pendientes --dry-run 2>&1 | tail -15
echo "== Cancelación (simulación):"
$PHP artisan orders:cancel-abandoned --minutes=30 2>&1 | tail -8
echo "API (espera 200): $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
echo "OK deploy recuperación de pagos"
