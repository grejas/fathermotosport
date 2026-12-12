<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Registra una llegada a la tienda (la manda /api/visit de la web, una por sesión). */
class VisitController extends Controller
{
    private const BOT = '/bot|crawl|spider|slurp|lighthouse|headless|facebookexternalhit|python|curl|wget/i';

    public function store(Request $request): Response
    {
        if (preg_match(self::BOT, (string) $request->userAgent()) && ! $request->filled('device')) {
            return response()->noContent();
        }

        $datos = $request->validate([
            'channel' => ['required', 'string', Rule::in(array_keys(Visit::CANALES))],
            'source' => ['required', 'string', 'max:80'],
            'medium' => ['nullable', 'string', 'max:80'],
            'campaign' => ['nullable', 'string', 'max:120'],
            'content' => ['nullable', 'string', 'max:120'],
            'term' => ['nullable', 'string', 'max:120'],
            'referrer' => ['nullable', 'string', 'max:120'],
            'landing' => ['nullable', 'string', 'max:200'],
            'click' => ['nullable', 'string', 'max:20'],
            'locale' => ['nullable', 'string', 'max:8'],
            'device' => ['nullable', Rule::in(['mobile', 'tablet', 'desktop'])],
            'country' => ['nullable', 'string', 'size:2'],
            'visitor_id' => ['nullable', 'uuid'],
            'session_id' => ['nullable', 'uuid'],
            'new_visitor' => ['nullable', 'boolean'],
        ]);

        $texto = fn (?string $v, int $max) => $v === null || trim($v) === '' ? null : mb_substr(strip_tags(trim($v)), 0, $max);

        Visit::create([
            'channel' => $datos['channel'],
            'source' => mb_strtolower($texto($datos['source'], 80) ?? 'directo'),
            'medium' => $texto($datos['medium'] ?? null, 80),
            'campaign' => $texto($datos['campaign'] ?? null, 120),
            'content' => $texto($datos['content'] ?? null, 120),
            'term' => $texto($datos['term'] ?? null, 120),
            'referrer_host' => $texto($datos['referrer'] ?? null, 120),
            'landing_path' => $texto($datos['landing'] ?? null, 200),
            'click_id_type' => $texto($datos['click'] ?? null, 20),
            'locale' => $texto($datos['locale'] ?? null, 8),
            'device' => $datos['device'] ?? null,
            'country' => isset($datos['country']) ? strtoupper($datos['country']) : null,
            'visitor_id' => $datos['visitor_id'] ?? null,
            'session_id' => $datos['session_id'] ?? null,
            'new_visitor' => $datos['new_visitor'] ?? null,
        ]);

        return response()->noContent();
    }
}
