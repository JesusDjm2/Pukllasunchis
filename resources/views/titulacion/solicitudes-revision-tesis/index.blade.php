{{-- Bandeja de solicitudes de Revisión de Tesis por Docentes Dictaminantes (cód. 32). --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'Revisión de Tesis (Dictaminantes) — Titulación')
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\Solicitud;
        use Illuminate\Support\Str;
        $total = $conteo->sum();
        $url = fn (array $extra) => route('titulacion.solicitudes-revision-tesis.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
        $hayFiltros = collect($filtros)->except('resaltar')->filter(fn ($v) => filled($v))->isNotEmpty();
        $etiquetas = ['recibida' => 'Por atender', 'atendida' => 'Atendidas', 'observada' => 'Observadas'];
        [$codigo, $monto] = Solicitud::PAGO_REVISION_TESIS;
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-user-check"></i> Titulación · Solicitudes · Investigación</div>
                <h1 class="tl-hero__titulo">Revisión de Tesis (Dictaminantes)</h1>
                <p class="tl-hero__sub">Solicitudes de designación y revisión por dictaminantes (cód. {{ $codigo }}, S/ {{ number_format($monto, 2) }}). Plazo: hasta {{ Solicitud::DIAS_REVISION_TESIS }} días hábiles.</p>
            </div>
            <div class="tl-hero__acciones">
                <a href="{{ route('titulacion.index') }}" class="tl-hero__btn"><i class="fas fa-arrow-left"></i>Volver a Titulación</a>
            </div>
            <div class="tl-hero__stats">
                <div class="tl-hero__pista">
                    <a href="{{ $url(['estado' => null]) }}" class="tl-stat tl-stat--link {{ empty($filtros['estado']) ? 'is-activo' : '' }}">
                        <span class="tl-stat__num">{{ $total }}</span><span class="tl-stat__eti">Todas</span>
                    </a>
                    @foreach (Solicitud::ESTADOS as $clave => $nombre)
                        <a href="{{ $url(['estado' => $clave]) }}" class="tl-stat tl-stat--link {{ $clave === 'recibida' ? 'tl-stat--oro' : '' }} {{ ($filtros['estado'] ?? null) === $clave ? 'is-activo' : '' }}">
                            <span class="tl-stat__num">{{ $conteo[$clave] ?? 0 }}</span><span class="tl-stat__eti">{{ $etiquetas[$clave] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </header>

        <div class="al-ui">
            @include('titulacion.solicitudes._pestanas')
            @if (session('success'))<div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>@endif
            @if (session('error'))<div class="al-aviso is-mal"><i class="fas fa-exclamation-circle"></i><div>{{ session('error') }}</div></div>@endif
            @if ($errors->any())<div class="al-aviso is-mal"><i class="fas fa-exclamation-circle"></i><div>{{ $errors->first() }}</div></div>@endif
        </div>

        <section class="tl-tabla-card">
            <form method="GET" action="{{ route('titulacion.solicitudes-revision-tesis.index') }}" class="tl-filtros ca-filtros">
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="rtes-q">Buscar</label>
                    <div class="tl-buscar">
                        <i class="fas fa-search"></i>
                        <input type="search" id="rtes-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Nombre, DNI, boleta, expediente, título…">
                    </div>
                </div>
                <div class="tl-filtro">
                    <label for="rtes-dict">Dictaminante</label>
                    <select id="rtes-dict" name="dictaminante" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::DICTAMINANTES_SOLICITADOS as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['dictaminante'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rtes-estado">Estado</label>
                    <select id="rtes-estado" name="estado" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::ESTADOS as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['estado'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rtes-anio">Año</label>
                    <select id="rtes-anio" name="anio" class="form-control">
                        <option value="">Todos</option>
                        @foreach ($anios as $a)<option value="{{ $a }}" @selected((string) ($filtros['anio'] ?? '') === (string) $a)>{{ $a }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.solicitudes-revision-tesis.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            <div class="tl-resumen">
                <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
            </div>

            <div class="table-responsive">
                <table class="table titulacion-tabla ca-tabla">
                    <thead>
                        <tr><th>Recibida</th><th>Tesistas</th><th>Tesis / Dictaminante</th><th>Programa / Mod.</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $r)
                            @php
                                $resaltada = $resaltar === $r->id;
                                $s = $r->solicitante;
                                $idFila = 'rtes-'.$r->id;
                                $pendiente = $r->estado === 'recibida';
                                $fichaDe = $r->seguimiento?->user_id ?? ($s?->seguimientoTitulacion ? $s->id : null);
                                $integrantes = collect($r->integrantes ?? [])->filter(fn ($i) => filled($i['nombre'] ?? null))->values();
                                $primero = $integrantes->first()['nombre'] ?? ($s ? trim($s->apellidos.', '.$s->name) : '—');
                                $resto = $integrantes->slice(1)->pluck('nombre');
                                $expediente = $r->seguimiento?->numero_expediente ? \App\Services\Titulacion\Expediente::mostrar($r->seguimiento->numero_expediente) : null;
                                $dictSol = Solicitud::DICTAMINANTES_SOLICITADOS[$r->datos['dictaminante_solicitado'] ?? ''] ?? null;
                                $res = $r->datos['resultado'] ?? null;
                                $estadoCss = ['recibida' => 'enviada', 'atendida' => 'emitida', 'observada' => 'observada'][$r->estado] ?? $r->estado;
                            @endphp
                            <tr class="ca-fila {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}">
                                <td class="ca-c-fecha">
                                    <strong>{{ $r->created_at->format('d/m/Y') }}</strong>
                                    <small>{{ $r->created_at->format('H:i') }}</small>
                                </td>
                                <td class="ca-c-grupo">
                                    <div class="ca-persona">
                                        <strong>{{ $primero }}</strong>
                                        @if ($resto->isNotEmpty())<small class="ca-una-linea" title="{{ $resto->implode("\n") }}">con {{ $resto->implode(', ') }}</small>@endif
                                        @if ($expediente || $r->numero_boleta)
                                            <span class="ca-marcas">
                                                @if ($expediente)<span class="ca-marca">Exp. {{ $expediente }}</span>@endif
                                                @if ($r->numero_boleta)<span class="ca-marca"><i class="fas fa-receipt"></i>{{ $r->numero_boleta }}</span>@endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="ca-c-titulo">
                                    <span class="ca-titulo" title="{{ $r->titulo }}">{{ $r->titulo ?: '—' }}</span>
                                    @if ($dictSol)<small class="ca-una-linea ca-linea"><span class="ca-chip">{{ $dictSol }}</span></small>@endif
                                </td>
                                <td class="ca-c-programa">
                                    <small title="{{ $r->programa_estudios }}">{{ $r->programa_estudios ? Str::after($r->programa_estudios, 'Educación ') : '—' }}</small>
                                    @if ($r->datos['modalidad'] ?? null)<span class="ca-chip">{{ $r->datos['modalidad'] }}</span>@endif
                                </td>
                                <td class="ca-c-estado">
                                    <span class="ca-estado ca-estado--{{ $estadoCss }}">{{ $res === 'apto' ? 'Tesis apta' : ($res === 'observado' ? 'Con observaciones' : (Solicitud::ESTADOS[$r->estado] ?? $r->estado)) }}</span>
                                    @if ($r->atendido_en)<small class="d-block text-muted">{{ $r->atendido_en->format('d/m/Y') }}{{ $r->atendidoPor ? ' · '.Str::before($r->atendidoPor->name, ' ') : '' }}</small>@endif
                                </td>
                                <td class="ca-acciones">
                                    @if (filled($r->archivo))
                                        <a href="{{ $r->archivo }}" target="_blank" rel="noopener" class="btn btn-sm tp-btn tp-btn--claro" title="Abrir Google Docs de la Tesis"><i class="fas fa-external-link-alt"></i></a>
                                    @endif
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
                                            @if ($dictSol)<div class="tp-carta-ancho"><dt>Solicita revisión de</dt><dd><strong>{{ $dictSol }}</strong></dd></div>@endif
                                            @if ($r->datos['resumen_cambios'] ?? null)<div class="tp-carta-ancho"><dt>Modificaciones tras exposición de TI</dt><dd class="tp-carta-mensaje">{{ $r->datos['resumen_cambios'] }}</dd></div>@endif
                                            <div class="tp-carta-ancho"><dt>Grupo de Investigación</dt><dd>
                                                @forelse ($integrantes as $i)
                                                    <span class="ca-integrante">{{ $i['nombre'] }}@unless ($i['user_id'] ?? null)<i class="fas fa-user-slash" title="No se reconoció en el sistema"></i>@endunless</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </dd></div>
                                            @if ($s)<div><dt>Envió</dt><dd>{{ trim($s->apellidos.', '.$s->name) }}<br><small class="text-muted">DNI {{ $s->dni ?: '—' }}</small></dd></div>@endif
                                            @if ($r->celulares)<div><dt>Celular</dt><dd>{{ $r->celulares }}</dd></div>@endif
                                            @if ($r->correo)<div><dt>Correo</dt><dd>{{ $r->correo }}</dd></div>@endif
                                            @if ($r->numero_boleta)<div><dt>N° de Boleta</dt><dd><strong>{{ $r->numero_boleta }}</strong></dd></div>@endif
                                            @if ($r->observacion)<div class="tp-carta-ancho"><dt>{{ $r->estado === 'observada' ? 'Observación' : 'Mensaje de atención' }}</dt><dd class="tp-carta-mensaje">{{ $r->observacion }}</dd></div>@endif
                                        </dl>
                                        <div class="ca-lateral">
                                            <span class="ca-lateral__titulo">Anexos</span>
                                            <div class="ca-anexos">
                                                @if (filled($r->archivo))<a href="{{ $r->archivo }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-external-link-alt"></i>Google Docs Tesis</a>@endif
                                                @foreach ($r->urls('tesis_word') as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-word"></i>Tesis Word</a>@endforeach
                                                @foreach ($r->urls('tesis_pdf') as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-pdf"></i>Tesis PDF</a>@endforeach
                                                @foreach ($r->urls('observaciones_exposicion') as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-audio"></i>Obs. exposición {{ count($r->urls('observaciones_exposicion')) > 1 ? ($n + 1) : '' }}</a>@endforeach
                                                @foreach ($r->urls('comprobante') as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-invoice-dollar"></i>Boleta{{ count($r->urls('comprobante')) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                                @foreach ($r->urls('productos_pedagogicos') as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-box-open"></i>Producto {{ $n + 1 }}</a>@endforeach
                                                @foreach ($r->urls('informe') as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-file-signature"></i>Informe dictamen</a>@endforeach
                                            </div>

                                            @if ($r->urls('fotos'))
                                                <span class="ca-lateral__titulo mt-2">Fotografías</span>
                                                <div class="rt-fotos">
                                                    @foreach ($r->urls('fotos') as $idx => $fotoUrl)
                                                        <a href="{{ $fotoUrl }}" target="_blank" rel="noopener" class="rt-foto">
                                                            <img src="{{ $fotoUrl }}" alt="Foto tesista {{ $idx + 1 }}">
                                                            <span>Integrante {{ $idx + 1 }}</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if ($pendiente && $puedeAtender)
                                                <span class="ca-lateral__titulo mt-2">Atender solicitud</span>
                                                <form method="POST" action="{{ route('titulacion.solicitudes-revision-tesis.atender', $r->id) }}" enctype="multipart/form-data" class="rt-atender">
                                                    @csrf
                                                    <input type="hidden" name="fila" value="{{ $r->id }}">
                                                    <div class="rt-resultado">
                                                        <label><input type="radio" name="resultado" value="apto" required><span><i class="fas fa-check"></i>Tesis apta</span></label>
                                                        <label><input type="radio" name="resultado" value="observado"><span><i class="fas fa-comment-dots"></i>Con observaciones</span></label>
                                                    </div>
                                                    <label class="rt-campo">Informe del dictaminante <small>(PDF o Word, máx. 10 MB)</small>
                                                        <input type="file" name="informe" accept=".pdf,.doc,.docx" class="form-control-file form-control-sm">
                                                    </label>
                                                    <label class="rt-campo">Mensaje para los tesistas <small>(opcional)</small>
                                                        <textarea name="mensaje" rows="2" maxlength="1500" class="form-control form-control-sm"></textarea>
                                                    </label>
                                                    <button type="submit" class="btn tp-btn btn-block"><i class="fas fa-check mr-1"></i>Guardar respuesta</button>
                                                </form>
                                                <details class="ca-observar">
                                                    <summary><i class="fas fa-undo mr-1"></i>Observar la solicitud</summary>
                                                    <form method="POST" action="{{ route('titulacion.solicitudes-revision-tesis.observar', $r->id) }}" class="mt-2">
                                                        @csrf
                                                        <textarea name="observacion" rows="3" maxlength="1500" required class="form-control form-control-sm" placeholder="¿Qué debe corregir?"></textarea>
                                                        <button type="submit" class="btn btn-sm tp-btn tp-btn--claro mt-2"><i class="fas fa-paper-plane mr-1"></i>Enviar observación</button>
                                                    </form>
                                                </details>
                                            @endif

                                            @if ($fichaDe || $puedeEditar)
                                                <div class="ca-enlaces">
                                                    @if ($fichaDe)<a href="{{ route('titulacion.index', ['ver' => $fichaDe, 'tab' => 'proceso', 'paso' => 'tesis_dictaminantes']) }}"><i class="fas fa-user-graduate"></i>Ficha (Dictaminantes)</a>@endif
                                                    @if ($puedeEditar)<a href="{{ route('titulacion.solicitudes.editar', $r->id) }}"><i class="fas fa-pen"></i>Editar la solicitud</a>@endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ $hayFiltros ? 'Ninguna solicitud coincide con los filtros.' : 'Todavía no hay solicitudes de revisión de Tesis.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($registros->hasPages())<div class="px-3 pb-3">{{ $registros->links() }}</div>@endif
        </section>
    </div>

    <script src="{{ asset('js/pk-bandeja.js') }}?v={{ filemtime(public_path('js/pk-bandeja.js')) }}"></script>
    <script>
        document.addEventListener('click', function (e) {
            var b = e.target.closest('.js-ca-revisar');
            if (!b) return;
            var det = document.getElementById(b.getAttribute('aria-controls'));
            if (!det) return;
            det.hidden = !det.hidden;
            b.setAttribute('aria-expanded', det.hidden ? 'false' : 'true');
        });
    </script>
@endsection
