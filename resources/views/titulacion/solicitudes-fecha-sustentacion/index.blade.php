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
        </section>

        @if ($registros->isEmpty())
            <div class="tp-vacio"><i class="fas fa-calendar-check"></i>No hay solicitudes de fecha de sustentación con estos filtros.</div>
        @else
            <div class="ca-tabla-marco">
                <table class="ca-tabla">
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
                                                @foreach ($dictamenes as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-file-pdf"></i>Dictámenes apta</a>@endforeach
                                                @if ($r->datos['link_tesis'] ?? null)<a href="{{ $r->datos['link_tesis'] }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fab fa-google-drive"></i>Tesis Google Docs</a>@endif
                                                @foreach ($diapositivas as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-powerpoint"></i>Diapositivas</a>@endforeach
                                                @if ($r->datos['link_evidencias'] ?? null)<a href="{{ $r->datos['link_evidencias'] }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-folder-open"></i>Evidencias de campo</a>@endif
                                                @if ($r->datos['link_producto'] ?? null)<a href="{{ $r->datos['link_producto'] }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-box-open"></i>Producto final</a>@endif
                                                @foreach ($constanciaSunedu as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-id-badge"></i>Constancia SUNEDU</a>@endforeach
                                                @foreach ($fotos as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-portrait"></i>Foto {{ $n + 1 }}</a>@endforeach
                                                @foreach ($cartaResp as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-envelope-open-text"></i>Carta de respuesta</a>@endforeach
                                                @foreach ($comprobantes as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-invoice-dollar"></i>Comprobante{{ count($comprobantes) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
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
            <div class="mt-3">{{ $registros->links() }}</div>
        @endif
    </div>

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
    </script>
@endsection
