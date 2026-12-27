{{-- Bandeja de solicitudes de R.D. de aprobación del TI (SolicitudRdTiController::index).
     Mismo diseño compacto que las otras bandejas (css/pk-titulacion.css). --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'RD de aprobación de TI — Titulación')
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\Solicitud;
        use Illuminate\Support\Str;
        $total = $conteo->sum();
        $url = fn (array $extra) => route('titulacion.solicitudes-rd-ti.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
        $hayFiltros = collect($filtros)->except('resaltar')->filter(fn ($v) => filled($v))->isNotEmpty();
        $etiquetas = ['recibida' => 'Por atender', 'atendida' => 'Atendidas', 'observada' => 'Observadas'];
        [$codigo, $monto] = Solicitud::PAGO_RD_TI;
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-gavel"></i> Titulación · Solicitudes · Secretaría</div>
                <h1 class="tl-hero__titulo">R.D. de aprobación de TI</h1>
                <p class="tl-hero__sub">Solicitudes de emisión de Resolución Directoral de aprobación del Trabajo de Investigación (código {{ $codigo }}, S/ {{ number_format($monto, 2) }}).</p>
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
            <form method="GET" action="{{ route('titulacion.solicitudes-rd-ti.index') }}" class="tl-filtros ca-filtros">
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="rdti-q">Buscar</label>
                    <div class="tl-buscar">
                        <i class="fas fa-search"></i>
                        <input type="search" id="rdti-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Nombre, DNI, boleta, expediente, título, correo…">
                    </div>
                </div>
                <div class="tl-filtro">
                    <label for="rdti-estado">Estado</label>
                    <select id="rdti-estado" name="estado" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::ESTADOS as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['estado'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rdti-anio">Año</label>
                    <select id="rdti-anio" name="anio" class="form-control">
                        <option value="">Todos</option>
                        @foreach ($anios as $a)<option value="{{ $a }}" @selected((string) ($filtros['anio'] ?? '') === (string) $a)>{{ $a }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.solicitudes-rd-ti.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            <div class="tl-resumen">
                <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
            </div>

            <div class="table-responsive">
                <table class="table titulacion-tabla ca-tabla">
                    <thead>
                        <tr><th>Recibida</th><th>Tesistas</th><th>Trabajo de Investigación</th><th>Programa / Mod.</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $r)
                            @php
                                $resaltada = $resaltar === $r->id;
                                $s = $r->solicitante;
                                $idFila = 'rdti-'.$r->id;
                                $pendiente = $r->estado === 'recibida';
                                $informes = $r->urls('archivo');
                                $actas = $r->urls('acta_ti');
                                $comprobantes = $r->urls('comprobante');
                                $fichaDe = $r->seguimiento?->user_id ?? ($s?->seguimientoTitulacion ? $s->id : null);
                                $integrantes = collect($r->integrantes ?? [])->filter(fn ($i) => filled($i['nombre'] ?? null))->values();
                                $primero = $integrantes->first()['nombre'] ?? ($s ? trim($s->apellidos.', '.$s->name) : '—');
                                $resto = $integrantes->slice(1)->pluck('nombre');
                                $expediente = $r->seguimiento?->numero_expediente ? \App\Services\Titulacion\Expediente::mostrar($r->seguimiento->numero_expediente) : null;
                                $numeroRd = $r->datos['numero_rd'] ?? null;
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
                                                @if ($r->numero_boleta)<span class="ca-marca" title="Número de boleta electrónica"><i class="fas fa-receipt"></i>{{ $r->numero_boleta }}</span>@endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="ca-c-titulo">
                                    <span class="ca-titulo" title="{{ $r->titulo }}">{{ $r->titulo ?: '—' }}</span>
                                    @if ($numeroRd)
                                        <small class="ca-una-linea ca-linea">
                                            <span class="ca-marca ca-marca--verde"><i class="fas fa-gavel"></i>R.D. {{ $numeroRd }}</span>
                                        </small>
                                    @endif
                                </td>
                                <td class="ca-c-programa">
                                    <small title="{{ $r->programa_estudios }}">{{ $r->programa_estudios ? Str::after($r->programa_estudios, 'Educación ') : '—' }}</small>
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
                                    @include('titulacion.solicitudes-rd-ti._detalle_fila', [
                                        'r' => $r,
                                        'rdsPorSolicitud' => $rdsPorSolicitud,
                                        'destinatariosPorSolicitud' => $destinatariosPorSolicitud,
                                        'puedeAtender' => $puedeAtender,
                                        'puedeCorreo' => $puedeCorreo,
                                        'puedeEditar' => $puedeEditar,
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ $hayFiltros ? 'Ninguna solicitud coincide con los filtros.' : 'Todavía no hay solicitudes de R.D. de aprobación de TI.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($registros->hasPages())<div class="px-3 pb-3">{{ $registros->links() }}</div>@endif
        </section>
    </div>

    <script src="{{ asset('js/pk-bandeja.js') }}?v={{ filemtime(public_path('js/pk-bandeja.js')) }}"></script>
    @include('titulacion.solicitudes-rd-ti._correo_rd_js')
@endsection
