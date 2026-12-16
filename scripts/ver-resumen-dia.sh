#!/bin/bash
# Solo lectura: visitas y leads del día (America/La_Paz) en totales, sin datos personales.
# Uso: Deploy API a Hostinger con script=ver-resumen-dia.sh
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/resumen_dia.php <<'PHPEOF'
<?php
$tz = "America/La_Paz";
$ini = now($tz)->startOfDay()->utc(); $fin = now()->utc();
echo "VENTANA ".$ini->copy()->tz($tz)->format("Y-m-d H:i")." a ".$fin->copy()->tz($tz)->format("H:i")." BO".PHP_EOL;
$v = App\Models\Visit::whereBetween("created_at", [$ini, $fin]);
echo "VISITAS total=".(clone $v)->count()." visitantes=".(clone $v)->distinct()->count("visitor_id")." sesiones=".(clone $v)->distinct()->count("session_id")." nuevos=".(clone $v)->where("new_visitor", true)->count().PHP_EOL;
foreach (["channel","source","country","device","campaign","landing_path"] as $col) {
  $rows = (clone $v)->selectRaw("COALESCE($col,'-') k, COUNT(*) n")->groupBy("k")->orderByDesc("n")->limit(8)->get();
  echo strtoupper($col).": ".$rows->map(fn($r)=>$r->k."=".$r->n)->implode(" | ").PHP_EOL;
}
$p = App\Models\PopupLead::whereBetween("created_at", [$ini, $fin]);
echo "LEADS_POPUP total=".(clone $p)->count()." con_whatsapp=".(clone $p)->whereNotNull("whatsapp")->where("whatsapp","!=","")->count()." con_email=".(clone $p)->whereNotNull("email")->where("email","!=","")->count().PHP_EOL;
echo "LEADS_POPUP_PAIS: ".(clone $p)->selectRaw("COALESCE(country,'-') k, COUNT(*) n")->groupBy("k")->orderByDesc("n")->get()->map(fn($r)=>$r->k."=".$r->n)->implode(" | ").PHP_EOL;
echo "REGISTROS_USUARIOS=".App\Models\User::whereBetween("created_at", [$ini, $fin])->count().PHP_EOL;
echo "ALERTAS_STOCK=".App\Models\StockAlert::whereBetween("created_at", [$ini, $fin])->count().PHP_EOL;
echo "CARRITOS_CREADOS=".App\Models\Cart::whereBetween("created_at", [$ini, $fin])->count().PHP_EOL;
$o = App\Models\Order::whereBetween("created_at", [$ini, $fin]);
echo "PEDIDOS_INICIADOS=".(clone $o)->count()." pagados=".(clone $o)->where("payment_status","paid")->count().PHP_EOL;
echo "PEDIDOS_DETALLE: ".(clone $o)->orderBy("created_at")->get(["order_number","payment_status","payment_method","country","total","created_at"])->map(fn($x)=>$x->order_number." ".$x->payment_status." ".$x->payment_method." ".$x->country." USD".$x->total." ".$x->created_at->tz("America/La_Paz")->format("H:i"))->implode(" | ").PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/resumen_dia.php";' 2>&1 | head -30
rm -f /tmp/resumen_dia.php
