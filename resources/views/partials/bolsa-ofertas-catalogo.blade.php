@php($bolsaRouteName = isset($bolsaRouteName) ? $bolsaRouteName : 'bolsa')
<div class="mb-5 bolsa-ofertas-catalogo-wrap">
    <form method="get" action="{{ route($bolsaRouteName) }}"
        class="row align-items-end mb-4 alumno-filter-panel alumno-bolsa-filters">
        <div class="col-md-4 mb-2">
            <label for="filtro_anio_bolsa" class="small font-weight-bold d-block text-uppercase"
                style="letter-spacing: .04em;">Año</label>
            <select name="anio" id="filtro_anio_bolsa" class="form-control form-control-sm">
                <option value="">Todos los años</option>
                @foreach ($aniosOfertas as $a)
                    <option value="{{ $a }}" {{ (int) request('anio') === (int) $a ? 'selected' : '' }}>
                        {{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 mb-2">
            <label for="filtro_mes_bolsa" class="small font-weight-bold d-block text-uppercase"
                style="letter-spacing: .04em;">Mes</label>
            <select name="mes" id="filtro_mes_bolsa" class="form-control form-control-sm">
                <option value="">Todos los meses</option>
                @foreach ($mesesNombres as $num => $label)
                    <option value="{{ $num }}" {{ (int) request('mes') === (int) $num ? 'selected' : '' }}>
                        {{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 mb-2">
            <button type="submit" class="btn btn-sm bolsa-filtro-btn-aplicar"><i
                    class="fas fa-filter mr-1" aria-hidden="true"></i> Aplicar</button>
            @if (request()->hasAny(['anio', 'mes']))
                <a href="{{ route($bolsaRouteName) }}" class="btn btn-sm bolsa-filtro-btn-limpiar ml-2"><i
                        class="fas fa-rotate-left mr-1" aria-hidden="true"></i> Limpiar</a>
            @endif
        </div>
    </form>

    <style>
        .bolsa-ofertas-catalogo-wrap .alumno-bolsa-filters {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 8px;
            padding: 1rem 1.25rem;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-aplicar {
            background: #cd9244;
            border: 1px solid #cd9244;
            color: #fff;
            font-weight: 600;
            border-radius: 6px;
            padding: 0.375rem 1.1rem;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-aplicar:hover,
        .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-aplicar:focus {
            background: #b9823b;
            border-color: #b9823b;
            color: #fff;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-limpiar {
            background: transparent;
            border: 1px solid #cd9244;
            color: #a2691f;
            font-weight: 600;
            border-radius: 6px;
            padding: 0.375rem 1.1rem;
            transition: background 0.2s ease, color 0.2s ease;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-limpiar:hover,
        .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-limpiar:focus {
            background: rgba(205, 146, 68, 0.12);
            color: #a2691f;
            text-decoration: none;
        }

        @media (max-width: 767.98px) {
            .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-aplicar,
            .bolsa-ofertas-catalogo-wrap .bolsa-filtro-btn-limpiar {
                width: 100%;
                margin-left: 0 !important;
                margin-top: 0.5rem;
            }
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-col {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border-right: 1px solid rgba(15, 23, 42, 0.06);
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap {
            position: relative;
            width: 100%;
            height: 100%;
            min-height: 280px;
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            cursor: zoom-in;
            background: transparent;
            box-sizing: border-box;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-zoom-hint {
            position: absolute;
            right: 1.45rem;
            bottom: 1.45rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.28rem 0.6rem;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.72);
            color: #fff;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            backdrop-filter: blur(4px);
            opacity: 0.85;
            transition: opacity 0.2s ease, transform 0.2s ease;
            pointer-events: none;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap:hover .bolsa-oferta-zoom-hint,
        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap:focus .bolsa-oferta-zoom-hint {
            opacity: 1;
            transform: scale(1.03);
        }

        @media (max-width: 767.98px) {
            .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-col {
                border-right: 0;
                border-bottom: 1px solid rgba(15, 23, 42, 0.06);
            }

            .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap {
                min-height: 220px;
                padding: 0.85rem;
            }

            .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap img.bolsa-oferta-img {
                max-height: 460px;
            }

            .bolsa-ofertas-catalogo-wrap .bolsa-oferta-sin-img {
                border-radius: 0 !important;
                min-height: 190px;
            }
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap:focus {
            outline: 2px solid #cd9244;
            outline-offset: -2px;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap img.bolsa-oferta-img {
            width: 100%;
            height: auto;
            max-height: 540px;
            object-fit: contain;
            object-position: center;
            display: block;
            border-radius: 6px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.10);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-img-wrap:hover img.bolsa-oferta-img {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-sin-img {
            width: 100%;
            height: 100%;
            min-height: 240px;
            background: linear-gradient(145deg, rgba(205, 146, 68, 0.14) 0%, rgba(205, 146, 68, 0.05) 100%);
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-sin-img-icon {
            color: #cd9244;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-sin-img-title {
            color: #a2691f;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-sin-img-sub {
            color: #8a6a3f;
        }

        @media (max-width: 767.98px) {
            .bolsa-ofertas-catalogo-wrap .bolsa-oferta-sin-img {
                min-height: 190px;
            }
        }

        .bolsa-ofertas-catalogo-wrap #bolsaLightboxOverlay {
            position: fixed;
            inset: 0;
            z-index: 10050;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 1rem 1rem;
            box-sizing: border-box;
            background: rgba(0, 0, 0, 0);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: background 0.38s ease, opacity 0.38s ease, visibility 0.38s ease;
        }

        .bolsa-ofertas-catalogo-wrap #bolsaLightboxOverlay.is-open {
            background: rgba(0, 0, 0, 0.88);
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .bolsa-ofertas-catalogo-wrap #bolsaLightboxOverlay img {
            max-width: 100%;
            max-height: 90vh;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 6px;
            box-shadow: 0 12px 48px rgba(0, 0, 0, 0.55);
            transform: scale(0.94) translateY(8px);
            opacity: 0;
            transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.38s ease,
                box-shadow 0.42s ease;
        }

        .bolsa-ofertas-catalogo-wrap #bolsaLightboxOverlay.is-open img {
            transform: scale(1) translateY(0);
            opacity: 1;
        }

        .bolsa-ofertas-catalogo-wrap #bolsaLightboxClose {
            position: fixed;
            top: 0.75rem;
            right: 1rem;
            z-index: 10051;
            font-size: 2.75rem;
            line-height: 1;
            color: #fff;
            background: transparent;
            border: 0;
            cursor: pointer;
            padding: 0.25rem 0.5rem;
            text-shadow: 0 1px 4px #000;
        }

        .bolsa-ofertas-catalogo-wrap #bolsaLightboxClose:hover {
            color: #f8f9fa;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa {
            font-size: 0.95rem;
            line-height: 1.62;
            color: #1e293b;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa p {
            margin: 0 0 0.7rem;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa p:last-child {
            margin-bottom: 0;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa ul {
            list-style: disc;
            margin: 0 0 0.7rem;
            padding-left: 1.45rem;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa ol {
            list-style: decimal;
            margin: 0 0 0.7rem;
            padding-left: 1.45rem;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa ul ul {
            list-style: circle;
            margin: 0.25rem 0;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa li {
            margin-bottom: 0.3rem;
            line-height: 1.52;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa li:last-child {
            margin-bottom: 0;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa ul:last-child,
        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa ol:last-child {
            margin-bottom: 0;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa strong,
        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa b {
            font-weight: 700;
            color: #0f172a;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa a {
            color: #a2691f;
            text-decoration: underline;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa h1,
        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa h2,
        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa h3,
        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa h4 {
            font-weight: 700;
            color: #0f172a;
            margin: 0.85rem 0 0.45rem;
            line-height: 1.3;
        }

        .bolsa-ofertas-catalogo-wrap .contenido-rico-bolsa img {
            max-width: 100%;
            height: auto;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-publicador {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem 0.6rem;
            margin-bottom: 1rem;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-publicador-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            max-width: 100%;
            font-size: 0.8rem;
            color: #55606b;
            background: #f4f6f8;
            border-radius: 20px;
            padding: 0.28rem 0.7rem;
            line-height: 1.3;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-publicador-chip span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .bolsa-ofertas-catalogo-wrap .bolsa-oferta-publicador-chip i {
            flex-shrink: 0;
            font-size: 0.75rem;
            color: #b07d2e;
        }

        @media (max-width: 575.98px) {
            .bolsa-ofertas-catalogo-wrap .bolsa-oferta-publicador-chip {
                font-size: 0.75rem;
                padding: 0.24rem 0.6rem;
            }

            .bolsa-ofertas-catalogo-wrap .bolsa-oferta-publicador-chip span {
                max-width: 42vw;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .bolsa-ofertas-catalogo-wrap #bolsaLightboxOverlay,
            .bolsa-ofertas-catalogo-wrap #bolsaLightboxOverlay img {
                transition: none !important;
            }
        }
    </style>

    <div id="bolsaLightboxOverlay" role="dialog" aria-modal="true" aria-label="Vista ampliada de imagen"
        onclick="if(event.target===this) bolsaLightboxClose();">
        <button type="button" id="bolsaLightboxClose" onclick="bolsaLightboxClose();" aria-label="Cerrar">&times;</button>
        <img id="bolsaLightboxImg" src="" alt="">
    </div>

    @forelse ($ofertas as $oferta)
        <article class="card shadow-sm mb-4 overflow-hidden alumno-bolsa-card">
            <div class="row no-gutters">
                <div class="col-md-4 col-12 bolsa-oferta-img-col">
                    @if ($oferta->imagen)
                        <div class="bolsa-oferta-img-wrap bolsa-oferta-img-trigger" role="button" tabindex="0"
                            data-full="{{ e(asset($oferta->imagen)) }}" title="Clic para ver imagen completa">
                            <img src="{{ asset($oferta->imagen) }}" class="bolsa-oferta-img"
                                alt="{{ $oferta->nombre }}" loading="lazy">
                            <span class="bolsa-oferta-zoom-hint" aria-hidden="true">
                                <i class="fas fa-search-plus"></i> Ampliar
                            </span>
                        </div>
                    @else
                        <div
                            class="bolsa-oferta-sin-img d-flex flex-column align-items-center justify-content-center px-3">
                            <i class="fas fa-briefcase fa-2x mb-2 bolsa-oferta-sin-img-icon" aria-hidden="true"></i>
                            <span class="small font-weight-bold text-uppercase bolsa-oferta-sin-img-title"
                                style="letter-spacing: .05em;">Convocatoria</span>
                            <span class="small text-center mt-1 bolsa-oferta-sin-img-sub" style="max-width: 14rem;">
                                Lee todos los detalles de esta oferta a continuación.
                            </span>
                        </div>
                    @endif
                </div>
                <div class="col-md-8 col-12 alumno-bolsa-card-content">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-start mb-2">
                            <h4 class="card-title mb-0 alumno-bolsa-card-title">{{ $oferta->nombre }}</h4>
                            <span class="badge badge-info alumno-bolsa-period-badge">
                                {{ $mesesNombres[$oferta->mes] ?? $oferta->mes }} {{ $oferta->anio }}
                            </span>
                        </div>
                        <p class="small text-muted mb-2 bolsa-oferta-fecha-publicacion">
                            <i class="far fa-calendar-alt mr-1" aria-hidden="true"></i>
                            Publicado el {{ $oferta->fecha_publicacion->locale('es')->translatedFormat('d \\d\\e F \\d\\e\\l Y') }}
                            &middot; Vigente hasta el {{ $oferta->fechaLimiteVigencia()->locale('es')->translatedFormat('d \\d\\e F \\d\\e\\l Y') }}
                        </p>
                        <div class="contenido-rico-bolsa">
                            {!! $oferta->detalles !!}
                        </div>
                        @if ($oferta->numero_correo)
                            <div class="bolsa-oferta-publicador">
                                <span class="bolsa-oferta-publicador-chip" title="N.° de contacto/correo">                                    
                                    <span>Contacto: {{ $oferta->numero_correo }}</span>
                                </span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </article>
    @empty
        <div class="card border-0 shadow-sm text-center text-muted py-5 px-3 mb-0"
            style="border-radius: 12px; background: #f8fafc;">
            <i class="fas fa-briefcase fa-3x mb-3 opacity-25 d-block" aria-hidden="true"></i>
            <p class="mb-0 font-weight-bold text-secondary">Sin ofertas con estos filtros</p>
            <p class="small mb-0 mt-2">Prueba con otro año o mes, o limpia los filtros.</p>
        </div>
    @endforelse

    @if (method_exists($ofertas, 'hasPages') && $ofertas->hasPages())
        <nav class="bolsa-paginacion-wrap mt-4 d-flex flex-column flex-sm-row align-items-center justify-content-between" aria-label="Paginación de ofertas laborales">
            <p class="small text-muted mb-2 mb-sm-0">
                Mostrando <strong>{{ $ofertas->firstItem() }}–{{ $ofertas->lastItem() }}</strong> de <strong>{{ $ofertas->total() }}</strong> ofertas
            </p>
            <div>
                {{ $ofertas->links('pagination::bootstrap-4') }}
            </div>
        </nav>
        <style>
            .bolsa-paginacion-wrap .pagination { margin-bottom: 0; gap: 0.25rem; flex-wrap: wrap; justify-content: center; }
            .bolsa-paginacion-wrap .page-link {
                color: #33445a;
                border: 1px solid rgba(15, 23, 42, 0.12);
                border-radius: 6px;
                padding: 0.35rem 0.72rem;
                font-size: 0.86rem;
                font-weight: 600;
            }
            .bolsa-paginacion-wrap .page-link:hover { background: rgba(205, 146, 68, 0.12); border-color: #cd9244; color: #a2691f; }
            .bolsa-paginacion-wrap .page-item.active .page-link { background: #cd9244; border-color: #cd9244; color: #fff; }
            .bolsa-paginacion-wrap .page-item.disabled .page-link { color: #94a3b8; background: #f8fafc; }
        </style>
    @endif

    <script>
        var bolsaLightboxCloseTimer = null;

        function bolsaLightboxOpen(src) {
            var overlay = document.getElementById('bolsaLightboxOverlay');
            var img = document.getElementById('bolsaLightboxImg');
            if (!overlay || !img) return;
            if (bolsaLightboxCloseTimer) {
                clearTimeout(bolsaLightboxCloseTimer);
                bolsaLightboxCloseTimer = null;
            }
            overlay.classList.remove('is-open');
            img.removeAttribute('src');
            img.alt = '';
            void overlay.offsetWidth;
            img.src = src;
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(function() {
                requestAnimationFrame(function() {
                    overlay.classList.add('is-open');
                });
            });
        }

        function bolsaLightboxClose() {
            var overlay = document.getElementById('bolsaLightboxOverlay');
            var img = document.getElementById('bolsaLightboxImg');
            if (!overlay || !img) return;
            if (!overlay.classList.contains('is-open')) {
                return;
            }
            overlay.classList.remove('is-open');
            bolsaLightboxCloseTimer = setTimeout(function() {
                img.removeAttribute('src');
                img.alt = '';
                document.body.style.overflow = '';
                bolsaLightboxCloseTimer = null;
            }, 400);
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.bolsa-oferta-img-trigger').forEach(function(el) {
                el.addEventListener('click', function() {
                    bolsaLightboxOpen(this.getAttribute('data-full'));
                });
                el.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        bolsaLightboxOpen(this.getAttribute('data-full'));
                    }
                });
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') bolsaLightboxClose();
            });
        });
    </script>
</div>
