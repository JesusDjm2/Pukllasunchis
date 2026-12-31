@php
    $__u = auth()->user();
    $__layout = $__u && $__u->hasRole("admin")
        ? "layouts.admin"
        : ($__u && $__u->hasRole("docente")
            ? "layouts.docente"
            : "layouts.bolsa");
@endphp
@extends($__layout)
@section('titulo', 'Ofertas Bolsa de Trabajo')
@section('contenido')
    @php
        $qsEditOferta = http_build_query(
            array_filter(request()->only(['anio', 'mes']), fn($v) => $v !== null && $v !== ''),
        );
        $totalOfertas = $ofertas->count();
        $totalVigentes = $ofertas->filter(fn($item) => $item->vigente)->count();
        $totalNoVigentes = $totalOfertas - $totalVigentes;
        $totalConImagen = $ofertas->filter(fn($item) => ! empty($item->imagen))->count();
    @endphp

    <style>
        .bo-admin-wrap { background: #f4f6f9; min-height: calc(100vh - 70px); padding: 1.5rem 1.25rem 3rem; overflow-x: hidden; }
        .bo-hero {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;
            background: linear-gradient(135deg, #1b2a4a 0%, #2c3e5a 100%);
            color: #fff; border-radius: 14px; padding: 1.35rem 1.5rem; margin-bottom: 1.25rem;
            box-shadow: 0 8px 24px rgba(27, 42, 74, 0.14);
        }
        .bo-hero-kicker { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #e2b16e; margin-bottom: 0.2rem; }
        .bo-hero-title { font-size: 1.4rem; font-weight: 800; margin: 0; color: #fff; line-height: 1.25; }
        .bo-hero-sub { font-size: 0.85rem; color: rgba(255, 255, 255, 0.78); margin: 0.25rem 0 0; }
        .bo-hero-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .bo-btn-ghost {
            display: inline-flex; align-items: center; gap: 0.42rem; padding: 0.48rem 0.95rem;
            border-radius: 8px; border: 1px solid rgba(255, 255, 255, 0.28);
            background: rgba(255, 255, 255, 0.10); color: #fff !important;
            font-size: 0.83rem; font-weight: 600; text-decoration: none !important;
            transition: background 0.18s ease, border-color 0.18s ease;
        }
        .bo-btn-ghost:hover { background: rgba(255, 255, 255, 0.20); border-color: rgba(255, 255, 255, 0.5); }

        .bo-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.85rem; margin-bottom: 1.25rem; }
        .bo-stat {
            display: flex; align-items: center; gap: 0.85rem;
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.07);
            border-radius: 12px; padding: 0.95rem 1.1rem;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }
        .bo-stat-icon {
            flex-shrink: 0; width: 42px; height: 42px; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem;
        }
        .bo-stat-num { font-size: 1.35rem; font-weight: 800; color: #0f172a; line-height: 1.1; }
        .bo-stat-label { font-size: 0.74rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em; margin-top: 0.15rem; }

        .bo-alert-ok {
            display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.25rem;
            padding: 0.85rem 1rem; border-radius: 10px; background: #ecfdf5;
            border: 1px solid #a7f3d0; border-left: 4px solid #059669; color: #065f46;
            box-shadow: 0 4px 14px rgba(5, 150, 105, 0.08); transition: opacity 0.2s ease, transform 0.2s ease;
        }
        .bo-alert-ok.is-closing { opacity: 0; transform: translateY(-4px); }
        .bo-alert-ok__text { flex: 1; min-width: 0; font-size: 0.9rem; font-weight: 600; }
        .bo-alert-ok__close {
            width: 30px; height: 30px; border: 0; border-radius: 6px; background: transparent;
            color: #047857; font-size: 1.35rem; line-height: 1; cursor: pointer; padding: 0;
        }
        .bo-alert-ok__close:hover { background: rgba(5, 150, 105, 0.14); }

        .bo-filter-card {
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.07);
            border-radius: 12px; padding: 0.95rem 1.1rem; margin-bottom: 1.25rem;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }
        .bo-filter-row { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.75rem; }
        .bo-f-group { display: flex; flex-direction: column; min-width: 130px; }
        .bo-f-group--search { flex: 1 1 240px; }
        .bo-f-label { font-size: 0.71rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #64748b; margin-bottom: 0.3rem; }
        .bo-search-box { position: relative; }
        .bo-search-box > i { position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.82rem; pointer-events: none; }
        .bo-filter-card .form-control {
            height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.86rem; color: #1e293b;
        }
        .bo-search-box .form-control { padding-left: 2.2rem; }
        .bo-filter-card .form-control:focus { border-color: #cd9244; box-shadow: 0 0 0 3px rgba(205, 146, 68, 0.16); }
        .bo-btn-gold {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            height: 38px; padding: 0 1.05rem; border: 0; border-radius: 8px;
            background: #cd9244; color: #fff !important; font-size: 0.84rem; font-weight: 700;
            text-decoration: none !important; cursor: pointer; transition: background 0.15s ease;
        }
        .bo-btn-gold:hover { background: #b9823b; }
        .bo-btn-outline {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            height: 38px; padding: 0 0.95rem; border: 1px solid #cbd5e1; border-radius: 8px;
            background: #fff; color: #475569 !important; font-size: 0.84rem; font-weight: 600;
            text-decoration: none !important; cursor: pointer; transition: background 0.15s ease, border-color 0.15s ease;
        }
        .bo-btn-outline:hover { background: #f8fafc; border-color: #94a3b8; }

        .bo-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
        .bo-item {
            display: grid; grid-template-columns: 125px minmax(0, 1fr);
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 12px; overflow: hidden;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .bo-item:hover { border-color: rgba(205, 146, 68, 0.45); box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08); }
        .bo-item-media {
            display: flex; align-items: center; justify-content: center; padding: 0.65rem;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border-right: 1px solid #eef2f6;
        }
        .bo-img-trigger {
            position: relative; width: 100%; height: 100%; min-height: 135px;
            display: flex; align-items: center; justify-content: center; cursor: zoom-in;
        }
        .bo-img-trigger img {
            max-width: 100%; max-height: 210px; width: auto; height: auto;
            object-fit: contain; border-radius: 6px;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.10); transition: transform 0.2s ease;
        }
        .bo-img-trigger:hover img { transform: translateY(-2px); }
        .bo-zoom-pill {
            position: absolute; right: 0.25rem; bottom: 0.25rem;
            padding: 0.16rem 0.42rem; border-radius: 999px;
            background: rgba(15, 23, 42, 0.72); color: #fff; font-size: 0.64rem; font-weight: 600;
            pointer-events: none;
        }
        .bo-no-img {
            width: 100%; height: 100%; min-height: 120px;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #94a3b8; text-align: center;
        }
        .bo-no-img i { font-size: 1.65rem; margin-bottom: 0.3rem; opacity: 0.6; }

        .bo-item-body { display: flex; flex-direction: column; padding: 0.85rem 1rem; min-width: 0; }
        .bo-item-top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 0.45rem; margin-bottom: 0.4rem; }
        .bo-item-title { font-size: 0.94rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.28; flex: 1 1 160px; min-width: 0; }
        .bo-item-badges { display: flex; flex-wrap: wrap; align-items: center; gap: 0.3rem; flex-shrink: 0; }
        .bo-badge {
            display: inline-flex; align-items: center; gap: 0.25rem;
            padding: 0.18rem 0.5rem; border-radius: 999px; font-size: 0.68rem; font-weight: 700; white-space: nowrap;
        }
        .bo-badge--vigente { background: #dcfce7; color: #166534; }
        .bo-badge--novigente { background: #e2e8f0; color: #475569; }
        .bo-badge--periodo { background: #e0f2fe; color: #075985; }

        .bo-meta { display: flex; flex-wrap: wrap; gap: 0.3rem 0.4rem; margin-bottom: 0.55rem; }
        .bo-chip {
            display: inline-flex; align-items: center; gap: 0.3rem; max-width: 100%;
            font-size: 0.72rem; color: #475569; background: #f8fafc;
            border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.16rem 0.48rem;
        }
        .bo-chip i { color: #cd9244; font-size: 0.7rem; flex-shrink: 0; }
        .bo-details {
            font-size: 0.81rem; line-height: 1.48; color: #1e293b;
            background: #f8fafc; border: 1px solid #eef2f6; border-radius: 8px;
            padding: 0.55rem 0.75rem; max-height: 120px; overflow-y: auto; margin-bottom: 0.6rem;
        }
        .bo-details p { margin: 0 0 0.65rem; }
        .bo-details p:last-child { margin-bottom: 0; }
        .bo-details ul { list-style: disc; margin: 0 0 0.65rem; padding-left: 1.4rem; }
        .bo-details ol { list-style: decimal; margin: 0 0 0.65rem; padding-left: 1.4rem; }
        .bo-details ul ul { list-style: circle; margin: 0.25rem 0; }
        .bo-details li { margin-bottom: 0.28rem; line-height: 1.5; }
        .bo-details li:last-child { margin-bottom: 0; }
        .bo-details ul:last-child, .bo-details ol:last-child { margin-bottom: 0; }
        .bo-details h1, .bo-details h2, .bo-details h3, .bo-details h4 {
            font-weight: 700; color: #0f172a; margin: 0.8rem 0 0.4rem; line-height: 1.3;
        }
        .bo-details h1 { font-size: 1.2rem; }
        .bo-details h2 { font-size: 1.08rem; }
        .bo-details h3 { font-size: 1rem; }
        .bo-details h4 { font-size: 0.94rem; }
        .bo-details strong, .bo-details b { font-weight: 700; color: #0f172a; }
        .bo-details a { color: #b07d2e; text-decoration: underline; }
        .bo-details img { max-width: 100%; height: auto; }

        .bo-item-foot {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.5rem;
            margin-top: auto; padding-top: 0.7rem; border-top: 1px solid #eef2f6;
        }
        .bo-btn-edit {
            display: inline-flex; align-items: center; gap: 0.4rem;
            height: 36px; padding: 0 0.95rem; border-radius: 8px; border: 0;
            background: #cd9244; color: #fff !important; font-size: 0.82rem; font-weight: 700;
            text-decoration: none !important; transition: background 0.15s ease;
        }
        .bo-btn-edit:hover { background: #b9823b; }
        .bo-btn-del {
            display: inline-flex; align-items: center; gap: 0.4rem;
            height: 36px; padding: 0 0.9rem; border-radius: 8px;
            border: 1px solid #fecaca; background: #fff; color: #dc2626;
            font-size: 0.82rem; font-weight: 600; cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .bo-btn-del:hover { background: #fef2f2; border-color: #f87171; }

        .bo-empty {
            background: #fff; border: 1px dashed #cbd5e1; border-radius: 14px;
            padding: 3rem 1.5rem; text-align: center; color: #64748b;
        }

        #bolsaAdminLightboxOverlay {
            position: fixed; inset: 0; z-index: 20050;
            display: flex; align-items: center; justify-content: center;
            padding: 3rem 1rem 1rem; box-sizing: border-box;
            background: rgba(0, 0, 0, 0); opacity: 0; visibility: hidden; pointer-events: none;
            transition: background 0.3s ease, opacity 0.3s ease, visibility 0.3s ease;
        }
        #bolsaAdminLightboxOverlay.is-open { background: rgba(0, 0, 0, 0.88); opacity: 1; visibility: visible; pointer-events: auto; }
        #bolsaAdminLightboxOverlay img { max-width: 100%; max-height: 90vh; object-fit: contain; border-radius: 8px; box-shadow: 0 12px 48px rgba(0, 0, 0, 0.55); }
        #bolsaAdminLightboxClose {
            position: fixed; top: 0.75rem; right: 1rem; z-index: 20051;
            font-size: 2.5rem; line-height: 1; color: #fff; background: transparent; border: 0; cursor: pointer; padding: 0.25rem 0.5rem;
        }

        @media (max-width: 991.98px) {
            .bo-list { grid-template-columns: 1fr; }
            .bo-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 767.98px) {
            .bo-admin-wrap { padding: 1rem 0.75rem 2.5rem; }
            .bo-item { grid-template-columns: 1fr; }
            .bo-item-media { border-right: 0; border-bottom: 1px solid #eef2f6; }
            .bo-img-trigger { min-height: 180px; }
            .bo-item-foot { justify-content: stretch; }
            .bo-item-foot .bo-btn-edit, .bo-item-foot form, .bo-item-foot .bo-btn-del { flex: 1; justify-content: center; width: 100%; }
        }
        @media (max-width: 479.98px) {
            .bo-stats { grid-template-columns: 1fr; }
        }
    </style>

    <div class="container-fluid bo-admin-wrap">
        <header class="bo-hero">
            <div>
                <div class="bo-hero-kicker"><i class="fas fa-briefcase mr-1"></i> Gestión Institucional</div>
                <h1 class="bo-hero-title">Bolsa de Trabajo &mdash; Ofertas</h1>
                <p class="bo-hero-sub">Administra las convocatorias publicadas, su vigencia y los flyers visibles en la web.</p>
            </div>
            <div class="bo-hero-actions">
                <a href="{{ route('bolsa') }}" class="bo-btn-ghost" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-external-link-alt"></i> Página pública
                </a>
                <a href="{{ route('index') }}" class="bo-btn-ghost" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-globe"></i> Inicio web
                </a>
            </div>
        </header>

        <section class="bo-stats" aria-label="Resumen de ofertas">
            <div class="bo-stat">
                <span class="bo-stat-icon" style="background:#e0f2fe;color:#0369a1;"><i class="fas fa-layer-group"></i></span>
                <div>
                    <div class="bo-stat-num">{{ $totalOfertas }}</div>
                    <div class="bo-stat-label">Mostradas</div>
                </div>
            </div>
            <div class="bo-stat">
                <span class="bo-stat-icon" style="background:#dcfce7;color:#15803d;"><i class="fas fa-check-circle"></i></span>
                <div>
                    <div class="bo-stat-num">{{ $totalVigentes }}</div>
                    <div class="bo-stat-label">Vigentes</div>
                </div>
            </div>
            <div class="bo-stat">
                <span class="bo-stat-icon" style="background:#f1f5f9;color:#475569;"><i class="fas fa-clock"></i></span>
                <div>
                    <div class="bo-stat-num">{{ $totalNoVigentes }}</div>
                    <div class="bo-stat-label">No vigentes</div>
                </div>
            </div>
            <div class="bo-stat">
                <span class="bo-stat-icon" style="background:#fef3c7;color:#b45309;"><i class="far fa-image"></i></span>
                <div>
                    <div class="bo-stat-num">{{ $totalConImagen }}</div>
                    <div class="bo-stat-label">Con flyer</div>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div class="bo-alert-ok" role="alert" id="boAdminAlertOk">
                <i class="fas fa-check-circle" style="color:#059669;font-size:1.1rem;"></i>
                <div class="bo-alert-ok__text">{{ session('success') }}</div>
                <button type="button" class="bo-alert-ok__close" aria-label="Cerrar"
                    onclick="var a=document.getElementById('boAdminAlertOk');if(a){a.classList.add('is-closing');setTimeout(function(){a.remove();},200);}">&times;</button>
            </div>
        @endif

        <section class="bo-filter-card">
            <form method="get" action="{{ route('bolsa-trabajo.ofertas.index') }}" class="bo-filter-row">
                <div class="bo-f-group bo-f-group--search">
                    <label for="boQuickSearch" class="bo-f-label">Búsqueda rápida</label>
                    <div class="bo-search-box">
                        <i class="fas fa-search"></i>
                        <input type="search" id="boQuickSearch" class="form-control" placeholder="Filtrar por título, publicador o contacto…">
                    </div>
                </div>
                <div class="bo-f-group">
                    <label for="boFiltroAnio" class="bo-f-label">Año</label>
                    <select id="boFiltroAnio" name="anio" class="form-control">
                        <option value="">Todos</option>
                        @foreach ($anios as $a)
                            <option value="{{ $a }}" {{ request('anio') == $a ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bo-f-group">
                    <label for="boFiltroMes" class="bo-f-label">Mes</label>
                    <select id="boFiltroMes" name="mes" class="form-control">
                        <option value="">Todos</option>
                        @foreach ($mesesNombres as $num => $label)
                            <option value="{{ $num }}" {{ (int) request('mes') === $num ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-flex" style="gap:0.5rem;">
                    <button type="submit" class="bo-btn-gold"><i class="fas fa-filter"></i> Filtrar</button>
                    @if (request()->hasAny(['anio', 'mes']))
                        <a href="{{ route('bolsa-trabajo.ofertas.index') }}" class="bo-btn-outline">Limpiar</a>
                    @endif
                </div>
            </form>
        </section>

        <div id="bolsaAdminLightboxOverlay" role="dialog" aria-modal="true" aria-label="Vista ampliada de imagen"
            onclick="if (event.target === this) bolsaAdminLightboxClose();">
            <button type="button" id="bolsaAdminLightboxClose" onclick="bolsaAdminLightboxClose();" aria-label="Cerrar">&times;</button>
            <img id="bolsaAdminLightboxImg" src="" alt="">
        </div>

        <div class="bo-list" id="boOfertasList">
            @forelse ($ofertas as $o)
                @php
                    $searchBlob = strtolower(implode(' ', array_filter([
                        $o->nombre, $o->nombre_publicador, $o->telefono_publicador, $o->relacion_publicador, $o->numero_correo,
                    ])));
                @endphp
                <article class="bo-item js-bo-item" data-search="{{ $searchBlob }}">
                    <div class="bo-item-media">
                        @if ($o->imagen)
                            <div class="bo-img-trigger bolsa-admin-oferta-img-trigger" role="button" tabindex="0"
                                data-full="{{ e(asset($o->imagen)) }}" title="Clic para ampliar">
                                <img src="{{ asset($o->imagen) }}" alt="{{ $o->nombre }}" loading="lazy">
                                <span class="bo-zoom-pill"><i class="fas fa-search-plus mr-1"></i>Ampliar</span>
                            </div>
                        @else
                            <div class="bo-no-img">
                                <i class="far fa-image" aria-hidden="true"></i>
                                <span class="small font-weight-bold text-uppercase" style="letter-spacing:.05em;">Sin flyer</span>
                            </div>
                        @endif
                    </div>

                    <div class="bo-item-body">
                        <div class="bo-item-top">
                            <h2 class="bo-item-title">{{ $o->nombre }}</h2>
                            <div class="bo-item-badges">
                                <span class="bo-badge {{ $o->vigente ? 'bo-badge--vigente' : 'bo-badge--novigente' }}">
                                    <i class="fas {{ $o->vigente ? 'fa-check-circle' : 'fa-minus-circle' }}"></i>
                                    {{ $o->vigente ? 'Vigente' : 'No vigente' }}
                                </span>
                                <span class="bo-badge bo-badge--periodo">
                                    {{ $mesesNombres[$o->mes] ?? $o->mes }} {{ $o->anio }}
                                </span>
                            </div>
                        </div>

                        <div class="bo-meta">
                            <span class="bo-chip">
                                <i class="far fa-calendar-alt"></i>
                                {{ $o->fecha_publicacion?->locale('es')->translatedFormat('d M Y') }} &rarr; {{ $o->fechaLimiteVigencia()?->locale('es')->translatedFormat('d M Y') }}
                            </span>
                            <span class="bo-chip">
                                <i class="fas fa-user"></i>
                                {{ $o->nombre_publicador }}@if ($o->telefono_publicador) &middot; {{ $o->telefono_publicador }}@endif
                            </span>
                            @if ($o->relacion_publicador)
                                <span class="bo-chip"><i class="fas fa-building"></i> {{ $o->relacion_publicador }}</span>
                            @endif
                            @if ($o->numero_correo)
                                <span class="bo-chip"><i class="fas fa-envelope"></i> {{ $o->numero_correo }}</span>
                            @endif
                        </div>

                        @if ($o->detalles)
                            <div class="bo-details">{!! $o->detalles !!}</div>
                        @endif

                        <div class="bo-item-foot">
                            <a href="{{ route('bolsa-trabajo.ofertas.edit', $o) }}{{ $qsEditOferta !== '' ? '?' . $qsEditOferta : '' }}" class="bo-btn-edit">
                                <i class="fas fa-pen"></i> Editar
                            </a>
                            <form action="{{ route('bolsa-trabajo.ofertas.destroy', $o) }}" method="POST"
                                onsubmit="return confirm('¿Eliminar este registro?');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="anio" value="{{ request('anio') }}">
                                <input type="hidden" name="mes" value="{{ request('mes') }}">
                                <button type="submit" class="bo-btn-del">
                                    <i class="fas fa-trash-alt"></i> Eliminar
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="bo-empty">
                    <i class="fas fa-briefcase fa-2x mb-2 d-block opacity-50"></i>
                    <p class="font-weight-bold mb-1 text-dark">No hay ofertas registradas</p>
                    <p class="small mb-0">Prueba con otro filtro de año o mes.</p>
                </div>
            @endforelse
            <div class="bo-empty" id="boNoSearchResults" style="display:none;">
                <i class="fas fa-search fa-2x mb-2 d-block opacity-50"></i>
                <p class="font-weight-bold mb-1 text-dark">Sin coincidencias en esta vista</p>
                <p class="small mb-0">Intenta con otro término de búsqueda.</p>
            </div>
        </div>
    </div>

    <script>
        (function() {
            window.bolsaAdminLightboxOpen = function(src) {
                var overlay = document.getElementById('bolsaAdminLightboxOverlay');
                var img = document.getElementById('bolsaAdminLightboxImg');
                if (!overlay || !img) return;
                img.src = src;
                document.body.style.overflow = 'hidden';
                overlay.classList.add('is-open');
            };

            window.bolsaAdminLightboxClose = function() {
                var overlay = document.getElementById('bolsaAdminLightboxOverlay');
                var img = document.getElementById('bolsaAdminLightboxImg');
                if (!overlay || !img) return;
                overlay.classList.remove('is-open');
                setTimeout(function() {
                    img.removeAttribute('src');
                    document.body.style.overflow = '';
                }, 260);
            };

            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.bolsa-admin-oferta-img-trigger').forEach(function(el) {
                    el.addEventListener('click', function() {
                        bolsaAdminLightboxOpen(this.getAttribute('data-full'));
                    });
                    el.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            bolsaAdminLightboxOpen(this.getAttribute('data-full'));
                        }
                    });
                });

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') bolsaAdminLightboxClose();
                });

                var searchInput = document.getElementById('boQuickSearch');
                var items = document.querySelectorAll('.js-bo-item');
                var emptyMsg = document.getElementById('boNoSearchResults');
                if (searchInput && items.length) {
                    searchInput.addEventListener('input', function() {
                        var q = searchInput.value.trim().toLowerCase();
                        var visibles = 0;
                        items.forEach(function(card) {
                            var match = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
                            card.style.display = match ? '' : 'none';
                            if (match) visibles++;
                        });
                        if (emptyMsg) emptyMsg.style.display = visibles === 0 ? 'block' : 'none';
                    });
                }
            });
        })();
    </script>
@endsection
