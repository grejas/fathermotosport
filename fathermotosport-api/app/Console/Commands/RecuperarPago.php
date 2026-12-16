<?php

namespace App\Console\Commands;

use App\Mail\RecuperarPagoMail;
use App\Models\Order;
use App\Support\CorreosDeVentas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * "Completa tu pago con tarjeta" desde ventas@ para pedidos cuyo pago no se completó
 * (Afterpay/Scalapay no aprobado o vencido, tarjeta rechazada), también si la limpieza
 * automática ya los canceló: el enlace vuelve a cargar el carrito con los mismos
 * productos. Sin cupón ni urgencia.
 *
 *   php artisan pedidos:recuperar-pago FMS-0175 --idioma=en --antes=Afterpay --ver   (solo muestra el correo)
 *   php artisan pedidos:recuperar-pago FMS-0175 --idioma=en --antes=Afterpay         (lo envía)
 *
 * No imprime correos ni datos del cliente.
 */
class RecuperarPago extends Command
{
    protected $signature = 'pedidos:recuperar-pago {pedido* : Números de pedido (FMS-0175 …)}
                            {--ver : Solo muestra el correo, no lo envía}
                            {--idioma= : es, en o pt (por defecto, el del pedido)}
                            {--antes= : Método con el que intentó pagar, para nombrarlo (p. ej. Afterpay)}
                            {--nota= : Línea opcional al inicio del correo}';

    protected $description = 'Envía desde ventas@ el enlace para completar con tarjeta un pedido que no se pagó.';

    public function handle(): int
    {
        $idioma = $this->option('idioma');
        if ($idioma !== null && Order::idiomaValido($idioma) === null) {
            $this->error('--idioma tiene que ser '.implode(', ', Order::LOCALES).'.');

            return self::FAILURE;
        }

        $fallos = 0;

        foreach ($this->argument('pedido') as $numero) {
            $order = Order::with(['items.variant.product', 'address', 'user'])->where('order_number', $numero)->first();
            $email = $order?->emailDelCliente();

            $motivo = match (true) {
                ! $order => 'no existe',
                $order->payment_status === 'paid' => 'ya está pagado',
                $order->status === 'refunded' => 'está reembolsado',
                filled($order->attention_reason) => 'está marcado para revisión',
                $order->items->isEmpty() => 'no tiene productos',
                blank($email) => 'no tiene correo',
                CorreosDeVentas::esInterno($email) => 'es un pedido interno o de prueba',
                CorreosDeVentas::dadoDeBaja($email, $order->user) => 'el cliente se dio de baja',
                default => null,
            };

            if ($motivo) {
                $this->warn("{$numero}: no se envía ({$motivo}).");
                $fallos += $order ? 0 : 1;

                continue;
            }

            $mail = new RecuperarPagoMail($order, $this->option('antes'), $this->option('nota'), $idioma);

            if ($this->option('ver')) {
                $this->line('De: '.config('mail.ventas.name').' <'.config('mail.ventas.address').'>');
                $this->line('Asunto: '.$mail->envelope()->subject);
                $this->line($mail->render());

                continue;
            }

            try {
                Mail::to($email)->send($mail);
                $this->info("{$numero}: correo enviado desde ".config('mail.ventas.address'));
            } catch (Throwable $e) {
                Log::error('Recuperar pago: falló el envío.', ['pedido' => $numero, 'error' => $e->getMessage()]);
                $this->error("{$numero}: no se pudo enviar (ver log).");
                $fallos++;
            }
        }

        return $fallos ? self::FAILURE : self::SUCCESS;
    }
}
