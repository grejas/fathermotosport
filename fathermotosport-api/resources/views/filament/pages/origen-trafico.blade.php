<x-filament-panels::page>
    @php
        $usd = fn ($v) => '$' . number_format((float) $v, 0, ',', '.');
        $pct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1, ',', '.') . ' %';
        $num = fn ($v) => number_format((int) $v, 0, ',', '.');
        $colores = [
            'Búsqueda orgánica' => '#16a34a', 'Búsqueda pagada (Google/Bing Ads)' => '#0ea5e9', 'Redes sociales' => '#db2777',
            'Redes (anuncios)' => '#f97316', 'Video (YouTube)' => '#dc2626', 'Mensajería (WhatsApp, Telegram)' => '#22c55e',
            'Correo' => '#6366f1', 'Asistentes IA (ChatGPT, Perplexity…)' => '#8b5cf6', 'Otros sitios' => '#64748b', 'Directo' => '#94a3b8',
        ];
        $nombreFuente = [
            'google' => 'Google', 'bing' => 'Bing', 'yahoo' => 'Yahoo', 'duckduckgo' => 'DuckDuckGo', 'yandex' => 'Yandex',
            'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp',
            'x' => 'X (Twitter)', 'pinterest' => 'Pinterest', 'reddit' => 'Reddit', 'threads' => 'Threads', 'linkedin' => 'LinkedIn',
            'chatgpt' => 'ChatGPT', 'perplexity' => 'Perplexity', 'gemini' => 'Gemini', 'claude' => 'Claude', 'copilot' => 'Copilot',
            'correo' => 'Correo', 'telegram' => 'Telegram', 'directo' => 'Directo', 'linktree' => 'Linktree',
        ];
    @endphp

    <style>
        .ot-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        .ot-kpi { border-radius: .75rem; padding: 1rem 1.25rem; border: 1px solid color-mix(in srgb, currentColor 12%, transparent); }
        .ot-kpi b { display: block; font-size: 1.75rem; line-height: 1.2; font-weight: 700; }
        .ot-kpi span { font-size: .8rem; opacity: .65; }
        .ot-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .ot-table th { text-align: left; font-weight: 600; font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; opacity: .6; padding: .5rem .5rem; }
        .ot-table td { padding: .55rem .5rem; border-top: 1px solid color-mix(in srgb, currentColor 10%, transparent); vertical-align: middle; }
        .ot-table td.n, .ot-table th.n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ot-bar { height: 6px; border-radius: 3px; background: color-mix(in srgb, currentColor 10%, transparent); overflow: hidden; margin-top: .3rem; min-width: 80px; }
        .ot-bar i { display: block; height: 100%; border-radius: 3px; }
        .ot-sub { font-size: .75rem; opacity: .6; }
        .ot-dot { display: inline-block; width: .6rem; height: .6rem; border-radius: 50%; margin-right: .4rem; vertical-align: middle; }
        .ot-two { display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }
        .ot-dias { display: flex; align-items: flex-end; gap: 2px; height: 90px; }
        .ot-dias div { flex: 1; background: #e11d48; border-radius: 2px 2px 0 0; min-height: 2px; opacity: .85; }
        .ot-empty { padding: 1rem 0; opacity: .6; font-size: .875rem; }
        .ot-link { display: grid; gap: .5rem; grid-template-columns: 1fr auto; align-items: center; padding: .6rem 0; border-top: 1px solid color-mix(in srgb, currentColor 10%, transparent); }
        .ot-link code { font-size: .75rem; word-break: break-all; opacity: .85; }
        .ot-input { width: 100%; border-radius: .5rem; padding: .5rem .75rem; font-size: .875rem; background: transparent; border: 1px solid color-mix(in srgb, currentColor 20%, transparent); }
        .ot-btn { border-radius: .5rem; padding: .35rem .8rem; font-size: .8rem; font-weight: 600; background: #e11d48; color: #fff; white-space: nowrap; }
    </style>

    <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between">
        <p class="ot-sub" style="max-width:52rem">
            Cada visita se cuenta una vez por sesión y se clasifica por enlace con UTM, anuncio (gclid, ttclid…) o sitio de donde vino.
            Las ventas son pedidos pagados del período, asignados al último origen que no fue “directo”.
        </p>
        <x-filament::input.wrapper style="min-width:200px">
            <x-filament::input.select wire:model.live="periodo">
                @foreach ($periodos as $valor => $nombre)
                    <option value="{{ $valor }}">{{ $nombre }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    <div class="ot-grid">
        <div class="ot-kpi"><span>Visitas</span><b>{{ $num($totalVisitas) }}</b><span>sesiones que llegaron a la tienda</span></div>
        <div class="ot-kpi"><span>Visitantes únicos</span><b>{{ $num($visitantes) }}</b><span>solo quienes aceptaron cookies</span></div>
        <div class="ot-kpi"><span>Ventas pagadas</span><b>{{ $num($ventas) }}</b><span>pedidos del período</span></div>
        <div class="ot-kpi"><span>Ingresos</span><b>{{ $usd($ingresos) }}</b><span>USD, pedidos pagados</span></div>
        <div class="ot-kpi"><span>Conversión</span><b>{{ $pct($conversion) }}</b><span>ventas ÷ visitas</span></div>
    </div>

    @if ($dias->count() > 1)
        <x-filament::section heading="Visitas por día">
            <div class="ot-dias">
                @foreach ($dias as $dia => $n)
                    <div style="height: {{ max(2, $n / $maxDia * 100) }}%" title="{{ \Illuminate\Support\Carbon::parse($dia)->format('d/m') }}: {{ $n }} visitas"></div>
                @endforeach
            </div>
            <div class="ot-sub" style="display:flex;justify-content:space-between;margin-top:.3rem">
                <span>{{ \Illuminate\Support\Carbon::parse($dias->keys()->first())->format('d/m') }}</span>
                <span>{{ \Illuminate\Support\Carbon::parse($dias->keys()->last())->format('d/m') }}</span>
            </div>
        </x-filament::section>
    @endif

    <x-filament::section heading="Por canal" description="Búsqueda, redes, video, mensajería, correo, IA, otros sitios o directo.">
        @if ($canales->isEmpty())
            <p class="ot-empty">Todavía no hay visitas registradas en este período.</p>
        @else
            <table class="ot-table">
                <thead><tr><th>Canal</th><th class="n">Visitas</th><th class="n">% del total</th><th class="n">Ventas</th><th class="n">Ingresos</th><th class="n">Conversión</th></tr></thead>
                <tbody>
                    @foreach ($canales as $f)
                        @php $color = $colores[$f['nombre']] ?? '#64748b'; @endphp
                        <tr>
                            <td>
                                <span class="ot-dot" style="background:{{ $color }}"></span>{{ $f['nombre'] }}
                                <div class="ot-bar"><i style="width:{{ $f['porcentaje'] }}%;background:{{ $color }}"></i></div>
                            </td>
                            <td class="n">{{ $num($f['visitas']) }}</td>
                            <td class="n">{{ $pct($f['porcentaje']) }}</td>
                            <td class="n">{{ $num($f['ventas']) }}</td>
                            <td class="n">{{ $usd($f['ingresos']) }}</td>
                            <td class="n">{{ $pct($f['conversion']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>

    <x-filament::section heading="Por fuente" description="Google, Bing, Instagram, TikTok, YouTube, WhatsApp, ChatGPT… y cualquier otro sitio que te enlace.">
        @if ($fuentes->isEmpty())
            <p class="ot-empty">Sin datos en este período.</p>
        @else
            <table class="ot-table">
                <thead><tr><th>Fuente</th><th>Canal</th><th class="n">Visitas</th><th class="n">% del total</th><th class="n">Ventas</th><th class="n">Ingresos</th><th class="n">Conversión</th></tr></thead>
                <tbody>
                    @foreach ($fuentes as $f)
                        <tr>
                            <td><b>{{ $nombreFuente[$f['nombre']] ?? $f['nombre'] }}</b></td>
                            <td class="ot-sub">{{ $f['detalle'] }}</td>
                            <td class="n">{{ $num($f['visitas']) }}</td>
                            <td class="n">{{ $pct($f['porcentaje']) }}</td>
                            <td class="n">{{ $num($f['ventas']) }}</td>
                            <td class="n">{{ $usd($f['ingresos']) }}</td>
                            <td class="n">{{ $pct($f['conversion']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>

    <x-filament::section heading="Por campaña (UTM)" description="Solo enlaces etiquetados con utm_campaign: usa el generador de abajo para que cada publicación o anuncio aparezca aquí.">
        @if ($campanas->isEmpty())
            <p class="ot-empty">Aún no llegó nadie con un enlace con campaña en este período.</p>
        @else
            <table class="ot-table">
                <thead><tr><th>Campaña</th><th>Fuente</th><th class="n">Visitas</th><th class="n">Ventas</th><th class="n">Ingresos</th><th class="n">Conversión</th></tr></thead>
                <tbody>
                    @foreach ($campanas as $f)
                        <tr>
                            <td><b>{{ $f['nombre'] }}</b></td>
                            <td class="ot-sub">{{ $nombreFuente[$f['detalle']] ?? $f['detalle'] }}</td>
                            <td class="n">{{ $num($f['visitas']) }}</td>
                            <td class="n">{{ $num($f['ventas']) }}</td>
                            <td class="n">{{ $usd($f['ingresos']) }}</td>
                            <td class="n">{{ $pct($f['conversion']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>

    <div class="ot-two">
        <x-filament::section heading="Páginas de entrada">
            @forelse ($landings as $ruta => $n)
                <div style="display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;font-size:.85rem">
                    <span style="word-break:break-all">{{ $ruta }}</span><b class="n">{{ $num($n) }}</b>
                </div>
            @empty
                <p class="ot-empty">Sin datos.</p>
            @endforelse
        </x-filament::section>
        <x-filament::section heading="Países y dispositivos">
            @forelse ($paises as $pais => $n)
                <div style="display:flex;justify-content:space-between;padding:.3rem 0;font-size:.85rem">
                    <span>{{ $pais }}</span><b>{{ $num($n) }}</b>
                </div>
            @empty
                <p class="ot-empty">Sin datos.</p>
            @endforelse
            @if ($dispositivos->isNotEmpty())
                <div class="ot-sub" style="margin-top:.75rem">
                    @foreach ($dispositivos as $d => $n)
                        {{ ['mobile' => 'Celular', 'desktop' => 'Computadora', 'tablet' => 'Tablet'][$d] ?? $d }}: {{ $num($n) }}@if (! $loop->last) · @endif
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    </div>

    <x-filament::section heading="Generador de enlaces con UTM"
        description="Pega estos enlaces en la bio, historias, descripciones de YouTube, anuncios y WhatsApp. Así cada clic queda registrado con su red y campaña.">
        <div x-data="{
                base: @js($urlTienda),
                ruta: '/',
                campana: '',
                enlaces: [
                    { nombre: 'Instagram · bio', s: 'instagram', m: 'social', c: 'bio' },
                    { nombre: 'Instagram · historias', s: 'instagram', m: 'social', c: 'historias' },
                    { nombre: 'Instagram · reels / posts', s: 'instagram', m: 'social', c: 'reels' },
                    { nombre: 'TikTok · bio', s: 'tiktok', m: 'social', c: 'bio' },
                    { nombre: 'TikTok · lives', s: 'tiktok', m: 'social', c: 'live' },
                    { nombre: 'YouTube · descripción', s: 'youtube', m: 'video', c: 'descripcion' },
                    { nombre: 'Facebook · publicaciones', s: 'facebook', m: 'social', c: 'posts' },
                    { nombre: 'WhatsApp · mensajes y estados', s: 'whatsapp', m: 'mensajeria', c: 'chat' },
                    { nombre: 'Correo', s: 'correo', m: 'email', c: 'newsletter' },
                    { nombre: 'Meta Ads (anuncio)', s: 'facebook', m: 'paid_social', c: 'anuncio' },
                    { nombre: 'TikTok Ads (anuncio)', s: 'tiktok', m: 'paid_social', c: 'anuncio' },
                    { nombre: 'Google Ads', s: 'google', m: 'cpc', c: 'anuncio' },
                ],
                copiado: null,
                limpio(t) { return (t || '').toString().trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); },
                url(e) {
                    let r = (this.ruta || '/').trim();
                    try { const u = new URL(r); r = u.pathname + u.search; } catch (_) {}
                    if (! r.startsWith('/')) r = '/' + r;
                    const u = new URL(this.base + r);
                    u.searchParams.set('utm_source', e.s);
                    u.searchParams.set('utm_medium', e.m);
                    u.searchParams.set('utm_campaign', this.limpio(this.campana) || e.c);
                    return u.toString();
                },
                copiar(e, i) { navigator.clipboard.writeText(this.url(e)); this.copiado = i; setTimeout(() => this.copiado = null, 1500); },
            }">
            <div class="ot-two" style="gap:1rem;margin-bottom:.75rem">
                <label class="ot-sub">Página (ruta o enlace de la tienda)
                    <input class="ot-input" x-model="ruta" placeholder="/agv-pista-gp-r-spoiler">
                </label>
                <label class="ot-sub">Campaña (opcional, p. ej. navidad-2026)
                    <input class="ot-input" x-model="campana" placeholder="se usa el nombre por defecto">
                </label>
            </div>
            <template x-for="(e, i) in enlaces" :key="i">
                <div class="ot-link">
                    <div><b x-text="e.nombre" style="font-size:.85rem"></b><br><code x-text="url(e)"></code></div>
                    <button type="button" class="ot-btn" x-on:click="copiar(e, i)" x-text="copiado === i ? 'Copiado ✓' : 'Copiar'"></button>
                </div>
            </template>
        </div>
    </x-filament::section>
</x-filament-panels::page>
