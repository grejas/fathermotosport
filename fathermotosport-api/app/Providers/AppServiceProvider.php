<?php

namespace App\Providers;

use App\Models\Order;
use App\Observers\OrderPushObserver;
use App\Services\Push\WebPush;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WebPush::class, fn () => WebPush::desdeConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Aviso al celular del equipo: pedido nuevo / pedido pagado.
        Order::observe(OrderPushObserver::class);

        // Visitas: llegan todas desde los servidores de Vercel (/api/visit), así que el límite
        // va por la IP del visitante que reenvía la web, más un tope general por minuto.
        RateLimiter::for('visits', fn (Request $r) => [
            Limit::perMinute(30)->by('visita:'.($r->header('X-Visitor-Ip') ?: $r->ip())),
            Limit::perMinute(3000)->by('visitas-total'),
        ]);

        // Checkout: límites por IP del navegador (la web llama a la API directo, no por
        // Vercel). Holgados para un comprador normal; cortan bots que crean pedidos o
        // prueban códigos de cupón en masa.
        RateLimiter::for('pedidos', fn (Request $r) => Limit::perMinute(10)->by('pedidos:'.$r->ip()));
        RateLimiter::for('cupones', fn (Request $r) => Limit::perMinute(20)->by('cupones:'.$r->ip()));
        RateLimiter::for('carrito', fn (Request $r) => Limit::perMinute(60)->by('carrito:'.$r->ip()));

        // Panel instalable como app (ícono en la pantalla de inicio) + notificaciones push.
        // Se registra acá para no tocar AdminPanelProvider.
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render(<<<'HTML'
            <link rel="manifest" href="/admin.webmanifest">
            <meta name="theme-color" content="#0A0A0A">
            <meta name="mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
            <meta name="apple-mobile-web-app-title" content="FMS Admin">
            <link rel="apple-touch-icon" href="/admin-icons/apple-touch-icon.png">
            <meta name="fms-vapid" content="{{ config('services.webpush.public_key') }}">
            HTML));

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): string => '<script src="/admin-push.js?v=1" defer></script>',
        );
    }
}
