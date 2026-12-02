<?php

namespace App\Filament\Widgets;

use App\Services\Push\WebPush;
use Filament\Widgets\Widget;

/**
 * Tarjeta del escritorio para activar las notificaciones de pedidos en este dispositivo.
 */
class NotificacionesCelularWidget extends Widget
{
    protected static string $view = 'filament.widgets.notificaciones-celular';

    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    protected function getViewData(): array
    {
        return ['configurado' => WebPush::desdeConfig()->configurado()];
    }
}
