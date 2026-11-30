<?php

namespace App\Console\Commands;

use App\Mail\UltimoDiaCheckoutMail;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Black Week 2026 · último día. Un único correo desde ventas@ a cada persona que llegó al
 * checkout desde el 23-nov y no pagó ningún pedido. Se elige su pedido más reciente.
 * Excluye: correos internos o de prueba, quien pagó otro pedido, bajas y rebotes.
 *
 *   php artisan ventas:ultimo-dia-checkout            (solo cuenta, no envía; no imprime datos personales)
 *   php artisan ventas:ultimo-dia-checkout --enviar   (envía; una sola vez por correo)
 */
class UltimoDiaCheckout extends Command
{
    protected $signature = 'ventas:ultimo-dia-checkout {--enviar : Envía los correos (sin esto solo cuenta)} {--desde=2026-11-23 : Primer día (hora de La Paz)}';

    protected $description = 'Black Week: correo de último día desde ventas@ a quien no completó el pago.';

    private const INTERNOS = ['fathermotosport', 'fathersonimport', 'gersonrejas', 'example', 'test'];

    public function handle(): int
    {
        $desde = Carbon::parse($this->option('desde').' 00:00', 'America/La_Paz')->utc();
        $mail = fn (Order $o) => strtolower(trim((string) $o->emailDelCliente()));

        $base = Order::where('created_at', '>=', $desde)->whereNull('upsell_of_order_id')->with('user');
        $pagaron = (clone $base)->where('payment_status', 'paid')->get()->map($mail)->filter()->unique();

        $porPersona = (clone $base)->where('payment_status', '!=', 'paid')->whereNull('attention_reason')
            ->orderByDesc('created_at')->get()
            ->filter(fn ($o) => $mail($o) !== '')
            ->groupBy($mail)
            ->map->first()
            ->reject(fn ($o, $e) => $pagaron->contains($e) || collect(self::INTERNOS)->contains(fn ($i) => str_contains($e, $i)));

        $bloqueados = User::whereIn('email', $porPersona->keys())
            ->where(fn ($q) => $q->whereNotNull('promo_unsubscribed_at')->orWhereNotNull('email_bounced_at'))
            ->pluck('email')->map(fn ($e) => strtolower($e));
        $destino = $porPersona->reject(fn ($o, $e) => $bloqueados->contains($e) || Cache::has($this->clave($e)));

        $vivos = $destino->filter(fn ($o) => (new UltimoDiaCheckoutMail($o))->vivo())->count();
        $this->info('Personas: '.$destino->count()." (pedido vivo: {$vivos} · vencido: ".($destino->count() - $vivos).') · excluidas por baja/rebote: '.$bloqueados->count());

        if (! $this->option('enviar')) {
            $this->comment('Modo cuenta: no se envió nada. Para enviar: --enviar');

            return self::SUCCESS;
        }

        $enviados = 0;
        foreach ($destino as $email => $order) {
            if (! Cache::add($this->clave($email), now()->toIso8601String(), now()->addDays(30))) {
                continue;
            }
            try {
                Mail::to($email)->send(new UltimoDiaCheckoutMail($order));
                $enviados++;
            } catch (Throwable $e) {
                Cache::forget($this->clave($email));
                Log::error('Último día checkout: falló el envío.', ['pedido' => $order->order_number, 'error' => $e->getMessage()]);
                $this->warn("  {$order->order_number}: falló el envío.");
            }
        }
        $this->info("Enviados desde ".config('mail.ventas.address').": {$enviados}");

        return self::SUCCESS;
    }

    private function clave(string $email): string
    {
        return 'bw2026-ultimo-dia:'.sha1($email);
    }
}
