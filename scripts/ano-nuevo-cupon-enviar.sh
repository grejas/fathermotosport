#!/bin/bash
# Saludo de Año Nuevo 2027 CON cupón (pedido de Gerson, 31-dic 22:20 BO: «mándalo ahora»).
# 1) Reemplaza los 3 archivos del saludo (verifica que en el servidor estén los de 76aa091 o ya los nuevos).
# 2) Crea/actualiza el cupón general ANONUEVO5: 5 %, vence el 3-ene-2027 23:59 hora de Bolivia.
# 3) Envía desde ventas@ a quienes pagaron en los últimos 3 meses (una vez por cliente).
set -u
COMMIT="594b7c0dd1def59d9ef6dad35d9cba7c03f4757a"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A VIEJO=(
  ["app/Mail/AnoNuevoClienteMail.php"]="d2abcfd103dcabb1a52006936dc02e8f"
  ["app/Console/Commands/AnoNuevoClientes.php"]="00c07d11ebf345ba377b647b805c4426"
  ["resources/views/emails/ano-nuevo-cliente.blade.php"]="772c464a1ed1172192dd6df762a89082"
)
declare -A NUEVO=(
  ["app/Mail/AnoNuevoClienteMail.php"]="edea08b34f3a0556a955ab91748d5752"
  ["app/Console/Commands/AnoNuevoClientes.php"]="b01ca1cf9bd87465b694c6aba81e43ee"
  ["resources/views/emails/ano-nuevo-cliente.blade.php"]="533b58cb89c2f8f612a85648493f25ed"
)
TMP=$(mktemp -d)
for f in "${!VIEJO[@]}"; do
  m=$(md5sum "$f" 2>/dev/null | cut -d' ' -f1)
  [ "$m" = "${VIEJO[$f]}" ] || [ "$m" = "${NUEVO[$f]}" ] || { echo "ABORTO: $f no es la versión esperada. No se tocó nada."; rm -rf "$TMP"; exit 1; }
  mkdir -p "$TMP/$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$TMP/$f" || { echo "FALLO descarga $f"; rm -rf "$TMP"; exit 1; }
  case "$f" in *.php) [[ "$f" == *.blade.php ]] || $PHP -l "$TMP/$f" >/dev/null || { echo "ERROR de sintaxis en $f"; rm -rf "$TMP"; exit 1; };; esac
done
for f in "${!VIEJO[@]}"; do cp "$f" "$f.bak-cupon"; cp "$TMP/$f" "$f" && echo "OK $f"; done
rm -rf "$TMP"
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; $PHP artisan view:clear >/dev/null
$PHP artisan tinker --execute='
$fin=Carbon\Carbon::parse("2027-01-03 23:59:59","America/La_Paz")->utc();
$c=App\Models\Coupon::firstOrNew(["code"=>"ANONUEVO5"]);
$c->forceFill(["user_id"=>null,"type"=>"percentage","value"=>5,"minimum_amount"=>0,"max_uses"=>null,"used_count"=>$c->used_count??0,"start_date"=>now()->subMinute(),"end_date"=>$fin,"expires_at"=>$fin,"is_active"=>true])->save();
echo "M| cupon ".$c->code." ".$c->value."% vence ".$c->expires_at->timezone("America/La_Paz")->format("d/m/Y H:i").PHP_EOL;' 2>&1 | grep '^M|'
$PHP artisan clientes:ano-nuevo --cupon=ANONUEVO5 2>&1 | grep -E "enviado|no se envía|no se pudo|Clientes:|Cupo|cupón" | tail -40
