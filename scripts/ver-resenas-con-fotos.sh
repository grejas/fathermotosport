#!/bin/bash
# SOLO LECTURA: origen de las reseñas (dominios de correo de sus usuarios, fechas, compras). Sin nombres ni correos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$rs = App\Models\Review::with(["user","images"])->get();
echo "R| fechas ".$rs->min("created_at")." → ".$rs->max("created_at").PHP_EOL;
echo "R| por día de creación: ".$rs->groupBy(fn($r)=>$r->created_at->format("Y-m-d"))->map->count()->map(fn($n,$d)=>"$d=$n")->implode(" ").PHP_EOL;
echo "R| dominios: ".$rs->groupBy(fn($r)=>strtolower(substr(strrchr((string)$r->user?->email,"@"),1)))->map->count()->sortDesc()->take(8)->map(fn($n,$d)=>"$d=$n")->implode(" ").PHP_EOL;
$uids = $rs->pluck("user_id")->unique();
echo "R| usuarios distintos ".$uids->count()." · con algún pedido pagado ".App\Models\Order::whereIn("user_id",$uids)->where("payment_status","paid")->distinct("user_id")->count("user_id").PHP_EOL;
echo "R| fotos: rutas ejemplo ".$rs->flatMap->images->take(3)->map(fn($i)=>collect($i->getAttributes())->only(["path","url","image","file_path"])->filter()->map(fn($v)=>basename((string)$v))->implode(","))->implode(" | ").PHP_EOL;
echo "R| ratings ".$rs->groupBy("rating")->map->count()->map(fn($n,$k)=>"★$k=$n")->implode(" ").PHP_EOL;'
