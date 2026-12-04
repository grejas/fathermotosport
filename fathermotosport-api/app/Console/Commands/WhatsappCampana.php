<?php

namespace App\Console\Commands;

use App\Models\WhatsappEnvio;
use App\Services\WhatsApp\CampanaWhatsapp;
use Illuminate\Console\Command;
use Throwable;

/**
 * Campaña por WhatsApp (Cloud API) a los contactos del popup con consentimiento.
 *   php artisan whatsapp:campana navidad20 --plantillas      crea en Meta las plantillas que falten y muestra su estado
 *   php artisan whatsapp:campana navidad20 --simular         cuenta a quién le llegaría, sin enviar
 *   php artisan whatsapp:campana navidad20 --limite=50       envía (solo idiomas con plantilla aprobada)
 * La salida solo tiene conteos: nunca números ni correos.
 */
class WhatsappCampana extends Command
{
    protected $signature = 'whatsapp:campana {campana} {--plantillas} {--simular} {--limite=50}';

    protected $description = 'Envía una campaña de WhatsApp (plantilla de Meta) a los contactos del popup con consentimiento.';

    public function handle(CampanaWhatsapp $wa): int
    {
        $clave = (string) $this->argument('campana');

        try {
            $wa->campana($clave);
            if (! $wa->configurado() && ! $this->option('simular')) {
                $this->error('Faltan WHATSAPP_TOKEN, WHATSAPP_PHONE_ID o WHATSAPP_WABA_ID en el .env.');

                return self::FAILURE;
            }

            if ($this->option('plantillas')) {
                foreach ($wa->crearPlantillas($clave) as $idioma => $r) {
                    $this->line("crear $idioma: $r");
                }
                foreach ($wa->estadoPlantilla($clave) as $idioma => $e) {
                    $this->line("plantilla $idioma: ".($e ?? 'no existe'));
                }

                return self::SUCCESS;
            }

            $r = $wa->enviar($clave, max(1, (int) $this->option('limite')), (bool) $this->option('simular'));
            $modo = $this->option('simular') ? 'SIMULACIÓN' : 'ENVÍO';
            $idiomas = collect($r['por_idioma'])->map(fn ($n, $i) => "$i=$n")->implode(' ');
            $this->info("$modo $clave · pendientes antes: {$r['pendientes']} · enviados: {$r['enviados']} · fallidos: {$r['fallidos']} · sin plantilla aprobada: {$r['sin_plantilla']} · $idiomas");
            $this->line('Total enviados en la campaña: '.WhatsappEnvio::where('campana', $clave)->where('estado', 'enviado')->count());
            $errores = WhatsappEnvio::where('campana', $clave)->where('estado', 'fallido')
                ->selectRaw('error, count(*) n')->groupBy('error')->pluck('n', 'error');
            foreach ($errores as $e => $n) {
                $this->line("fallo ($n): $e");
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
