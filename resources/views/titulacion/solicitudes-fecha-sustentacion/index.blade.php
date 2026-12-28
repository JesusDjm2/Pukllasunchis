{{-- Bandeja de solicitudes de fecha y hora de sustentación de Tesis (cód. 21). --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'Fecha de sustentación — Titulación')
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\Solicitud;
        use Illuminate\Support\Str;
        $hayFiltros = collect($filtros)->except('resaltar')->filter()->isNotEmpty();
        $pendientes = (int) ($conteo['recibida'] ?? 0);
        $url = fn (array $extra) => route('titulacion.solicitudes-fecha-sustentacion.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-graduation-cap"></i> Titulación · Solicitudes · Cód. {{ Solicitud::PAGO_FECHA_SUSTENTACION[0] }}</div>
                <h1 class="tl-hero__titulo">Fecha de sustentación de Tesis</h1>
                <p class="tl-hero__sub">Asigna fecha y hora de sustentación de Tesis. Al atender, queda registrada en el expediente de cada integrante y se notifica por campanita.</p>
            </div>
            <div class="tl-hero__acciones">
                <a href="{{ route('titulacion.index') }}" class="tl-hero__btn"><i class="fas fa-arrow-left"></i>Volver al panel</a>
            </div>
            <div class="tl-hero__stats">
                <div class="tl-hero__pista">
                    <a href="{{ $url(['estado' => null]) }}" class="tl-stat tl-stat--link {{ empty($filtros['estado']) ? 'is-activo' : '' }}">
                        <span class="tl-stat__num">{{ $conteo->sum() }}</span><span class="tl-stat__eti">Todas</span>
                    </a>
                    <a href="{{ $url(['estado' => 'recibida']) }}" class="tl-stat tl-stat--link tl-stat--oro {{ ($filtros['estado'] ?? '') === 'recibida' ? 'is-activo' : '' }}">
                        <span class="tl-stat__num">{{ $pendientes }}</span><span class="tl-stat__eti">Por atender</span>
                    </a>
                    <a href="{{ $url(['estado' => 'atendida']) }}" class="tl-stat tl-stat--link {{ ($filtros['estado'] ?? '') === 'atendida' ? 'is-activo' : '' }}">
                        <span class="tl-stat__num">{{ (int) ($conteo['atendida'] ?? 0) }}</span><span class="tl-stat__eti">Atendidas</span>
                    </a>
                    <a href="{{ $url(['estado' => 'observada']) }}" class="tl-stat tl-stat--link {{ ($filtros['estado'] ?? '') === 'observada' ? 'is-activo' : '' }}">
                        <span class="tl-stat__num">{{ (int) ($conteo['observada'] ?? 0) }}</span><span class="tl-stat__eti">Observadas</span>
                    </a>
                </div>
            </div>
        </header>

        <div class="al-ui">
            @include('titulacion.solicitudes._pestanas')
        </div>

        @if (session('success'))<div class="alert alert-success py-2 small"><i class="fas fa-check-circle mr-1"></i>{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-danger py-2 small">{{ session('error') }}</div>@endif

        <section class="tl-tabla-card">
            <form method="GET" action="{{ route('titulacion.solicitudes-fecha-sustentacion.index') }}" class="tl-filtros ca-filtros">
                @if (! empty($filtros['estado']))<input type="hidden" name="estado" value="{{ $filtros['estado'] }}">@endif
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="fs-q">Buscar</label>
                    <div class="tl-buscar">
                        <i class="fas fa-search"></i>
                        <input type="search" id="fs-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Tesista, DNI, boleta o título…">
                    </div>
                </div>
                @if ($anios->count() > 1)
                    <div class="tl-filtro">
                        <label for="fs-anio">Año</label>
                        <select id="fs-anio" name="anio" class="form-control" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            @foreach ($anios as $a)<option value="{{ $a }}" @selected((string) ($filtros['anio'] ?? '') === (string) $a)>{{ $a }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-search mr-1"></i>Buscar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.solicitudes-fecha-sustentacion.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            @if ($registros->isEmpty())
                <div class="tp-vacio"><i class="fas fa-calendar-check"></i>No hay solicitudes de fecha de sustentación con estos filtros.</div>
            @else
                <div class="tl-resumen">
                    <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
                </div>
                <div class="table-responsive">
                    <table class="table titulacion-tabla ca-tabla w-100 mb-0">
                    <thead>
                        <tr><th>Recibida</th><th>Tesistas</th><th>Tesis</th><th>Programa</th><th>Estado</th><th class="text-right">Acciones</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($registros as $r)
                            @php
                                $s = $r->solicitante;
                                $integrantes = $r->integrantes ?: [];
                                $pendiente = $r->estado === 'recibida';
                                $resaltada = $resaltar === $r->id;
                                $idFila = 'fs-'.$r->id;
                                $dictamenes = $r->urls('archivo');
                                $diapositivas = $r->urls('diapositivas');
                                $constanciaSunedu = $r->urls('constancia_sunedu');
                                $fotos = $r->urls('fotos');
                                $cartaResp = $r->urls('carta_respuesta');
                                $comprobantes = $r->urls('comprobante');
                                $fechaAsig = $r->datos['fecha_sustentacion'] ?? null;
                                $horaAsig = $r->datos['hora_sustentacion'] ?? null;
                                $estadoCss = $r->estado === 'atendida' ? 'emitida' : $r->estado;
                            @endphp
                            <tr id="{{ $idFila }}" class="ca-fila {{ $resaltada ? 'is-resaltada' : '' }}">
                                <td class="ca-c-fecha">
                                    <strong>{{ $r->created_at->format('d/m/Y') }}</strong>
                                    <small>{{ $r->created_at->format('H:i') }}</small>
                                    @if ($fechaAsig)<small class="text-success font-weight-bold">{{ \Carbon\Carbon::parse($fechaAsig)->format('d/m/Y') }}@if ($horaAsig) · {{ $horaAsig }}@endif</small>@endif
                                </td>
                                <td class="ca-c-solicitante">
                                    <strong>{{ $s ? trim($s->apellidos.', '.$s->name) : ($integrantes[0]['nombre'] ?? '—') }}</strong>
                                    @if (count($integrantes) > 1)<small class="ca-una-linea">con {{ collect($integrantes)->skip(1)->pluck('nombre')->implode(', ') }}</small>@endif
                                    @if ($r->numero_boleta)<span class="ca-exp">Boleta {{ $r->numero_boleta }}</span>@endif
                                </td>
                                <td class="ca-c-institucion">
                                    <span title="{{ $r->titulo }}">{{ Str::limit((string) $r->titulo, 110) ?: '—' }}</span>
                                    @if ($r->datos['titulo_optar'] ?? null)<small class="d-block text-muted">{{ $r->datos['titulo_optar'] }}</small>@endif
                                </td>
                                <td class="ca-c-programa">
                                    <small>{{ $r->programa_estudios ? Str::after($r->programa_estudios, 'Educación ') : '—' }}</small>
                                    @if ($r->datos['modalidad'] ?? null)<span class="ca-chip">{{ $r->datos['modalidad'] }}</span>@endif
                                </td>
                                <td class="ca-c-estado">
                                    <span class="ca-estado ca-estado--{{ $estadoCss }}">{{ Solicitud::ESTADOS[$r->estado] ?? $r->estado }}</span>
                                    @if ($r->atendido_en)<small class="d-block text-muted">{{ $r->atendido_en->format('d/m/Y') }}{{ $r->atendidoPor ? ' · '.Str::before($r->atendidoPor->name, ' ') : '' }}</small>@endif
                                </td>
                                <td class="ca-acciones">
                                    <button type="button" class="btn btn-sm tp-btn {{ $pendiente && $puedeAtender ? '' : 'tp-btn--claro' }} js-ca-revisar" aria-expanded="{{ $resaltada ? 'true' : 'false' }}" aria-controls="{{ $idFila }}-det">
                                        <i class="fas fa-chevron-down mr-1"></i>{{ $pendiente && $puedeAtender ? 'Atender' : 'Ver' }}
                                    </button>
                                </td>
                            </tr>
                            <tr class="ca-detalle {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}-det" @unless ($resaltada || old('fila') == $r->id) hidden @endunless>
                                <td colspan="6">
                                    <div class="ca-detalle__grid">
                                        <dl class="tp-carta-datos mb-0">
                                            <div class="tp-carta-ancho"><dt>Tesis</dt><dd>“{{ $r->titulo ?: '—' }}”</dd></div>
                                            <div class="tp-carta-ancho"><dt>Grupo de Investigación</dt><dd>
                                                @forelse ($integrantes as $i)
                                                    <span class="ca-integrante">{{ $i['nombre'] }}@unless ($i['user_id'] ?? null)<i class="fas fa-user-slash" title="No se reconoció en el sistema"></i>@endunless</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </dd></div>
                                            @if ($r->datos['titulo_optar'] ?? null)<div><dt>Título a optar</dt><dd>{{ $r->datos['titulo_optar'] }}</dd></div>@endif
                                            @if ($s)<div><dt>Envió</dt><dd>{{ trim($s->apellidos.', '.$s->name) }}<br><small class="text-muted">DNI {{ $s->dni ?: '—' }}</small></dd></div>@endif
                                            @if ($r->celulares)<div><dt>Celulares</dt><dd>{{ $r->celulares }}</dd></div>@endif
                                            @if ($r->correo)<div><dt>Correo</dt><dd>{{ $r->correo }}</dd></div>@endif
                                            @if ($r->numero_boleta)<div><dt>Boleta electrónica</dt><dd>{{ $r->numero_boleta }}</dd></div>@endif
                                            @if ($r->observacion)<div class="tp-carta-ancho"><dt>{{ $r->estado === 'observada' ? 'Observación' : 'Mensaje' }}</dt><dd class="tp-carta-mensaje">{{ $r->observacion }}</dd></div>@endif
                                        </dl>
                                        <div class="ca-lateral">
                                            <span class="ca-lateral__titulo">Anexos</span>
                                            <div class="ca-anexos">
                                                @foreach ($dictamenes as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti js-fs-preview" data-preview-titulo="Dictámenes apta" data-preview-tipo="auto"><i class="fas fa-file-pdf"></i>Dictámenes apta</a>@endforeach
                                                @if ($r->datos['link_tesis'] ?? null)<a href="{{ $r->datos['link_tesis'] }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fab fa-google-drive"></i>Tesis Google Docs</a>@endif
                                                @foreach ($diapositivas as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo js-fs-preview" data-preview-titulo="Diapositivas" data-preview-tipo="auto"><i class="fas fa-file-powerpoint"></i>Diapositivas</a>@endforeach
                                                @if ($r->datos['link_evidencias'] ?? null)<a href="{{ $r->datos['link_evidencias'] }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-folder-open"></i>Evidencias de campo</a>@endif
                                                @if ($r->datos['link_producto'] ?? null)<a href="{{ $r->datos['link_producto'] }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-box-open"></i>Producto final</a>@endif
                                                @foreach ($constanciaSunedu as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo js-fs-preview" data-preview-titulo="Constancia SUNEDU" data-preview-tipo="auto"><i class="fas fa-id-badge"></i>Constancia SUNEDU</a>@endforeach
                                                @foreach ($fotos as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo js-fs-preview" data-preview-titulo="Foto {{ $n + 1 }}" data-preview-tipo="imagen"><i class="fas fa-portrait"></i>Foto {{ $n + 1 }}</a>@endforeach
                                                @foreach ($cartaResp as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti js-fs-preview" data-preview-titulo="Carta de respuesta" data-preview-tipo="auto"><i class="fas fa-envelope-open-text"></i>Carta de respuesta</a>@endforeach
                                                @foreach ($comprobantes as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo js-fs-preview" data-preview-titulo="Comprobante{{ count($comprobantes) > 1 ? ' '.($n + 1) : '' }}" data-preview-tipo="auto"><i class="fas fa-file-invoice-dollar"></i>Comprobante{{ count($comprobantes) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                            </div>

                                            @if ($pendiente && $puedeAtender)
                                                <form method="POST" action="{{ route('titulacion.solicitudes-fecha-sustentacion.atender', $r->id) }}" enctype="multipart/form-data" class="mt-3">
                                                    @csrf
                                                    <input type="hidden" name="fila" value="{{ $r->id }}">
                                                    <div class="form-row">
                                                        <div class="col-6 mb-2">
                                                            <label class="tp-label">Fecha de sustentación</label>
                                                            <input type="date" name="fecha_sustentacion" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-6 mb-2">
                                                            <label class="tp-label">Hora</label>
                                                            <input type="text" name="hora_sustentacion" class="form-control form-control-sm" maxlength="20" placeholder="Ej. 10:00 a.m.">
                                                        </div>
                                                    </div>
                                                    <div class="form-group mb-2">
                                                        <label class="tp-label">Carta de respuesta (PDF o Word, opcional)</label>
                                                        <input type="file" name="carta_respuesta" accept=".pdf,.doc,.docx" class="form-control-file form-control-sm">
                                                    </div>
                                                    <textarea name="mensaje" rows="2" maxlength="1500" class="form-control form-control-sm mb-2" placeholder="Mensaje para los tesistas (fecha/hora, sala o indicaciones)"></textarea>
                                                    <button type="submit" class="btn btn-sm tp-btn"><i class="fas fa-calendar-check mr-1"></i>Asignar fecha y notificar</button>
                                                </form>
                                                <details class="mt-2">
                                                    <summary class="small text-muted" style="cursor:pointer;">Observar solicitud (algo está mal)</summary>
                                                    <form method="POST" action="{{ route('titulacion.solicitudes-fecha-sustentacion.observar', $r->id) }}" class="mt-2">
                                                        @csrf
                                                        <textarea name="observacion" rows="2" maxlength="1500" required class="form-control form-control-sm mb-2" placeholder="¿Qué debe corregir?"></textarea>
                                                        <button type="submit" class="btn btn-sm tp-btn tp-btn--claro">Enviar observación</button>
                                                    </form>
                                                </details>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    </table>
                </div>
                @if ($registros->hasPages())
                    <div class="p-3 border-top">{{ $registros->links() }}</div>
                @endif
            @endif
        </section>
    </div>

    {{-- Visor modal interno de anexos (imágenes y PDFs sin salir de la bandeja). --}}
    <div id="fsVisorModal" class="fs-visor" role="dialog" aria-modal="true" aria-labelledby="fsVisorTitulo" hidden>
        <div class="fs-visor__fondo js-fs-cerrar"></div>
        <div class="fs-visor__panel">
            <div class="fs-visor__cab">
                <h2 id="fsVisorTitulo" class="fs-visor__titulo"><i class="fas fa-eye mr-2"></i><span>Vista previa</span></h2>
                <div class="fs-visor__acciones">
                    <a id="fsVisorAbrir" href="#" target="_blank" rel="noopener" class="btn btn-sm tp-btn tp-btn--claro"><i class="fas fa-external-link-alt mr-1"></i>Abrir aparte</a>
                    <button type="button" class="fs-visor__cerrar js-fs-cerrar" aria-label="Cerrar">&times;</button>
                </div>
            </div>
            <div class="fs-visor__cuerpo">
                <div id="fsVisorCargando" class="fs-visor__msg"><i class="fas fa-spinner fa-spin mr-2"></i>Cargando vista previa…</div>
                <div id="fsVisorFallback" class="fs-visor__msg" hidden>
                    <p class="mb-2">Este archivo no se puede previsualizar directamente aquí.</p>
                    <a id="fsVisorDescarga" href="#" target="_blank" rel="noopener" class="btn btn-sm tp-btn"><i class="fas fa-download mr-1"></i>Abrir o descargar</a>
                </div>
                <img id="fsVisorImg" class="fs-visor__img" alt="" hidden>
                <iframe id="fsVisorFrame" class="fs-visor__frame" title="Vista previa del documento" hidden></iframe>
            </div>
        </div>
    </div>

    <style>
        .fs-visor { position: fixed; inset: 0; z-index: 1080; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .fs-visor[hidden] { display: none; }
        .fs-visor__fondo { position: absolute; inset: 0; background: rgba(15, 23, 42, .68); backdrop-filter: blur(2px); }
        .fs-visor__panel { position: relative; z-index: 1; display: flex; flex-direction: column; width: min(1040px, 96vw); height: min(88vh, 860px); background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 24px 60px rgba(0, 0, 0, .35); }
        .fs-visor__cab { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem 1rem; background: #1e293b; color: #fff; }
        .fs-visor__titulo { margin: 0; font-size: .95rem; font-weight: 700; display: flex; align-items: center; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .fs-visor__acciones { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .fs-visor__cerrar { border: 0; background: transparent; color: #cbd5e1; font-size: 1.65rem; line-height: 1; padding: 0 .35rem; cursor: pointer; }
        .fs-visor__cerrar:hover { color: #fff; }
        .fs-visor__cuerpo { position: relative; flex: 1; display: flex; align-items: center; justify-content: center; background: #334155; overflow: auto; }
        .fs-visor__msg { color: #e2e8f0; text-align: center; padding: 1.5rem; font-size: .92rem; }
        .fs-visor__msg[hidden] { display: none; }
        .fs-visor__img { max-width: 100%; max-height: 100%; object-fit: contain; padding: .75rem; }
        .fs-visor__img[hidden] { display: none; }
        .fs-visor__frame { width: 100%; height: 100%; border: 0; background: #fff; }
        .fs-visor__frame[hidden] { display: none; }
        @media (max-width: 575.98px) {
            .fs-visor { padding: .35rem; }
            .fs-visor__panel { width: 99vw; height: 94vh; border-radius: 10px; }
        }
    </style>

    <script>
        document.querySelectorAll('.js-ca-revisar').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var det = document.getElementById(btn.getAttribute('aria-controls'));
                if (!det) return;
                var abierto = !det.hidden;
                det.hidden = abierto;
                btn.setAttribute('aria-expanded', abierto ? 'false' : 'true');
            });
        });

        (function () {
            var modal = document.getElementById('fsVisorModal');
            if (!modal) return;
            var titulo = document.querySelector('#fsVisorTitulo span');
            var abrir = document.getElementById('fsVisorAbrir');
            var descarga = document.getElementById('fsVisorDescarga');
            var cargando = document.getElementById('fsVisorCargando');
            var fallback = document.getElementById('fsVisorFallback');
            var img = document.getElementById('fsVisorImg');
            var frame = document.getElementById('fsVisorFrame');
            var blobUrlActual = null;

            function limpiar() {
                if (blobUrlActual) { URL.revokeObjectURL(blobUrlActual); blobUrlActual = null; }
                img.hidden = true; img.removeAttribute('src');
                frame.hidden = true; frame.removeAttribute('src');
                fallback.hidden = true;
                cargando.hidden = false;
            }

            function cerrar() {
                modal.hidden = true;
                limpiar();
            }

            function mostrarFallback(url) {
                cargando.hidden = true;
                descarga.href = url;
                fallback.hidden = false;
            }

            function esExternoGoogle(url) {
                return /drive\.google\.com|docs\.google\.com/i.test(url);
            }

            async function abrirVisor(url, nombre, tipo) {
                limpiar();
                titulo.textContent = nombre || 'Vista previa';
                abrir.href = url;
                modal.hidden = false;

                if (esExternoGoogle(url)) {
                    mostrarFallback(url);
                    return;
                }

                try {
                    var resp = await fetch(url, { credentials: 'same-origin' });
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    var ct = (resp.headers.get('content-type') || '').toLowerCase();
                    var blob = await resp.blob();
                    blobUrlActual = URL.createObjectURL(blob);

                    if (tipo === 'imagen' || ct.indexOf('image/') === 0) {
                        cargando.hidden = true;
                        img.alt = nombre || 'Imagen';
                        img.src = blobUrlActual;
                        img.hidden = false;
                    } else if (ct.indexOf('pdf') !== -1 || /\.pdf(\?|$)/i.test(url)) {
                        cargando.hidden = true;
                        frame.src = blobUrlActual;
                        frame.hidden = false;
                    } else {
                        mostrarFallback(url);
                    }
                } catch (err) {
                    mostrarFallback(url);
                }
            }

            document.querySelectorAll('.js-fs-preview').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    if (e.ctrlKey || e.metaKey || e.shiftKey) return;
                    e.preventDefault();
                    abrirVisor(
                        link.getAttribute('href'),
                        link.getAttribute('data-preview-titulo'),
                        link.getAttribute('data-preview-tipo') || 'auto'
                    );
                });
            });

            modal.querySelectorAll('.js-fs-cerrar').forEach(function (el) {
                el.addEventListener('click', cerrar);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.hidden) cerrar();
            });
        })();
    </script>
@endsection
