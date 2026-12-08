#!/bin/bash
# SOLO LECTURA: por qué falla el envío de WhatsApp. Consulta a Meta con el token del .env
# (no lo imprime): permisos del token, estado del número y suscripción de la app a la WABA.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$t = config("whatsapp.token"); $p = config("whatsapp.phone_id"); $w = config("whatsapp.waba_id"); $v = config("whatsapp.version");
$g = fn($r, $q = []) => Illuminate\Support\Facades\Http::withToken($t)->acceptJson()->timeout(20)->get("https://graph.facebook.com/$v/".$r, $q)->json();
$dbg = Illuminate\Support\Facades\Http::acceptJson()->get("https://graph.facebook.com/$v/debug_token", ["input_token" => $t, "access_token" => $t])->json("data");
echo "TOKEN tipo=".($dbg["type"] ?? "?")." app=".($dbg["application"] ?? "?")." valido=".json_encode($dbg["is_valid"] ?? null)." vence=".(($dbg["expires_at"] ?? 0) ? date("Y-m-d", $dbg["expires_at"]) : "nunca").PHP_EOL;
echo "SCOPES ".implode(",", $dbg["scopes"] ?? []).PHP_EOL;
foreach (($dbg["granular_scopes"] ?? []) as $s) echo "  ".$s["scope"]." -> ".implode(",", $s["target_ids"] ?? ["(todas)"]).PHP_EOL;
echo "ERROR_DEBUG ".json_encode($dbg["error"] ?? null).PHP_EOL;
$n = $g($p, ["fields" => "display_phone_number,verified_name,status,platform_type,code_verification_status,name_status,quality_rating,messaging_limit_tier,account_mode,is_official_business_account"]);
$n["display_phone_number"] = isset($n["display_phone_number"]) ? substr($n["display_phone_number"], 0, 6)."…" : null;
echo "NUMERO ".json_encode($n, JSON_UNESCAPED_UNICODE).PHP_EOL;
echo "WABA ".json_encode($g($w, ["fields" => "name,account_review_status,business_verification_status"]), JSON_UNESCAPED_UNICODE).PHP_EOL;
echo "APPS_SUSCRITAS ".json_encode($g("$w/subscribed_apps"), JSON_UNESCAPED_UNICODE).PHP_EOL;
echo "NUMEROS_DE_LA_WABA ".json_encode(collect($g("$w/phone_numbers", ["fields" => "id,status,platform_type"])["data"] ?? [])->all()).PHP_EOL;
echo "PHONE_ID_CONFIG ".substr($p, 0, 4)."…".PHP_EOL;
'
echo "== fin"
