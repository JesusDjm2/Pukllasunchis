{{-- Bandeja de solicitudes de revisión de originalidad (Turnitin) del TI o de la Tesis (SolicitudOriginalidadController).
     Investigación atiende cada una subiendo el reporte y el % de similitud, o la observa. Mismo diseño que las otras
     bandejas de Solicitudes (css/pk-titulacion.css, clases tl-* y ca-*). --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'Revisión de originalidad — Titulación')
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\Solicitud;
        use App\Services\Titulacion\DiasHabiles;
        use Illuminate\Support\Str;
        $total = $conteo->sum();
        $url = fn (array $extra) => route('titulacion.solicitudes-originalidad.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
        $hayFiltros = collect($filtros)->except('resaltar')->filter(fn ($v) => filled($v))->isNotEmpty();
        $etiquetas = ['recibida' => 'Por atender', 'atendida' => 'Atendidas', 'observada' => 'Observadas'];
        $max = Solicitud::SIMILITUD_MAXIMA;
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-spell-check"></i> Titulación · Solicitudes · Investigación</div>
                <h1 class="tl-hero__titulo">Revisión de originalidad</h1>
                <p class="tl-hero__sub">Solicitudes de revisión en Turnitin del Trabajo de Investigación (cód. {{ Solicitud::PAGO_ORIGINALIDAD['ti'][0] }}) y de la Tesis (cód. {{ Solicitud::PAGO_ORIGINALIDAD['tesis'][0] }}). Se atienden subiendo el reporte con el % de similitud (apto hasta {{ $max }} %), en un plazo de {{ Solicitud::DIAS_ORIGINALIDAD }} días hábiles.</p>
            </div>
            <div class="tl-hero__acciones">
                <a href="{{ route('titulacion.index') }}" class="tl-hero__btn"><i class="fas fa-arrow-left"></i>Volver a Titulación</a>
                @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.solicitudes-originalidad.importar'))
                    <a href="{{ route('titulacion.solicitudes-originalidad.importar') }}" class="tl-hero__btn" title="Registrar las solicitudes hechas con el formulario de Google"><i class="fas fa-file-import"></i>Importar del formulario de Google</a>
                @endif
            </div>
            <div class="tl-hero__stats">
                <div class="tl-hero__pista">
                    <a href="{{ $url(['estado' => null]) }}" class="tl-stat tl-stat--link {{ empty($filtros['estado']) ? 'is-activo' : '' }}"><span class="tl-stat__num">{{ $total }}</span><span class="tl-stat__eti">Todas</span></a>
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
            @unless ($puedeAtender)
                <div class="al-aviso is-info"><i class="fas fa-eye"></i><div>Las revisiones de originalidad las atiende el Área de Investigación (reporte o observación).@if ($puedeEditar) Secretaría puede corregir sus datos con «Editar la solicitud».@endif</div></div>
            @endunless
        </div>

        <section class="tl-tabla-card">
            <form method="GET" action="{{ route('titulacion.solicitudes-originalidad.index') }}" class="tl-filtros ca-filtros">
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="so-q">Buscar</label>
                    <div class="tl-buscar"><i class="fas fa-search"></i><input type="search" id="so-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Nombre, DNI, expediente, título, correo…"></div>
                </div>
                <div class="tl-filtro">
                    <label for="so-etapa">Documento</label>
                    <select id="so-etapa" name="etapa" class="form-control"><option value="">TI y Tesis</option>@foreach (Solicitud::ETAPAS as $k => $n)<option value="{{ $k }}" @selected(($filtros['etapa'] ?? '') === $k)>{{ $k === 'ti' ? 'TI' : 'Tesis' }}</option>@endforeach</select>
                </div>
                <div class="tl-filtro">
                    <label for="so-estado">Estado</label>
                    <select id="so-estado" name="estado" class="form-control"><option value="">Todos</option>@foreach (Solicitud::ESTADOS as $k => $n)<option value="{{ $k }}" @selected(($filtros['estado'] ?? '') === $k)>{{ $n }}</option>@endforeach</select>
                </div>
                <div class="tl-filtro">
                    <label for="so-resultado">Resultado</label>
                    <select id="so-resultado" name="resultado" class="form-control">
                        <option value="">Todos</option>
                        <option value="apto" @selected(($filtros['resultado'] ?? '') === 'apto')>Apto (≤ {{ $max }} %)</option>
                        <option value="no_apto" @selected(($filtros['resultado'] ?? '') === 'no_apto')>No apto (&gt; {{ $max }} %)</option>
                        <option value="sin_reporte" @selected(($filtros['resultado'] ?? '') === 'sin_reporte')>Atendida fuera del sistema</option>
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="so-anio">Año</label>
                    <select id="so-anio" name="anio" class="form-control"><option value="">Todos</option>@foreach ($anios as $a)<option value="{{ $a }}" @selected((string) ($filtros['anio'] ?? '') === (string) $a)>{{ $a }}</option>@endforeach</select>
                </div>
                <div class="tl-filtro">
                    <label for="so-origen">Origen</label>
                    <select id="so-origen" name="origen" class="form-control"><option value="">Todos</option>@foreach (Solicitud::ORIGENES as $k => $n)<option value="{{ $k }}" @selected(($filtros['origen'] ?? '') === $k)>{{ $n }}</option>@endforeach</select>
                </div>
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.solicitudes-originalidad.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            <div class="tl-resumen">
                <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
            </div>

            <div class="table-responsive">
                <table class="table titulacion-tabla ca-tabla">
                    <thead><tr><th>Recibida</th><th>Tesistas</th><th>Documento</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                    <tbody>
                        @forelse ($registros as $r)
                            @php
                                $resaltada = $resaltar === $r->id;
                                $idFila = 'so-'.$r->id;
                                $limite = $r->fechaLimite();
                                $quedan = $r->estado === 'recibida' ? DiasHabiles::restantes($limite) : null;
                                $documentos = $r->urls('archivo');
                                $comprobantes = $r->urls('comprobante');
                                $reportes = $r->urls('reporte');
                                $reportesIa = $r->urls('reporte_ia');
                                $sim = $r->similitud();
                                $simIa = $r->similitudIa();
                                $intento = $intentosPorSolicitud[$r->id] ?? 1;
                                $correosSol = $correosPorSolicitud[$r->id] ?? [];
                                $fichaDe = $r->seguimiento?->user_id;
                            @endphp
                            <tr class="ca-fila {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}">
                                <td class="ca-c-fecha">
                                    <strong>{{ $r->created_at->format('d/m/Y') }}</strong><small>{{ $r->created_at->format('H:i') }}</small>
                                    @if ($quedan !== null)
                                        <span class="ca-plazo {{ $quedan < 0 ? 'is-vencido' : ($quedan === 0 ? 'is-hoy' : '') }}">{{ $quedan < 0 ? 'Venció el '.$limite->format('d/m') : ($quedan === 0 ? 'Vence hoy' : 'Hasta el '.$limite->format('d/m')) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="ca-persona">
                                        @foreach ($r->integrantes ?? [] as $i)
                                            <span class="d-block">{{ $i['nombre'] }}@unless ($i['user_id'] ?? null) <small class="text-muted">(sin cuenta reconocida)</small>@endunless</span>
                                        @endforeach
                                        @if ($r->seguimiento?->numero_expediente)<small>Exp. {{ \App\Services\Titulacion\Expediente::mostrar($r->seguimiento->numero_expediente) }}</small>@endif
                                    </div>
                                </td>
                                <td>
                                    <div class="ca-persona">
                                        <span>
                                            <span class="ca-chip">{{ $r->etapa() === 'tesis' ? 'Tesis' : 'TI' }}</span>
                                            <span class="ca-chip">{{ $intento }}.ª revisión</span>
                                        </span>
                                        @if ($r->numero_boleta)
                                            <small class="d-block mt-1"><i class="fas fa-receipt mr-1"></i>{{ $r->numero_boleta }}</small>
                                        @else
                                            <small class="text-muted d-block mt-1">Sin boleta anotada</small>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="ca-estado ca-estado--{{ ['recibida' => 'enviada', 'atendida' => 'emitida', 'observada' => 'observada'][$r->estado] ?? $r->estado }}">{{ Solicitud::ESTADOS[$r->estado] ?? $r->estado }}</span>
                                    @if ($sim !== null)
                                        <small class="d-block mt-1 font-weight-bold {{ $r->esApto() ? 'text-success' : 'text-danger' }}">
                                            {{ rtrim(rtrim(number_format($sim, 2), '0'), '.') }} % orig.
                                            @if ($simIa !== null) · {{ rtrim(rtrim(number_format($simIa, 2), '0'), '.') }} % IA @endif
                                            · {{ $r->esApto() ? 'apto' : 'no apto' }}
                                        </small>
                                    @elseif ($r->estado === 'atendida')
                                        <small class="d-block text-muted mt-1">Fuera del sistema</small>
                                    @endif
                                    @if ($r->origen !== 'sistema')<span class="ca-origen">{{ $r->origen === 'formulario' ? 'Formulario de Google' : 'Registrada a mano' }}</span>@endif
                                </td>
                                <td class="ca-acciones">
                                    @if ($documentos)<a href="{{ $documentos[0] }}" target="_blank" rel="noopener" class="btn btn-sm tp-btn tp-btn--claro" title="Abrir el documento"><i class="fas fa-file-word"></i></a>@endif
                                    <button type="button" class="btn btn-sm tp-btn js-ca-revisar" aria-expanded="{{ $resaltada ? 'true' : 'false' }}" aria-controls="{{ $idFila }}-det">
                                        <i class="fas fa-chevron-down mr-1"></i>{{ $puedeAtender && $r->estado === 'recibida' ? 'Atender' : 'Ver' }}
                                    </button>
                                </td>
                            </tr>
                            <tr class="ca-detalle {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}-det" @unless ($resaltada) hidden @endunless>
                                <td colspan="5">
                                    <div class="ca-detalle__grid">
                                        <dl class="tp-carta-datos mb-0">
                                            <div class="tp-carta-ancho">
                                                <dt>Tesistas y correos de envío</dt>
                                                <dd>
                                                    @forelse ($correosSol as $c)
                                                        <div class="small">
                                                            <strong>{{ $c['nombre'] }}</strong>
                                                            @if ($c['email'])
                                                                <span class="text-muted">· {{ $c['email'] }}</span>
                                                            @else
                                                                <span class="text-danger">· sin correo registrado</span>
                                                            @endif
                                                        </div>
                                                    @empty
                                                        {{ implode('; ', $r->nombresIntegrantes()) ?: '—' }}
                                                    @endforelse
                                                </dd>
                                            </div>
                                            <div class="tp-carta-ancho"><dt>{{ Solicitud::ETAPAS[$r->etapa()] ?? 'Documento' }}</dt><dd class="small">“{{ $r->titulo ?: '—' }}”</dd></div>
                                            @if ($r->numero_boleta)<div><dt>Boleta(s)</dt><dd><strong>{{ $r->numero_boleta }}</strong></dd></div>@endif
                                            @if ($r->datos['fecha_pago'] ?? null)<div><dt>Fecha de pago</dt><dd>{{ $r->datos['fecha_pago'] }}</dd></div>@endif
                                            @if ($r->programa_estudios)<div><dt>Programa</dt><dd>{{ Str::after($r->programa_estudios, 'Educación ') }}</dd></div>@endif
                                            @if ($r->ciclo || ($r->datos['modalidad'] ?? null))<div><dt>Ciclo · Mod.</dt><dd>{{ collect([$r->ciclo, $r->datos['modalidad'] ?? null])->filter()->implode(' · ') }}</dd></div>@endif
                                            @if ($r->celulares)<div><dt>Celulares</dt><dd>{{ $r->celulares }}</dd></div>@endif
                                            @if ($r->observacion)<div class="tp-carta-ancho"><dt>{{ $r->estado === 'observada' ? 'Observación' : 'Mensaje con el reporte' }}</dt><dd class="tp-carta-mensaje">{{ $r->observacion }}</dd></div>@endif
                                            @if ($r->atendido_en)<div><dt>{{ $r->estado === 'observada' ? 'Observada' : 'Atendida' }}</dt><dd>{{ $r->atendido_en->format('d/m/Y') }}{{ $r->atendidoPor ? ' · '.$r->atendidoPor->name : '' }}</dd></div>@endif
                                        </dl>
                                        <div class="ca-comprobante">
                                            <span class="tp-label d-block">Anexos</span>
                                            <div class="ca-anexos">
                                                @forelse ($documentos as $n => $e)
                                                    <a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-word"></i><span>Versión final Word{{ count($documentos) > 1 ? ' ('.($n + 1).')' : '' }}</span></a>
                                                @empty
                                                    <small class="text-muted d-block mb-2">Sin el documento.</small>
                                                @endforelse
                                                @if ($r->datos['enlace_drive'] ?? null)
                                                    <a href="{{ $r->datos['enlace_drive'] }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fab fa-google-drive"></i><span>Enlace Drive editable</span></a>
                                                @endif
                                                @foreach ($comprobantes as $n => $e)
                                                    <a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-invoice-dollar"></i><span>Comprobante{{ count($comprobantes) > 1 ? ' ('.($n + 1).')' : '' }}</span></a>
                                                @endforeach
                                                @foreach (Solicitud::enlaces($r->datos['informe_ti'] ?? null) as $e)
                                                    <a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-pdf"></i><span>Informe de TI apto</span></a>
                                                @endforeach
                                                @foreach ($reportes as $e)
                                                    <a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-file-pdf"></i><span>Reporte originalidad</span></a>
                                                @endforeach
                                                @foreach ($reportesIa as $e)
                                                    <a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-robot"></i><span>Reporte IA</span></a>
                                                @endforeach
                                            </div>
                                            @if ($fichaDe)
                                                <a href="{{ route('titulacion.index', ['ver' => $fichaDe, 'tab' => 'proceso']) }}" class="ca-ficha mt-2"><i class="fas fa-user-graduate mr-1"></i>Abrir la ficha de titulación</a>
                                            @endif
                                            @if ($puedeEditar)
                                                <a href="{{ route('titulacion.solicitudes.editar', $r->id) }}" class="ca-ficha"><i class="fas fa-pen mr-1"></i>Editar la solicitud</a>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($r->estado === 'recibida' && $puedeAtender)
                                        @php
                                            $listaCorreos = collect($correosSol)->pluck('email')->filter()->implode(', ') ?: 'Sin correos válidos';
                                            $boletasTxt = $r->numero_boleta ?: '—';
                                            $etapaTxt = $r->etapa() === 'tesis' ? 'Tesis' : 'Trabajo de Investigación';
                                            $ordinalTxt = match ($intento) { 1 => 'primera', 2 => 'segunda', 3 => 'tercera', 4 => 'cuarta', default => $intento.'.ª' };
                                        @endphp
                                        <form method="POST" action="{{ route('titulacion.solicitudes-originalidad.atender', $r->id) }}" enctype="multipart/form-data"
                                              class="tp-form ca-respuesta js-so-form"
                                              data-etapa="{{ $r->etapa() ?: 'ti' }}"
                                              data-etapa-txt="{{ $etapaTxt }}"
                                              data-fecha="{{ $r->created_at?->format('d/m/Y') }}"
                                              data-boletas="{{ $boletasTxt }}"
                                              data-ordinal="{{ $ordinalTxt }}"
                                              data-max="{{ $max }}"
                                              data-para="{{ $listaCorreos }}">
                                            @csrf
                                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap:.5rem;">
                                                <span class="tp-label mb-0"><i class="fas fa-spell-check mr-1"></i>Resultado de Turnitin · {{ $intento }}.ª revisión</span>
                                                <span class="small text-muted">De: <code>titulacion@pukllavirtual.edu.pe</code></span>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-2">
                                                    <div class="p-2 rounded" style="border:1px solid var(--t-borde); background:var(--t-fondo-2);">
                                                        <label class="small font-weight-bold d-block mb-1">% de originalidad <span class="text-danger">*</span>
                                                            <input type="number" name="similitud" step="0.01" min="0" max="100" required class="form-control form-control-sm mt-1 js-so-orig" placeholder="Ej.: 12">
                                                        </label>
                                                        <label class="small font-weight-bold d-block mb-0">Reporte de originalidad (PDF) <span class="text-danger">*</span>
                                                            <input type="file" name="reporte" accept=".pdf,application/pdf" required class="form-control-file form-control-sm mt-1">
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6 mb-2">
                                                    <div class="p-2 rounded" style="border:1px solid var(--t-borde); background:var(--t-fondo-2);">
                                                        <label class="small font-weight-bold d-block mb-1">% de escritura con IA <span class="text-danger">*</span>
                                                            <input type="number" name="similitud_ia" step="0.01" min="0" max="100" required class="form-control form-control-sm mt-1 js-so-ia" placeholder="Ej.: 20">
                                                        </label>
                                                        <label class="small font-weight-bold d-block mb-0">Reporte de escritura con IA (PDF) <span class="text-danger">*</span>
                                                            <input type="file" name="reporte_ia" accept=".pdf,application/pdf" required class="form-control-file form-control-sm mt-1">
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>

                                            <label class="small font-weight-bold d-block mb-2">Observación adicional <small class="text-muted font-weight-normal">(opcional)</small>
                                                <textarea name="mensaje" rows="2" maxlength="2000" class="form-control form-control-sm mt-1 js-so-obs" placeholder="Opcional: observación adicional antes de enviar el correo."></textarea>
                                            </label>

                                            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem;">
                                                <div class="d-flex align-items-center" style="gap:.5rem;">
                                                    <button type="button" class="btn btn-sm tp-btn tp-btn--claro js-so-abrir-preview">
                                                        <i class="fas fa-eye mr-1"></i>Vista previa del correo
                                                        <span class="badge badge-secondary ml-1 js-so-badge">Completa los %</span>
                                                    </button>
                                                    <span class="small text-muted d-none d-md-inline"><i class="fas fa-info-circle mr-1"></i>Apto si ambos ≤ {{ $max }} %</span>
                                                </div>
                                                <button type="submit" class="btn btn-sm tp-btn"><i class="fas fa-paper-plane mr-1"></i>Enviar reportes por correo</button>
                                            </div>
                                        </form>
                                        @if ($r->origen === 'sistema')
                                            <details class="mt-2 px-3 pb-3">
                                                <summary class="small" style="cursor:pointer;"><i class="fas fa-undo mr-1"></i>Observar la solicitud (sin reporte)</summary>
                                                <form method="POST" action="{{ route('titulacion.solicitudes-originalidad.observar', $r->id) }}" class="mt-2">
                                                    @csrf
                                                    <textarea name="observacion" rows="3" maxlength="1500" required class="form-control form-control-sm" placeholder="¿Qué debe corregir? Ej.: el archivo no es la versión final en Word."></textarea>
                                                    <button type="submit" class="btn btn-sm tp-btn tp-btn--claro mt-2"><i class="fas fa-paper-plane mr-1"></i>Enviar observación</button>
                                                </form>
                                            </details>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ $hayFiltros ? 'Ninguna solicitud coincide con los filtros.' : 'Todavía no hay solicitudes: importe las del formulario de Google.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($registros->hasPages())<div class="px-3 pb-3">{{ $registros->links() }}</div>@endif
        </section>
    </div>

    <div class="modal fade" id="modalPreviewTurnitin" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-envelope-open-text mr-2"></i>Vista previa del correo <span class="badge badge-secondary ml-1" id="soPrevBadge"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body small" style="line-height:1.5;">
                    <div><strong>De:</strong> Titulación — EESP Pukllasunchis &lt;titulacion@pukllavirtual.edu.pe&gt;</div>
                    <div><strong>Para:</strong> <span id="soPrevPara">—</span></div>
                    <div><strong>Asunto:</strong> <span id="soPrevAsunto">—</span></div>
                    <div><strong>Adjuntos:</strong> Reporte-Originalidad-Turnitin.pdf, Reporte-Escritura-IA-Turnitin.pdf</div>
                    <hr class="my-2">
                    <pre class="mb-0" id="soPrevCuerpo" style="white-space:pre-wrap;font-family:inherit;font-size:.85rem;color:inherit;background:transparent;border:0;padding:0;"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm tp-btn tp-btn--claro" data-dismiss="modal" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/pk-bandeja.js') }}?v={{ filemtime(public_path('js/pk-bandeja.js')) }}"></script>
    <script>
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.js-ca-revisar');
        if (!b) return;
        var det = document.getElementById(b.getAttribute('aria-controls'));
        det.hidden = !det.hidden;
        b.setAttribute('aria-expanded', det.hidden ? 'false' : 'true');
    });
    var nueva = document.querySelector('.ca-fila.is-resaltada');
    if (nueva) setTimeout(function () { nueva.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 250);

    function construirPreviewTurnitin(form) {
        var origRaw = form.querySelector('.js-so-orig')?.value;
        var iaRaw = form.querySelector('.js-so-ia')?.value;
        var obs = (form.querySelector('.js-so-obs')?.value || '').trim();
        var orig = parseFloat(origRaw);
        var ia = parseFloat(iaRaw);
        var max = parseFloat(form.dataset.max || '20');
        if (isNaN(orig) || isNaN(ia)) {
            return { listo: false, apto: false, asunto: '—', cuerpo: 'Ingresa los porcentajes de originalidad e IA para previsualizar el mensaje.' };
        }

        var apto = orig <= max && ia <= max;
        var origTxt = (origRaw || '').trim() + '%';
        var iaTxt = (iaRaw || '').trim() + '%';
        var boletas = form.dataset.boletas || '—';
        var fecha = form.dataset.fecha || '';
        var etapa = form.dataset.etapa || 'ti';
        var etapaTxt = form.dataset.etapaTxt || 'Tesis';
        var ordinal = form.dataset.ordinal || 'primera';

        var asunto = apto
            ? 'Reporte Turnitin APTO (' + origTxt + ') — Revisión de Originalidad'
            : 'Reporte Turnitin NO APTO (' + origTxt + ') — Repetir revisión';

        var cuerpo;
        if (apto) {
            var sig = etapa === 'tesis'
                ? 'Siguiente paso:\nSolicitar la revisión de la Tesis (Dictaminantes)\n- Pago en Caja Cusco: S/ 100.00 | Cód. 32 | Revisión de Tesis\n- Llenar el Formulario de Revisión de Tesis desde su intranet.'
                : 'Siguiente paso:\nSolicitar la revisión del Trabajo de Investigación por su asesor/a (Cód. 15 · S/ 100.00) desde su intranet.';
            cuerpo =
                'Les saludamos cordialmente. Adjunto enviamos el reporte de originalidad tramitado para su ' + etapaTxt + '.\n' +
                'Esta es la revisión correspondiente a las boletas ' + boletas + ', del trámite solicitado el ' + fecha + ', de su ' + etapaTxt + '.\n\n' +
                'El resultado obtenido es el siguiente:\n' +
                '- Reporte de originalidad: ' + origTxt + '\n' +
                '- Reporte de escritura con IA: ' + iaTxt + '\n\n' +
                'Con el resultado del reporte de originalidad, su trabajo cumple con los criterios establecidos en el Reglamento de Investigación, por lo que puede continuar con el siguiente trámite correspondiente al proceso de titulación.\n\n' +
                (obs ? 'Observación adicional: ' + obs + '\n\n' : '') +
                sig + '\n\nAtentamente,\nTitulación — EESP Pukllasunchis';
        } else {
            cuerpo =
                'Estimados bachilleres / tesistas:\n\n' +
                'Les saludamos cordialmente. Adjuntamos el Reporte de Originalidad correspondiente a la ' + ordinal + ' revisión de su ' + etapaTxt + '.\n' +
                'Esta revisión corresponde a las boletas ' + boletas + '. Los resultados obtenidos son los siguientes:\n' +
                '- Reporte de originalidad: ' + origTxt + '\n' +
                '- Reporte de escritura con IA: ' + iaTxt + '\n\n' +
                'De acuerdo con el Reglamento de Investigación, el porcentaje máximo permitido es de ' + max + '% para ambos reportes.\n\n' +
                (obs ? 'Observación de Titulación: ' + obs + '\n\n' : '') +
                'Recomendación: solicitar cita con la Unidad de Investigación (lunes y martes de 3:00 p. m. a 5:00 p. m., cel. 972 577 170). Luego efectuar el pago (nuevas boletas) y solicitar una nueva revisión.\n\n' +
                'Atentamente,\nTitulación — EESP Pukllasunchis';
        }

        return { listo: true, apto: apto, asunto: asunto, cuerpo: cuerpo };
    }

    function actualizarBadgeTurnitin(form) {
        var badge = form.querySelector('.js-so-badge');
        if (!badge) return;
        var res = construirPreviewTurnitin(form);
        if (!res.listo) {
            badge.className = 'badge badge-secondary ml-1 js-so-badge';
            badge.textContent = 'Completa los %';
            return;
        }
        badge.className = 'badge ml-1 js-so-badge ' + (res.apto ? 'badge-success' : 'badge-danger');
        badge.textContent = res.apto ? 'APTO' : 'NO APTO';
    }

    document.querySelectorAll('.js-so-form').forEach(function (form) {
        ['input', 'change'].forEach(function (ev) {
            form.addEventListener(ev, function (e) {
                if (e.target.matches('.js-so-orig, .js-so-ia, .js-so-obs')) {
                    actualizarBadgeTurnitin(form);
                }
            });
        });
        var btnPrev = form.querySelector('.js-so-abrir-preview');
        if (btnPrev) {
            btnPrev.addEventListener('click', function () {
                var res = construirPreviewTurnitin(form);
                var b = document.getElementById('soPrevBadge');
                b.className = 'badge ml-1 ' + (!res.listo ? 'badge-secondary' : (res.apto ? 'badge-success' : 'badge-danger'));
                b.textContent = !res.listo ? 'Incompleto' : (res.apto ? 'APTO' : 'NO APTO');
                document.getElementById('soPrevPara').textContent = form.dataset.para || '—';
                document.getElementById('soPrevAsunto').textContent = res.asunto;
                document.getElementById('soPrevCuerpo').textContent = res.cuerpo;
                if (window.jQuery) window.jQuery('#modalPreviewTurnitin').modal('show');
            });
        }
        actualizarBadgeTurnitin(form);
    });
    </script>
@endsection
