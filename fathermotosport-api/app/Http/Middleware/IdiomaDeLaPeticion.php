<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idioma de los mensajes de la API (validación del registro, avisos): la cabecera
 * X-Locale (o el parámetro ?locale=) que manda la web: es, pt o en. Sin él, español.
 */
class IdiomaDeLaPeticion
{
    public const IDIOMAS = ['es', 'pt', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(self::desde($request) ?? 'es');

        return $next($request);
    }

    /** Idioma pedido por la web, o null si no mandó uno válido. */
    public static function desde(Request $request): ?string
    {
        // La cabecera la manda el navegador; el parámetro ?locale= lo usa el servidor de
        // la web (sus fetch cacheados se distinguen por URL, no por cabecera).
        $pedido = $request->header('X-Locale') ?: $request->query('locale');
        $idioma = strtolower(substr(trim((string) $pedido), 0, 2));

        return in_array($idioma, self::IDIOMAS, true) ? $idioma : null;
    }
}
