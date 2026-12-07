#!/bin/bash
# Cupón USD 10 a carritos perdidos del checkout y a interesados en un producto (últimos 10 días).
# Vence el 10-dic-2026 00:00 hora de Miami (America/New_York). Pedido de Gerson 7-dic.
# ENVÍO REAL: crea un cupón VUELVE10-XXXXX (USD 10, un uso) por destinatario y le escribe desde ventas@. Idempotente: no repite a quien ya recibió.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
TMP="$(mktemp --suffix=.php)"
cat > "$TMP" <<'PHPCODE'
<?php
use App\Models\Order;
use App\Models\StockAlert;
use App\Models\Favorite;
use App\Models\Cart;
use App\Models\Coupon;
use App\Support\CorreosDeVentas;
use App\Support\BajaDePromociones;
use App\Support\PieDeCorreo;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

chdir('/home/u206357267/domains/fathermotosport.com/api');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$ENVIAR = 1;

$desde = now()->subDays(10);
$vence = Carbon\Carbon::parse('2026-12-10 00:00:00', 'America/New_York')->setTimezone(config('app.timezone'));
$registro = getenv('HOME').'/cupon10-enviados.txt';
$yaEnviados = is_file($registro) ? array_flip(array_map('trim', file($registro))) : [];
$norm = fn ($e) => mb_strtolower(trim((string) $e));
$base = rtrim((string) config('app.frontend_url'), '/');
$wa = PieDeCorreo::contacto()['whatsapp'] ?? null;
$ventas = (string) config('mail.ventas.address');

