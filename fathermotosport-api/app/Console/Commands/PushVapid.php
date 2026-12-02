<?php

namespace App\Console\Commands;

use App\Services\Push\WebPush;
use Illuminate\Console\Command;

/**
 * Genera las claves VAPID de las notificaciones del panel.
 * Con --write las agrega al .env solo si todavía no existen (nunca pisa las actuales,
 * porque cambiarlas invalida los dispositivos ya activados).
 */
class PushVapid extends Command
{
    protected $signature = 'push:vapid {--write : Guardar en .env si faltan}';

    protected $description = 'Genera las claves VAPID para las notificaciones push del panel';

    public function handle(): int
    {
        $env = base_path('.env');
        $contenido = is_file($env) ? (string) file_get_contents($env) : '';

        if (preg_match('/^VAPID_PUBLIC_KEY=\S+/m', $contenido) && preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $contenido)) {
            $this->info('Las claves VAPID ya están en .env (no se tocan).');

            return self::SUCCESS;
        }

        $claves = WebPush::generarClaves();

        if (! $this->option('write')) {
            $this->line('VAPID_PUBLIC_KEY='.$claves['public']);
            $this->line('VAPID_PRIVATE_KEY='.$claves['private']);

            return self::SUCCESS;
        }

        if (! is_writable($env)) {
            $this->error('No se puede escribir .env');

            return self::FAILURE;
        }

        // Quita líneas vacías previas de estas variables y agrega las nuevas.
        $contenido = preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=\s*$/m', '', $contenido);
        $contenido = rtrim($contenido)."\n\n# Notificaciones push del panel\n"
            .'VAPID_PUBLIC_KEY='.$claves['public']."\n"
            .'VAPID_PRIVATE_KEY='.$claves['private']."\n";
        if (! preg_match('/^VAPID_SUBJECT=/m', $contenido)) {
            $contenido .= "VAPID_SUBJECT=mailto:ventas@fathermotosport.com\n";
        }

        file_put_contents($env, $contenido);
        $this->info('Claves VAPID guardadas en .env');

        return self::SUCCESS;
    }
}
