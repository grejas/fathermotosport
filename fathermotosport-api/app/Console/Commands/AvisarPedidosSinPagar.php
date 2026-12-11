<?php

namespace App\Console\Commands;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Observers\OrderPushObserver;
use App\Services\Push\AvisosDelPanel;
use App\Support\CorreosDeVentas;
use App\Support\Paises;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Contacto rápido: a los 10 min de un pedido sin pagar avisa al celular del equipo con un
 * enlace de WhatsApp al cliente y el mensaje ya escrito (un toque para enviarlo). Así cada
 * pedido pendiente recibe un mensaje en menos de 15 min, sin depender de ManyChat.
 * Un solo aviso por pedido. No imprime datos del cliente.
 */
class AvisarPedidosSinPagar extends Command
{
    protected $signature = 'pedidos:avisar-sin-pagar {--dry-run : Solo muestra qué pedidos avisaría}';

    protected $description = 'Aviso push al equipo con el WhatsApp del cliente listo para los pedidos sin pagar (10 min).';

    public const DESDE_MINUTOS = 10;

    public const HASTA_MINUTOS = 45;

    public function handle(AvisosDelPanel $avisos): int
    {
        $n = 0;

        $pedidos = Order::query()
            ->with(['address', 'user', 'items.variant.product'])
            ->where('payment_status', 'pending')
            ->where('status', 'pending')
            ->whereNull('attention_reason')
            ->whereNull('upsell_of_order_id')
            ->whereBetween('created_at', [now()->subMinutes(self::HASTA_MINUTOS), now()->subMinutes(self::DESDE_MINUTOS)])
            ->orderBy('created_at')
            ->get();

        foreach ($pedidos as $order) {
            $clave = "aviso-sin-pagar:{$order->id}";
            if (Cache::has($clave) || CorreosDeVentas::esInterno($order->emailDelCliente())) {
                continue;
            }

            $wa = self::enlaceWhatsapp($order);

            if ($this->option('dry-run')) {
                $this->line("  {$order->order_number}: avisaría".($wa ? ' (con WhatsApp)' : ' (sin teléfono válido)').'.');

                continue;
            }

            Cache::put($clave, true, now()->addDays(2));

            try {
                $avisos->enviar(
                    '⏰ '.$order->order_number.' sin pagar hace '.self::DESDE_MINUTOS.' min',
                    OrderPushObserver::resumen($order).($wa ? ' · toca para escribirle por WhatsApp' : ''),
                    $wa ?? OrderResource::getUrl('view', ['record' => $order]),
                    'sin-pagar-'.$order->id,
                );
                $n++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->info("Avisos de pedidos sin pagar: {$n}");

        return self::SUCCESS;
    }

    /** wa.me del cliente con el mensaje de recuperación ya escrito, o null sin teléfono válido. */
    public static function enlaceWhatsapp(Order $order): ?string
    {
        $pais = Paises::iso($order->address?->country ?? $order->country);
        $telefono = Paises::telefonoDesdeDireccion($order->address?->phone, $pais);
        if (! $telefono) {
            return null;
        }

        return 'https://wa.me/'.ltrim($telefono, '+').'?text='.rawurlencode(self::mensaje($order));
    }

    public static function mensaje(Order $order): string
    {
        $nombre = trim(explode(' ', trim((string) ($order->address?->full_name ?? $order->user?->full_name ?? '')))[0] ?? '');
        $producto = $order->items->first()?->variant?->product?->name;
        $mas = $order->items->count() > 1 ? ' y más' : '';
        $detalle = $producto ? " ({$producto}{$mas})" : '';
        $saludo = $nombre !== '' ? " {$nombre}" : '';

        return match ($order->idioma()) {
            'pt' => "Olá{$saludo} 👋 Aqui é a equipe da FatherMotoSport. Vimos seu pedido {$order->order_number}{$detalle} pendente de pagamento e ele está reservado para você. Conseguiu concluir o pagamento? Se teve algum problema, te ajudamos por aqui em um minuto. E se quiser total segurança, enviamos fotos reais do seu pedido ou fazemos uma videochamada. 🏍️",
            'en' => "Hi{$saludo} 👋 This is the FatherMotoSport team. We saw your order {$order->order_number}{$detalle} is waiting for payment and we're holding it for you. Were you able to complete the payment? If anything went wrong, we can help you right here in a minute. And for full peace of mind, we can send you real photos of your order or do a video call. 🏍️",
            default => "Hola{$saludo} 👋 Te escribe el equipo de FatherMotoSport. Vimos tu pedido {$order->order_number}{$detalle} pendiente de pago y lo tenemos reservado para ti. ¿Pudiste completar el pago? Si tuviste algún problema, te ayudamos por aquí en un momento. Y si quieres total seguridad, te enviamos fotos reales de tu pedido sin edición o hacemos una videollamada. 🏍️",
        };
    }
}
