<?php

namespace App\Console\Commands;

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Push\AvisosDelPanel;
use Illuminate\Console\Command;

class PushProbar extends Command
{
    protected $signature = 'push:probar {email? : Solo a este usuario (por defecto, a todos los dispositivos activados)}';

    protected $description = 'Envía una notificación de prueba al celular del personal';

    public function handle(AvisosDelPanel $avisos): int
    {
        $usuario = null;
        if ($email = $this->argument('email')) {
            $usuario = User::where('email', $email)->first();
            if (! $usuario) {
                $this->error('No existe ese usuario');

                return self::FAILURE;
            }
        }

        $this->line('Dispositivos activados: '.PushSubscription::count());
        $n = $avisos->enviar('🏍️ FatherMotoSport', 'Prueba de notificaciones del panel ✓', url('/admin'), 'prueba', $usuario?->id);
        $this->info("Entregadas: {$n}");

        return self::SUCCESS;
    }
}