$compro = fn (string $k, $fecha) => Order::query()->paid()->where('created_at', '>=', $fecha)
    ->where(fn ($q) => $q->whereRaw('LOWER(notification_email) = ?', [$k])->orWhereRaw('LOWER(guest_email) = ?', [$k])
        ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(email) = ?', [$k])))->exists();
$motivo = function ($email, $user, $fecha) use ($norm, $compro) {
    if (blank($email) || ! filter_var(trim($email), FILTER_VALIDATE_EMAIL)) return 'sin correo';
    if (CorreosDeVentas::esInterno($email)) return 'equipo';
    if (CorreosDeVentas::dadoDeBaja($email, $user)) return 'baja';
    if ($compro($norm($email), $fecha)) return 'ya compro';
    return null;
};
$urlProducto = function ($p, $loc) use ($base) {
    $pre = $loc === 'es' ? '' : '/'.$loc;
    return $base.$pre.'/product/'.rawurlencode($p->slug).'?utm_source=email&utm_medium=cupon&utm_campaign=cupon10';
};
$loc = fn ($l) => in_array($l, ['es', 'pt', 'en'], true) ? $l : 'es';

$dest = []; $visto = []; $omit = [];
$omitir = function ($k, $m) use (&$omit, &$visto) { $visto[$k] = true; $omit[$m] = ($omit[$m] ?? 0) + 1; };

// A) Carritos perdidos del checkout (pedido creado y no pagado), últimos 10 días.
$ords = Order::query()->where('created_at', '>=', $desde)->where('payment_status', '!=', 'paid')
    ->where('status', 'cancelled')->whereNull('attention_reason')->whereNull('upsell_of_order_id')
    ->where(fn ($q) => $q->whereNull('payment_method')->orWhereNotIn('payment_method', Order::METODOS_CON_COORDINACION_MANUAL))
    ->with(['user', 'address', 'items.variant.product'])->orderByDesc('created_at')->get();
foreach ($ords as $o) {
    $e = $o->emailDelCliente(); $k = $norm($e);
    if ($k === '' || isset($visto[$k])) continue;
    $p = $o->items->map(fn ($i) => $i->variant?->product)->filter()->first();
    if (! $p) { $omitir($k, 'sin productos'); continue; }
    if ($m = $motivo($e, $o->user, $o->created_at)) { $omitir($k, $m); continue; }
    $l = $o->idioma();
    $visto[$k] = true;
    $dest[$k] = ['email' => trim($e), 'loc' => $l, 'nombre' => CorreosDeVentas::nombre($o), 'producto' => $p->traducido('name', $l),
        'url' => CorreosDeVentas::urlRetomar($o, 'cupon10'), 'baja' => CorreosDeVentas::urlBaja($o), 'fuente' => 'checkout'];
}

// B) Interés en un producto: aviso de stock, favorito o carrito con sesión iniciada.
$interes = collect();
foreach (StockAlert::with('product')->where('created_at', '>=', $desde)->orderByDesc('created_at')->get() as $a)
    if ($a->product) $interes->push(['email' => $a->email, 'user' => null, 'loc' => $a->locale, 'p' => $a->product, 'fecha' => $a->created_at, 'fuente' => 'aviso de stock']);
foreach (Favorite::with(['user', 'product'])->where('created_at', '>=', $desde)->orderByDesc('created_at')->get() as $f)
    if ($f->user && $f->product) $interes->push(['email' => $f->user->email, 'user' => $f->user, 'loc' => $f->user->locale, 'p' => $f->product, 'fecha' => $f->created_at, 'fuente' => 'favorito']);
foreach (Cart::with(['user', 'items.variant.product'])->whereNotNull('user_id')->where('updated_at', '>=', $desde)->orderByDesc('updated_at')->get() as $c) {
    $p = $c->items->map(fn ($i) => $i->variant?->product)->filter()->first();
    if ($c->user && $p) $interes->push(['email' => $c->user->email, 'user' => $c->user, 'loc' => $c->user->locale, 'p' => $p, 'fecha' => $c->updated_at, 'fuente' => 'carrito web']);
}
foreach ($interes as $i) {
    $k = $norm($i['email']);
    if ($k === '' || isset($visto[$k])) continue;
    if ($m = $motivo($i['email'], $i['user'], $i['fecha'])) { $omitir($k, $m); continue; }
    $l = $loc($i['loc']);
    $visto[$k] = true;
    $dest[$k] = ['email' => trim($i['email']), 'loc' => $l, 'nombre' => $i['user']?->first_name ? strtok(trim($i['user']->first_name), ' ') : null,
        'producto' => $i['p']->traducido('name', $l), 'url' => $urlProducto($i['p'], $l),
        'baja' => $i['user'] ? BajaDePromociones::urlPagina($i['user']) : null, 'fuente' => $i['fuente']];
}

$T = [
 'es' => ['asunto' => 'Te guardamos USD 10 de descuento', 'hola' => 'Hola', 'intro' => 'Vimos que te interesó el :p. Para que te animes, te regalamos un cupón de <b>USD 10</b> para tu compra:',
   'vale' => 'Escríbelo en el checkout. Válido hasta el <b>miércoles 9 de diciembre a las 23:59 (hora de Miami)</b>. Un solo uso.', 'boton' => 'Usar mi cupón',
   'dudas' => '¿Dudas con la talla, el envío o el pago? Responde este correo o escríbenos por WhatsApp.', 'wa' => 'Escribir por WhatsApp', 'baja' => 'No quiero recibir más correos', 'bajamail' => 'Si no quieres recibir más correos, responde BAJA.'],
 'en' => ['asunto' => 'We saved you USD 10 off', 'hola' => 'Hi', 'intro' => 'We noticed you liked the :p. Here is a <b>USD 10</b> coupon for your order:',
   'vale' => 'Enter it at checkout. Valid until <b>Wednesday, December 9 at 11:59 PM (Miami time)</b>. One use only.', 'boton' => 'Use my coupon',
   'dudas' => 'Questions about size, shipping or payment? Just reply to this email or message us on WhatsApp.', 'wa' => 'Message us on WhatsApp', 'baja' => 'Unsubscribe', 'bajamail' => 'To stop receiving emails, reply STOP.'],
 'pt' => ['asunto' => 'Guardamos USD 10 de desconto para você', 'hola' => 'Olá', 'intro' => 'Vimos que você se interessou pelo :p. Para te ajudar a decidir, damos um cupom de <b>USD 10</b> para sua compra:',
   'vale' => 'Digite no checkout. Válido até <b>quarta-feira, 9 de dezembro, às 23:59 (horário de Miami)</b>. Uso único.', 'boton' => 'Usar meu cupom',
   'dudas' => 'Dúvidas sobre tamanho, envio ou pagamento? Responda este e-mail ou fale conosco no WhatsApp.', 'wa' => 'Falar no WhatsApp', 'baja' => 'Não quero receber mais e-mails', 'bajamail' => 'Para não receber mais e-mails, responda SAIR.'],
];
$html = function ($d, $code) use ($T, $wa) {
    $t = $T[$d['loc']]; $h = fn ($s) => e($s);
    $saludo = $t['hola'].($d['nombre'] ? ' '.$h($d['nombre']) : '').',';
    $intro = str_replace(':p', '<b>'.$h($d['producto']).'</b>', $t['intro']);
    $waBtn = $wa ? '<p style="margin:16px 0 0"><a href="https://wa.me/'.$wa.'" style="color:#16a34a;font-weight:bold">'.$t['wa'].'</a></p>' : '';
    $pie = $d['baja'] ? '<a href="'.$h($d['baja']).'" style="color:#888">'.$t['baja'].'</a>' : $t['bajamail'];
    return '<!doctype html><html><body style="margin:0;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#111">'
     .'<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
     .'<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border-radius:12px"><tr><td style="padding:28px">'
     .'<p style="font-size:20px;font-weight:bold;margin:0 0 16px">FatherMotoSport</p>'
     .'<p style="font-size:16px;margin:0 0 12px">'.$saludo.'</p><p style="font-size:16px;line-height:1.5;margin:0 0 18px">'.$intro.'</p>'
     .'<p style="text-align:center;margin:0 0 18px"><span style="display:inline-block;border:2px dashed #111;border-radius:8px;padding:12px 22px;font-size:24px;font-weight:bold;letter-spacing:2px">'.$h($code).'</span></p>'
     .'<p style="font-size:14px;line-height:1.5;margin:0 0 22px;text-align:center">'.$t['vale'].'</p>'
     .'<p style="text-align:center;margin:0 0 22px"><a href="'.$h($d['url']).'" style="background:#111;color:#fff;text-decoration:none;padding:14px 28px;border-radius:8px;font-weight:bold;display:inline-block">'.$t['boton'].'</a></p>'
     .'<p style="font-size:14px;line-height:1.5;margin:0">'.$t['dudas'].'</p>'.$waBtn
     .'</td></tr></table><p style="font-size:12px;color:#888;margin:16px 0 0">FatherMotoSport · fathermotosport.com<br>'.$pie.'</p>'
     .'</td></tr></table></body></html>';
};
$mandar = function ($para, $d, $code) use ($html, $T, $ventas) {
    Mail::html($html($d, $code), function ($m) use ($para, $d, $ventas, $code, $T) {
        $m->to($para)->from($ventas, 'FatherMotoSport')->replyTo($ventas, (string) config('mail.ventas.name'))->subject($T[$d['loc']]['asunto']);
        $hd = $m->getHeaders();
        $hd->addTextHeader('List-Unsubscribe', $d['baja'] ? '<'.$d['baja'].'>, <mailto:'.$ventas.'?subject=baja>' : '<mailto:'.$ventas.'?subject=baja>');
        if ($d['baja']) $hd->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        $hd->addTextHeader('Resend-Idempotency-Key', 'cupon10:'.md5(mb_strtolower($para).$code));
    });
};

$porFuente = collect($dest)->countBy('fuente')->all();
$porIdioma = collect($dest)->countBy('loc')->all();
echo "DESTINATARIOS=".count($dest)." fuente=".json_encode($porFuente)." idioma=".json_encode($porIdioma)." omitidos=".json_encode($omit)."\n";
echo "PRODUCTOS=".json_encode(collect($dest)->countBy('producto')->sortDesc()->take(10)->all(), JSON_UNESCAPED_UNICODE)."\n";
echo "VENCE_UTC=".$vence->copy()->utc()->toDateTimeString()."\n";

if (! $ENVIAR) {
    // Vista previa: un correo de muestra a ventas@ con el primer destinatario de cada idioma (sin crear cupón).
    foreach (collect($dest)->groupBy('loc') as $l => $grupo) { $d = $grupo->first(); $d['baja'] = null; $mandar($ventas, $d, 'VUELVE10-PRUEBA'); echo "MUESTRA $l enviada a ventas@\n"; }
} else {

$ok = 0; $fallo = 0; $saltados = 0;
foreach ($dest as $k => $d) {
    $h = md5($k);
    if (isset($yaEnviados[$h])) { $saltados++; continue; }
    $c = Coupon::create(['code' => 'VUELVE10-'.strtoupper(Str::random(5)), 'type' => 'fixed', 'value' => 10, 'minimum_amount' => 0,
        'max_uses' => 1, 'used_count' => 0, 'start_date' => now(), 'end_date' => $vence, 'expires_at' => $vence, 'is_active' => true]);
    try { $mandar($d['email'], $d, $c->code); file_put_contents($registro, $h."\n", FILE_APPEND); $ok++; }
    catch (Throwable $ex) { $c->update(['is_active' => false]); $fallo++; Log::error('cupon10: fallo envio', ['error' => $ex->getMessage()]); }
    usleep(600000);
}
echo "ENVIADOS=$ok FALLIDOS=$fallo YA_ENVIADOS_ANTES=$saltados\n";
}
PHPCODE
$PHP "$TMP"; R=$?
rm -f "$TMP"
exit $R
