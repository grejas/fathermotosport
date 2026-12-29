#!/bin/bash
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach(["GRACIAS0179","GRACIAS0180"] as $code){ $c=App\Models\Coupon::where("code",$code)->first(); $c->forceFill(["is_active"=>true])->save(); echo "M| ".$code." activo=".($c->fresh()->isValid()?"si":"no")." ".$c->type." ".$c->value.PHP_EOL; }' 2>&1 | grep '^M|'
