#!/bin/bash
# GP Pro SR: el campo certificación decía "S2201" (no existe). Se deja vacío.
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
$PHP artisan tinker --execute='foreach (App\Models\Product::withTrashed()->where("certification", "S2201")->get() as $p) { $p->update(["certification" => null]); echo "ok: ".$p->name.PHP_EOL; } echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "web revalidada" : "falló").PHP_EOL;'
