<?php

use App\Http\Controllers\Media\VarianteDeImagenController;
use App\Http\Controllers\Panel\FotoDeResenaController;
use App\Services\WhatsApp\RecuperacionWhatsapp;
use App\Support\CorreosDeVentas;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Botón «Retomar mi pedido» del WhatsApp de recuperación: el código lleva el id del
// pedido y una huella de su token (ver RecuperacionWhatsapp). Lleva al carrito
// reconstruido con la etiqueta de origen whatsapp; un código inválido va a la tienda.
Route::get('/r/{codigo}', function (string $codigo) {
    $order = RecuperacionWhatsapp::pedidoDelCodigo($codigo);
    if (! $order) {
        return redirect()->away(rtrim((string) config('app.frontend_url'), '/'));
    }
    $url = str_replace('utm_source=email', 'utm_source=whatsapp', CorreosDeVentas::urlRetomar($order, 'recuperacion-whatsapp'));

    return redirect()->away($url);
})->where('codigo', '[0-9a-f\\-]{49}')->name('whatsapp.retomar');

// Fotos de reseñas para el panel (incluidas las pendientes, que no son públicas).
Route::get('/panel/resenas/fotos/{foto}/{variante}', FotoDeResenaController::class)
    ->whereIn('variante', ['grande', 'miniatura'])
    ->name('panel.resenas.foto');

// Imágenes livianas (WebP al ancho pedido). Solo la primera vez pasa por acá: después el
// archivo existe en public/storage/v/... y lo sirve Apache. Sin sesión ni cookies, para
// que la respuesta se pueda cachear.
Route::get('/storage/v/{ancho}/{ruta}', VarianteDeImagenController::class)
    ->where(['ancho' => '[0-9]+', 'ruta' => '.+'])
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->name('imagen.variante');

// Notificaciones al celular del personal (botón «Activar» del panel). Sesión del panel + CSRF.
Route::middleware('auth')->prefix('admin/push')->group(function () {
    Route::post('/suscribir', [\App\Http\Controllers\Panel\SuscripcionPushController::class, 'guardar'])
        ->middleware('throttle:20,1')
        ->name('panel.push.suscribir');
    Route::post('/probar', [\App\Http\Controllers\Panel\SuscripcionPushController::class, 'probar'])
        ->middleware('throttle:6,1')
        ->name('panel.push.probar');
    Route::post('/baja', [\App\Http\Controllers\Panel\SuscripcionPushController::class, 'borrar'])
        ->name('panel.push.baja');
});
