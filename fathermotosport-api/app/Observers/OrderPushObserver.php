<?php

namespace App\Observers;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Services\Push\AvisosDelPanel;
use Throwable;

/**
 * Avisos al celular del equipo: pedido nuevo y pedido pagado.
 * Se envían después de responder al cliente, para no demorar el checkout.
 */
class OrderPushObserver
{
    public function created(Order $order): void
    {
        $this->despues($order->id, 'nuevo');
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('payment_status') && $order->payment_status === 'paid') {
            $this->despues($order->id, 'pagado');
        }
    }

    private function despues(string $id, string $tipo): void
    {
        dispatch(function () use ($id, $tipo) {
            OrderPushObserver::avisar($id, $tipo);
        })->afterResponse();
    }

    public static function avisar(string $id, string $tipo): int
    {
        try {
            $p = Order::with(['user', 'address'])->find($id);
            if (! $p) {
                return 0;
            }

            [$titulo, $texto] = $tipo === 'pagado'
                ? ['💰 Pedido '.$p->order_number.' pagado', self::resumen($p).($p->payment_method ? ' · '.$p->payment_method : '')]
                : ['🛒 Nuevo pedido '.$p->order_number, self::resumen($p).($p->payment_status === 'paid' ? ' · ya pagado' : ' · pago pendiente')];

            return app(AvisosDelPanel::class)->enviar(
                $titulo,
                $texto,
                OrderResource::getUrl('view', ['record' => $p]),
                'pedido-'.$p->id,
            );
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    public static function resumen(Order $p): string
    {
        $cliente = $p->address?->full_name
            ?: $p->user?->full_name
            ?: $p->guest_email
            ?: 'Cliente';

        return trim($cliente).' · $'.number_format((float) $p->total, 2).($p->country ? ' · '.$p->country : '');
    }
}
