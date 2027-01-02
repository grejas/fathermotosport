#!/bin/bash
# Seguridad de la API (#242): límites de peticiones, código de 6 dígitos con tope, respuestas
# genéricas en olvido de contraseña, revocar tokens al cambiar contraseña/correo, cabeceras
# HSTS/Permissions-Policy y canAccess en UpsellRule. Todo o nada: verifica el md5 de cada archivo
# contra main (antes de #242), descarga, revisa sintaxis y recién ahí reemplaza.
set -u
COMMIT="8687a60e5ad916632f146c12c141e4ff79341b0c"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A MD5=(
  ["app/Filament/Resources/UpsellRuleResource.php"]="95131f977ddf3eac9bb999c2db415edb"
  ["app/Http/Controllers/Api/AuthController.php"]="d8f3f76346176f805a36d795cd34579c"
  ["app/Http/Controllers/Api/PerfilPendienteController.php"]="44d41a665905dac3013341e3821624df"
  ["app/Http/Controllers/Api/UserController.php"]="4407380a6e5b07d9d8bc62eb01b8f8db"
  ["app/Http/Middleware/SecurityHeaders.php"]="bb05b0c4b81a52b7d206eafc98ac5c9d"
  ["app/Providers/AppServiceProvider.php"]="022f154ac7060ffede2cc37acd08dcf0"
  ["lang/en/registro.php"]="7878561b28e6ee290ed9efeebf31099b"
  ["lang/es/registro.php"]="a4ebe69742fdc0690f4035f949bca873"
  ["lang/pt/registro.php"]="c2522b85a38decf4b3d7b66bc914e2ef"
  ["routes/api.php"]="10fcca97ea1bd437cb9fc1d4933964ed"
)
NUEVO="app/Support/CodigoDeVerificacion.php"
for f in "${!MD5[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${MD5[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
[ -e "$NUEVO" ] && { echo "ABORTO: $NUEVO ya existe. No se tocó nada."; exit 1; }
TMP=$(mktemp -d)
for f in "${!MD5[@]}" "$NUEVO"; do
  mkdir -p "$TMP/$(dirname "$f")"
  curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$f" -o "$TMP/$f" || { echo "FALLO descarga $f"; rm -rf "$TMP"; exit 1; }
  $PHP -l "$TMP/$f" >/dev/null || { echo "ERROR de sintaxis en $f. No se tocó nada."; rm -rf "$TMP"; exit 1; }
done
for f in "${!MD5[@]}"; do cp "$f" "$f.bak-seguridad"; done
for f in "${!MD5[@]}" "$NUEVO"; do mkdir -p "$(dirname "$f")"; cp "$TMP/$f" "$f" && echo "OK $f"; done
rm -rf "$TMP"
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null || { echo "FALLO route:cache: restaurando"; for f in "${!MD5[@]}"; do cp "$f.bak-seguridad" "$f"; done; rm -f "$NUEVO"; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; exit 1; }
curl -s -o /dev/null -w "API %{http_code}\n" https://api.fathermotosport.com/api/v1/products?per_page=1
