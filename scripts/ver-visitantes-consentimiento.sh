#!/bin/bash
# SOLO LECTURA: cuántas visitas traen visitor_id (solo con consentimiento de analítica). Sin datos personales.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
use App\Models\Visit;
$tz="America/La_Paz";
foreach(["ayer"=>[now($tz)->subDay()->startOfDay(),now($tz)->subDay()->endOfDay()],"30d"=>[now($tz)->subDays(30)->startOfDay(),now($tz)]] as $n=>[$a,$b]){
 $v=Visit::whereBetween("created_at",[$a,$b]);
 $t=(clone $v)->count(); $con=(clone $v)->whereNotNull("visitor_id")->count();
 echo "R|$n visitas=$t con_id=$con sin_id=".($t-$con)." pct_con_id=".($t?round(100*$con/$t,1):0)." visitantes_con_id=".(clone $v)->whereNotNull("visitor_id")->distinct()->count("visitor_id").PHP_EOL;
}' 2>&1 | grep -E "^R\|" | sed 's/^/M| /'
true
