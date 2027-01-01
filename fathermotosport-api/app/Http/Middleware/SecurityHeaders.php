<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Añade cabeceras de seguridad a todas las respuestas.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Solo HTTPS durante un año, subdominios incluidos (los navegadores la ignoran
        // si la respuesta llega por HTTP).
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        // El panel y la API no usan cámara, micrófono, ubicación, pagos del navegador ni USB.
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        // No anunciar la versión de PHP: la cabecera la pone PHP (expose_php), no Laravel.
        // public/.htaccess no se toca (lo personaliza el hosting).
        $response->headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
