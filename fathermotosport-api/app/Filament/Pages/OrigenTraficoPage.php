<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\Visit;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * De dónde llega la gente a la tienda y qué origen vende: Google, Bing, Instagram, TikTok,
 * YouTube, WhatsApp, anuncios, correo, asistentes IA, otros sitios o directo.
 *
 * Visitas: tabla visits (una por sesión, la manda la web). Ventas: pedidos pagados con su
 * origen guardado en orders.attribution (último origen que no fue "directo").
 * Abajo, un generador de enlaces con UTM para cada red.
 */
class OrigenTraficoPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Origen del tráfico';

    protected static ?string $title = 'Origen del tráfico';

    protected static ?string $slug = 'origen-trafico';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.origen-trafico';

    public const PERIODOS = ['hoy' => 'Hoy', '7' => 'Últimos 7 días', '30' => 'Últimos 30 días', '90' => 'Últimos 90 días'];

    public string $periodo = '30';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    private function desde(): Carbon
    {
        return $this->periodo === 'hoy'
            ? now()->startOfDay()
            : now()->subDays((int) ($this->periodo ?: 30))->startOfDay();
    }

    /** Fuente y canal de un pedido (también los pedidos de antes, que solo tenían UTM). */
    public static function origenDePedido(?array $a): array
    {
        $a = $a ?? [];
        $fuente = $a['source'] ?? $a['utm_source'] ?? null;
        $canal = $a['channel'] ?? null;
        if (! $fuente) {
            if (isset($a['gclid'])) {
                [$fuente, $canal] = ['google', 'busqueda_pagada'];
            } elseif (isset($a['ttclid'])) {
                [$fuente, $canal] = ['tiktok', 'redes_anuncios'];
            } elseif (isset($a['fbclid'])) {
                [$fuente, $canal] = ['facebook', 'redes_sociales'];
            } else {
                [$fuente, $canal] = ['directo', 'directo'];
            }
        }
        $fuente = mb_strtolower($fuente);
        if (! $canal) {
            $canal = match (true) {
                in_array($fuente, ['google', 'bing', 'yahoo', 'duckduckgo'], true) => 'busqueda_organica',
                in_array($fuente, ['youtube'], true) => 'video',
                in_array($fuente, ['whatsapp', 'telegram'], true) => 'mensajeria',
                in_array($fuente, ['email', 'correo', 'newsletter'], true) => 'email',
                (bool) preg_match('/instagram|facebook|meta|tiktok|pinterest|reddit|threads|linkedin|^x$|twitter/', $fuente) => 'redes_sociales',
                default => 'referencia',
            };
        }

        return ['fuente' => $fuente, 'canal' => $canal, 'campana' => $a['utm_campaign'] ?? null];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $desde = $this->desde();
        $visitas = Visit::query()->where('created_at', '>=', $desde);

        $totalVisitas = (clone $visitas)->count();
        $visitantes = (clone $visitas)->whereNotNull('visitor_id')->distinct()->count('visitor_id');

        $pedidos = Order::query()->where('payment_status', 'paid')->where('created_at', '>=', $desde)
            ->get(['id', 'total', 'attribution'])
            ->map(fn (Order $o) => self::origenDePedido($o->attribution) + ['total' => (float) $o->total]);

        $ventas = $pedidos->count();
        $ingresos = $pedidos->sum('total');

        $porCanalVisitas = (clone $visitas)->selectRaw('channel as k, count(*) as n')->groupBy('channel')->pluck('n', 'k');
        $porFuenteVisitas = (clone $visitas)->selectRaw('channel, source as k, count(*) as n')->groupBy('channel', 'source')->get();
        $porCampanaVisitas = (clone $visitas)->whereNotNull('campaign')->selectRaw('source, campaign as k, count(*) as n')
            ->groupBy('source', 'campaign')->orderByDesc('n')->limit(25)->get();

        $canales = collect(Visit::CANALES)->map(fn ($nombre, $canal) => $this->fila(
            $nombre, (int) ($porCanalVisitas[$canal] ?? 0), $pedidos->where('canal', $canal), $totalVisitas
        ))->filter(fn ($f) => $f['visitas'] || $f['ventas'])->sortByDesc('visitas')->values();

        $fuentes = $porFuenteVisitas->groupBy('k')->map(fn (Collection $g, $fuente) => $this->fila(
            $fuente, (int) $g->sum('n'), $pedidos->where('fuente', $fuente), $totalVisitas,
            Visit::nombreCanal($g->sortByDesc('n')->first()->channel)
        ));
        // Fuentes con ventas pero sin visitas registradas (pedidos de antes del sistema).
        foreach ($pedidos->groupBy('fuente') as $fuente => $g) {
            if (! $fuentes->has($fuente)) {
                $fuentes[$fuente] = $this->fila($fuente, 0, $g, $totalVisitas, Visit::nombreCanal($g->first()['canal']));
            }
        }
        $fuentes = $fuentes->sortByDesc(fn ($f) => [$f['visitas'], $f['ingresos']])->values();

        $campanas = $porCampanaVisitas->map(fn ($r) => $this->fila(
            $r->k, (int) $r->n, $pedidos->where('campana', $r->k), $totalVisitas, $r->source
        ));

        $top = fn (string $col) => (clone $visitas)->whereNotNull($col)->selectRaw("$col as k, count(*) as n")
            ->groupBy($col)->orderByDesc('n')->limit(12)->pluck('n', 'k');

        $dias = (clone $visitas)->selectRaw('date(created_at) as d, count(*) as n')->groupBy('d')->orderBy('d')->pluck('n', 'd');

        return [
            'periodos' => self::PERIODOS,
            'totalVisitas' => $totalVisitas,
            'visitantes' => $visitantes,
            'ventas' => $ventas,
            'ingresos' => $ingresos,
            'conversion' => $totalVisitas ? $ventas / $totalVisitas * 100 : null,
            'canales' => $canales,
            'fuentes' => $fuentes,
            'campanas' => $campanas,
            'landings' => $top('landing_path'),
            'paises' => $top('country'),
            'dispositivos' => $top('device'),
            'dias' => $dias,
            'maxDia' => max(1, (int) $dias->max()),
            'urlTienda' => 'https://www.fathermotosport.com',
        ];
    }

    /** @return array<string, mixed> */
    private function fila(string $nombre, int $visitas, Collection $pedidos, int $total, ?string $detalle = null): array
    {
        $ventas = $pedidos->count();

        return [
            'nombre' => $nombre,
            'detalle' => $detalle,
            'visitas' => $visitas,
            'porcentaje' => $total ? $visitas / $total * 100 : 0,
            'ventas' => $ventas,
            'ingresos' => (float) $pedidos->sum('total'),
            'conversion' => $visitas ? $ventas / $visitas * 100 : null,
        ];
    }
}
