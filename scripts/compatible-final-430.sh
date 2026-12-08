#!/bin/bash
# Cascos de 430 USD: "Casco compatible con X" -> "Casco X compatible" (es/en/pt). Slugs intactos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/cf.php <<'PHPEOF'
<?php
use App\Models\Product;
$mov = function (?string $n, string $pre, string $con, string $fin) {
    if (! $n) return $n;
    $n = trim($n);
    if (str_ends_with($n, " $fin")) return $n;
    if (! str_starts_with($n, "$pre $con ")) return $n;
    return trim($pre." ".substr($n, strlen("$pre $con ")))." ".$fin;
};
$ok = 0; $ya = 0;
foreach (Product::where("price",430)->get() as $p) {
    $nuevo = $mov($p->name,"Casco","compatible con","compatible");
    $t = $p->translations ?? [];
    if (isset($t["en"]["name"])) $t["en"]["name"] = $mov($t["en"]["name"],"Helmet","compatible with","compatible");
    if (isset($t["pt"]["name"])) $t["pt"]["name"] = $mov($t["pt"]["name"],"Capacete","compatível com","compatível");
    if ($nuevo === $p->name && $t == $p->translations) { $ya++; continue; }
    $p->name = $nuevo; $p->translations = $t; $p->save(); $ok++;
}
echo "CAMBIADOS=$ok YA_OK=$ya".PHP_EOL;
foreach (Product::where("price",430)->orderBy("name")->get() as $p) echo "NOM|".$p->name."|".($p->translations["en"]["name"]??"")."|".($p->translations["pt"]["name"]??"").PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/cf.php";'
rm -f /tmp/cf.php
$PHP artisan cache:clear >/dev/null 2>&1
