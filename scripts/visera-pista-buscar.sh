#!/bin/bash
# Solo lectura: viseras / productos AGV Pista GP RR.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (App\Models\Product::query()->get() as $p) {
    if (preg_match("/(visera|visor|viseira)/i", $p->name) && preg_match("/(pista|gp ?rr|gpr)/i", $p->name)) {
        echo "N|".$p->id."|".$p->slug."|".$p->name."|price=".$p->price."|old=".($p->compare_at_price ?? $p->old_price ?? "")."|active=".(int)$p->is_active.PHP_EOL;
    }
}
'
