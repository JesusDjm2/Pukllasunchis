@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'Reportes MINEDU — Titulación')
@section('contenido')
<link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
<style>
    .rm-wrap {
        --r-bg: #fff; --r-bg2: #f8fafc; --r-borde: #e2e8f0; --r-txt: #0f172a; --r-sub: #64748b;
        --r-azul: #2563eb; --r-azul-bg: #eff6ff; --r-verde: #059669; --r-verde-bg: #ecfdf5;
        --r-ambar: #d97706; --r-ambar-bg: #fffbeb; --r-rojo: #dc2626; --r-rojo-bg: #fef2f2;
    }
    body.dark-mode .rm-wrap {
        --r-bg: #161b22; --r-bg2: #0d1117; --r-borde: #30363d; --r-txt: #e6edf3; --r-sub: #8b949e;
        --r-azul: #60a5fa; --r-azul-bg: rgba(59,130,246,.14); --r-verde: #34d399; --r-verde-bg: rgba(16,185,129,.14);
        --r-ambar: #fbbf24; --r-ambar-bg: rgba(245,158,11,.14); --r-rojo: #f87171; --r-rojo-bg: rgba(239,68,68,.14);
    }
    body.dim-mode .rm-wrap {
        --r-bg: var(--lm-superficie, #2a2129); --r-bg2: var(--lm-superficie-2, #231b22); --r-borde: var(--lm-borde, #4a3a48);
        --r-txt: var(--lm-texto, #f3e7ef); --r-sub: var(--lm-suave, #c9b4c2);
        --r-azul: var(--lm-lavanda-claro, #d6bdf0); --r-azul-bg: var(--lm-lavanda-fondo, #352a40);
        --r-verde: var(--lm-menta, #8fd8b8); --r-verde-bg: var(--lm-menta-fondo, #22332c);
        --r-ambar: var(--lm-durazno, #f2c094); --r-ambar-bg: var(--lm-durazno-fondo, #3a2c22);
        --r-rojo: var(--lm-coral, #f4a3a0); --r-rojo-bg: var(--lm-coral-fondo, #3d2426);
    }
    body.dim-mode .rm-card.is-active .rm-card__num { background: #8f6ba8; border-color: #8f6ba8; color: #fff; }
    body.dim-mode .rm-btn-dl { background: #0e9467; color: #fff !important; }
    .rm-btn-dl--ppd { background: #2563eb !important; color: #fff !important; }
    body.dim-mode .rm-btn-dl--ppd { background: #7c5295 !important; color: #fff !important; }

    /* Barra superior de filtros */
    .rm-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1rem;
        background: var(--r-bg); border: 1px solid var(--r-borde); border-radius: 14px; padding: .75rem 1rem; margin-bottom: 1rem;
    }
    .rm-bar__left { display: flex; align-items: center; gap: .65rem; flex-wrap: wrap; }
    .rm-bar__label { font-size: .82rem; font-weight: 700; color: var(--r-sub); text-transform: uppercase; letter-spacing: .04em; margin: 0; }
    .rm-select {
        border: 1px solid var(--r-borde); background: var(--r-bg2); color: var(--r-txt);
        border-radius: 9px; padding: .35rem .75rem; font-size: .85rem; font-weight: 600;
    }
    .rm-info-pill {
        display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; color: var(--r-sub);
        background: var(--r-bg2); border: 1px solid var(--r-borde); border-radius: 999px; padding: .3rem .75rem;
    }

    /* 3 Tarjetas-pestaña selectoras */
    .rm-tabs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .9rem; margin-bottom: 1.1rem; }
    @media (max-width: 991px) { .rm-tabs { grid-template-columns: 1fr; } }

    .rm-card {
        position: relative; display: flex; flex-direction: column; justify-content: space-between;
        background: var(--r-bg); border: 1.5px solid var(--r-borde); border-radius: 16px; padding: 1rem 1.1rem;
        transition: border-color .15s ease, box-shadow .15s ease, transform .12s ease; cursor: pointer;
    }
    .rm-card:hover { border-color: var(--r-azul); transform: translateY(-1px); }
    .rm-card.is-active {
        border-color: var(--r-azul); box-shadow: 0 0 0 3px var(--r-azul-bg), 0 8px 20px rgba(15,23,42,.06);
    }
    .rm-card__head { display: flex; align-items: flex-start; justify-content: space-between; gap: .6rem; margin-bottom: .45rem; }
    .rm-card__num {
        display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 8px;
        font-size: .75rem; font-weight: 800; background: var(--r-bg2); color: var(--r-sub); border: 1px solid var(--r-borde); flex-shrink: 0;
    }
    .rm-card.is-active .rm-card__num { background: var(--r-azul); color: #fff; border-color: var(--r-azul); }
    .rm-card__audience {
        font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
        padding: .18rem .55rem; border-radius: 999px; background: var(--r-bg2); color: var(--r-sub);
    }
    .rm-card__title { font-size: .96rem; font-weight: 800; color: var(--r-txt); line-height: 1.25; margin: .25rem 0; }
    .rm-card__desc { font-size: .8rem; color: var(--r-sub); line-height: 1.35; margin-bottom: .75rem; }

    .rm-card__metrics { display: flex; align-items: baseline; justify-content: space-between; gap: .5rem; margin-bottom: .4rem; }
    .rm-card__count { font-size: 1.55rem; font-weight: 800; color: var(--r-txt); line-height: 1; font-variant-numeric: tabular-nums; }
    .rm-card__count span { font-size: .78rem; font-weight: 600; color: var(--r-sub); margin-left: .2rem; }
    .rm-card__ready { font-size: .76rem; font-weight: 600; }

    .rm-progress { height: 5px; border-radius: 999px; background: var(--r-bg2); overflow: hidden; margin-bottom: .85rem; }
    .rm-progress > span { display: block; height: 100%; border-radius: 999px; background: var(--r-verde); transition: width .25s ease; }

    .rm-card__foot { display: flex; align-items: center; justify-content: space-between; gap: .5rem; pt: .2rem; }
    .rm-card__link { font-size: .8rem; font-weight: 700; color: var(--r-azul); text-decoration: none !important; }
    .rm-btn-dl {
        display: inline-flex; align-items: center; gap: .4rem; padding: .38rem .8rem; border-radius: 9px;
        font-size: .79rem; font-weight: 700; background: var(--r-verde); color: #fff !important; text-decoration: none !important;
        border: none; transition: opacity .15s;
    }
    .rm-btn-dl:hover { opacity: .9; }

    /* Panel principal de tabla */
    .rm-panel {
        background: var(--r-bg); border: 1px solid var(--r-borde); border-radius: 16px; overflow: hidden;
        box-shadow: 0 2px 10px rgba(15,23,42,.03);
    }
    .rm-toolbar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem;
        padding: .9rem 1.1rem; border-bottom: 1px solid var(--r-borde); background: var(--r-bg);
    }
    .rm-toolbar__title { font-size: .95rem; font-weight: 800; color: var(--r-txt); margin: 0; }
    .rm-toolbar__sub { font-size: .78rem; color: var(--r-sub); margin-top: .1rem; }
    .rm-controls { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .rm-search {
        position: relative; min-width: 240px;
    }
    .rm-search i { position: absolute; left: .7rem; top: 50%; transform: translateY(-50%); color: var(--r-sub); font-size: .8rem; }
    .rm-search input {
        width: 100%; padding: .36rem .75rem .36rem 2rem; border-radius: 9px; border: 1px solid var(--r-borde);
        background: var(--r-bg2); color: var(--r-txt); font-size: .82rem;
    }
    .rm-search input:focus { outline: none; border-color: var(--r-azul); background: var(--r-bg); }

    .rm-pills { display: inline-flex; flex-wrap: wrap; gap: .3rem; }
    .rm-pill {
        border: 1px solid var(--r-borde); background: var(--r-bg2); color: var(--r-sub);
        border-radius: 999px; padding: .28rem .7rem; font-size: .76rem; font-weight: 700; cursor: pointer;
    }
    .rm-pill.is-on { background: var(--r-azul-bg); color: var(--r-azul); border-color: var(--r-azul); }

    /* Tabla limpia */
    .rm-table { width: 100%; border-collapse: collapse; font-size: .82rem; color: var(--r-txt); }
    .rm-table th {
        background: var(--r-bg2); color: var(--r-sub); font-size: .71rem; font-weight: 800;
        text-transform: uppercase; letter-spacing: .04em; padding: .65rem .8rem; border-bottom: 1px solid var(--r-borde);
        white-space: nowrap;
    }
    .rm-table td { padding: .65rem .8rem; border-bottom: 1px solid var(--r-borde); vertical-align: middle; }
    .rm-table tbody tr:hover { background: var(--r-bg2); }
    .rm-person__name { font-weight: 700; color: var(--r-txt); text-decoration: none; display: block; line-height: 1.25; }
    .rm-person__name:hover { color: var(--r-azul); text-decoration: underline; }
    .rm-person__meta { display: flex; align-items: center; gap: .4rem; margin-top: .2rem; flex-wrap: wrap; }
    .rm-dni { font-family: SFMono-Regular, Consolas, monospace; font-size: .74rem; color: var(--r-sub); background: var(--r-bg2); padding: .08rem .38rem; border-radius: 5px; border: 1px solid var(--r-borde); }
    .rm-prog { font-size: .73rem; color: var(--r-sub); font-weight: 600; }

    .rm-tt-select {
        min-width: 195px; max-width: 230px; font-size: .76rem; font-weight: 600; padding: .28rem .5rem;
        border-radius: 8px; border: 1px solid var(--r-borde); background: var(--r-bg); color: var(--r-txt);
    }
    .rm-tt-hint { font-size: .69rem; color: var(--r-sub); margin-top: .18rem; display: block; }

    .rm-clamp {
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        max-width: 300px; line-height: 1.3; font-size: .8rem;
    }

    .rm-badge {
        display: inline-flex; align-items: center; gap: .28rem; font-size: .7rem; font-weight: 700;
        padding: .16rem .5rem; border-radius: 999px; white-space: nowrap; line-height: 1.25;
    }
    .rm-badge--ok { background: var(--r-verde-bg); color: var(--r-verde); }
    .rm-badge--warn { background: var(--r-ambar-bg); color: var(--r-ambar); }
    .rm-badge--err { background: var(--r-rojo-bg); color: var(--r-rojo); }
    .rm-badge--info { background: var(--r-azul-bg); color: var(--r-azul); }
    .rm-badge--muted { background: var(--r-bg2); color: var(--r-sub); border: 1px solid var(--r-borde); }

    /* Celda Validación / Acción compacta */
    .rm-val {
        display: flex; flex-direction: column; align-items: flex-start; gap: .3rem; min-width: 158px;
    }
    .rm-val--ok {
        flex-direction: row; align-items: center; justify-content: space-between; gap: .45rem;
    }
    .rm-val__alerts { display: flex; flex-wrap: wrap; gap: .25rem; }
    .rm-val__actions { display: inline-flex; align-items: center; gap: .28rem; flex-wrap: nowrap; }
    .rm-act-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .32rem;
        height: 24px; padding: 0 .55rem; border-radius: 7px; font-size: .72rem; font-weight: 700;
        line-height: 1; text-decoration: none !important; cursor: pointer; white-space: nowrap;
        border: 1px solid var(--r-borde); background: var(--r-bg); color: var(--r-sub);
        transition: background-color .14s ease, border-color .14s ease, color .14s ease, transform .1s ease;
    }
    .rm-act-btn--icon { width: 24px; padding: 0; }
    .rm-act-btn--primary {
        background: var(--r-azul); border-color: var(--r-azul); color: #fff !important;
        box-shadow: 0 1px 2px rgba(37, 99, 235, .18);
    }
    .rm-act-btn--primary:hover { filter: brightness(1.08); transform: translateY(-1px); }
    .rm-act-btn--ghost:hover { border-color: var(--r-azul); color: var(--r-azul); background: var(--r-azul-bg); }
    .rm-act-btn--danger:hover { border-color: var(--r-rojo); color: var(--r-rojo); background: var(--r-rojo-bg); }
    body.dim-mode .rm-act-btn--primary { background: #8f6ba8; border-color: #8f6ba8; color: #fff !important; }
    .rm-col-letra {
        display: inline-block; font-family: SFMono-Regular, Consolas, monospace; font-size: .66rem;
        background: var(--r-bg); color: var(--r-azul); border: 1px solid var(--r-borde);
        border-radius: 4px; padding: 0 .3rem; margin-right: .25rem; font-weight: 800;
    }
    .rm-nowrap { white-space: nowrap; }
</style>

@php
    $resumen = function (array $filas): array {
        $total = count($filas);
        $conFaltantes = collect($filas)->filter(fn ($f) => !empty($f['alertas']))->count();
        $listos = $total - $conFaltantes;
        $pct = $total > 0 ? (int) round(($listos / $total) * 100) : 100;
        return compact('total', 'conFaltantes', 'listos', 'pct');
    };
    $r1 = $resumen($filas1);
    $r2 = $resumen($filas2);
    $r3 = $resumen($filas3);
    $r1Fid = collect($filas1)->where('modalidad', 'FID')->count();
    $r1Ppd = collect($filas1)->where('modalidad', 'PPD')->count();
    $r2Fid = collect($filas2)->where('modalidad', 'FID')->count();
    $r2Ppd = collect($filas2)->where('modalidad', 'PPD')->count();
    $puedeCompletar = \App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.completar');

    $abreviarPrograma = function (?string $p): string {
        return match ($p) {
            'EDUCACIÓN INICIAL' => 'Inicial',
            'EDUCACIÓN INICIAL INTERCULTURAL BILINGÜE' => 'Inicial EIB',
            'EDUCACIÓN PRIMARIA' => 'Primaria',
            'EDUCACIÓN PRIMARIA INTERCULTURAL BILINGÜE' => 'Primaria EIB',
            default => \Illuminate\Support\Str::limit((string) $p, 24),
        };
    };

    $formatearRd = function (?string $rd): string {
        $rd = trim((string) $rd);
        if ($rd === '') return '—';
        // Si se guardó nombre de archivo tipo "RD-111 APROB. PTI ...", extraer prefijo RD-XXX
        if (preg_match('/^(RD[-\s]*\d+(?:-\d{4})?)/i', $rd, $m)) {
            return strtoupper($m[1]);
        }
        return \Illuminate\Support\Str::limit(preg_replace('/\.pdf$/i', '', $rd), 22);
    };
@endphp

<div class="container-fluid tl rm-wrap">
    <header class="tl-hero">
        <div class="tl-hero__texto">
            <div class="tl-hero__kicker"><i class="fas fa-file-excel"></i> Oficio Múltiple N.º 00083-2026-MINEDU/VMGP-DIGEDD-DIFOID</div>
            <h1 class="tl-hero__titulo">Reportes MINEDU</h1>
            <p class="tl-hero__sub">Exportación oficial de las 3 plantillas con datos en vivo del módulo de Titulación.</p>
        </div>
        <div class="tl-hero__acciones">
            <a href="{{ route('titulacion.index') }}" class="tl-hero__btn">
                <i class="fas fa-arrow-left"></i>Volver a Titulación
            </a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Barra de corte temporal --}}
    <div class="rm-bar">
        <form method="GET" action="{{ route('titulacion.reportes-minedu.index') }}" class="rm-bar__left">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="rm-bar__label" for="rm-anio">Periodo de corte</label>
            <select id="rm-anio" name="anio" class="rm-select" onchange="this.form.submit()">
                <option value="2026" {{ $anioParam === '2026' ? 'selected' : '' }}>Año 2026 (Plazo 15/12/2026)</option>
                <option value="2025" {{ $anioParam === '2025' ? 'selected' : '' }}>Año 2025</option>
                <option value="todos" {{ $anioParam === 'todos' ? 'selected' : '' }}>Todos los registros</option>
            </select>
        </form>
        <div class="rm-info-pill">
            <i class="fas fa-shield-alt text-success"></i>
            Conserva intactas las hojas oficiales <strong>02_AYUDA</strong> y <strong>03_MAESTRO GENERAL</strong>
        </div>
    </div>

    {{-- 3 Tarjetas-pestaña --}}
    <div class="rm-tabs">
        {{-- Plantilla 1 --}}
        <div class="rm-card {{ $tab === '1' ? 'is-active' : '' }}" onclick="window.location='{{ route('titulacion.reportes-minedu.index', ['tab' => '1', 'anio' => $anioParam]) }}'">
            <div>
                <div class="rm-card__head">
                    <span class="rm-card__num">01</span>
                    <span class="rm-card__audience">Estudiantes VII–X</span>
                </div>
                <div class="rm-card__title">Proyectos de Investigación</div>
                <div class="rm-card__desc">Proyectos o propuestas en curso de estudiantes de ciclos VII, VIII, IX y X.</div>
            </div>
            <div>
                <div class="rm-card__metrics">
                    <div class="rm-card__count">{{ $r1['total'] }}<span>({{ $r1Fid }} FID)</span></div>
                    <div class="rm-card__ready {{ $r1['conFaltantes'] > 0 ? 'text-warning' : 'text-success' }}">
                        {{ $r1['listos'] }} listos · {{ $r1['conFaltantes'] }} por completar
                    </div>
                </div>
                <div class="rm-progress"><span style="width: {{ $r1['pct'] }}%"></span></div>
                <div class="rm-card__foot" onclick="event.stopPropagation()">
                    <a href="{{ route('titulacion.reportes-minedu.index', ['tab' => '1', 'anio' => $anioParam]) }}" class="rm-card__link">
                        {{ $tab === '1' ? 'Viendo ↓' : 'Ver →' }}
                    </a>
                    <div class="d-flex gap-1" style="gap:.35rem;">
                        <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 1, 'anio' => $anioParam, 'modalidad' => 'FID']) }}" class="rm-btn-dl" title="Descargar registros FID">
                            <i class="fas fa-file-excel"></i> FID ({{ $r1Fid }})
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Plantilla 2 --}}
        <div class="rm-card {{ $tab === '2' ? 'is-active' : '' }}" onclick="window.location='{{ route('titulacion.reportes-minedu.index', ['tab' => '2', 'anio' => $anioParam]) }}'">
            <div>
                <div class="rm-card__head">
                    <span class="rm-card__num">02</span>
                    <span class="rm-card__audience">Egresados y Titulados</span>
                </div>
                <div class="rm-card__title">Grado de Bachiller y Título</div>
                <div class="rm-card__desc">Egresados con trámite, sustentación o diploma de bachiller / licenciado.</div>
            </div>
            <div>
                <div class="rm-card__metrics">
                    <div class="rm-card__count">{{ $r2['total'] }}<span>({{ $r2Fid }} FID · {{ $r2Ppd }} PPD)</span></div>
                    <div class="rm-card__ready {{ $r2['conFaltantes'] > 0 ? 'text-warning' : 'text-success' }}">
                        {{ $r2['listos'] }} listos · {{ $r2['conFaltantes'] }} por completar
                    </div>
                </div>
                <div class="rm-progress"><span style="width: {{ $r2['pct'] }}%"></span></div>
                <div class="rm-card__foot" onclick="event.stopPropagation()">
                    <a href="{{ route('titulacion.reportes-minedu.index', ['tab' => '2', 'anio' => $anioParam]) }}" class="rm-card__link">
                        {{ $tab === '2' ? 'Viendo ↓' : 'Ver →' }}
                    </a>
                    <div class="d-flex gap-1" style="gap:.35rem;">
                        <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 2, 'anio' => $anioParam, 'modalidad' => 'FID']) }}" class="rm-btn-dl" title="Descargar solo registros FID">
                            <i class="fas fa-file-excel"></i> FID ({{ $r2Fid }})
                        </a>
                        <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 2, 'anio' => $anioParam, 'modalidad' => 'PPD']) }}" class="rm-btn-dl rm-btn-dl--ppd" title="Descargar solo registros PPD">
                            <i class="fas fa-file-excel"></i> PPD ({{ $r2Ppd }})
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Plantilla 3 --}}
        <div class="rm-card {{ $tab === '3' ? 'is-active' : '' }}" onclick="window.location='{{ route('titulacion.reportes-minedu.index', ['tab' => '3', 'anio' => $anioParam]) }}'">
            <div>
                <div class="rm-card__head">
                    <span class="rm-card__num">03</span>
                    <span class="rm-card__audience">Publicaciones</span>
                </div>
                <div class="rm-card__title">Investigaciones Publicadas</div>
                <div class="rm-card__desc">Artículos, libros o ponencias publicados por egresados, bachilleres o titulados.</div>
            </div>
            <div>
                <div class="rm-card__metrics">
                    <div class="rm-card__count">{{ $r3['total'] }}<span>registros</span></div>
                    <div class="rm-card__ready text-muted">
                        {{ $r3['total'] > 0 ? $r3['listos'].' completos' : 'Sin publicaciones aún' }}
                    </div>
                </div>
                <div class="rm-progress"><span style="width: {{ $r3['total'] > 0 ? $r3['pct'] : 0 }}%"></span></div>
                <div class="rm-card__foot" onclick="event.stopPropagation()">
                    <a href="{{ route('titulacion.reportes-minedu.index', ['tab' => '3', 'anio' => $anioParam]) }}" class="rm-card__link">
                        {{ $tab === '3' ? 'Viendo tabla ↓' : 'Gestionar →' }}
                    </a>
                    <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 3, 'anio' => $anioParam]) }}" class="rm-btn-dl">
                        <i class="fas fa-file-excel"></i> Exportar .xlsx
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 1: Proyectos VII-X --}}
    @if ($tab === '1')
        <div class="rm-panel">
            <div class="rm-toolbar">
                <div>
                    <h2 class="rm-toolbar__title">Plantilla 1 — Proyectos de Investigación (Ciclos VII–X)</h2>
                    <div class="rm-toolbar__sub">Mostrando <span id="rm-visibles">{{ count($filas1) }}</span> de {{ count($filas1) }} estudiantes</div>
                </div>
                <div class="rm-controls">
                    <div class="rm-pills" data-mod-group>
                        <button type="button" class="rm-pill is-on" data-mod="todas">FID + PPD</button>
                        <button type="button" class="rm-pill" data-mod="FID">FID ({{ $r1Fid }})</button>
                        <button type="button" class="rm-pill" data-mod="PPD">PPD ({{ $r1Ppd }})</button>
                    </div>
                    <div class="rm-pills" data-filter-group>
                        <button type="button" class="rm-pill is-on" data-filter="todos">Todos ({{ $r1['total'] }})</button>
                        <button type="button" class="rm-pill" data-filter="alerta">Por completar ({{ $r1['conFaltantes'] }})</button>
                        <button type="button" class="rm-pill" data-filter="listo">Listos ({{ $r1['listos'] }})</button>
                    </div>
                    <div class="rm-search">
                        <i class="fas fa-search"></i>
                        <input type="text" id="rm-search-input" placeholder="Buscar nombre, DNI, título o RD...">
                    </div>
                    @if ($puedeCompletar)
                        <button type="button" class="rm-act-btn rm-act-btn--primary" style="height:31px; padding:0 .75rem;" data-toggle="modal" data-target="#rmModalImportarFechas" data-bs-toggle="modal" data-bs-target="#rmModalImportarFechas" title="Importar fechas o sincronizar datos desde Excel">
                            <i class="fas fa-file-upload"></i><span>Sincronizar desde Excel</span>
                        </button>
                    @endif
                </div>
            </div>
            @if ($puedeCompletar && count($filas1) > 0)
                <form method="POST" action="{{ route('titulacion.reportes-minedu.completar-masivo') }}" id="rmBulkForm"
                      class="d-flex flex-wrap align-items-end px-3 py-2 border-top border-bottom bg-light" style="gap:.65rem;">
                    @csrf
                    <div>
                        <span class="small font-weight-bold d-block text-muted">Completar fecha RD PTI en lote</span>
                        <span class="small text-primary font-weight-bold" id="rmBulkCount">0 seleccionados</span>
                    </div>
                    <div>
                        <label class="small font-weight-bold mb-0 d-block" for="rmBulkFechaPti">Fecha emisión RD PTI</label>
                        <input type="date" name="fecha_pti" id="rmBulkFechaPti" class="form-control form-control-sm" required>
                    </div>
                    <div>
                        <label class="small font-weight-bold mb-0 d-block" for="rmBulkFechaFin">Fecha culminación <span class="text-muted font-weight-normal">(opcional · +2 años)</span></label>
                        <input type="date" name="fecha_vencimiento" id="rmBulkFechaFin" class="form-control form-control-sm">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary" id="rmBulkSubmit" disabled>
                        <i class="fas fa-check-double mr-1"></i>Aplicar a seleccionados
                    </button>
                </form>
            @endif
            <div class="table-responsive">
                <table class="rm-table" id="rm-data-table">
                    <thead>
                        <tr>
                            @if ($puedeCompletar)
                                <th style="width:2.2rem;">
                                    <input type="checkbox" id="rmSelectAll" title="Marcar todos los visibles"
                                           onchange="document.querySelectorAll('#rm-data-table tbody tr').forEach(function(tr){if(tr.style.display!=='none'){var cb=tr.querySelector('.rm-bulk-cb');if(cb)cb.checked=this.checked;}},this);rmActualizarConteo();">
                                </th>
                            @endif
                            <th>#</th>
                            <th>Validación / Acción</th>
                            <th>Mod.</th>
                            <th><span class="rm-col-letra">A</span>Carrera / Programa</th>
                            <th><span class="rm-col-letra">B</span>Tipo Doc</th>
                            <th><span class="rm-col-letra">C</span>N° Doc</th>
                            <th><span class="rm-col-letra">D</span>Ap. Paterno</th>
                            <th><span class="rm-col-letra">E</span>Ap. Materno</th>
                            <th><span class="rm-col-letra">F</span>Nombres</th>
                            <th><span class="rm-col-letra">G</span>Ciclo</th>
                            <th><span class="rm-col-letra">H</span>Motivo</th>
                            <th><span class="rm-col-letra">I</span>Tipo de Trabajo</th>
                            <th><span class="rm-col-letra">J</span>Título del Proyecto</th>
                            <th><span class="rm-col-letra">K</span>Modalidad</th>
                            <th><span class="rm-col-letra">L</span>¿Asesor?</th>
                            <th><span class="rm-col-letra">M</span>Docente Asesor</th>
                            <th><span class="rm-col-letra">N</span>Estado Elaboración</th>
                            <th><span class="rm-col-letra">O</span>N° RD PTI</th>
                            <th><span class="rm-col-letra">P</span>F. Emisión RD</th>
                            <th><span class="rm-col-letra">Q</span>F. Inicio</th>
                            <th><span class="rm-col-letra">R</span>F. Culminación</th>
                            <th><span class="rm-col-letra">S</span>Estado Ejecución</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas1 as $i => $f)
                            @php
                                $tieneAlerta = !empty($f['alertas']);
                                $searchBlob = mb_strtolower($f['nombre_completo'].' '.$f['celdas']['C'].' '.$f['celdas']['A'].' '.$f['celdas']['J'].' '.($f['celdas']['O'] ?? ''), 'UTF-8');
                            @endphp
                            <tr data-status="{{ $tieneAlerta ? 'alerta' : 'listo' }}" data-mod="{{ $f['modalidad'] }}" data-search="{{ $searchBlob }}">
                                @if ($puedeCompletar)
                                    <td>
                                        <input type="checkbox" name="seguimiento_ids[]" value="{{ $f['seguimiento_id'] }}" form="rmBulkForm" class="rm-bulk-cb" onchange="rmActualizarConteo()">
                                    </td>
                                @endif
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>
                                    <div class="rm-val {{ $tieneAlerta ? '' : 'rm-val--ok' }}">
                                        @if ($tieneAlerta)
                                            <div class="rm-val__alerts">
                                                @foreach ($f['alertas'] as $alerta)
                                                    <span class="rm-badge rm-badge--err"><i class="fas fa-exclamation-circle"></i> {{ $alerta }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="rm-badge rm-badge--ok"><i class="fas fa-check"></i> Listo</span>
                                        @endif
                                        <div class="rm-val__actions">
                                            @if ($puedeCompletar)
                                                <button type="button" class="rm-act-btn {{ $tieneAlerta ? 'rm-act-btn--primary' : 'rm-act-btn--ghost rm-act-btn--icon' }} js-rm-completar"
                                                    data-url="{{ route('titulacion.reportes-minedu.completar', $f['seguimiento_id']) }}"
                                                    data-plantilla="1"
                                                    data-nombre="{{ $f['nombre_completo'] }}"
                                                    data-raw='@json($f["raw"])'
                                                    title="{{ $tieneAlerta ? 'Completar datos faltantes para el Excel' : 'Editar datos para el Excel' }}">
                                                    <i class="fas fa-pen"></i>@if ($tieneAlerta)<span>Completar</span>@endif
                                                </button>
                                            @endif
                                            <a href="{{ route('titulacion.show', $f['seguimiento_id']) }}" target="_blank" rel="noopener"
                                                class="rm-act-btn rm-act-btn--ghost rm-act-btn--icon"
                                                title="Abrir ficha de titulación en nueva pestaña">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                                <td class="rm-nowrap"><span class="rm-badge {{ $f['modalidad'] === 'PPD' ? 'rm-badge--info' : 'rm-badge--muted' }}">{{ $f['modalidad'] }}</span></td>
                                <td class="rm-nowrap small">{{ $f['celdas']['A'] }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['B'] }}</td>
                                <td class="rm-nowrap"><span class="rm-dni">{{ $f['celdas']['C'] ?: 'Sin DNI' }}</span></td>
                                <td class="rm-nowrap font-weight-bold">{{ $f['celdas']['D'] ?: '—' }}</td>
                                <td class="rm-nowrap font-weight-bold">{{ $f['celdas']['E'] ?: '—' }}</td>
                                <td class="rm-nowrap">{{ $f['celdas']['F'] ?: '—' }}</td>
                                <td class="rm-nowrap"><span class="rm-badge rm-badge--info">{{ $f['celdas']['G'] }}</span></td>
                                <td class="rm-nowrap small">{{ $f['celdas']['H'] }}</td>
                                <td>
                                    @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.tipo-trabajo.actualizar'))
                                        <form method="POST" action="{{ route('titulacion.reportes-minedu.tipo-trabajo.actualizar', $f['seguimiento_id']) }}">
                                            @csrf
                                            <select name="tipo_trabajo" class="rm-tt-select" onchange="this.form.submit()">
                                                @foreach ($tiposTrabajo as $tt)
                                                    <option value="{{ $tt }}" {{ $f['celdas']['I'] === $tt ? 'selected' : '' }}>{{ $tt }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                        @if (!empty($f['tipo_trabajo_inferido']))
                                            <span class="rm-tt-hint"><i class="fas fa-magic"></i> Sugerido</span>
                                        @endif
                                    @else
                                        <span class="rm-nowrap">{{ $f['celdas']['I'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($f['celdas']['J'])
                                        <div class="rm-clamp" style="min-width:240px;" title="{{ $f['celdas']['J'] }}">{{ $f['celdas']['J'] }}</div>
                                    @else
                                        <span class="rm-badge rm-badge--err">Sin título</span>
                                    @endif
                                </td>
                                <td class="rm-nowrap"><span class="rm-badge {{ $f['celdas']['K'] === 'GRUPAL' ? 'rm-badge--ok' : 'rm-badge--muted' }}">{{ $f['celdas']['K'] }}</span></td>
                                <td class="rm-nowrap text-center">{{ $f['celdas']['L'] }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['M'] ?: '—' }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['N'] }}</td>
                                <td class="rm-nowrap">@if ($f['celdas']['O'])<span class="rm-badge rm-badge--muted">{{ $f['celdas']['O'] }}</span>@else <span class="text-muted">—</span>@endif</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['P'] ?: '—' }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['Q'] ?: '—' }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['R'] ?: '—' }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['S'] ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="22" class="text-center text-muted py-5">No hay estudiantes en ciclos VII–X con seguimiento en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 2: Grados y Títulos --}}
    @if ($tab === '2')
        <div class="rm-panel">
            <div class="rm-toolbar">
                <div>
                    <h2 class="rm-toolbar__title">Plantilla 2 — Grado de Bachiller y Título Profesional</h2>
                    <div class="rm-toolbar__sub">Mostrando <span id="rm-visibles">{{ count($filas2) }}</span> de {{ count($filas2) }} registros</div>
                </div>
                <div class="rm-controls">
                    <div class="rm-pills" data-mod-group>
                        <button type="button" class="rm-pill is-on" data-mod="todas">FID + PPD</button>
                        <button type="button" class="rm-pill" data-mod="FID">FID ({{ $r2Fid }})</button>
                        <button type="button" class="rm-pill" data-mod="PPD">PPD ({{ $r2Ppd }})</button>
                    </div>
                    @php $r2Retirados = collect($filas2)->where('retirado', true)->count(); @endphp
                    <div class="rm-pills" data-filter-group>
                        <button type="button" class="rm-pill is-on" data-filter="todos">Todos ({{ $r2['total'] }})</button>
                        <button type="button" class="rm-pill" data-filter="alerta">Por completar ({{ $r2['conFaltantes'] }})</button>
                        <button type="button" class="rm-pill" data-filter="listo">Listos ({{ $r2['listos'] }})</button>
                        @if ($r2Retirados > 0)
                            <button type="button" class="rm-pill" data-filter="retirado">Retirados ({{ $r2Retirados }})</button>
                        @endif
                    </div>
                    <div class="rm-search">
                        <i class="fas fa-search"></i>
                        <input type="text" id="rm-search-input" placeholder="Buscar nombre, DNI, programa o grado...">
                    </div>
                    @if ($puedeCompletar)
                        <button type="button" class="rm-act-btn rm-act-btn--primary" style="height:31px; padding:0 .75rem;" data-toggle="modal" data-target="#rmModalImportarFechas" data-bs-toggle="modal" data-bs-target="#rmModalImportarFechas" title="Importar fechas o sincronizar datos desde Excel">
                            <i class="fas fa-file-upload"></i><span>Sincronizar desde Excel</span>
                        </button>
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="rm-table" id="rm-data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Validación / Acción</th>
                            <th>Mod.</th>
                            <th><span class="rm-col-letra">A</span>Carrera / Programa</th>
                            <th><span class="rm-col-letra">B</span>Otra Carrera</th>
                            <th><span class="rm-col-letra">C</span>Tipo Doc</th>
                            <th><span class="rm-col-letra">D</span>N° Doc</th>
                            <th><span class="rm-col-letra">E</span>Ap. Paterno</th>
                            <th><span class="rm-col-letra">F</span>Ap. Materno</th>
                            <th><span class="rm-col-letra">G</span>Nombres</th>
                            <th><span class="rm-col-letra">H</span>Periodo Egreso</th>
                            <th><span class="rm-col-letra">I</span>Otro Periodo</th>
                            <th><span class="rm-col-letra">J</span>¿Asesoría?</th>
                            <th><span class="rm-col-letra">K</span>Docente Asesor</th>
                            <th><span class="rm-col-letra">L</span>Tipo de Trabajo</th>
                            <th><span class="rm-col-letra">M</span>¿Sustentó?</th>
                            <th><span class="rm-col-letra">N</span>¿Obtuvo?</th>
                            <th><span class="rm-col-letra">O</span>Grado / Título</th>
                            <th><span class="rm-col-letra">P</span>Fecha Diploma</th>
                            <th><span class="rm-col-letra">Q</span>Registro SUNEDU</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas2 as $i => $f)
                            @php
                                $tieneAlerta = !empty($f['alertas']);
                                $esRetirado = !empty($f['retirado']);
                                $esProcan = !empty($f['es_procan']);
                                $egresoTxt = $f['celdas']['H'] === 'OTRO' ? $f['celdas']['I'] : ($f['celdas']['H'] ?: '');
                                $searchBlob = mb_strtolower($f['nombre_completo'].' '.$f['celdas']['D'].' '.$f['celdas']['A'].' '.$egresoTxt.' '.($f['celdas']['O'] ?? '').($esRetirado ? ' retirado' : '').($esProcan ? ' procan' : ''), 'UTF-8');
                            @endphp
                            <tr data-status="{{ $tieneAlerta ? 'alerta' : 'listo' }}" data-retirado="{{ $esRetirado ? '1' : '0' }}" data-mod="{{ $f['modalidad'] }}" data-search="{{ $searchBlob }}">
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>
                                    <div class="rm-val {{ $tieneAlerta ? '' : 'rm-val--ok' }}">
                                        @if ($esProcan)
                                            <span class="rm-badge rm-badge--info" title="Bachiller en otra institución (proceso de Licenciatura)"><i class="fas fa-user-graduate"></i> PROCAN</span>
                                        @endif
                                        @if ($esRetirado)
                                            <span class="rm-badge rm-badge--err"><i class="fas fa-user-times"></i> Retirado(a)</span>
                                        @endif
                                        @if ($tieneAlerta)
                                            <div class="rm-val__alerts">
                                                @foreach ($f['alertas'] as $alerta)
                                                    <span class="rm-badge rm-badge--warn"><i class="fas fa-exclamation-triangle"></i> {{ $alerta }}</span>
                                                @endforeach
                                            </div>
                                        @elseif (! $esRetirado)
                                            <span class="rm-badge rm-badge--ok"><i class="fas fa-check"></i> Listo</span>
                                        @endif
                                        <div class="rm-val__actions">
                                            @if ($puedeCompletar)
                                                <button type="button" class="rm-act-btn {{ $tieneAlerta ? 'rm-act-btn--primary' : 'rm-act-btn--ghost rm-act-btn--icon' }} js-rm-completar"
                                                    data-url="{{ route('titulacion.reportes-minedu.completar', $f['seguimiento_id']) }}"
                                                    data-plantilla="2"
                                                    data-nombre="{{ $f['nombre_completo'] }}"
                                                    data-raw='@json($f["raw"])'
                                                    title="{{ $tieneAlerta ? 'Completar datos faltantes para el Excel' : 'Editar datos para el Excel' }}">
                                                    <i class="fas fa-pen"></i>@if ($tieneAlerta)<span>Completar</span>@endif
                                                </button>
                                            @endif
                                            <a href="{{ route('titulacion.show', $f['seguimiento_id']) }}" target="_blank" rel="noopener"
                                                class="rm-act-btn rm-act-btn--ghost rm-act-btn--icon"
                                                title="Abrir ficha de titulación en nueva pestaña">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                                <td class="rm-nowrap"><span class="rm-badge {{ $f['modalidad'] === 'PPD' ? 'rm-badge--info' : 'rm-badge--muted' }}">{{ $f['modalidad'] }}</span></td>
                                <td class="rm-nowrap small">{{ $f['celdas']['A'] }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['B'] ?: '—' }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['C'] }}</td>
                                <td class="rm-nowrap"><span class="rm-dni">{{ $f['celdas']['D'] ?: 'Sin DNI' }}</span></td>
                                <td class="rm-nowrap font-weight-bold">{{ $f['celdas']['E'] ?: '—' }}</td>
                                <td class="rm-nowrap font-weight-bold">{{ $f['celdas']['F'] ?: '—' }}</td>
                                <td class="rm-nowrap">{{ $f['celdas']['G'] ?: '—' }}</td>
                                <td class="rm-nowrap">@if ($f['celdas']['H'])<span class="rm-badge rm-badge--muted">{{ $f['celdas']['H'] }}</span>@else <span class="text-muted">—</span>@endif</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['I'] ?: '—' }}</td>
                                <td class="rm-nowrap text-center">{{ $f['celdas']['J'] }}</td>
                                <td class="rm-nowrap small">{{ $f['celdas']['K'] ?: '—' }}</td>
                                <td>
                                    @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.tipo-trabajo.actualizar'))
                                        <form method="POST" action="{{ route('titulacion.reportes-minedu.tipo-trabajo.actualizar', $f['seguimiento_id']) }}">
                                            @csrf
                                            <select name="tipo_trabajo" class="rm-tt-select" onchange="this.form.submit()">
                                                @foreach ($tiposTrabajo as $tt)
                                                    <option value="{{ $tt }}" {{ $f['celdas']['L'] === $tt ? 'selected' : '' }}>{{ $tt }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                        @if (!empty($f['tipo_trabajo_inferido']))
                                            <span class="rm-tt-hint"><i class="fas fa-magic"></i> Sugerido</span>
                                        @endif
                                    @else
                                        <span class="rm-nowrap">{{ $f['celdas']['L'] }}</span>
                                    @endif
                                </td>
                                <td class="rm-nowrap text-center">{{ $f['celdas']['M'] }}</td>
                                <td class="rm-nowrap text-center">{{ $f['celdas']['N'] }}</td>
                                <td class="rm-nowrap">
                                    @if ($f['celdas']['O'] === 'TÍTULO DE LICENCIADO EN EDUCACIÓN')
                                        <span class="rm-badge rm-badge--ok">TÍTULO DE LICENCIADO EN EDUCACIÓN</span>
                                    @elseif ($f['celdas']['O'] === 'BACHILLER EN EDUCACIÓN')
                                        <span class="rm-badge rm-badge--info">BACHILLER EN EDUCACIÓN</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="rm-nowrap small">{{ $f['celdas']['P'] ?: '—' }}</td>
                                <td class="rm-nowrap">
                                    @if ($f['celdas']['Q'] === 'REGISTRADO EN LA SUNEDU')
                                        <span class="rm-badge rm-badge--ok">REGISTRADO EN LA SUNEDU</span>
                                    @elseif ($f['celdas']['Q'])
                                        <span class="rm-badge rm-badge--warn">{{ $f['celdas']['Q'] }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="20" class="text-center text-muted py-5">No hay registros de egresados o titulados para este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 3: Publicaciones --}}
    @if ($tab === '3')
        @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.publicaciones.store'))
            <div class="rm-panel mb-3">
                <div class="rm-toolbar">
                    <div>
                        <h2 class="rm-toolbar__title">Registrar investigación publicada</h2>
                        <div class="rm-toolbar__sub">Para egresados, bachilleres o titulados que publicaron en el periodo.</div>
                    </div>
                </div>
                <div class="p-3">
                    <form method="POST" action="{{ route('titulacion.reportes-minedu.publicaciones.store') }}">
                        @csrf
                        <input type="hidden" name="anio" value="{{ $anioParam }}">
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold">Egresado / Bachiller / Titulado *</label>
                                <select name="seguimiento_id" class="form-control form-control-sm" required>
                                    <option value="">-- Seleccionar --</option>
                                    @foreach ($egresadosSelect as $eg)
                                        <option value="{{ $eg['id'] }}">{{ $eg['nombre'] }} ({{ $eg['dni'] }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold">Título de la investigación publicada *</label>
                                <input type="text" name="titulo" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold">Tipo de publicación *</label>
                                <select name="tipo_publicacion" class="form-control form-control-sm" required>
                                    @foreach ($tiposPublicacion as $tp)
                                        <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-3">
                                <label class="small font-weight-bold">Número de autores *</label>
                                <select name="numero_autores" class="form-control form-control-sm" required>
                                    @foreach ($numerosAutores as $na)
                                        <option value="{{ $na }}">{{ $na }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="small font-weight-bold">Revista o medio *</label>
                                <input type="text" name="nombre_revista" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small font-weight-bold">ISSN / ISBN *</label>
                                <input type="text" name="issn_isbn" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small font-weight-bold">Fecha publicación *</label>
                                <input type="text" name="fecha_publicacion" placeholder="dd/mm/aaaa o año" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small font-weight-bold">Año egreso / diploma</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="anio_egreso" placeholder="Egreso" class="form-control">
                                    <input type="text" name="anio_diploma" placeholder="Título" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-9 mb-0">
                                <label class="small font-weight-bold">DOI / URL de la publicación</label>
                                <input type="text" name="doi_url" class="form-control form-control-sm" placeholder="https://...">
                            </div>
                            <div class="form-group col-md-3 mb-0 text-right">
                                <button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-plus"></i> Agregar publicación</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="rm-panel">
            <div class="rm-toolbar">
                <div>
                    <h2 class="rm-toolbar__title">Plantilla 3 — Investigaciones Publicadas</h2>
                    <div class="rm-toolbar__sub">{{ count($filas3) }} publicaciones registradas</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="rm-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Autor</th>
                            <th>Título Publicado</th>
                            <th>Tipo</th>
                            <th>Revista / Medio</th>
                            <th>ISSN/ISBN</th>
                            <th>Fecha</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas3 as $i => $f)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>
                                    <div class="rm-person__name">{{ $f['nombre_completo'] }}</div>
                                    <span class="rm-dni">{{ $f['celdas']['D'] }}</span>
                                </td>
                                <td><div class="rm-clamp" title="{{ $f['celdas']['J'] }}">{{ $f['celdas']['J'] }}</div></td>
                                <td class="small">{{ $f['celdas']['K'] }}</td>
                                <td class="small">{{ $f['celdas']['M'] }}</td>
                                <td><span class="rm-dni">{{ $f['celdas']['N'] }}</span></td>
                                <td class="small">{{ $f['celdas']['O'] }}</td>
                                <td>
                                    @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.publicaciones.destroy'))
                                        <form method="POST" action="{{ route('titulacion.reportes-minedu.publicaciones.destroy', $f['id']) }}" onsubmit="return confirm('¿Eliminar publicación?')">
                                            @csrf @method('DELETE')
                                            <button class="rm-act-btn rm-act-btn--danger rm-act-btn--icon" title="Eliminar publicación"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-5">No hay publicaciones registradas para este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@if ($puedeCompletar)
<div class="modal fade" id="rmModalCompletar" tabindex="-1" role="dialog" aria-labelledby="rmModalCompletarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" id="rmFormCompletar" class="modal-content">
            @csrf
            <input type="hidden" name="plantilla" id="rmCompPlantilla" value="1">
            <input type="hidden" name="tipo_diploma" id="rmCompTipoDiploma" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="rmModalCompletarLabel">Completar datos — <span id="rmCompNombre"></span></h5>
                <button type="button" class="close btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-2">
                    <label class="small font-weight-bold mb-1">DNI / Documento</label>
                    <input type="text" name="dni" id="rmCompDni" class="form-control form-control-sm" maxlength="20" placeholder="8 dígitos">
                </div>
                <div id="rmCompCamposP1">
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold mb-1">Título del proyecto / investigación</label>
                        <textarea name="titulo" id="rmCompTitulo" rows="3" class="form-control form-control-sm" maxlength="1000"></textarea>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold mb-1">N° de RD de aprobación del PTI</label>
                        <input type="text" name="rd_pti" id="rmCompRdPti" class="form-control form-control-sm" maxlength="120" placeholder="Ej.: RD-111-2026">
                    </div>
                    <div class="row">
                        <div class="col-sm-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Fecha aprobación PTI (Emisión RD / Inicio)</label>
                            <input type="date" name="fecha_pti" id="rmCompFechaPti" class="form-control form-control-sm">
                        </div>
                        <div class="col-sm-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Fecha vencimiento de aprobación PTI</label>
                            <input type="date" name="fecha_vencimiento" id="rmCompFechaVenc" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div id="rmCompCamposP2" style="display:none;">
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold mb-1">Periodo de egreso</label>
                        <input type="text" name="periodo_estudios" id="rmCompPeriodo" list="rmPeriodosLista" class="form-control form-control-sm" maxlength="30" placeholder="Ej.: 2024 I, 2025 II, 2026 I…">
                        <datalist id="rmPeriodosLista">
                            <option value="2024 I"><option value="2024 II">
                            <option value="2025 I"><option value="2025 II">
                            <option value="2026 I"><option value="2026 II">
                            <option value="2023 II"><option value="2023 I">
                            <option value="2022 II"><option value="2022 I">
                        </datalist>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold mb-1">Fecha de diploma (Bachiller / Licenciado)</label>
                        <input type="date" name="fecha_diploma" id="rmCompFechaDip" class="form-control form-control-sm">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i>Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="rmModalImportarFechas" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-file-excel mr-1 text-success"></i> Importar datos desde Excel</h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('titulacion.reportes-minedu.importar-fechas') }}" enctype="multipart/form-data" class="pb-3 mb-3 border-bottom">
                    @csrf
                    <input type="hidden" name="anio" value="{{ $anioParam }}">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="font-weight-bold small mb-1">1. Fechas de diploma (Plantilla 2 — FID / PPD)</div>
                    <p class="small text-muted mb-2">
                        Lee columnas <strong>D (DNI)</strong>, <strong>O (Grado/Título)</strong> y <strong>P (Fecha de obtención)</strong>.
                    </p>
                    <div class="d-flex align-items-center" style="gap:.5rem;">
                        <input type="file" name="archivos[]" accept=".xlsx,.xls" multiple required class="form-control form-control-sm">
                        <button type="submit" class="btn btn-sm btn-primary text-nowrap"><i class="fas fa-upload mr-1"></i>Importar</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('titulacion.reportes-minedu.importar-ppd-general') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="anio" value="{{ $anioParam }}">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="font-weight-bold small mb-1">2. Sincronizar desde "Archivo Investigaciones" o "Cuadro de exposiciones"</div>
                    <p class="small text-muted mb-2">
                        Acepta ambos libros Excel y completa solo los campos vacíos: fechas de PTI (EXP FID/PPD), exposición, sustentación, periodo de egreso, teléfono, título, asesor, RD, repositorio y SUNEDU.
                    </p>
                    <div class="d-flex align-items-center" style="gap:.5rem;">
                        <input type="file" name="archivo" accept=".xlsx,.xls" required class="form-control form-control-sm">
                        <button type="submit" class="btn btn-sm btn-success text-nowrap"><i class="fas fa-upload mr-1"></i>Completar</button>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endif

<script>
function rmActualizarConteo() {
    var cbs = document.querySelectorAll('.rm-bulk-cb:checked');
    var lbl = document.getElementById('rmBulkCount');
    var btn = document.getElementById('rmBulkSubmit');
    if (lbl) lbl.textContent = cbs.length + ' seleccionado' + (cbs.length === 1 ? '' : 's');
    if (btn) btn.disabled = cbs.length === 0;
}
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-rm-completar').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = document.getElementById('rmFormCompletar');
            if (!form) return;
            const p = btn.dataset.plantilla;
            const raw = JSON.parse(btn.dataset.raw || '{}');
            form.action = btn.dataset.url;
            document.getElementById('rmCompPlantilla').value = p;
            document.getElementById('rmCompNombre').textContent = btn.dataset.nombre || '';
            document.getElementById('rmCompDni').value = raw.dni || '';

            const p1 = document.getElementById('rmCompCamposP1');
            const p2 = document.getElementById('rmCompCamposP2');
            if (p === '1') {
                p1.style.display = ''; p2.style.display = 'none';
                document.getElementById('rmCompTipoDiploma').value = '';
                document.getElementById('rmCompTitulo').value = raw.titulo || '';
                document.getElementById('rmCompRdPti').value = raw.rd_pti || '';
                document.getElementById('rmCompFechaPti').value = raw.fecha_pti || '';
                document.getElementById('rmCompFechaVenc').value = raw.fecha_vencimiento || '';
            } else {
                p1.style.display = 'none'; p2.style.display = '';
                document.getElementById('rmCompTipoDiploma').value = raw.tipo_diploma || '';
                document.getElementById('rmCompPeriodo').value = raw.periodo_estudios || '';
                document.getElementById('rmCompFechaDip').value = raw.fecha_diploma || '';
            }
            if (window.jQuery && jQuery.fn.modal) {
                jQuery('#rmModalCompletar').modal('show');
            } else if (window.bootstrap?.Modal) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('rmModalCompletar')).show();
            }
        });
    });

    const table = document.getElementById('rm-data-table');
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('tbody tr[data-status]'));
    const searchInput = document.getElementById('rm-search-input');
    const pills = Array.from(document.querySelectorAll('[data-filter-group] .rm-pill'));
    const modPills = Array.from(document.querySelectorAll('[data-mod-group] .rm-pill'));
    const counter = document.getElementById('rm-visibles');
    let activeFilter = 'todos';
    let activeMod = 'todas';

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        let visible = 0;
        rows.forEach(tr => {
            const matchStatus = activeFilter === 'todos'
                || (activeFilter === 'retirado' ? tr.dataset.retirado === '1' : tr.dataset.status === activeFilter);
            const matchMod = activeMod === 'todas' || !tr.dataset.mod || tr.dataset.mod === activeMod;
            const matchText = !q || (tr.dataset.search || '').includes(q);
            const show = matchStatus && matchMod && matchText;
            tr.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (counter) counter.textContent = visible;
    }

    pills.forEach(btn => {
        btn.addEventListener('click', () => {
            pills.forEach(b => b.classList.remove('is-on'));
            btn.classList.add('is-on');
            activeFilter = btn.dataset.filter;
            applyFilter();
        });
    });

    modPills.forEach(btn => {
        btn.addEventListener('click', () => {
            modPills.forEach(b => b.classList.remove('is-on'));
            btn.classList.add('is-on');
            activeMod = btn.dataset.mod;
            applyFilter();
        });
    });

    searchInput?.addEventListener('input', applyFilter);
});
</script>
@endsection
