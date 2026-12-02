#!/bin/bash
# 1) Nombres de visores en un solo idioma (inglés, como "AGV Clear" / "Iridium Red"): antes
#    la ficha en inglés mostraba "Iridio Oro", "Púrpura"... (QA 2026-12-02, pedido de Gerson).
#    Solo cambia `name` si todavía tiene el nombre viejo. Los pedidos ya hechos guardan su copia.
# 2) Cancela los pedidos de prueba "PRUEBA Claude QA" (ventas@, sin pagar) del 02-dic.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$cambios = [
  "2831fd1d-a77a-43c0-9f2b-c6a308add60c" => ["agv dark smoke visor", "AGV Dark Smoke"],
  "5926990c-ab48-4eab-9415-e724b755995a" => ["AGV Iridio Oro", "AGV Iridium Gold"],
  "32698d5a-c320-46c8-a278-18652178d1e5" => ["Iridium Púrpura", "Iridium Purple"],
  "c59bdcac-4dca-47bd-ba72-05bf4c50bc94" => ["Iridium Azul Turquesa", "Iridium Turquoise"],
  "c322a778-392e-419a-b4b2-e8eddcf62ecd" => ["Iridium Dorado", "Iridium Gold"],
  "6ab05638-8c0a-46bd-b10f-c093be051821" => ["Iridium Violeta", "Iridium Violet"],
  "e044f672-a0e5-4284-8d87-a3c92f92ca27" => ["Iridium Naranja", "Iridium Orange"],
  "5fd911a4-92c1-4400-bd2d-459c797dddd6" => ["Iridium Azul Eléctrico", "Iridium Electric Blue"],
];
foreach ($cambios as $id => [$viejo, $nuevo]) {
  $v = App\Models\VisorColor::find($id);
  if (! $v) { echo "NO EXISTE $id\n"; continue; }
  if ($v->name !== $viejo) { echo "SIN CAMBIO $id (tiene: {$v->name})\n"; continue; }
  $v->update(["name" => $nuevo]);
  echo "OK $viejo -> $nuevo\n";
}
$pruebas = App\Models\Order::where("created_at", ">=", "2026-12-02 00:00:00")
  ->where("payment_status", "!=", "paid")
  ->where("status", "pending")
  ->where(fn ($q) => $q->where("guest_email", "ventas@fathermotosport.com")->orWhere("notification_email", "ventas@fathermotosport.com"))
  ->whereHas("address", fn ($q) => $q->where("full_name", "like", "PRUEBA%"))
  ->get();
foreach ($pruebas as $o) { $o->update(["status" => "cancelled"]); echo "CANCELADO pedido {$o->order_number}\n"; }
echo "Pedidos de prueba cancelados: ".$pruebas->count()."\n";
'
$PHP artisan cache:clear >/dev/null 2>&1
echo "OK visores-nombres-y-pedidos-prueba"
