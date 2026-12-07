#!/bin/bash
# Marca "Compatible" para los 53 productos renombrados "compatible con AGV" (7-dic-2026):
# deja de figurar AGV como marca en la tarjeta, el schema y los anuncios.
# Los 4 cascos originales con factura siguen con la marca AGV.
set -u
REF="${REF:-datos/nombres-compatible-agv}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/data/nombres-compatible-agv-2026-12-07.json" -o storage/app/nombres-agv.json || { echo "FALLO descarga"; exit 1; }
$PHP artisan tinker --execute='
$ids = array_column(json_decode(file_get_contents(storage_path("app/nombres-agv.json")), true), "id");
$marca = App\Models\Brand::firstOrCreate(["slug" => "compatible"], ["name" => "Compatible", "is_active" => true, "description" => "Piezas y cascos compatibles con modelos de otras marcas."]);
$n = App\Models\Product::withTrashed()->whereIn("id", $ids)->update(["brand_id" => $marca->id]);
echo "marca ".$marca->id." asignada a ".$n." de ".count($ids).PHP_EOL;
echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "revalidar falló").PHP_EOL;
'
rm -f storage/app/nombres-agv.json
echo "OK marca"
