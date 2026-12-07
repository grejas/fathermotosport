#!/bin/bash
# Quien compra un casco: el upsell ofrece ÚNICAMENTE el visor, al 20 %.
# Visor -> 20 % (sin rebaja de último aviso). Las demás ofertas de casco se APAGAN (is_active=false), no se borran.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/uv.php <<'PHPEOF'
<?php
use App\Models\Category;
use App\Models\Product;
use App\Models\UpsellRule;

$raiz = Category::where("slug","cascos")->firstOrFail();
$cats = [$raiz->id]; $nivel = [$raiz->id];
while ($nivel) { $nivel = Category::whereIn("parent_id",$nivel)->whereNotIn("id",$cats)->pluck("id")->all(); $cats = array_merge($cats,$nivel); }

$visor = Product::where("name","like","Visor%Pista GP R%")->orderBy("created_at")->get();
echo "Visores encontrados: ".$visor->pluck("name")->implode(" | ").PHP_EOL;
$visorIds = $visor->pluck("id")->all();

$esCasco = function (UpsellRule $r) use ($cats) {
    if ($r->trigger_category_id && in_array((int)$r->trigger_category_id, $cats, true)) return true;
    if ($r->trigger_product_id) { $p = Product::withTrashed()->find($r->trigger_product_id); return $p && in_array((int)$p->category_id, $cats, true); }
    return false;
};

$sube = 0; $apaga = 0; $ignora = [];
foreach (UpsellRule::all() as $r) {
    if (! $esCasco($r)) { if ($r->is_active) $ignora[] = "#".$r->id; continue; }
    if (in_array($r->offer_product_id, $visorIds, true)) {
        $r->update(["discount_percent"=>20,"last_chance_discount_percent"=>null,"is_active"=>true,"priority"=>50]); $sube++;
    } elseif ($r->is_active) { $r->update(["is_active"=>false]); $apaga++; }
}
echo "Visor al 20%: $sube reglas | apagadas: $apaga | activas fuera de cascos (intactas): ".implode(",",$ignora).PHP_EOL;
$act = UpsellRule::where("is_active",true)->get();
echo "ACTIVAS AHORA: ".$act->count()." | descuentos: ".$act->pluck("discount_percent")->unique()->implode(",")." | ofertas: ".$act->map(fn($r)=>optional($r->offerProduct)->name ?? ("CAT:".$r->offer_category_id))->unique()->implode(" | ").PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/uv.php";'
rm -f /tmp/uv.php
$PHP artisan cache:clear >/dev/null 2>&1
