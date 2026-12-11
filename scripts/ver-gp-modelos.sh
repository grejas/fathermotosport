#!/bin/bash
# SOLO LECTURA: modelo de casco GP de cada carrito sin pagar y si el producto tiene video en el catálogo.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$ped = App\Models\Order::query()->where("payment_status","!=","paid")->where("created_at",">=",now()->subDays(45))
  ->whereHas("items.variant.product", fn($q)=>$q->where("name","like","%Pista GP%"))->with("items.variant.product.images")->orderByDesc("created_at")->get();
foreach ($ped as $o) foreach ($o->items as $i) { $p=$i->variant?->product; if(!$p||!str_contains($p->name,"Pista GP")) continue;
  $v=$p->images->where("media_type",App\Models\ProductImage::VIDEO)->count();
  echo "G| ".$o->order_number." | ".$p->id." ".$p->name." | stock ".($p->stock ?? $i->variant->stock ?? "?")." | videos ".$v.PHP_EOL; }' 2>&1 | grep -E "^G\| |Error|Exception" | sed 's/^/M| /' | cut -c1-200
