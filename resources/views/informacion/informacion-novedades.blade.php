@extends('layouts.home')
@section('metas')
    @php $titulo = 'Novedades Pukllasunchis'; @endphp
    <title>{{ $titulo }} - EESPP Pukllasunchis</title>
    <meta name="description" content="Comunicados y novedades oficiales de la EESPP Pukllasunchis.">
    <meta name="keywords" content="{{ $titulo }}, comunicados, EESP Pukllasunchis">
    <link rel="stylesheet" href="{{ asset('css/pk-novedades.css') }}?v=1">
@endsection

@section('contenido')
    <div class="bradcam_area novedades bradcam_overlay">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="bradcam_text">
                        <h3 class="tituloAnimado">{{ $titulo }}</h3>
                        <p class="slideUp"><a href="{{ route('index') }}">Inicio /</a> Información / {{ $titulo }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container pt-5 pb-5 pk-nov-page">
        <div class="row">
            <div class="col-12">
                <div class="pk-nov-toolbar">
                    <div>
                        <h2 class="linea-debajo mb-1">{{ $titulo }}</h2>
                        <p class="text-muted small mb-0">
                            Haz clic en cualquier comunicado para visualizarlo sin salir de esta página.
                        </p>
                    </div>
                    <div class="pk-nov-count">
                        Mostrando <strong id="pkNovVisibleCount">{{ $comunicados->count() }}</strong> comunicado(s)
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-9 order-2 order-lg-1">
                @if ($comunicados->isEmpty())
                    <div class="alert alert-info mb-0">
                        No hay comunicados publicados por el momento.
                    </div>
                @else
                    <div id="pkNovEmptyFilter" class="alert alert-light border text-center py-4" style="display: none;">
                        <i class="fas fa-search text-muted mb-2" style="font-size: 1.5rem;"></i>
                        <p class="mb-0 font-weight-bold text-dark">No se encontraron comunicados con ese criterio.</p>
                        <small class="text-muted">Prueba con otro término de búsqueda o cambia el filtro de tipo.</small>
                    </div>

                    @foreach ($comunicados->groupBy('anio') as $anio => $comunicadosAnio)
                        <section class="pk-nov-year-block" aria-label="Comunicados {{ $anio }}">
                            <h3 class="pk-nov-year-title">
                                <i class="far fa-calendar-alt text-muted" style="font-size: 1.05rem;"></i>
                                {{ $anio }}
                            </h3>

                            @foreach ($comunicadosAnio->groupBy('mes') as $mesNum => $comunicadosMes)
                                <div class="pk-nov-month-block">
                                    <span class="pk-nov-month-badge">
                                        {{ $mesesNombres[(int) $mesNum] ?? 'Mes '.$mesNum }}
                                    </span>

                                    <div class="row">
                                        @foreach ($comunicadosMes as $comunicado)
                                            @php
                                                $assetArchivo = asset($comunicado->archivo);
                                                $esPdf = $comunicado->esPdf();
                                                $tipo = $esPdf ? 'pdf' : 'imagen';
                                                $fechaTexto = $comunicado->fecha_publicacion?->format('d/m/Y') ?? '';
                                                $nombreArchivo = basename(parse_url($assetArchivo, PHP_URL_PATH) ?: 'comunicado');
                                                $textoBusqueda = trim($comunicado->titulo.' '.($comunicado->descripcion ?? '').' '.$fechaTexto);
                                            @endphp
                                            <div class="col-md-6 mb-4 pk-nov-item"
                                                data-type="{{ $tipo }}"
                                                data-search="{{ $textoBusqueda }}">
                                                <article class="pk-nov-card"
                                                    role="button"
                                                    tabindex="0"
                                                    aria-label="Ver comunicado: {{ $comunicado->titulo }}"
                                                    data-title="{{ $comunicado->titulo }}"
                                                    data-date="{{ $fechaTexto }}"
                                                    data-desc="{{ $comunicado->descripcion ?? '' }}"
                                                    data-type="{{ $tipo }}"
                                                    data-url="{{ $assetArchivo }}"
                                                    data-filename="{{ $nombreArchivo }}">

                                                    @if ($esPdf)
                                                        <div class="pk-nov-media pk-nov-media--pdf">
                                                            <span class="pk-nov-type-pill pk-nov-type-pill--pdf">
                                                                <i class="fas fa-file-pdf"></i> PDF
                                                            </span>
                                                            <div class="pk-nov-pdf-sheet">
                                                                <i class="fas fa-file-pdf"></i>
                                                            </div>
                                                            <span class="pk-nov-pdf-hint">Documento oficial adjunto</span>
                                                            <span class="pk-nov-hover-badge">
                                                                <i class="fas fa-eye"></i> Vista previa
                                                            </span>
                                                        </div>
                                                    @else
                                                        <div class="pk-nov-media">
                                                            <span class="pk-nov-type-pill pk-nov-type-pill--img">
                                                                <i class="fas fa-image"></i> Imagen
                                                            </span>
                                                            <img src="{{ $assetArchivo }}" alt="{{ $comunicado->titulo }}" loading="lazy">
                                                            <span class="pk-nov-hover-badge">
                                                                <i class="fas fa-expand-alt"></i> Ampliar
                                                            </span>
                                                        </div>
                                                    @endif

                                                    <div class="pk-nov-body">
                                                        <div class="pk-nov-date">
                                                            <i class="far fa-calendar"></i>
                                                            <span>{{ $fechaTexto }}</span>
                                                        </div>
                                                        <h4 class="pk-nov-title">{{ $comunicado->titulo }}</h4>
                                                        @if (!empty($comunicado->descripcion))
                                                            <p class="pk-nov-desc">{{ $comunicado->descripcion }}</p>
                                                        @endif

                                                        <div class="pk-nov-footer">
                                                            <span class="pk-nov-open-link">
                                                                <i class="fas fa-eye"></i> Abrir vista previa
                                                            </span>
                                                            <div class="pk-nov-quick-actions">
                                                                <a href="{{ $assetArchivo }}" target="_blank" rel="noopener noreferrer"
                                                                    class="pk-nov-icon-btn" title="Abrir en nueva ventana"
                                                                    aria-label="Abrir en nueva ventana">
                                                                    <i class="fas fa-external-link-alt"></i>
                                                                </a>
                                                                <a href="{{ $assetArchivo }}" download="{{ $nombreArchivo }}"
                                                                    class="pk-nov-icon-btn" title="Descargar archivo"
                                                                    aria-label="Descargar archivo">
                                                                    <i class="fas fa-download"></i>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </article>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                @endif
            </div>

            <div class="col-lg-3 order-1 order-lg-2 mb-4 mb-lg-0">
                <aside class="pegajoso desktop pk-nov-sidebar" aria-label="Filtros de comunicados">
                    <h3 class="pk-nov-sidebar-title">Filtrar comunicados</h3>

                    <div class="form-group">
                        <label for="pkNovSearch" class="small font-weight-bold mb-1">Buscar</label>
                        <input type="search" id="pkNovSearch" class="form-control form-control-sm"
                            placeholder="Título o palabra clave...">
                    </div>

                    <div class="form-group">
                        <span class="d-block small font-weight-bold mb-1">Tipo de archivo</span>
                        <div class="pk-nov-type-chips" role="group" aria-label="Filtrar por tipo de archivo">
                            <button type="button" class="pk-nov-chip is-active" data-filter-type="all">Todos</button>
                            <button type="button" class="pk-nov-chip" data-filter-type="pdf">PDF</button>
                            <button type="button" class="pk-nov-chip" data-filter-type="imagen">Imagen</button>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('novedades') }}" class="pt-2 border-top">
                        <div class="form-group">
                            <label for="filtro_anio" class="small font-weight-bold mb-1">Año de publicación</label>
                            <select name="anio" id="filtro_anio" class="form-control form-control-sm">
                                <option value="">Todos los años</option>
                                @foreach ($anios as $anio)
                                    <option value="{{ $anio }}" {{ (string) request('anio') === (string) $anio ? 'selected' : '' }}>
                                        {{ $anio }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-sm pk-nov-filter-btn btn-block mb-2">
                            <i class="fas fa-filter mr-1"></i> Aplicar año
                        </button>
                        @if (request()->filled('anio'))
                            <a href="{{ route('novedades') }}" class="btn btn-sm btn-outline-secondary btn-block">
                                Ver todos los años
                            </a>
                        @endif
                    </form>
                </aside>
            </div>
        </div>
    </div>

    {{-- Modal único reutilizable para PDF e Imagen --}}
    <div class="modal fade pk-nov-modal" id="pkComunicadoModal" tabindex="-1" role="dialog"
        aria-labelledby="pkNovModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
            <div class="modal-content">
                <div class="pk-nov-modal-header">
                    <div>
                        <div class="pk-nov-modal-meta">
                            <span id="pkNovModalType" class="badge badge-warning text-dark">Documento</span>
                            <span id="pkNovModalDate"></span>
                        </div>
                        <h5 class="pk-nov-modal-title" id="pkNovModalTitle">Comunicado</h5>
                    </div>
                    <button type="button" class="pk-nov-modal-close" data-dismiss="modal" aria-label="Cerrar">
                        &times;
                    </button>
                </div>

                <p class="pk-nov-modal-desc" id="pkNovModalDesc" style="display: none;"></p>

                <div class="pk-nov-modal-stage" id="pkNovModalStage"></div>

                <div class="pk-nov-modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">
                        Cerrar
                    </button>
                    <div class="pk-nov-modal-actions">
                        <a href="#" id="pkNovBtnNewTab" target="_blank" rel="noopener noreferrer" class="pk-nov-btn-newtab">
                            <i class="fas fa-external-link-alt"></i> Abrir en nueva ventana
                        </a>
                        <a href="#" id="pkNovBtnDownload" download class="pk-nov-btn-download">
                            <i class="fas fa-download"></i> Descargar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/pk-novedades.js') }}?v=1" defer></script>
@endsection
