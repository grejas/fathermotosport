#!/bin/bash
# Renombra la chaqueta T-GP Air Rojo/Negro/Naranja a Supertech Air (nombre ES/EN/PT; slug sin tocar). Pedido de Gerson, 25-dic-2026.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::find("ea98e169-3bbe-4866-ba74-8e79200e4af6");
if (! $p || strpos($p->name, "T-GP Air") === false) { echo "saltado".PHP_EOL; exit; }
$tr = $p->translations ?? [];
foreach ($tr as $k => $v) { if (isset($v["name"])) { $tr[$k]["name"] = str_replace("T-GP Air", "Supertech Air", $v["name"]); } }
$p->update(["name" => str_replace("T-GP Air", "Supertech Air", $p->name), "translations" => $tr]);
$p->refresh();
echo "N|".$p->name."|".json_encode(collect($p->translations)->map(fn($t)=>$t["name"] ?? null)->all(), JSON_UNESCAPED_UNICODE).PHP_EOL;
'
$PHP artisan cache:clear >/dev/null 2>&1
echo "OK supertech air"
