{{-- Bandeja de solicitudes de aprobación de PTI (SolicitudPtiController::index). Por ahora llegan del formulario
     de Google (importadas); Investigación atiende cada una iniciando el proceso desde la solicitud. Mismo
     diseño que los registros de cartas de aceptación (css/pk-titulacion.css, clases tl-* y ca-*). --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'Solicitudes de PTI — Titulación')
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\Solicitud;
        use App\Http\Controllers\Titulacion\InicioProcesoController as Inicio;
        use Illuminate\Support\Str;
        $total = $conteo->sum();
        $url = fn (array $extra) => route('titulacion.solicitudes-pti.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
        $hayFiltros = collect($filtros)->except('resaltar')->filter(fn ($v) => filled($v))->isNotEmpty();
        $etiquetas = ['recibida' => 'Por atender', 'atendida' => 'Atendidas', 'observada' => 'Observadas'];
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-file-signature"></i> Titulación · Solicitudes · Investigación</div>
                <h1 class="tl-hero__titulo">Solicitudes de PTI</h1>
                <p class="tl-hero__sub">Solicitudes de aprobación del Plan de Trabajo de Investigación y asignación de asesor (código {{ \App\Services\Titulacion\TramitesExtraordinarios::TIPOS['aprobacion_pti']['codigo'] }}). Por ahora llegan por el formulario de Google; cada una se atiende iniciando el proceso con sus datos ya puestos.</p>
            </div>
            <div class="tl-hero__acciones">
                <a href="{{ route('titulacion.index') }}" class="tl-hero__btn"><i class="fas fa-arrow-left"></i>Volver a Titulación</a>
                <a href="{{ route('titulacion.habilitaciones.index') }}" class="tl-hero__btn" title="Excepciones: alumnos autorizados a solicitar su PTI antes del Ciclo IX"><i class="fas fa-user-check"></i>Habilitar alumnos</a>
                @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.solicitudes-pti.importar'))
                    <a href="{{ route('titulacion.solicitudes-pti.importar') }}" class="tl-hero__btn" title="Registrar las solicitudes hechas con el formulario de Google (Excel de respuestas)"><i class="fas fa-file-import"></i>Importar del formulario de Google</a>
                @endif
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
            @unless ($puedeIniciar)
                <div class="al-aviso is-info"><i class="fas fa-eye"></i><div>Las solicitudes de PTI las atienden el Área de Investigación o Secretaría (iniciar el proceso u observar).@if ($puedeEditar) Secretaría puede corregir sus datos con «Editar la solicitud».@endif</div></div>
            @endunless
        </div>

        <section class="tl-tabla-card">
            <form method="GET" action="{{ route('titulacion.solicitudes-pti.index') }}" class="tl-filtros ca-filtros">
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="sp-q">Buscar</label>
                    <div class="tl-buscar">
                        <i class="fas fa-search"></i>
                        <input type="search" id="sp-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Nombre, DNI, expediente, título, correo, celular…">
                    </div>
                </div>
                <div class="tl-filtro">
                    <label for="sp-estado">Estado</label>
                    <select id="sp-estado" name="estado" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::ESTADOS as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['estado'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="sp-programa">Programa</label>
                    <select id="sp-programa" name="programa" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::PROGRAMAS_ESTUDIOS as $p)<option value="{{ $p }}" @selected(($filtros['programa'] ?? '') === $p)>{{ $p }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="sp-area">Área</label>
                    <select id="sp-area" name="area" class="form-control">
                        <option value="">Todas</option>
                        @foreach (Solicitud::AREAS as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['area'] ?? '') === $clave)>{{ $clave }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="sp-origen">Origen</label>
                    <select id="sp-origen" name="origen" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::ORIGENES as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['origen'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="sp-anio">Año</label>
                    <select id="sp-anio" name="anio" class="form-control">
                        <option value="">Todos</option>
                        @foreach ($anios as $a)<option value="{{ $a }}" @selected((string) ($filtros['anio'] ?? '') === (string) $a)>{{ $a }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="sp-desde">Recibidas desde</label>
                    <input type="date" id="sp-desde" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="form-control">
                </div>
                <div class="tl-filtro">
                    <label for="sp-hasta">hasta</label>
                    <input type="date" id="sp-hasta" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="form-control">
                </div>
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.solicitudes-pti.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            <div class="tl-resumen">
                <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
            </div>

            <div class="table-responsive">
                <table class="table titulacion-tabla ca-tabla">
                    <thead>
                        <tr><th>Recibida</th><th>Grupo de investigación</th><th>Plan de Trabajo de Investigación</th><th>Programa</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $r)
                            @php
                                $resaltada = $resaltar === $r->id;
                                $s = $r->solicitante;
                                $idFila = 'sp-'.$r->id;
                                $ptis = $r->urls('archivo');
                                $comprobantes = $r->urls('comprobante');
                                // Puede iniciarse desde aquí: está por atender, se sabe quién la envió y esa persona puede iniciar.
                                $motivo = $r->estado === 'recibida' && $s ? Inicio::motivoNoPuede($s) : null;
                                $fichaDe = $r->seguimiento?->user_id ?? ($s?->seguimientoTitulacion ? $s->id : null);
                                // Fila compacta: el primer integrante destacado, el resto en una línea; marcas solo si aplican.
                                $integrantes = collect($r->integrantes ?? [])->filter(fn ($i) => filled($i['nombre'] ?? null))->values();
                                $primero = $integrantes->first()['nombre'] ?? ($s ? trim($s->apellidos.', '.$s->name) : '—');
                                $resto = $integrantes->slice(1)->pluck('nombre');
                                $sinCuenta = $integrantes->filter(fn ($i) => empty($i['user_id']))->count();
                                $reinicio = (bool) $s?->seguimientoTitulacion?->pti?->estaVencido();
                                $expediente = $r->seguimiento?->numero_expediente ? \App\Services\Titulacion\Expediente::mostrar($r->seguimiento->numero_expediente) : null;
                                // «D1-Línea 4. Recuperación…» → código en chip + descripción en una línea.
                                $linea = $r->linea();
                                [$lineaCod, $lineaTxt] = $linea && preg_match('/^(D\d+\s*-\s*L[ií]nea\s*\d+)\.?\s*(.*)$/u', $linea, $m) ? [$m[1], $m[2]] : [null, $linea ?: $r->area()];
                                $pendiente = $r->estado === 'recibida';
                            @endphp
                            <tr class="ca-fila {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}">
                                <td class="ca-c-fecha">
                                    <strong>{{ $r->created_at->format('d/m/Y') }}</strong>
                                    <small>{{ $r->created_at->format('H:i') }}</small>
                                </td>
                                <td class="ca-c-grupo">
                                    <div class="ca-persona">
                                        <strong>{{ $primero }}</strong>
                                        @if ($resto->isNotEmpty())
                                            <small class="ca-una-linea" title="{{ $resto->implode("\n") }}">con {{ $resto->implode(', ') }}</small>
                                        @endif
                                        @if ($expediente || $sinCuenta || $reinicio)
                                            <span class="ca-marcas">
                                                @if ($expediente)<span class="ca-marca">Exp. {{ $expediente }}</span>@endif
                                                @if ($reinicio)<span class="ca-marca ca-marca--ambar" title="Su PTI anterior venció: esta solicitud registra uno nuevo"><i class="fas fa-redo-alt"></i>Reinicio</span>@endif
                                                @if ($sinCuenta)<span class="ca-marca ca-marca--rojo" title="{{ $sinCuenta === 1 ? 'Un integrante no se reconoció' : $sinCuenta.' integrantes no se reconocieron' }} en el sistema"><i class="fas fa-user-slash"></i>{{ $sinCuenta }} sin cuenta</span>@endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="ca-c-titulo">
                                    <span class="ca-titulo" title="{{ $r->titulo }}">{{ $r->titulo }}</span>
                                    @if ($lineaTxt || $lineaCod)
                                        <small class="ca-una-linea ca-linea" title="{{ trim($r->area().' — '.$linea, ' —') }}">@if ($lineaCod)<span class="ca-marca">{{ $lineaCod }}</span>@endif{{ $lineaTxt }}</small>
                                    @endif
                                </td>
                                <td class="ca-c-programa">
                                    <small title="{{ $r->programa_estudios }}">{{ $r->programa_estudios ? Str::after($r->programa_estudios, 'Educación ') : '—' }}</small>
                                    @if ($r->ciclo)<span class="ca-chip">{{ $r->ciclo }}</span>@endif
                                </td>
                                <td class="ca-c-estado">
                                    <span class="ca-estado ca-estado--{{ ['recibida' => 'enviada', 'atendida' => 'emitida', 'observada' => 'observada'][$r->estado] ?? $r->estado }}">{{ Solicitud::ESTADOS[$r->estado] ?? $r->estado }}</span>
                                    @if ($r->origen === 'formulario')<i class="fab fa-google ca-origen-ico" title="Importada del formulario de Google"></i>@elseif ($r->origen !== 'sistema')<i class="fas fa-keyboard ca-origen-ico" title="Registrada a mano"></i>@endif
                                    @if ($r->atendido_en)<small class="d-block text-muted">{{ $r->atendido_en->format('d/m/Y') }}{{ $r->atendidoPor ? ' · '.Str::before($r->atendidoPor->name, ' ') : '' }}</small>@endif
                                </td>
                                <td class="ca-acciones">
                                    @if ($ptis)
                                        <a href="{{ $ptis[0] }}" target="_blank" rel="noopener" class="btn btn-sm tp-btn tp-btn--claro" title="Abrir el PTI"><i class="fas fa-file-alt"></i></a>
                                    @endif
                                    <button type="button" class="btn btn-sm tp-btn {{ $pendiente && $puedeIniciar ? '' : 'tp-btn--claro' }} js-ca-revisar" aria-expanded="{{ $resaltada ? 'true' : 'false' }}" aria-controls="{{ $idFila }}-det">
                                        <i class="fas fa-chevron-down mr-1"></i>{{ $pendiente && $puedeIniciar ? 'Atender' : 'Ver' }}
                                    </button>
                                </td>
                            </tr>
                            <tr class="ca-detalle {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}-det" @unless ($resaltada) hidden @endunless>
                                <td colspan="6">
                                    <div class="ca-detalle__grid">
                                        <dl class="tp-carta-datos mb-0">
                                            <div class="tp-carta-ancho"><dt>Título del Plan de Trabajo de Investigación</dt><dd>“{{ $r->titulo }}”</dd></div>
                                            <div class="tp-carta-ancho"><dt>Integrantes (como los escribieron)</dt><dd>
                                                @forelse ($integrantes as $i)
                                                    <span class="ca-integrante">{{ $i['nombre'] }}@unless ($i['user_id'] ?? null)<i class="fas fa-user-slash" title="No se reconoció en el sistema"></i>@endunless</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </dd></div>
                                            @if ($r->area() || $linea)<div class="tp-carta-ancho"><dt>Área y línea de investigación</dt><dd>{{ $r->area() }}@if ($r->area() && $linea)<br>@endif{{ $linea }}</dd></div>@endif
                                            @if ($s)<div><dt>Envió</dt><dd>{{ trim($s->apellidos.', '.$s->name) }}<br><small class="text-muted">DNI {{ $s->dni ?: '—' }}</small></dd></div>@endif
                                            @if ($r->correo)<div><dt>Correo</dt><dd>{{ $r->correo }}</dd></div>@endif
                                            @if ($r->celulares)<div><dt>Celulares</dt><dd>{{ $r->celulares }}</dd></div>@endif
                                            @if ($r->programa_estudios || $r->ciclo)<div><dt>Programa · ciclo</dt><dd>{{ $r->programa_estudios ?: '—' }}{{ $r->ciclo ? ' · '.$r->ciclo : '' }}</dd></div>@endif
                                            <div><dt>Declaración de veracidad</dt><dd>{{ $r->declaracion ? 'Aceptada' : '—' }}</dd></div>
                                            @if ($r->origen === 'formulario')
                                                <div class="tp-carta-ancho"><dt>Origen</dt><dd><small>Formulario de Google · hoja «{{ $r->datos['hoja'] ?? '—' }}», fila {{ $r->datos['fila'] ?? '—' }}
                                                    · reconocida por {{ Str::lower(\App\Services\Titulacion\ReconocerPersonas::METODOS[$r->datos['reconocido_por'] ?? ''] ?? '—') }}.</small></dd></div>
                                            @endif
                                            @if ($r->observacion)<div class="tp-carta-ancho"><dt>{{ $r->estado === 'observada' ? 'Observación' : 'Nota' }}</dt><dd class="tp-carta-mensaje">{{ $r->observacion }}</dd></div>@endif
                                        </dl>
                                        <div class="ca-lateral">
                                            <span class="ca-lateral__titulo">Anexos</span>
                                            <div class="ca-anexos">
                                                @foreach ($ptis as $n => $e)
                                                    <a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti" title="Abrir en otra pestaña"><i class="fas fa-file-alt"></i>PTI{{ count($ptis) > 1 ? ' '.($n + 1) : '' }}</a>
                                                @endforeach
                                                @foreach ($comprobantes as $n => $e)
                                                    <a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo" title="Abrir en otra pestaña"><i class="fas fa-file-invoice-dollar"></i>Comprobante{{ count($comprobantes) > 1 ? ' '.($n + 1) : '' }}</a>
                                                @endforeach
                                            </div>
                                            @if (! $ptis || ! $comprobantes)
                                                <small class="ca-falta"><i class="fas fa-exclamation-triangle"></i>{{ ! $ptis && ! $comprobantes ? 'Sin PTI ni comprobante' : (! $ptis ? 'Sin el archivo del PTI' : 'Sin comprobante') }}</small>
                                            @endif

                                            @if ($pendiente && $puedeIniciar)
                                                <span class="ca-lateral__titulo">Atender</span>
                                                @if (! $s)
                                                    <small class="text-muted d-block">No se reconoció a quien la envió: inicie el proceso desde su ficha.</small>
                                                @elseif ($motivo)
                                                    <small class="text-muted d-block">No se puede iniciar desde aquí: {{ $motivo }}.</small>
                                                @else
                                                    <a href="{{ route('titulacion.inicio.crear', [$s->id, 'solicitud' => $r->id]) }}" class="btn tp-btn btn-block">
                                                        <i class="fas {{ $reinicio ? 'fa-redo-alt' : 'fa-play' }} mr-1"></i>{{ $reinicio ? 'Registrar nuevo PTI con estos datos' : 'Iniciar el proceso con estos datos' }}
                                                    </a>
                                                @endif
                                                {{-- Observar: el estudiante la ve en su intranet y la corrige (solo tiene sentido si la envió desde el sistema). --}}
                                                @if ($r->origen === 'sistema')
                                                    <details class="ca-observar">
                                                        <summary><i class="fas fa-undo mr-1"></i>Observar la solicitud</summary>
                                                        <form method="POST" action="{{ route('titulacion.solicitudes-pti.observar', $r->id) }}" class="mt-2">
                                                            @csrf
                                                            <textarea name="observacion" rows="3" maxlength="1500" required class="form-control form-control-sm" placeholder="¿Qué debe corregir? Ej.: el comprobante no corresponde al derecho de trámite."></textarea>
                                                            <button type="submit" class="btn btn-sm tp-btn tp-btn--claro mt-2"><i class="fas fa-paper-plane mr-1"></i>Enviar observación</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            @endif
                                            @if ($puedeIniciar)
                                                <span class="ca-lateral__titulo mt-2">Cambiar estado</span>
                                                <form method="POST" action="{{ route('titulacion.solicitudes-pti.estado', $r->id) }}" class="mt-1">
                                                    @csrf
                                                    <div class="d-flex flex-wrap" style="gap:.35rem;">
                                                        <button type="submit" name="estado" value="recibida" class="btn btn-sm {{ $r->estado === 'recibida' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                                                            Por atender
                                                        </button>
                                                        <button type="submit" name="estado" value="atendida" class="btn btn-sm {{ $r->estado === 'atendida' ? 'btn-success' : 'btn-outline-success' }}">
                                                            Atendida
                                                        </button>
                                                        <button type="button" class="btn btn-sm {{ $r->estado === 'observada' ? 'btn-warning' : 'btn-outline-warning' }}"
                                                                onclick="var b=document.getElementById('{{ $idFila }}-obs-box');b.hidden=false;b.querySelector('textarea').focus();">
                                                            Observada
                                                        </button>
                                                    </div>
                                                    <div id="{{ $idFila }}-obs-box" class="mt-2" @if ($r->estado !== 'observada') hidden @endif>
                                                        <textarea name="observacion" rows="2" maxlength="1500" class="form-control form-control-sm mb-2" placeholder="Razón de la observación…">{{ $r->observacion }}</textarea>
                                                        <button type="submit" name="estado" value="observada" class="btn btn-sm btn-warning"
                                                                onclick="var ta=this.previousElementSibling;if(!ta.value.trim()){ta.setAttribute('required','required');ta.focus();}else{ta.removeAttribute('required');}">
                                                            <i class="fas fa-check mr-1"></i>Guardar observación
                                                        </button>
                                                    </div>
                                                </form>
                                            @endif
                                            @if ($fichaDe || $puedeEditar)
                                                <div class="ca-enlaces">
                                                    @if ($fichaDe)<a href="{{ route('titulacion.index', ['ver' => $fichaDe, 'tab' => 'proceso']) }}"><i class="fas fa-user-graduate"></i>Ficha de titulación</a>@endif
                                                    @if ($puedeEditar)<a href="{{ route('titulacion.solicitudes.editar', $r->id) }}"><i class="fas fa-pen"></i>Editar la solicitud</a>@endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ $hayFiltros ? 'Ninguna solicitud coincide con los filtros.' : 'Todavía no hay solicitudes: importe las del formulario de Google.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($registros->hasPages())
                <div class="px-3 pb-3">{{ $registros->links() }}</div>
            @endif
        </section>
    </div>

    <script src="{{ asset('js/pk-bandeja.js') }}?v={{ filemtime(public_path('js/pk-bandeja.js')) }}"></script>
    <script>
    // «Ver» despliega el detalle de la solicitud bajo su fila.
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.js-ca-revisar');
        if (!b) return;
        var det = document.getElementById(b.getAttribute('aria-controls'));
        det.hidden = !det.hidden;
        b.setAttribute('aria-expanded', det.hidden ? 'false' : 'true');
    });
    </script>
@endsection
