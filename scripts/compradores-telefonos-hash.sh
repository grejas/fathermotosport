#!/bin/bash
# Lista de HASHES (no teléfonos) de compradores, para excluirlos de promos de WhatsApp. Solo lectura.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan config:clear >/dev/null 2>&1
$PHP artisan tinker --execute='
$norm = fn($p) => substr(preg_replace("/\D+/", "", (string)$p), -8);
$h = [];
$add = function($p) use (&$h, $norm) { $n = $norm($p); if (strlen($n) >= 7) $h[sha1($n)] = 1; };
$walk = function($v) use (&$walk, $add) { if (is_array($v)) { foreach ($v as $k => $x) { if (is_string($k) && preg_match("/phone|tel|whats|celular/i", $k)) $add($x); else $walk($x); } } };
$orders = \App\Models\Order::query()->where("status","!=","cancelled")->where(fn($q)=>$q->where("payment_status","paid")->orWhereIn("status",["paid","processing","confirmed","reserved","shipped","delivered","completed"])->orWhereNotIn("payment_status",["pending","failed","expired","cancelled","unpaid"]))->with("user")->get();
foreach ($orders as $o) {
  foreach ($o->getAttributes() as $k => $v) {
    if (preg_match("/phone|tel|whats|celular/i", $k)) $add($v);
    elseif (is_string($v) && strlen($v) > 1 && ($v[0] === "{" || $v[0] === "[")) $walk(json_decode($v, true));
  }
  if ($o->user) { $add($o->user->phone); foreach ($o->user->addresses ?? [] as $a) $add($a->phone); }
}
echo "ORDENES=".$orders->count()." HASHES=".count($h)."\n";
echo "H=".substr(implode(",", array_map(fn($x)=>substr($x,0,8), array_keys($h))),0,20000);
' 2>&1 | sed 's/^/N| /' | tail -4
