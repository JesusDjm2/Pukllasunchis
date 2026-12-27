{{-- Registros de solicitudes de carta de aceptación de la IE (CartaAceptacionController::registros).
     Del más reciente al más antiguo, con filtros. Secretaría revisa los datos y el comprobante y envía la
     respuesta de aprobación (correo) u observa; Investigación solo los ve. ?resaltar={lote} (el aviso de la
     campanita) resalta y abre esa solicitud. --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'Cartas de aceptación — Titulación')
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\CartaAceptacion;
        use App\Services\Titulacion\DiasHabiles;
        $total = $conteo->sum();
        $url = fn (array $extra) => route('titulacion.cartas.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
        $hayFiltros = collect($filtros)->except('resaltar')->filter(fn ($v) => filled($v))->isNotEmpty();
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-stamp"></i> Titulación · Solicitudes · Secretaría</div>
                <h1 class="tl-hero__titulo">Cartas de presentación</h1>
                <p class="tl-hero__sub">Solicitudes de los estudiantes para la Institución Educativa donde harán su investigación. Revise los datos y el comprobante y envíe la respuesta de aprobación (plazo: {{ CartaAceptacion::DIAS_RESPUESTA }} días hábiles).</p>
            </div>
            <div class="tl-hero__acciones">
                <a href="{{ route('titulacion.index') }}" class="tl-hero__btn"><i class="fas fa-arrow-left"></i>Volver a Titulación</a>
                @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.cartas.importar'))
                    <a href="{{ route('titulacion.cartas.importar') }}" class="tl-hero__btn" title="Registrar las solicitudes hechas con el formulario de Google (Excel de respuestas)"><i class="fas fa-file-import"></i>Importar del formulario de Google</a>
                @endif
            </div>
            <div class="tl-hero__stats">
                <div class="tl-hero__pista">
                    <a href="{{ $url(['estado' => null]) }}" class="tl-stat tl-stat--link {{ empty($filtros['estado']) ? 'is-activo' : '' }}">
                        <span class="tl-stat__num">{{ $total }}</span><span class="tl-stat__eti">Todas</span>
                    </a>
                    @foreach (CartaAceptacion::ESTADOS as $clave => $nombre)
                        <a href="{{ $url(['estado' => $clave]) }}" class="tl-stat tl-stat--link {{ $clave === 'enviada' ? 'tl-stat--oro' : '' }} {{ ($filtros['estado'] ?? null) === $clave ? 'is-activo' : '' }}">
                            <span class="tl-stat__num">{{ $conteo[$clave] ?? 0 }}</span>
                            <span class="tl-stat__eti">{{ $clave === 'enviada' ? 'Por responder' : ($clave === 'emitida' ? 'Aprobadas' : 'Observadas') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </header>

        <div class="al-ui">
            @include('titulacion.solicitudes._pestanas')
            @if (session('success'))
                <div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
            @endif
            @if (session('error'))
                <div class="al-aviso is-mal"><i class="fas fa-exclamation-circle"></i><div>{{ session('error') }}</div></div>
            @endif
            @if ($errors->any())
                <div class="al-aviso is-mal"><i class="fas fa-exclamation-circle"></i><div>{{ $errors->first() }}</div></div>
            @endif
            @unless ($puedeGestionar)
                <div class="al-aviso is-info"><i class="fas fa-eye"></i><div>Vista de solo lectura: las solicitudes las gestiona Secretaría.</div></div>
            @endunless
        </div>

        <section class="tl-tabla-card">
            <form method="GET" action="{{ route('titulacion.cartas.index') }}" class="tl-filtros ca-filtros">
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="ca-q">Buscar</label>
                    <div class="tl-buscar">
                        <i class="fas fa-search"></i>
                        <input type="search" id="ca-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Nombre, DNI, expediente, institución, director, título, correo…">
                    </div>
                </div>
                <div class="tl-filtro">
                    <label for="ca-estado">Estado</label>
                    <select id="ca-estado" name="estado" class="form-control">
                        <option value="">Todos</option>
                        @foreach (CartaAceptacion::ESTADOS as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(($filtros['estado'] ?? '') === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="ca-formacion">Programa</label>
                    <select id="ca-formacion" name="formacion" class="form-control">
                        <option value="">Todos</option>
                        @foreach (CartaAceptacion::PROGRAMAS_FORMACION as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(($filtros['formacion'] ?? '') === $clave)>{{ $clave }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="ca-origen">Origen</label>
                    <select id="ca-origen" name="origen" class="form-control">
                        <option value="">Todos</option>
                        @foreach (CartaAceptacion::ORIGENES as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(($filtros['origen'] ?? '') === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="ca-desde">Recibidas desde</label>
                    <input type="date" id="ca-desde" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="form-control">
                </div>
                <div class="tl-filtro">
                    <label for="ca-hasta">hasta</label>
                    <input type="date" id="ca-hasta" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="form-control">
                </div>
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.cartas.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            <div class="tl-resumen">
                <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
            </div>

            <div class="table-responsive">
                <table class="table titulacion-tabla ca-tabla">
                    <thead>
                        <tr><th>Recibida</th><th>Estudiante</th><th>Institución Educativa</th><th>Programa</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $r)
                            @php
                                $resaltada = $resaltar && $resaltar === $r->lote;
                                $limite = $r->fechaLimite();
                                $quedan = $r->estado === 'enviada' ? DiasHabiles::restantes($limite) : null;
                                $s = $r->solicitante;
                                $esImagen = in_array($r->extensionComprobante(), ['jpg', 'jpeg', 'png'], true);
                                $idFila = 'ca-'.$r->id;
                                // Comprobante subido (no enlace de Drive del formulario antiguo): se ve en un popup en esta misma vista.
                                $comprobantePopup = $r->comprobante && ! $r->comprobanteEsEnlace();
                                $popupComprobante = $comprobantePopup ? ' js-ca-comprobante' : '';
                                $popupDatos = $comprobantePopup ? 'data-tipo="'.($esImagen ? 'imagen' : 'pdf').'" data-titulo="'.e(trim($s?->apellidos.', '.$s?->name, ', ')).'"' : '';
                                // Si el envío de ESTA fila volvió con errores, sigue abierta y con lo que se escribió.
                                $filaConError = (string) old('carta_fila') === (string) $r->id;
                                $abierta = $resaltada || $filaConError;
                            @endphp
                            <tr class="ca-fila {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}">
                                <td class="ca-c-fecha">
                                    <strong>{{ $r->created_at->format('d/m/Y') }}</strong>
                                    <small>{{ $r->created_at->format('H:i') }}</small>
                                    @if ($quedan !== null)
                                        <span class="ca-plazo {{ $quedan < 0 ? 'is-vencido' : ($quedan === 0 ? 'is-hoy' : '') }}">
                                            {{ $quedan < 0 ? 'Venció el '.$limite->format('d/m') : ($quedan === 0 ? 'Vence hoy' : 'Hasta el '.$limite->format('d/m')) }}
                                        </span>
                                    @endif
                                    @if ($resaltada)<span class="ca-nuevo">Nueva</span>@endif
                                </td>
                                <td>
                                    <div class="ca-persona">
                                        <strong>{{ $s?->apellidos }}, {{ $s?->name }}</strong>
                                        <small>DNI {{ $s?->dni ?: '—' }}@if ($r->seguimiento?->numero_expediente) · Exp. {{ \App\Services\Titulacion\Expediente::mostrar($r->seguimiento->numero_expediente) }}@endif</small>
                                        <small class="ca-grupo" title="Grupo de investigación">{{ \Illuminate\Support\Str::limit($r->grupo, 90) }}</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="ca-persona">
                                        <strong>{{ $r->institucion }}</strong>
                                        @if ($r->director)<small>Dir.: {{ $r->director }}</small>@endif
                                    </div>
                                </td>
                                <td><small>{{ $r->programa_estudios ?: '—' }}</small>@if ($r->programa_formacion)<span class="ca-chip">{{ $r->programa_formacion }}</span>@endif</td>
                                <td>
                                    <span class="ca-estado ca-estado--{{ $r->estado }}">{{ CartaAceptacion::ESTADOS[$r->estado] ?? $r->estado }}</span>
                                    @if ($r->origen !== 'sistema')<span class="ca-origen" title="{{ CartaAceptacion::ORIGENES[$r->origen] ?? '' }}">{{ $r->origen === 'formulario' ? 'Formulario de Google' : 'Registrada a mano' }}</span>@endif
                                    @if ($r->atendido_en)<small class="d-block text-muted mt-1">{{ $r->atendido_en->format('d/m/Y') }}{{ $r->atendidoPor ? ' · '.$r->atendidoPor->name : '' }}</small>@endif
                                </td>
                                <td class="ca-acciones">
                                    @if ($r->comprobante)
                                        <a href="{{ route('mi-titulacion.carta.archivo', [$r->id, 'comprobante']) }}" target="_blank" rel="noopener" class="btn btn-sm tp-btn tp-btn--claro{{ $popupComprobante }}" {!! $popupDatos !!} title="Ver el comprobante de pago"><i class="fas fa-file-invoice-dollar"></i></a>
                                    @endif
                                    <button type="button" class="btn btn-sm tp-btn js-ca-revisar" aria-expanded="{{ $abierta ? 'true' : 'false' }}" aria-controls="{{ $idFila }}-det">
                                        <i class="fas fa-chevron-down mr-1"></i>{{ $puedeGestionar && $r->estado === 'enviada' ? 'Revisar' : 'Ver' }}
                                    </button>
                                </td>
                            </tr>
                            <tr class="ca-detalle {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}-det" @unless ($abierta) hidden @endunless @if ($filaConError) data-con-error @endif>
                                <td colspan="6">
                                    <div class="ca-detalle__grid">
                                        <dl class="tp-carta-datos mb-0">
                                            <div class="tp-carta-ancho"><dt>Grupo de investigación</dt><dd>{{ $r->grupo }}</dd></div>
                                            @if ($r->titulo)<div class="tp-carta-ancho"><dt>Título del trabajo</dt><dd>“{{ $r->titulo }}”</dd></div>@endif
                                            <div><dt>Institución Educativa</dt><dd>{{ $r->institucion }}</dd></div>
                                            @if ($r->director)<div><dt>Director(a)</dt><dd>{{ $r->director }}</dd></div>@endif
                                            @if ($r->correo)<div><dt>Correo institucional</dt><dd>{{ $r->correo }}</dd></div>@endif
                                            @if ($r->celular)<div><dt>Celular</dt><dd><a href="https://wa.me/51{{ preg_replace('/\D/', '', $r->celular) }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp mr-1"></i>{{ $r->celular }}</a></dd></div>@endif
                                            @if ($r->programa_estudios)<div><dt>Programa de Estudios</dt><dd>{{ $r->programa_estudios }}</dd></div>@endif
                                            @if ($r->programa_formacion)<div><dt>Programa de Formación</dt><dd>{{ CartaAceptacion::PROGRAMAS_FORMACION[$r->programa_formacion] ?? $r->programa_formacion }}</dd></div>@endif
                                            <div><dt>Declaración de veracidad</dt><dd>{{ $r->declaracion ? 'Aceptada' : '—' }}</dd></div>
                                            {{-- Lo que traía el formulario antiguo y cómo se reconoció a la persona al importar. --}}
                                            @foreach (['codigo_modular' => 'Código modular de la IE', 'direccion' => 'Dirección de la IE', 'ciclo' => 'Ciclo (al solicitar)'] as $k => $eti)
                                                @if (filled($r->datos_extra[$k] ?? null))<div><dt>{{ $eti }}</dt><dd>{{ $r->datos_extra[$k] }}</dd></div>@endif
                                            @endforeach
                                            @if ($r->origen === 'formulario')
                                                <div class="tp-carta-ancho"><dt>Origen</dt><dd>Formulario de Google · hoja «{{ $r->datos_extra['hoja'] ?? '—' }}», fila {{ $r->datos_extra['fila'] ?? '—' }}
                                                    · reconocida por {{ \Illuminate\Support\Str::lower(\App\Services\Titulacion\ImportarCartasFormulario::METODOS[$r->datos_extra['reconocido_por'] ?? ''] ?? '—') }}. Aprobada fuera del sistema (sin correo).</dd></div>
                                            @endif
                                            @if ($r->observacion && $r->estado !== 'enviada')
                                                <div class="tp-carta-ancho"><dt>{{ $r->estado === 'observada' ? 'Observación enviada' : ($r->origen === 'sistema' ? 'Respuesta enviada' : 'Nota') }}</dt><dd class="tp-carta-mensaje">{{ $r->observacion }}</dd></div>
                                            @endif
                                        </dl>
                                        <div class="ca-comprobante">
                                            <span class="tp-label d-block">Comprobante de pago</span>
                                            @if (! $r->comprobante)
                                                <small class="text-muted">Sin comprobante (registrada fuera del sistema).</small>
                                            @elseif ($r->comprobanteEsEnlace())
                                                <a href="{{ $r->comprobante }}" target="_blank" rel="noopener" class="tp-enlace mb-0"><i class="fab fa-google-drive"></i><span>Abrir el comprobante (Drive)</span><i class="fas fa-external-link-alt"></i></a>
                                            @elseif ($esImagen)
                                                <a href="{{ route('mi-titulacion.carta.archivo', [$r->id, 'comprobante']) }}" target="_blank" rel="noopener" class="{{ trim($popupComprobante) }}" {!! $popupDatos !!} title="Ver el comprobante">
                                                    <img src="{{ route('mi-titulacion.carta.archivo', [$r->id, 'comprobante']) }}" alt="Comprobante de pago" loading="lazy">
                                                </a>
                                            @else
                                                <a href="{{ route('mi-titulacion.carta.archivo', [$r->id, 'comprobante']) }}" target="_blank" rel="noopener" class="tp-enlace mb-0{{ $popupComprobante }}" {!! $popupDatos !!}><i class="fas fa-file-pdf"></i><span>Ver el comprobante (PDF)</span><i class="fas fa-search-plus"></i></a>
                                            @endif
                                            @if ($r->carta)
                                                {{-- Lo que se envió: se ve en el visor (sin jQuery, el enlace descarga). --}}
                                                <span class="tp-label d-block mt-3">Documentos enviados</span>
                                                <a href="{{ route('mi-titulacion.carta.archivo', [$r->id, 'carta']) }}" class="tp-enlace mb-0 js-ca-ver" data-doc="carta"
                                                   data-carta-url="{{ route('mi-titulacion.carta.archivo', [$r->id, 'carta']) }}" data-modelo-url="{{ route('mi-titulacion.carta.archivo', [$r->id, 'modelo']) }}"
                                                   data-titulo="{{ trim($s?->apellidos.', '.$s?->name, ', ') }}"><i class="far fa-file-pdf"></i><span>Carta de Presentación{{ $r->numero_carta ? " N° 0".\App\Services\Titulacion\CartaPresentacion::numero($r->numero_carta) : "" }}</span><i class="fas fa-eye"></i></a>
                                                <a href="{{ route('mi-titulacion.carta.archivo', [$r->id, 'modelo']) }}" class="tp-enlace mt-2 mb-0 js-ca-ver" data-doc="modelo"
                                                   data-carta-url="{{ route('mi-titulacion.carta.archivo', [$r->id, 'carta']) }}" data-modelo-url="{{ route('mi-titulacion.carta.archivo', [$r->id, 'modelo']) }}"
                                                   data-titulo="{{ trim($s?->apellidos.', '.$s?->name, ', ') }}"><i class="far fa-file-pdf"></i><span>Modelo de Carta de Aceptación</span><i class="fas fa-eye"></i></a>
                                            @endif
                                            @if ($r->seguimiento)
                                                <a href="{{ route('titulacion.index', ['ver' => $r->seguimiento->user_id, 'tab' => 'proceso', 'paso' => 'pti_carta']) }}" class="ca-ficha"><i class="fas fa-user-graduate mr-1"></i>Abrir la ficha de titulación</a>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($r->estado === 'enviada' && $puedeGestionar)
                                        @php
                                            $cp = \App\Services\Titulacion\CartaPresentacion::sugeridos($r);
                                            $vc = fn ($k) => $filaConError ? old($k, $cp[$k] ?? '') : ($cp[$k] ?? '');
                                            $observando = $filaConError && old('accion') === 'observar';
                                            $destinatarios = \App\Services\Titulacion\CartaPresentacion::integrantes($r);
                                            $urlModelo = route('mi-titulacion.carta.archivo', [$r->id, 'modelo']);
                                        @endphp
                                        <form method="POST" action="{{ route('titulacion.cartas.atender', $r->id) }}" class="tp-form js-carta-form ca-respuesta"
                                              data-modelo-url="{{ $urlModelo }}" data-titulo="{{ trim($s?->apellidos.', '.$s?->name, ', ') }}">
                                            @csrf
                                            <input type="hidden" name="carta_fila" value="{{ $r->id }}">

                                            {{-- 1 · Decisión --}}
                                            <div class="ca-paso"><span class="ca-paso__num">1</span><span class="ca-paso__txt">Revisados los datos y el comprobante, ¿qué responde Secretaría?</span></div>
                                            <div class="ca-decision">
                                                <label class="ca-decision__op ca-decision__op--ok">
                                                    <input type="radio" name="accion" value="aprobar" @checked(! $observando)>
                                                    <span><i class="fas fa-check-circle"></i><strong>Aprobar</strong><small>Se envía la Carta de Presentación y el modelo de Carta de Aceptación</small></span>
                                                </label>
                                                <label class="ca-decision__op ca-decision__op--obs">
                                                    <input type="radio" name="accion" value="observar" @checked($observando)>
                                                    <span><i class="fas fa-undo"></i><strong>Observar</strong><small>El estudiante corrige y vuelve a enviar la solicitud</small></span>
                                                </label>
                                            </div>

                                            <div class="js-carta-aprobar">
                                                {{-- 2 · Datos de la carta --}}
                                                <div class="ca-paso"><span class="ca-paso__num">2</span><span class="ca-paso__txt">Datos de la Carta de Presentación <small>vienen de la solicitud; corrija lo que haga falta</small></span></div>
                                                <div class="ca-carta-grid">
                                                    <label>N° de carta
                                                        <span class="ca-numero">0<input type="text" name="numero_carta" value="{{ $vc('numero_carta') }}" class="form-control form-control-sm" inputmode="numeric" maxlength="4" required>-<span class="js-ca-anio">{{ substr($vc('fecha_carta'), 0, 4) }}</span></span>
                                                    </label>
                                                    <label>Fecha<input type="date" name="fecha_carta" value="{{ $vc('fecha_carta') }}" class="form-control form-control-sm js-ca-fecha" required></label>
                                                    <label>Dirigida a
                                                        <select name="destinatario_genero" class="form-control form-control-sm" required>
                                                            <option value="">— Elegir —</option>
                                                            <option value="f" @selected($vc('destinatario_genero') === 'f')>Señora · Directora</option>
                                                            <option value="m" @selected($vc('destinatario_genero') === 'm')>Señor · Director</option>
                                                        </select>
                                                    </label>
                                                    <label class="ca-ancho">Nombre del director(a)<input type="text" name="destinatario" value="{{ $vc('destinatario') }}" class="form-control form-control-sm" maxlength="200" required></label>
                                                    <label>Antes de la IE<input type="text" name="art_ie" value="{{ $vc('art_ie') }}" class="form-control form-control-sm" maxlength="20" placeholder="de la"></label>
                                                    <label class="ca-ancho">Institución Educativa<input type="text" name="institucion_carta" value="{{ $vc('institucion_carta') }}" class="form-control form-control-sm" maxlength="300" required></label>
                                                    <label>Periodo académico<input type="text" name="periodo" value="{{ $vc('periodo') }}" class="form-control form-control-sm" maxlength="20" required></label>
                                                    <label>Estudiantes (concordancia)
                                                        <select name="genero" class="form-control form-control-sm">
                                                            @foreach (\App\Services\Titulacion\PlantillasRd::GENEROS as $clave => $texto)
                                                                <option value="{{ $clave }}" @selected($vc('genero') === $clave)>{{ $texto }}</option>
                                                            @endforeach
                                                        </select>
                                                    </label>
                                                    <label class="ca-total">Título de la investigación<textarea name="titulo_carta" rows="2" class="form-control form-control-sm" maxlength="1000" required>{{ $vc('titulo_carta') }}</textarea></label>
                                                </div>

                                                {{-- 3 · Documentos adjuntos: se ven antes de enviar --}}
                                                <div class="ca-paso"><span class="ca-paso__num">3</span><span class="ca-paso__txt">Revise los 2 documentos que se adjuntarán</span></div>
                                                <div class="ca-docs">
                                                    <div class="ca-doc js-ca-doc-carta">
                                                        <i class="far fa-file-pdf ca-doc__ico"></i>
                                                        <div class="ca-doc__info">
                                                            <strong>Carta de Presentación N° 0<span class="js-ca-num">{{ $vc('numero_carta') }}</span>-<span class="js-ca-anio">{{ substr($vc('fecha_carta'), 0, 4) }}</span></strong>
                                                            <small>La emite la escuela y va dirigida al director(a) de la IE. Se llena con los datos del paso 2.</small>
                                                            <span class="ca-doc__estado"><span class="ca-doc__pend"><i class="far fa-circle"></i> Aún no revisada</span><span class="ca-doc__ok"><i class="fas fa-check-circle"></i> Revisada</span></span>
                                                        </div>
                                                        <div class="ca-doc__botones">
                                                            <button type="button" class="btn btn-sm tp-btn js-ca-ver" data-doc="carta"><i class="fas fa-eye mr-1"></i>Ver</button>
                                                            <button type="submit" name="accion" value="previa" class="btn btn-sm tp-btn tp-btn--claro js-ca-descargar" formnovalidate title="Descargar el PDF lleno, sin enviar nada"><i class="fas fa-download"></i></button>
                                                        </div>
                                                    </div>
                                                    <div class="ca-doc">
                                                        <i class="far fa-file-pdf ca-doc__ico"></i>
                                                        <div class="ca-doc__info">
                                                            <strong>Modelo de Carta de Aceptación</strong>
                                                            <small>Con los datos de la solicitud; la IE completa fecha y periodo, la firma y sella. Es parte del expediente de titulación.</small>
                                                        </div>
                                                        <div class="ca-doc__botones">
                                                            <button type="button" class="btn btn-sm tp-btn js-ca-ver" data-doc="modelo"><i class="fas fa-eye mr-1"></i>Ver</button>
                                                            <a href="{{ $urlModelo }}?descargar=1" class="btn btn-sm tp-btn tp-btn--claro" title="Descargar el PDF"><i class="fas fa-download"></i></a>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- 4 · Correo --}}
                                                <div class="ca-paso"><span class="ca-paso__num">4</span><span class="ca-paso__txt">Mensaje del correo</span></div>
                                                <div class="ca-correo">
                                                    <div class="ca-correo__cab">
                                                        <div><span>De</span>{{ \App\Mail\Titulacion\Remitente::nombre('secretaria') }} <small>&lt;{{ \App\Mail\Titulacion\Remitente::direccion('secretaria') }}&gt;</small></div>
                                                        <div><span>Para</span>
                                                            @forelse ($destinatarios as $d)
                                                                <span class="ca-para" title="{{ $d->email }}">{{ mb_convert_case(trim($d->name.' '.$d->apellidos), MB_CASE_TITLE) }}@if ($d->email) <small>&lt;{{ $d->email }}&gt;</small>@else <small class="text-danger">sin correo</small>@endif</span>
                                                            @empty
                                                                <small class="text-muted">—</small>
                                                            @endforelse
                                                        </div>
                                                        <div><span>Adjuntos</span><i class="far fa-file-pdf"></i> Carta de Presentación · <i class="far fa-file-pdf"></i> Modelo de Carta de Aceptación</div>
                                                    </div>
                                                    <label class="sr-only" for="{{ $idFila }}-msg">Mensaje del correo de aprobación</label>
                                                    <textarea name="mensaje" id="{{ $idFila }}-msg" rows="7" maxlength="5000" class="form-control ca-correo__txt" required>{{ $filaConError ? old('mensaje', $r->mensajeAprobacion()) : $r->mensajeAprobacion() }}</textarea>
                                                </div>
                                            </div>

                                            <div class="js-carta-observar" hidden>
                                                <div class="ca-paso"><span class="ca-paso__num">2</span><span class="ca-paso__txt">¿Qué debe corregir el estudiante?</span></div>
                                                <label class="sr-only" for="{{ $idFila }}-obs">Observación</label>
                                                <textarea name="observacion" id="{{ $idFila }}-obs" rows="3" maxlength="1500" class="form-control mb-2" placeholder="Ej.: El comprobante no corresponde al derecho de trámite.">{{ $filaConError ? old('observacion') : '' }}</textarea>
                                            </div>

                                            <div class="ca-enviar">
                                                <small class="text-muted"><i class="fas fa-users mr-1"></i><span class="js-carta-nota" data-aprobar="Cada integrante ({{ $destinatarios->count() }}) recibe un aviso en el sistema y el correo. Con la aprobación se abre el TI · Bachiller." data-observar="Cada integrante ({{ $destinatarios->count() }}) recibe la observación en el sistema y por correo.">{{ $observando ? 'Cada integrante ('.$destinatarios->count().') recibe la observación en el sistema y por correo.' : 'Cada integrante ('.$destinatarios->count().') recibe un aviso en el sistema y el correo. Con la aprobación se abre el TI · Bachiller.' }}</span></small>
                                                <button type="submit" class="btn tp-btn"><i class="fas fa-paper-plane mr-1"></i><span class="js-carta-boton" data-aprobar="Aprobar y enviar correo" data-observar="Enviar observación">{{ $observando ? 'Enviar observación' : 'Aprobar y enviar correo' }}</span></button>
                                            </div>
                                        </form>
                                    @elseif ($r->estado !== 'enviada' && \App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.cartas.habilitar-reenvio'))
                                        <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem;">
                                            @if (\App\Services\Titulacion\ReenvioSolicitud::habilitado($r))
                                                <span class="badge badge-warning px-2 py-1"><i class="fas fa-redo mr-1"></i>Nuevo envío habilitado para el estudiante</span>
                                            @else
                                                <small class="text-muted">¿El estudiante necesita volver a llenar y enviar este formulario?</small>
                                                <form method="POST" action="{{ route('titulacion.cartas.habilitar-reenvio', $r->id) }}" class="d-inline" onsubmit="return confirm('¿Habilitar que este grupo vuelva a enviar una nueva Carta de Presentación? La carta anterior se conservará en el historial.');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-warning text-dark"><i class="fas fa-redo mr-1"></i>Habilitar nuevo envío</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ $hayFiltros ? 'Ninguna solicitud coincide con los filtros.' : 'Todavía no hay solicitudes.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($registros->hasPages())
                <div class="px-3 pb-3">{{ $registros->links() }}</div>
            @endif
        </section>
    </div>

    {{-- Comprobante de pago en un popup, sin salir de la lista ni cerrar la solicitud abierta. --}}
    <div class="modal fade" id="modalComprobante" tabindex="-1" role="dialog" aria-labelledby="modalComprobanteTitulo" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title font-weight-bold" id="modalComprobanteTitulo"><i class="fas fa-file-invoice-dollar mr-1"></i>Comprobante de pago<span class="js-comp-quien font-weight-normal"></span></h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-0 text-center" style="background:#f4f6fb; min-height:200px;">
                    <div class="js-comp-cargando text-muted small py-5"><i class="fas fa-spinner fa-spin mr-1"></i>Cargando…</div>
                    <img class="js-comp-img" alt="Comprobante de pago" style="display:none; max-width:100%; max-height:75vh; margin:0 auto;">
                    <iframe class="js-comp-pdf w-100 border-0" title="Comprobante de pago" style="display:none; height:75vh;"></iframe>
                </div>
                <div class="modal-footer py-2">
                    <a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary mr-auto js-comp-pestana"><i class="fas fa-external-link-alt mr-1"></i>Abrir en nueva ventana</a>
                    <a href="#" download class="btn btn-sm btn-primary js-comp-descargar"><i class="fas fa-download mr-1"></i>Descargar</a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Visor de los 2 documentos que se adjuntan (PDF; las cartas antiguas en Word se dibujan con docx-preview). --}}
    <div class="modal fade" id="modalDocCarta" tabindex="-1" role="dialog" aria-labelledby="modalDocCartaTitulo" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header py-2 ca-visor__cab">
                    <h6 class="modal-title font-weight-bold" id="modalDocCartaTitulo"><i class="far fa-file-pdf mr-1"></i>Documentos adjuntos<span class="js-doc-quien font-weight-normal"></span></h6>
                    <div class="ca-visor__tabs" role="tablist">
                        <button type="button" class="js-doc-tab" data-doc="carta" role="tab">Carta de Presentación</button>
                        <button type="button" class="js-doc-tab" data-doc="modelo" role="tab">Modelo de Carta de Aceptación</button>
                    </div>
                    <button type="button" class="close ml-0" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-0 ca-visor">
                    <div class="js-doc-cargando ca-visor__msg"><i class="fas fa-spinner fa-spin mr-1"></i>Preparando el documento…</div>
                    <div class="js-doc-error ca-visor__msg ca-visor__msg--mal" hidden></div>
                    <div class="js-doc-cuerpo ca-visor__cuerpo"></div>
                    <iframe class="js-doc-pdf ca-visor__pdf" title="Documento" hidden></iframe>
                </div>
                <div class="modal-footer py-2">
                    <small class="text-muted mr-auto js-doc-nota">Vista aproximada: el Word puede variar levemente en espaciado y fuentes.</small>
                    <a href="#" class="btn btn-sm btn-outline-secondary js-doc-descargar" download><i class="fas fa-download mr-1"></i>Descargar PDF</a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/docx-preview@0.3.7/dist/docx-preview.min.js"></script>
    <script src="{{ asset('js/pk-bandeja.js') }}?v={{ filemtime(public_path('js/pk-bandeja.js')) }}"></script>
    <script>
    (function () {
        // «Revisar / Ver» despliega el detalle de la solicitud bajo su fila.
        document.addEventListener('click', function (e) {
            var b = e.target.closest('.js-ca-revisar');
            if (!b) return;
            var det = document.getElementById(b.getAttribute('aria-controls'));
            det.hidden = !det.hidden;
            b.setAttribute('aria-expanded', det.hidden ? 'false' : 'true');
        });
        // Aprobar / Observar muestra el campo que corresponde.
        document.addEventListener('change', function (e) {
            var r = e.target.closest('.js-carta-form input[name="accion"]');
            if (!r) return;
            var f = r.closest('form'), obs = r.value === 'observar';
            var aprobar = f.querySelector('.js-carta-aprobar');
            aprobar.hidden = obs;
            f.querySelector('.js-carta-observar').hidden = !obs;
            // Lo oculto no se valida ni se envía.
            aprobar.querySelectorAll('input, select, textarea, button').forEach(function (c) { c.disabled = obs; });
            f.querySelector('textarea[name="observacion"]').required = obs;
            var t = f.querySelector('.js-carta-boton');
            t.textContent = obs ? t.dataset.observar : t.dataset.aprobar;
            var n = f.querySelector('.js-carta-nota');
            if (n) n.textContent = obs ? n.dataset.observar : n.dataset.aprobar;
        });
        // N° y año de la carta: se ven en el nombre del adjunto mientras se escriben. Cualquier cambio en los
        // datos deja la carta como «aún no revisada» (lo que se vio ya no es lo que se enviará).
        function cartaCambio(e) {
            var f = e.target.closest('.js-carta-form');
            if (!f || !e.target.closest('.ca-carta-grid')) return;
            var card = f.querySelector('.js-ca-doc-carta');
            if (card) card.classList.remove('is-vista');
        }
        document.addEventListener('input', cartaCambio);
        document.addEventListener('change', cartaCambio);
        document.addEventListener('input', function (e) {
            var f = e.target.closest('.js-carta-form');
            if (!f) return;
            if (e.target.name === 'numero_carta') f.querySelectorAll('.js-ca-num').forEach(function (s) { s.textContent = e.target.value; });
            if (e.target.name === 'fecha_carta' && e.target.value) f.querySelectorAll('.js-ca-anio').forEach(function (s) { s.textContent = e.target.value.slice(0, 4); });
        });
        // Comprobante de pago: se ve en el popup (imagen o PDF). Sin jQuery/Bootstrap, el enlace abre otra pestaña.
        var modalComp = document.getElementById('modalComprobante');
        document.addEventListener('click', function (e) {
            var a = e.target.closest('.js-ca-comprobante');
            if (!a || !window.jQuery || !jQuery.fn.modal) return;
            e.preventDefault();
            var img = modalComp.querySelector('.js-comp-img'), pdf = modalComp.querySelector('.js-comp-pdf');
            var cargando = modalComp.querySelector('.js-comp-cargando');
            var listo = function () { cargando.style.display = 'none'; };
            modalComp.querySelector('.js-comp-quien').textContent = a.dataset.titulo ? ' · ' + a.dataset.titulo : '';
            modalComp.querySelector('.js-comp-pestana').href = a.href;
            var btnDown = modalComp.querySelector('.js-comp-descargar');
            if (btnDown) { btnDown.href = a.href + (a.href.indexOf('?') === -1 ? '?descargar=1' : '&descargar=1'); }
            cargando.style.display = '';
            img.style.display = 'none'; pdf.style.display = 'none';
            img.onload = img.onerror = pdf.onload = listo;
            if (a.dataset.tipo === 'imagen') {
                img.src = a.href; img.style.display = 'block';
            } else {
                pdf.src = a.href; pdf.style.display = 'block';
            }
            if (!modalComp.dataset.listo) {
                // Fuera del contenedor de la página (nada lo recorta) y, al cerrar, se vacía para que
                // un PDF no siga cargado en segundo plano. Aquí jQuery ya está seguro cargado.
                modalComp.dataset.listo = '1';
                document.body.appendChild(modalComp);
                jQuery(modalComp).on('hidden.bs.modal', function () {
                    pdf.removeAttribute('src');
                    img.removeAttribute('src');
                });
            }
            jQuery(modalComp).modal('show');
        });
        // Ver o descargar la carta no usa la validación del formulario completo (no necesita el correo), pero sí
        // los datos de la carta: si falta alguno se avisa ahí mismo, sin recargar ni cerrar la solicitud.
        function datosCartaValidos(f) {
            var campos = f.querySelectorAll('.ca-carta-grid [required]');
            for (var i = 0; i < campos.length; i++) {
                if (!campos[i].checkValidity()) {
                    campos[i].reportValidity();
                    campos[i].focus();
                    return false;
                }
            }
            return true;
        }
        document.addEventListener('click', function (e) {
            var b = e.target.closest('.js-carta-form button[value="previa"]');
            if (b && !datosCartaValidos(b.closest('form'))) e.preventDefault();
        });

        // ── Visor de documentos ─────────────────────────────────────────
        // ctx: de dónde sale cada documento. Solicitud por responder → la carta se genera con los datos del
        // formulario (POST accion=previa, nada se registra); ya enviada → el PDF guardado (o el Word, si es anterior al 10/12) (GET).
        var modalDoc = document.getElementById('modalDocCarta'), ctx = null, urlBlob = null;
        var q = function (s) { return modalDoc.querySelector(s); };
        function nombreDe(r, porDefecto) {
            var cd = r.headers.get('Content-Disposition') || '', m = cd.match(/filename\*=UTF-8''([^;]+)/i);
            if (m) return decodeURIComponent(m[1]);
            m = cd.match(/filename="?([^";]+)"?/i);
            return m ? m[1] : porDefecto;
        }
        function mostrarError(msg) {
            q('.js-doc-cargando').hidden = true;
            var er = q('.js-doc-error');
            er.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i>';
            er.appendChild(document.createTextNode(msg));
            er.hidden = false;
        }
        function cargarDoc(doc) {
            modalDoc.querySelectorAll('.js-doc-tab').forEach(function (t) {
                var on = t.dataset.doc === doc;
                t.classList.toggle('is-activo', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            var cuerpo = q('.js-doc-cuerpo'), pdf = q('.js-doc-pdf'), bajar = q('.js-doc-descargar');
            cuerpo.innerHTML = '';
            pdf.hidden = true; pdf.removeAttribute('src');
            q('.js-doc-error').hidden = true;
            q('.js-doc-cargando').hidden = false;
            bajar.style.visibility = 'hidden';
            if (urlBlob) { URL.revokeObjectURL(urlBlob); urlBlob = null; }

            var peticion;
            if (doc === 'carta' && ctx.form) {
                var fd = new FormData(ctx.form);
                fd.set('accion', 'previa');
                peticion = fetch(ctx.form.action, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            } else {
                peticion = fetch(doc === 'carta' ? ctx.cartaUrl : ctx.modeloUrl, { credentials: 'same-origin' });
            }
            var esperado = doc;
            peticion.then(function (r) {
                if (r.status === 422) {
                    return r.json().then(function (j) { throw new Error(j.message || 'Revise los datos de la carta.'); });
                }
                if (r.status === 419) throw new Error('La sesión expiró. Recargue la página.');
                if (!r.ok) throw new Error('No se pudo abrir el documento (error ' + r.status + ').');
                var tipo = r.headers.get('Content-Type') || '';
                if (tipo.indexOf('text/html') === 0) throw new Error('No se pudo abrir el documento. Recargue la página e intente de nuevo.');
                var nombre = nombreDe(r, doc === 'carta' ? 'Carta de Presentación.pdf' : 'Modelo de Carta de Aceptación.pdf');
                return r.blob().then(function (b) { return { blob: b, tipo: tipo, nombre: nombre }; });
            }).then(function (d) {
                if (esperado !== modalDoc.dataset.doc) return; // cambió de pestaña mientras cargaba
                urlBlob = URL.createObjectURL(d.blob);
                bajar.href = urlBlob;
                bajar.setAttribute('download', d.nombre);
                bajar.innerHTML = '<i class="fas fa-download mr-1"></i>' + (d.tipo.indexOf('pdf') !== -1 ? 'Descargar PDF' : 'Descargar Word');
                bajar.style.visibility = '';
                var esPdf = d.tipo.indexOf('pdf') !== -1;
                q('.js-doc-nota').hidden = esPdf; // la nota de «vista aproximada» es solo para el Word
                var vista = function () {
                    q('.js-doc-cargando').hidden = true;
                    if (doc === 'carta' && ctx.form) {
                        var card = ctx.form.querySelector('.js-ca-doc-carta');
                        if (card) card.classList.add('is-vista');
                    }
                };
                if (esPdf) {
                    pdf.src = urlBlob; pdf.hidden = false;
                    vista();
                    return;
                }
                // Cartas enviadas antes del 10/12 (Word).
                if (!window.docx || !docx.renderAsync) throw new Error('No se pudo cargar el visor de Word. Use «Descargar Word».');
                return docx.renderAsync(d.blob, cuerpo, null, { inWrapper: true, ignoreLastRenderedPageBreak: true, experimental: true }).then(vista);
            }).catch(function (err) { mostrarError(err.message); });
            modalDoc.dataset.doc = doc;
        }
        modalDoc.addEventListener('click', function (e) {
            var t = e.target.closest('.js-doc-tab');
            if (t && t.dataset.doc !== modalDoc.dataset.doc) cargarDoc(t.dataset.doc);
        });
        document.addEventListener('click', function (e) {
            var b = e.target.closest('.js-ca-ver');
            if (!b || !window.jQuery || !jQuery.fn.modal || !window.fetch) return;
            e.preventDefault();
            var f = b.closest('.js-carta-form');
            if (f) {
                if (b.dataset.doc === 'carta' && !datosCartaValidos(f)) return;
                ctx = { form: f, modeloUrl: f.dataset.modeloUrl, titulo: f.dataset.titulo };
            } else {
                ctx = { form: null, cartaUrl: b.dataset.cartaUrl, modeloUrl: b.dataset.modeloUrl, titulo: b.dataset.titulo };
            }
            q('.js-doc-quien').textContent = ctx.titulo ? ' · ' + ctx.titulo : '';
            if (!modalDoc.dataset.listo) {
                modalDoc.dataset.listo = '1';
                document.body.appendChild(modalDoc);
                jQuery(modalDoc).on('hidden.bs.modal', function () {
                    q('.js-doc-cuerpo').innerHTML = '';
                    q('.js-doc-pdf').removeAttribute('src');
                    if (urlBlob) { URL.revokeObjectURL(urlBlob); urlBlob = null; }
                });
            }
            jQuery(modalDoc).modal('show');
            cargarDoc(b.dataset.doc);
        });

        // Aprobar sin haber visto la carta (o tras cambiar sus datos): se pide confirmar.
        document.addEventListener('submit', function (e) {
            var f = e.target.closest('.js-carta-form');
            if (!f || !window.PkAlert || f.dataset.confirmado) return;
            var sub = e.submitter, accion = f.querySelector('input[name="accion"]:checked');
            if ((sub && sub.value === 'previa') || !accion || accion.value !== 'aprobar') return;
            var card = f.querySelector('.js-ca-doc-carta');
            if (!card || card.classList.contains('is-vista')) return;
            e.preventDefault();
            PkAlert.confirmar({
                title: '¿Enviar sin revisar la carta?',
                text: 'Todavía no ha visto la Carta de Presentación con los datos actuales. Puede revisarla con «Ver» antes de enviarla a los estudiantes.',
                confirmButtonText: 'Enviar de todos modos',
                cancelButtonText: 'Revisar primero',
            }).then(function (ok) {
                if (!ok) return;
                f.dataset.confirmado = '1';
                if (f.requestSubmit) f.requestSubmit(sub || undefined); else f.submit();
            });
        });
        // Una observación que volvió con errores: se muestra de nuevo su campo (y se oculta lo de aprobar).
        document.querySelectorAll('.js-carta-form input[name="accion"][value="observar"]:checked').forEach(function (r) {
            r.dispatchEvent(new Event('change', { bubbles: true }));
        });
        // Volvió con errores: se lleva a la solicitud que se estaba atendiendo (sigue abierta).
        // Si no, desde la campanita: lleva a la solicitud nueva.
        var conError = document.querySelector('.ca-detalle[data-con-error]');
        var nueva = conError ? conError.previousElementSibling : document.querySelector('.ca-fila.is-resaltada');
        if (nueva) setTimeout(function () { nueva.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 250);
    })();
    </script>
@endsection
