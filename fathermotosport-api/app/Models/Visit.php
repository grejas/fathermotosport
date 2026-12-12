<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Una llegada a la tienda con su origen (ver fathermotosport-web/lib/attribution.ts). */
class Visit extends Model
{
    public const UPDATED_AT = null;

    /** Canales que manda la web → nombre en el panel. */
    public const CANALES = [
        'busqueda_organica' => 'Búsqueda orgánica',
        'busqueda_pagada' => 'Búsqueda pagada (Google/Bing Ads)',
        'redes_sociales' => 'Redes sociales',
        'redes_anuncios' => 'Redes (anuncios)',
        'video' => 'Video (YouTube)',
        'mensajeria' => 'Mensajería (WhatsApp, Telegram)',
        'email' => 'Correo',
        'ia' => 'Asistentes IA (ChatGPT, Perplexity…)',
        'referencia' => 'Otros sitios',
        'directo' => 'Directo',
    ];

    protected $fillable = [
        'visitor_id', 'session_id', 'new_visitor', 'channel', 'source', 'medium', 'campaign', 'content',
        'term', 'referrer_host', 'landing_path', 'click_id_type', 'locale', 'device', 'country',
    ];

    protected $casts = [
        'new_visitor' => 'boolean',
        'created_at' => 'datetime',
    ];

    public static function nombreCanal(?string $canal): string
    {
        return self::CANALES[$canal] ?? ($canal ?: 'Sin dato');
    }
}
