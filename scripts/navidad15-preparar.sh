#!/bin/bash
# 1) Extiende NAVIDAD15 hasta el 11-dic 21:00 UTC (17:00 Bolivia).
# 2) Arma los 22 correos de oferta (mismo texto que pedidos:ofrecer-descuento) y los imprime
#    CIFRADOS (S/MIME con un certificado temporal): el log no lleva correos ni nombres en claro.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
umask 077
OUT=$(mktemp); ENC=$(mktemp); CERT=$(mktemp)
cat > "$CERT" <<'CRT'
-----BEGIN CERTIFICATE-----
MIID/TCCAmWgAwIBAgIUUZsYrJXFnNlX04BwQ/5FdW1gf4EwDQYJKoZIhvcNAQEL
BQAwDjEMMAoGA1UEAwwDbjE1MB4XDTI2MTIxMTAyMTU1N1oXDTI2MTIxMzAyMTU1
N1owDjEMMAoGA1UEAwwDbjE1MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKC
AYEAswJzkDzh1foGIoVBlq0mb1oKoxdjDE1n83X51O4KNSZUiRTpi5TC0Ux8mex7
cWySycWHGda7IEuH0G2YkrVnMW9g/xHYVGh8BmAfunKO+twLibRJf0Jsa9K4Z+j4
E7LyBGvB2mW5oFrkm3kVyfL3l/UaRAEhVZp6B/pP0u6iXPee6g1BO9uPAKX+36wm
AUbneZmQWrF/xz6wg3bgvDZGWnsG6+2HopE9kJcRPa/T2mXn/hNOrpm7AN8/BsfO
Qbw/kwaJfMumfI9ZXieMXECZNe7kWN/8ZUm7r04e5tu4uQJgIcXcPyWIus7CAbT0
sIuviIgkQqCUcOl264Frh5LM34ERX1j4yT2Jtj21bXXH1tv/1e0VP1X+1iHvInFx
kUH5xKBtue22pLWbrMPB8yG/A+ZvNyLFMl/jDLXz/+FVRhq/n2DyhCdMidZUuN6S
t43HG56AXUJwLf/C1Bg83Ffr/8lkLxC/UaL1MQFyNGosQ1LECv8fOG4sGsZqYd0e
Glf5AgMBAAGjUzBRMB0GA1UdDgQWBBRKnWsEjflx/uNf6cy7UrezynhqpjAfBgNV
HSMEGDAWgBRKnWsEjflx/uNf6cy7UrezynhqpjAPBgNVHRMBAf8EBTADAQH/MA0G
CSqGSIb3DQEBCwUAA4IBgQCvj190sVGAiEgUgJ7gFbjHF9Krkb17rQH5bfqeUzLP
F1tGl5vAuOrE4UIwnuVkzeCwEN3nNV2flqIwSvHPFjZ1dVIVbWvxVkUduA4+lzpW
Tupvgcngw7t9kAjS6vlyRcobI74pekiltqegc3WmDtSCRnzezGTdNsywBgembuIT
1ZJht+noJjHpWh7ZcKRoqOi9GE2/dxc0NuXJY5Y23EpaKEpIh9gk6q86c8Iiw4K+
ZvvMjMvOQMfMfIaJJul+P5EGjT5Ctg961r3rFBlZ/lY5HE6nuuu8sx4VM5Ke59XH
chMm1oixCVCtEpFkPADEa+ALBJP7+fXLx1eYJA+WxiRai/u+XdV2svNDEHic1NWU
b6w/huBHJlTLkvPm5nn9xIoGkDGZCrkFSzQNVZ5en0KqKH6EZZdLR3W4b2bNUxIU
oAX/GkWQGEP6Aizsrv3IvlC2W177hO2vnMRUHXskR3WxICa1hXy0Tt1FqZNP0MEY
Niqd9Kf0oPvs9D/qgEwH5nU=
-----END CERTIFICATE-----
CRT
OUT="$OUT" /opt/alt/php82/usr/bin/php artisan tinker --execute='
$c = App\Models\Coupon::where("code","NAVIDAD15")->firstOrFail();
$fin = Carbon\Carbon::parse("2026-12-11 21:00:00","UTC");
$c->forceFill(["end_date"=>$fin,"expires_at"=>$fin,"is_active"=>true])->save();
fwrite(STDERR, "K| NAVIDAD15 vigente hasta ".$c->fresh()->expires_at." UTC · valido ahora: ".(App\Models\Coupon::valid()->where("code","NAVIDAD15")->exists()?"si":"no").PHP_EOL);
$nums = ["FMS-0128","FMS-0130","FMS-0131","FMS-0132","FMS-0133","FMS-0134","FMS-0135","FMS-0136","FMS-0137","FMS-0138","FMS-0139","FMS-0140","FMS-0141","FMS-0142","FMS-0144","FMS-0145","FMS-0146","FMS-0147","FMS-0149","FMS-0150","FMS-0154","FMS-0155"];
$out = [];
foreach ($nums as $n) {
  $o = App\Models\Order::with(["items.variant.product.images","address","user"])->where("order_number",$n)->first();
  $e = $o?->emailDelCliente();
  $m = match(true){ !$o=>"no existe", $o->payment_status==="paid"=>"pagado", blank($e)=>"sin correo", App\Support\CorreosDeVentas::esInterno($e)=>"interno", App\Support\CorreosDeVentas::dadoDeBaja($e,$o->user)=>"baja", default=>null };
  if ($m) { fwrite(STDERR, "S| $n omitido: $m".PHP_EOL); continue; }
  $mail = new App\Mail\OfertaRecuperacionMail($o, $c->fresh());
  $txt = $mail->render();
  $l = $o->idioma();
  $baja = App\Support\CorreosDeVentas::urlBaja($o);
  $txt .= "\n\n".($l==="en" ? "Unsubscribe: " : ($l==="pt" ? "Cancelar inscrição: " : "Dejar de recibir correos: ")).$baja;
  $out[] = ["order"=>$n, "to"=>$e, "subject"=>$mail->envelope()->subject, "text"=>$txt];
}
file_put_contents(getenv("OUT"), json_encode($out, JSON_UNESCAPED_UNICODE));
fwrite(STDERR, "N| ".count($out)." correos listos".PHP_EOL);' 2>&1 | grep -E "^[KSN]\| " | sed 's/^/M| /'
openssl smime -encrypt -binary -aes256 -in "$OUT" -outform PEM "$CERT" > "$ENC" && sed 's/^/E| /' "$ENC"
rm -f "$OUT" "$ENC" "$CERT"
