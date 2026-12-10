#!/bin/bash
# Diagnóstico: manda 12 correos de prueba seguidos a ventas@ y muestra el error exacto (sin datos de clientes).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/p1212_d.php <<'PHPEOF'
<?php
for ($i = 1; $i <= 12; $i++) {
  try {
    Illuminate\Support\Facades\Mail::raw("prueba de envío $i", fn ($m) => $m->to(config("mail.ventas.address"))->from(config("mail.ventas.address"), "FMS")->subject("Prueba técnica $i (ignorar)"));
    echo "OK $i".PHP_EOL;
  } catch (Throwable $e) { echo "ERR $i ".substr(preg_replace("/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/", "<correo>", $e->getMessage()), 0, 300).PHP_EOL; }
}
PHPEOF
$PHP artisan tinker --execute='require "/tmp/p1212_d.php";' 2>&1 | head -20
rm -f /tmp/p1212_d.php
