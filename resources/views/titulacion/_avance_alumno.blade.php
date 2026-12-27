{{-- "Mi proceso de titulación": lo que ve el propio egresado/alumno (FID de
     Ciclo IX+ con proceso iniciado, o egresado). Solo lectura: línea de
     tiempo PTI → TI (Bachiller) → Tesis (Licenciatura) calculada de sus datos
     (AvanceTitulacion), su siguiente paso, la vigencia del PTI, su grupo, las
     guías por etapa (config/titulacion.php) y un aviso "algún dato no coincide"
     a los gestores. Se incluye en la intranet de alumno FID y en /egresado.
     Espera $seguimiento. --}}
@php
    use App\Services\Titulacion\AvanceTitulacion;
    use App\Services\Titulacion\GrupoTitulacion;
    use App\Services\Titulacion\VigenciaPti;
    use App\Services\Titulacion\Expediente;

    $seguimiento->loadMissing(['pti.asesor', 'pti.asesorExterno', 'ptis', 'tesis.asesor', 'tesis.asesorExterno', 'actas', 'resoluciones', 'cartasAceptacion']);
    $pti = $seguimiento->pti;
    $tesis = $seguimiento->tesis;
    $fmt = fn ($f) => $f ? $f->format('d/m/Y') : null;

    $avance = $seguimiento->avance();
    $estadoClave = $avance->estadoClave();
    $lineaTiempo = $avance->lineaDeTiempo();
    $siguiente = $avance->siguientePaso();
    $guiasConfig = config('titulacion.guias', []);
    $guias = [
        'pti' => $guiasConfig['pti'] ?: (\Illuminate\Support\Facades\Route::has('plan') ? route('plan') : null),
        'ti' => $guiasConfig['ti'] ?: (\Illuminate\Support\Facades\Route::has('tinvestigacion') ? route('tinvestigacion') : null),
        'tesis' => $guiasConfig['tesis'] ?: (\Illuminate\Support\Facades\Route::has('tesis') ? route('tesis') : null),
    ];
    $companeros = GrupoTitulacion::companeros($seguimiento);

    // Vigencia del PTI: importa mientras falte llegar a la aprobación del TI/Bachiller.
    $vigencia = new VigenciaPti($pti);
    $tiYaAprobado = (bool) ($avance->hitos['ti_aprobado']['logrado'] || $avance->hitos['bachiller']['logrado'] || $avance->hitos['licenciado']['logrado']);
    $ptiVencido = ! $tiYaAprobado && (bool) $pti?->estaVencido();
    $mostrarVigencia = $ptiVencido
        || ($vigencia->conocida() && in_array($estadoClave, ['pti_en_proceso', 'pti_aprobado', 'ti_aprobado', 'bachiller'], true));
    $venceEl = $vigencia->vencimiento;
    $puedeAmpliar = $vigencia->puedeSolicitarAmpliacion();
    $debeReiniciar = $ptiVencido && ! $puedeAmpliar;
    $avanceVigencia = ($mostrarVigencia && $vigencia->inscripcion && $venceEl && $venceEl->gt($vigencia->inscripcion))
        ? (int) round(min(100, max(0, $vigencia->inscripcion->diffInDays(now()) / $vigencia->inscripcion->diffInDays($venceEl) * 100)))
        : null;
    $quedan = $mostrarVigencia && ! $ptiVencido && $venceEl ? (int) now()->startOfDay()->diffInMonths($venceEl, false) : null;

    $otrasRd = $seguimiento->resoluciones->whereNotIn('tipo', GrupoTitulacion::TIPOS_RD_GRUPALES)
        ->filter(fn ($r) => filled($r->numero_rd));
    $nombreRd = \App\Models\Titulacion\Resolucion::TIPOS;

    // Dueño de la ficha (para la pestaña "Mi grupo").
    $persona = $seguimiento->user()->with("seguimientoTitulacion.estadoTitulacion")->first(["id", "name", "apellidos", "email", "dni", "telefono", "foto", "programa_id"]);
    $tabId = 'mt'.$seguimiento->id;
@endphp

<div class="card shadow-sm mb-3 mt-card" id="titulacion">
    <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem;">
        <span class="font-weight-bold">
            <i class="fas fa-user-graduate mr-2 text-primary"></i>Mi proceso de titulación
            @if ($seguimiento->numero_expediente)
                <span class="text-muted small font-weight-normal ml-1">· Expediente {{ Expediente::mostrar($seguimiento->numero_expediente) }}</span>
            @endif
            {{-- La RD que aprueba su PTI, solo si el dato está completo (los importados del Excel se completan antes). --}}
            @php $rdPtiAlumno = \App\Services\Titulacion\RdPti::de($seguimiento); @endphp
            @if ($rdPtiAlumno['estado'] === 'completa')
                <span class="text-muted small font-weight-normal ml-1">· RD de aprobación del PTI
                    @if ($rdPtiAlumno['enlace'])<a href="{{ $rdPtiAlumno['enlace'] }}" target="_blank" rel="noopener">N° {{ $rdPtiAlumno['mostrar'] }}</a>@else N° {{ $rdPtiAlumno['mostrar'] }}@endif
                </span>
            @endif
        </span>
        <span class="badge badge-{{ AvanceTitulacion::badge($estadoClave) }}">{{ $avance->estadoNombre() }}</span>
    </div>

    <div class="card-body">
        @include('titulacion._aviso_atencion')
        @if (session('titulacion_reporte'))
            <div class="alert alert-success small py-2"><i class="fas fa-check-circle mr-1"></i>{{ session('titulacion_reporte') }}</div>
        @endif
        @if (session('titulacion_reporte_error'))
            <div class="alert alert-warning small py-2">{{ session('titulacion_reporte_error') }}</div>
        @endif

        {{-- Pestañas solo con CSS (radios): /egresado no carga el JS de Bootstrap. --}}
        <div class="mt-tabs">
            <input type="radio" class="mt-tabs__radio" name="{{ $tabId }}" id="{{ $tabId }}-avance" value="avance" checked>
            <input type="radio" class="mt-tabs__radio" name="{{ $tabId }}" id="{{ $tabId }}-datos" value="datos">
            <input type="radio" class="mt-tabs__radio" name="{{ $tabId }}" id="{{ $tabId }}-grupo" value="grupo">
            <div class="mt-tabs__nav" role="tablist">
                <label for="{{ $tabId }}-avance" class="mt-tabs__tab mt-tabs__tab--avance"><i class="fas fa-route mr-1"></i>Mi avance</label>
                <label for="{{ $tabId }}-datos" class="mt-tabs__tab mt-tabs__tab--datos"><i class="fas fa-id-card mr-1"></i>Mis datos</label>
                <label for="{{ $tabId }}-grupo" class="mt-tabs__tab mt-tabs__tab--grupo">
                    <i class="fas fa-users mr-1"></i>Mi grupo
                    @if ($companeros->isNotEmpty()) <span class="mt-tabs__count">{{ $companeros->count() + 1 }}</span> @endif
                </label>
            </div>

        <div class="mt-tabs__panel mt-tabs__panel--avance">
        @include('titulacion._stepper')

        {{-- ── Siguiente paso ── --}}
        @if ($siguiente)
            <div class="mt-siguiente {{ $ptiVencido ? 'mt-siguiente--vencido' : '' }}">
                <div class="mt-siguiente__icono"><i class="fas {{ $ptiVencido ? 'fa-hourglass-end' : 'fa-flag' }}"></i></div>
                <div class="flex-grow-1">
                    <div class="mt-siguiente__kicker">{{ $debeReiniciar ? 'Trámite detenido: Plazo de PTI caducado' : ($ptiVencido ? 'Trámite detenido: Plazo de PTI vencido (últimos 2 días de gracia)' : 'Tu siguiente paso') }}</div>
                    <div class="mt-siguiente__texto">
                        @if ($debeReiniciar)
                            Tu Plan de Trabajo de Investigación venció el <strong>{{ $fmt($venceEl) }}</strong>. Reglamentariamente, la ampliación de plazo solo se solicita hasta 2 días después de la fecha de vencimiento (plazo finalizado el <strong>{{ $fmt($vigencia->limiteSolicitarAmpliacion()) }}</strong>). Al haber caducado este plazo, debes <strong>iniciar nuevamente tu proceso desde cero</strong> con un nuevo PTI. Tus RDs anteriores quedan archivadas como antecedentes en tu historial.
                        @elseif ($ptiVencido)
                            Tu Plan de Trabajo de Investigación venció el <strong>{{ $fmt($venceEl) }}</strong>. Tienes hasta el <strong>{{ $fmt($vigencia->limiteSolicitarAmpliacion()) }}</strong> (hasta 2 días tras vencer) para solicitar una ampliación de plazo o iniciar un nuevo PTI.
                        @else
                            {{ $siguiente['falta'] }}
                        @endif
                    </div>
                    <div class="small text-muted">Etapa: {{ AvanceTitulacion::ETAPAS[$siguiente['etapa']] ?? 'PTI' }}</div>
                    @if ($ptiVencido)
                        <div class="mt-2 d-flex align-items-center flex-wrap" style="gap: .5rem;">
                            @if ($puedeAmpliar)
                                <a href="{{ route('mi-titulacion.ampliacion-pti') }}" class="btn btn-sm btn-danger">
                                    <i class="fas fa-file-signature mr-1"></i>Solicitar ampliación de plazo
                                </a>
                            @endif
                            <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="btn btn-sm {{ $debeReiniciar ? 'btn-danger font-weight-bold' : 'btn-outline-danger' }}">
                                <i class="fas fa-redo-alt mr-1"></i>Iniciar nuevamente el proceso (Nuevo PTI)
                            </a>
                        </div>
                    @endif
                </div>
                @if (! $ptiVencido && ! empty($guias[$siguiente['etapa']]))
                    <a href="{{ $guias[$siguiente['etapa']] }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary align-self-center">
                        <i class="fas fa-book-open mr-1"></i>Ver guía
                    </a>
                @endif
            </div>
        @else
            <div class="mt-siguiente mt-siguiente--completo">
                <div class="mt-siguiente__icono"><i class="fas fa-graduation-cap"></i></div>
                <div>
                    <div class="mt-siguiente__kicker">¡Felicitaciones!</div>
                    <div class="mt-siguiente__texto">Completaste tu proceso: tu título de Licenciado está inscrito en SUNEDU.</div>
                </div>
            </div>
        @endif

        {{-- ── Vigencia del PTI (arriba para contexto inmediato) ── --}}
        @if ($mostrarVigencia)
            <div class="mt-vigencia {{ $ptiVencido ? 'mt-vigencia--vencido' : ($quedan !== null && $quedan <= VigenciaPti::MESES_AVISO_URGENTE ? 'mt-vigencia--urgente' : '') }}">
                <div class="d-flex justify-content-between flex-wrap small" style="gap:.25rem;">
                    <span class="font-weight-bold"><i class="far fa-clock mr-1"></i>Vigencia de tu PTI</span>
                    <span>
                        @if ($ptiVencido)
                            <strong>{{ $venceEl ? 'Venció el '.$fmt($venceEl) : 'Plazo vencido' }}</strong>
                        @else
                            Vence el <strong>{{ $fmt($venceEl) }}</strong>
                            · quedan <strong>{{ $vigencia->tiempoRestanteTexto() }}</strong>
                        @endif
                    </span>
                </div>
                @if ($avanceVigencia !== null)
                    <div class="progress mt-2" style="height:6px;" title="Tiempo transcurrido desde tu inscripción ({{ $fmt($vigencia->inscripcion) }})">
                        <div class="progress-bar" role="progressbar" style="width: {{ $ptiVencido ? 100 : $avanceVigencia }}%"></div>
                    </div>
                @endif
                <div class="small mt-2">
                    @if ($ptiVencido)
                        Comunícate con la coordinación de titulación para continuar con una ampliación de plazo.
                    @else
                        Tu PTI tiene una vigencia de {{ VigenciaPti::ANIOS_VIGENCIA }} años para completar tu investigación.
                    @endif
                </div>
                @if (($quedan !== null && $quedan <= VigenciaPti::MESES_AVISO_URGENTE) || $ptiVencido)
                    @php
                        $ampUltima = \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::AMPLIACION_PTI, $persona)->first();
                        [$ampClaseBtn, $ampBotonTxt] = match ($ampUltima?->estado) {
                            'recibida' => ['btn-info', 'Ver mi solicitud (en revisión)'],
                            'observada' => ['btn-warning', 'Corregir y enviar'],
                            'atendida' => ['btn-success', 'Ver ampliación otorgada'],
                            default => [$ptiVencido ? 'btn-danger' : 'btn-outline-primary', 'Solicitar ampliación de plazo'],
                        };
                    @endphp
                    <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem;">
                        <span class="small {{ $ptiVencido ? 'text-danger font-weight-bold' : 'text-dark' }}">
                            <i class="fas {{ $ptiVencido ? 'fa-exclamation-circle text-danger' : 'fa-hourglass-half text-warning' }} mr-1"></i>
                            @if ($ampUltima?->estado === 'recibida')
                                Solicitud de prórroga enviada: en revisión por Secretaría General.
                            @elseif ($ampUltima?->estado === 'observada')
                                Tu solicitud fue observada: corrígela para continuar.
                            @elseif ($debeReiniciar)
                                Plazo de ampliación caducado (venció el {{ $fmt($vigencia->limiteSolicitarAmpliacion()) }}): debes iniciar el proceso desde cero con un nuevo PTI.
                            @elseif ($ptiVencido)
                                Plazo vencido: puedes tramitar tu ampliación hasta el {{ $fmt($vigencia->limiteSolicitarAmpliacion()) }} (2 días de tolerancia) o iniciar un nuevo PTI.
                            @else
                                Próximo a vencer: puedes solicitar tu ampliación de plazo (Cód. 11 · S/ 50.00).
                            @endif
                        </span>
                        <div class="d-flex align-items-center flex-wrap" style="gap:.35rem;">
                            @if (! $debeReiniciar || $ampUltima?->estado === 'observada' || $ampUltima?->estado === 'recibida')
                                <a href="{{ route('mi-titulacion.ampliacion-pti') }}" class="btn btn-sm {{ $ampClaseBtn }}">
                                    <i class="fas fa-file-signature mr-1"></i>{{ $ampBotonTxt }}
                                </a>
                            @endif
                            @if ($ptiVencido)
                                <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="btn btn-sm {{ $debeReiniciar ? 'btn-danger font-weight-bold' : 'btn-outline-danger' }}" title="Enviar una nueva solicitud de aprobación de PTI para iniciar de nuevo el proceso">
                                    <i class="fas fa-redo-alt mr-1"></i>Iniciar nuevamente el proceso
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- ── Vista unificada: Mapa del proceso (izq.) + Qué hacer ahora (der.) ── --}}
        <div class="mt-split">
            <div class="mt-split__mapa">
                <div class="mt-subtitulo mt-0 mb-3"><i class="fas fa-map-signs mr-1"></i>Tu recorrido · Paso a paso</div>
                <div class="mt-timeline">
                    @foreach ($lineaTiempo as $clave => $etapa)
                        <div class="mt-etapa mt-etapa--{{ $etapa['estado'] }}">
                            <div class="mt-etapa__marca">
                                {{ $loop->iteration }}
                            </div>
                            <div class="mt-etapa__cuerpo">
                                <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:.25rem;">
                                    <div class="mt-etapa__titulo">{{ $etapa['titulo'] }}</div>
                                    <span class="mt-etapa__chip mt-etapa__chip--{{ $etapa['estado'] }}">
                                        {{ ['completo' => 'Completado', 'vencido' => 'Vencido', 'en_proceso' => 'En curso', 'bloqueado' => 'En pausa', 'pendiente' => 'Por venir'][$etapa['estado']] ?? 'En pausa' }}
                                    </span>
                                </div>

                                @if ($etapa['estado'] === 'completo')
                                    <details class="mt-etapa__detalles mt-1">
                                        <summary class="small text-muted" style="cursor:pointer;">Ver detalle completado ({{ count($etapa['hitos']) }} pasos)</summary>
                                @endif

                                {{-- Datos del trabajo de esta etapa --}}
                                @if ($clave === 'pti' && $pti && ($pti->titulo || $pti->asesorNombre()))
                                    <div class="mt-etapa__datos">
                                        @if ($pti->titulo) <div class="font-weight-bold">“{{ $pti->titulo }}”</div> @endif
                                        @if ($pti->asesorNombre()) <div>Asesor(a): {{ $pti->asesorNombre() }}</div> @endif
                                    </div>
                                @elseif ($clave === 'tesis' && $tesis && ($tesis->titulo || $tesis->asesorNombre() || $tesis->url_repositorio))
                                    <div class="mt-etapa__datos">
                                        @if ($tesis->titulo) <div class="font-weight-bold">“{{ $tesis->titulo }}”</div> @endif
                                        @if ($tesis->asesorNombre()) <div>Asesor(a): {{ $tesis->asesorNombre() }}</div> @endif
                                        @if ($tesis->url_repositorio)
                                            <a href="{{ $tesis->url_repositorio }}" target="_blank" rel="noopener"><i class="fas fa-external-link-alt fa-xs mr-1"></i>Ver en el repositorio</a>
                                        @endif
                                    </div>
                                @endif

                                <ul class="mt-hitos">
                                    @foreach ($etapa['hitos'] as $hito)
                                        <li class="mt-hito mt-hito--{{ $hito['situacion'] }}">
                                            <i class="mt-hito__icono fas {{ ['logrado' => 'fa-check-circle', 'actual' => 'fa-arrow-circle-right', 'pendiente' => 'fa-circle', 'sin_registro' => 'fa-minus-circle'][$hito['situacion']] }}"></i>
                                            <span class="mt-hito__label">{{ $hito['label'] }}</span>
                                            @if ($hito['logrado'])
                                                <span class="mt-hito__meta">
                                                    {{ collect([$hito['detalle'], $fmt($hito['fecha'])])->filter()->implode(' · ') }}
                                                </span>
                                                @if ($hito['enlace'])
                                                    <a href="{{ $hito['enlace'] }}" target="_blank" rel="noopener" class="mt-hito__pdf"><i class="fas fa-file-pdf"></i> {{ $hito['clave'] === 'pti_carta' ? 'Ver carta' : ($hito['clave'] === 'ti_repositorio' ? 'Ver' : 'Ver RD') }}</a>
                                                @endif
                                            @elseif ($hito['situacion'] === 'actual')
                                                <span class="mt-hito__meta mt-hito__meta--actual">Siguiente paso</span>
                                            @elseif ($hito['situacion'] === 'sin_registro')
                                                <span class="mt-hito__meta" title="Ya avanzaste a una etapa posterior; este dato simplemente no está registrado.">Sin registro</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>

                                @if (! empty($guias[$clave]))
                                    <div class="mt-etapa__guia">
                                        <a href="{{ $guias[$clave] }}" target="_blank" rel="noopener"><i class="fas fa-book-open mr-1"></i>Guía de esta etapa</a>
                                    </div>
                                @endif

                                @if ($etapa['estado'] === 'completo')
                                    </details>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($otrasRd->isNotEmpty())
                    <div class="small mt-2 pt-2 border-top">
                        <div class="mt-subtitulo"><i class="fas fa-gavel mr-1"></i>Otras resoluciones</div>
                        @foreach ($otrasRd as $rd)
                            <div>
                                {{ $nombreRd[$rd->tipo] ?? $rd->tipo }}: {{ $rd->numero_rd }} @if ($rd->fecha) <span class="text-muted">({{ $fmt($rd->fecha) }})</span> @endif
                                @if ($rd->archivo) <a href="{{ $rd->archivo }}" target="_blank" rel="noopener" class="ml-1"><i class="fas fa-file-pdf"></i> Ver RD</a> @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-split__accion">
        @php
            $ptiUltima = \App\Models\Titulacion\Solicitud::ptiDe($persona)->first();
            $ptiReenvio = \App\Services\Titulacion\ReenvioSolicitud::habilitado($ptiUltima);
        @endphp
        @if ($ptiReenvio)
            <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="mt-carta is-warn">
                <span class="mt-carta__icono"><i class="fas fa-redo"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Aprobación de PTI · Nuevo envío habilitado</span>
                    <span>Secretaría habilitó un nuevo envío del formulario de aprobación de PTI.</span>
                </span>
                <span class="mt-carta__boton">Enviar nuevo PTI <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif
        @php
            $cartaUltima = $seguimiento->cartasAceptacion->first();
            $cartaReenvio = \App\Services\Titulacion\ReenvioSolicitud::habilitado($cartaUltima);
            // Con el PTI aprobado. Si no la pidió pero se da por cumplida (ya estaba en el TI), no se ofrece, salvo que Secretaría habilite reenvío.
            $mostrarCarta = $cartaReenvio || ($avance->hitos['pti_aprobado']['logrado'] && ($cartaUltima || ! $avance->hitos['pti_carta']['logrado']));
        @endphp
        @if ($mostrarCarta)
            @php
                [$cartaClase, $cartaIcono, $cartaTexto, $cartaBoton] = $cartaReenvio
                    ? ['is-warn', 'fa-redo', 'Secretaría habilitó un nuevo envío de Carta de Presentación: complétalo y envíalo.', 'Enviar nueva carta']
                    : match ($cartaUltima?->estado) {
                        'emitida' => $ptiVencido
                            ? ['is-warn', 'fa-hourglass-end', 'Tu carta para «'.\Illuminate\Support\Str::limit($cartaUltima->institucion, 60).'» fue emitida, pero tu PTI venció el '.$fmt($venceEl).'. Se requiere ampliar el plazo del PTI o iniciar un nuevo proceso antes de continuar al Bachiller.', 'Ver carta']
                            : ['is-ok', 'fa-check-circle', 'Tu carta para «'.\Illuminate\Support\Str::limit($cartaUltima->institucion, 60).'» fue aprobada: ya continúas con el Bachiller.', 'Ver respuesta'],
                        'enviada' => ['is-info', 'fa-inbox', 'Secretaría recibió tu solicitud: te responderá en 3 días hábiles.', 'Ver mi solicitud'],
                        'observada' => ['is-warn', 'fa-exclamation-circle', 'Secretaría observó tu solicitud: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                        default => ['', 'fa-envelope-open-text', 'Con tu PTI aprobado, solicita la carta para la Institución Educativa donde harás tu investigación.', 'Solicitar carta'],
                    };
            @endphp
            <a href="{{ route('mi-titulacion.carta') }}" class="mt-carta {{ $cartaClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $cartaIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Carta de aceptación de la Institución Educativa</span>
                    <span>{{ $cartaTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $cartaBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Revisión de originalidad (Turnitin) del TI o de la Tesis: con el PTI aprobado y hasta titularse (vista propia).
             Solo con config titulacion.originalidad_alumnos encendido (por ahora siguen con el formulario de Google). ── --}}
        @php
            $mostrarOrig = ! $ptiVencido && config('titulacion.originalidad_alumnos') && $avance->hitos['pti_aprobado']['logrado'] && ! $avance->hitos['licenciado']['logrado'];
            $origUltima = $mostrarOrig ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::ORIGINALIDAD, $persona)->first() : null;
        @endphp
        @if ($mostrarOrig)
            @php
                $origSim = $origUltima?->similitud();
                $origDoc = $origUltima ? (\App\Models\Titulacion\Solicitud::ETAPAS[$origUltima->etapa()] ?? 'documento') : null;
                [$origClase, $origIcono, $origTexto, $origBoton] = match (true) {
                    ! $origUltima => ['', 'fa-spell-check', 'Cuando termines tu TI o tu Tesis, solicita la revisión de originalidad en Turnitin (máximo '.\App\Models\Titulacion\Solicitud::SIMILITUD_MAXIMA.' % de similitud).', 'Solicitar revisión'],
                    $origUltima->estado === 'recibida' => ['is-info', 'fa-inbox', 'Tu revisión de '.$origDoc.' está en curso: el reporte llega a más tardar el '.$origUltima->fechaLimite()->format('d/m/Y').'.', 'Ver mi solicitud'],
                    $origUltima->estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de revisión fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    $origSim !== null && $origUltima->esApto() => ['is-ok', 'fa-check-circle', 'Tu '.$origDoc.' tiene '.rtrim(rtrim(number_format($origSim, 2), '0'), '.').' % de similitud: está apto.', 'Ver reporte'],
                    $origSim !== null => ['is-warn', 'fa-times-circle', 'Tu '.$origDoc.' tiene '.rtrim(rtrim(number_format($origSim, 2), '0'), '.').' % de similitud: corrígelo y solicita otra revisión.', 'Ver y solicitar otra'],
                    default => ['', 'fa-spell-check', 'Tu última revisión ('.$origDoc.') se atendió por correo. Solicita aquí la siguiente revisión.', 'Solicitar revisión'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.originalidad') }}" class="mt-carta {{ $origClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $origIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Revisión de originalidad (Turnitin)</span>
                    <span>{{ $origTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $origBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Revisión de Tesis por Dictaminantes (Paso 2 Licenciatura: Dictamen 1 Asesor + Dictamen 2 FID) ── --}}
        @php
            $flujoDict = $tesis?->flujo_dictamen ?? [];
            $d1Al = $flujoDict['d1'] ?? [];
            $d2Al = $flujoDict['d2'] ?? [];
            $mostrarDictamen = ! $ptiVencido && $avance->hitos['tesis_enlace']['logrado'] && ! $avance->hitos['tesis_aprobada']['logrado']
                && (! empty($d1Al) || ! empty($d2Al));
        @endphp
        @if ($mostrarDictamen)
            @php
                $etapaObs = ($d1Al['estado'] ?? null) === 'observado' ? 'd1' : (($d2Al['estado'] ?? null) === 'observado' ? 'd2' : null);
                $etapaLev = ($d1Al['estado'] ?? null) === 'levantado' ? 'd1' : (($d2Al['estado'] ?? null) === 'levantado' ? 'd2' : null);
                $bloqueObs = $etapaObs ? ($flujoDict[$etapaObs] ?? []) : null;
                $dictCompletos = ($d1Al['estado'] ?? null) === 'aprobado' && ($d2Al['estado'] ?? null) === 'aprobado';
                $dictClase = $etapaObs ? 'is-warn' : ($dictCompletos ? 'is-ok' : 'is-info');
            @endphp
            <div class="mt-carta {{ $dictClase }}" style="cursor:default; align-items:flex-start;">
                <span class="mt-carta__icono"><i class="fas {{ $etapaObs ? 'fa-exclamation-triangle' : ($dictCompletos ? 'fa-check-circle' : 'fa-clipboard-check') }}"></i></span>
                <span class="mt-carta__texto" style="flex:1;">
                    <span class="mt-carta__kicker">Revisión de Tesis por Dictaminantes (Paso 2)</span>
                    @if ($dictCompletos)
                        <span>¡Listo! Tu tesis fue aprobada por ambos dictaminantes (Dictamen 1 y Dictamen 2).</span>
                    @elseif ($etapaObs)
                        <span>
                            <strong>{{ $etapaObs === 'd1' ? 'Dictamen 1 (Asesor)' : 'Dictamen 2' }} con observaciones:</strong>
                            {{ $bloqueObs['observacion'] ?: 'Revisa los comentarios en tu enlace de Google Drive.' }}
                            @if (! empty($bloqueObs['fecha_limite_levantar']))
                                <br><small>Tienes hasta el <strong>{{ \Carbon\Carbon::parse($bloqueObs['fecha_limite_levantar'])->format('d/m/Y') }}</strong> (4 días hábiles) para corregir y notificar.</small>
                            @endif
                            <br><small><strong>Importante:</strong> No des «check» (resolver) a los comentarios u observaciones del dictaminante; levanta cada observación escribiendo tus correcciones con <strong>otro color de texto</strong>.</small>
                        </span>
                    @elseif ($etapaLev)
                        <span>Ya notificaste a Investigación que levantaste las observaciones. Tu tesis será reenviada al dictaminante para nueva revisión.</span>
                    @else
                        <span>
                            Dictamen 1 (Asesor): <strong>{{ \App\Services\Titulacion\FlujoDictamenTesis::ESTADOS[$d1Al['estado'] ?? 'pendiente'] ?? 'Pendiente' }}</strong>
                            @if (($d1Al['estado'] ?? null) === 'aprobado')
                                · Dictamen 2: <strong>{{ \App\Services\Titulacion\FlujoDictamenTesis::ESTADOS[$d2Al['estado'] ?? 'pendiente'] ?? 'Pendiente' }}</strong>
                            @endif
                        </span>
                    @endif
                </span>
                @if ($etapaObs)
                    <form method="POST" action="{{ route('mi-titulacion.dictamen.levantar') }}" class="align-self-center">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning font-weight-bold">
                            <i class="fas fa-bell mr-1"></i>Notificar a Investigación que se levantaron observaciones
                        </button>
                    </form>
                @endif
            </div>
        @endif

        {{-- ── Solicitud de Revisión de Tesis por Dictaminantes (cód. 32) ── --}}
        @php
            $mostrarRtes = ! $ptiVencido
                && config('titulacion.revision_tesis_alumnos')
                && ($avance->hitos['bachiller']['logrado'] || $avance->hitos['ti_aprobado']['logrado'])
                && ! $avance->hitos['tesis_sustentada']['logrado'];
            $rtesUltima = $mostrarRtes ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::REVISION_TESIS, $persona)->first() : null;
        @endphp
        @if ($mostrarRtes)
            @php
                [$rtesClase, $rtesIcono, $rtesTexto, $rtesBoton] = match ($rtesUltima?->estado) {
                    'recibida' => ['is-info', 'fa-hourglass-half', 'Tu solicitud de revisión de Tesis por dictaminantes está en curso.', 'Ver mi solicitud'],
                    'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de revisión de Tesis fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    'atendida' => ['is-ok', 'fa-user-check', 'Tu revisión de Tesis fue atendida por Investigación.', 'Ver respuesta / nuevo dictamen'],
                    default => ['', 'fa-user-check', 'Solicita la designación y revisión de tu Tesis por docentes dictaminantes (cód. 32).', 'Solicitar revisión de Tesis'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.revision-tesis') }}" class="mt-carta {{ $rtesClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $rtesIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Revisión de Tesis (Dictaminantes) · Cód. 32</span>
                    <span>{{ $rtesTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $rtesBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Solicitud de fecha y hora de sustentación de Tesis (cód. 21) ── --}}
        @php
            $mostrarFs = ! $ptiVencido
                && config('titulacion.fecha_sustentacion_alumnos')
                && (($tesis?->dictamenesCompletos() ?? false) || ! empty($tesis?->enlaces_dictamen) || $avance->hitos['tesis_enlace']['logrado'])
                && ! $avance->hitos['tesis_sustentada']['logrado'];
            $fsUltima = $mostrarFs ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::FECHA_SUSTENTACION, $persona)->first() : null;
        @endphp
        @if ($mostrarFs)
            @php
                [$fsClase, $fsIcono, $fsTexto, $fsBoton] = match ($fsUltima?->estado) {
                    'recibida' => ['is-info', 'fa-hourglass-half', 'Tu solicitud de fecha de sustentación de Tesis está en revisión.', 'Ver mi solicitud'],
                    'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de fecha de sustentación fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    'atendida' => ['is-ok', 'fa-calendar-check', 'Tu fecha de sustentación ya fue programada.', 'Ver detalles'],
                    default => ['', 'fa-graduation-cap', 'Con tus dictámenes de Tesis aptos, solicita fecha y hora de sustentación (cód. 21).', 'Solicitar fecha de sustentación'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.fecha-sustentacion') }}" class="mt-carta {{ $fsClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $fsIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Sustentación de Tesis · Cód. 21</span>
                    <span>{{ $fsTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $fsBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Revisión del TI por asesor/a: con el TI abierto (carta aprobada) y hasta la RD de exposición (vista propia).
             Solo con config titulacion.revision_ti_alumnos encendido (por ahora siguen con el formulario de Google). ── --}}
        @php
            $mostrarRti = ! $ptiVencido && config('titulacion.revision_ti_alumnos') && $avance->hitos['pti_carta']['logrado'] && ! $avance->hitos['ti_aprobado']['logrado'];
            $rtiUltima = $mostrarRti ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::REVISION_TI, $persona)->first() : null;
        @endphp
        @if ($mostrarRti)
            @php
                [$rtiClase, $rtiIcono, $rtiTexto, $rtiBoton] = match (true) {
                    ! $rtiUltima => ['', 'fa-user-check', 'Con tu reporte de originalidad apto, solicita que tu asesor/a revise tu Trabajo de Investigación.', 'Solicitar revisión'],
                    $rtiUltima->estado === 'recibida' => ['is-info', 'fa-inbox', 'Tu asesor/a está revisando tu TI: la respuesta llega a más tardar el '.$rtiUltima->fechaLimite()->format('d/m/Y').'.', 'Ver mi solicitud'],
                    $rtiUltima->estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de revisión fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    $rtiUltima->resultadoTi() === 'apto' => ['is-ok', 'fa-check-circle', 'Tu Trabajo de Investigación está apto: ya puedes solicitar la fecha de exposición.', 'Ver informe'],
                    $rtiUltima->resultadoTi() === 'observado' => ['is-warn', 'fa-clipboard-list', 'Tu asesor/a envió observaciones: corrígelas y solicita la segunda revisión.', 'Ver y solicitar'],
                    default => ['', 'fa-user-check', 'Tu última revisión se atendió por correo. Solicita aquí la siguiente, si te hace falta.', 'Ver'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.revision-ti') }}" class="mt-carta {{ $rtiClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $rtiIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Revisión del TI por asesor/a</span>
                    <span>{{ $rtiTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $rtiBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Solicitud de fecha de exposición de TI: con el TI abierto (carta aprobada) y hasta que tenga la RD de aprobación de TI. ── --}}
        @php
            $mostrarFe = ! $ptiVencido && config('titulacion.fecha_exposicion_alumnos') && $avance->hitos['pti_carta']['logrado'] && ! $avance->hitos['ti_aprobado']['logrado'];
            $feUltima = $mostrarFe ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::FECHA_EXPOSICION, $persona)->first() : null;
        @endphp
        @if ($mostrarFe)
            @php
                $feAsig = $feUltima?->datos['fecha_exposicion'] ?? null;
                [$feClase, $feIcono, $feTexto, $feBoton] = match (true) {
                    ! $feUltima => ['', 'fa-calendar-check', 'Con tu Informe de TI apto, solicita fecha y hora para la exposición pública de tu Trabajo de Investigación.', 'Solicitar fecha'],
                    $feUltima->estado === 'recibida' => ['is-info', 'fa-inbox', 'Tu solicitud de fecha de exposición está en revisión: te avisaremos cuando sea programada.', 'Ver mi solicitud'],
                    $feUltima->estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de fecha de exposición fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    $feUltima->estado === 'atendida' && $feAsig => ['is-ok', 'fa-calendar-check', 'Fecha de exposición asignada: '.\Carbon\Carbon::parse($feAsig)->format('d/m/Y').(! empty($feUltima->datos['hora_exposicion']) ? ' a las '.$feUltima->datos['hora_exposicion'] : '').'.', 'Ver detalle'],
                    default => ['is-ok', 'fa-check-circle', 'Tu solicitud de fecha de exposición fue atendida.', 'Ver detalle'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.fecha-exposicion') }}" class="mt-carta {{ $feClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $feIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Fecha de exposición de TI</span>
                    <span>{{ $feTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $feBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Solicitud de R.D. de aprobación de sustentación de Tesis (cód. 33) ── --}}
        @php
            $mostrarRdTesis = ! $ptiVencido
                && config('titulacion.rd_tesis_alumnos')
                && ! empty($avance->hitos['tesis_sustentada']['logrado'])
                && empty($avance->hitos['tesis_aprobada']['logrado']);
            $rdTesisUltima = $mostrarRdTesis ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::RD_TESIS, $persona)->first() : null;
        @endphp
        @if ($mostrarRdTesis)
            @php
                [$rdtClase, $rdtIcono, $rdtTexto, $rdtBoton] = match ($rdTesisUltima?->estado) {
                    'recibida' => ['is-info', 'fa-hourglass-half', 'Tu solicitud de R.D. de sustentación de Tesis está por atender.', 'Ver mi solicitud'],
                    'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de R.D. de sustentación de Tesis fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    'atendida' => ['is-ok', 'fa-gavel', 'Tu solicitud de R.D. de sustentación de Tesis fue atendida por Secretaría.', 'Ver detalles'],
                    default => ['', 'fa-gavel', 'Tras sustentar tu Tesis, solicita la R.D. de aprobación (cód. 33).', 'Solicitar R.D. de Sustentación'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.rd-tesis') }}" class="mt-carta {{ $rdtClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $rdtIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">R.D. de Sustentación de Tesis · Cód. 33</span>
                    <span>{{ $rdtTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $rdtBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Solicitud de R.D. de aprobación de TI: con el TI abierto (carta aprobada) y hasta que tenga la RD de aprobación de TI. ── --}}
        @php
            $mostrarRdTi = ! $ptiVencido && config('titulacion.rd_ti_alumnos') && $avance->hitos['pti_carta']['logrado'] && ! $avance->hitos['ti_aprobado']['logrado'];
            $rdTiUltima = $mostrarRdTi ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::RD_TI, $persona)->first() : null;
        @endphp
        @if ($mostrarRdTi)
            @php
                $rdTiNum = $rdTiUltima?->datos['numero_rd'] ?? null;
                [$rdTiClase, $rdTiIcono, $rdTiTexto, $rdTiBoton] = match (true) {
                    ! $rdTiUltima => ['', 'fa-gavel', 'Luego de exponer tu TI, solicita la R.D. institucional que formaliza su aprobación.', 'Solicitar R.D. de TI'],
                    $rdTiUltima->estado === 'recibida' => ['is-info', 'fa-inbox', 'Tu solicitud de R.D. de aprobación de TI está en revisión: la recibirás el lunes de la semana próxima.', 'Ver mi solicitud'],
                    $rdTiUltima->estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de R.D. de aprobación de TI fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    $rdTiUltima->estado === 'atendida' && $rdTiNum => ['is-ok', 'fa-gavel', 'R.D. de aprobación de TI registrada: '.$rdTiNum.'.', 'Ver detalle'],
                    default => ['is-ok', 'fa-check-circle', 'Tu solicitud de R.D. de aprobación de TI fue atendida.', 'Ver detalle'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.rd-ti') }}" class="mt-carta {{ $rdTiClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $rdTiIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">R.D. de aprobación de TI</span>
                    <span>{{ $rdTiTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $rdTiBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Solicitud de registro en Repositorio Institucional Digital: con RD de TI aprobada y hasta registrar Handle o Bachiller. ── --}}
        @php
            $mostrarRepoTi = ! $ptiVencido && config('titulacion.repositorio_ti_alumnos') && $avance->hitos['ti_aprobado']['logrado'] && ! $avance->hitos['ti_repositorio']['logrado'];
            $repoTiUltima = $mostrarRepoTi ? \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::REPOSITORIO_TI, $persona)->first() : null;
        @endphp
        @if ($mostrarRepoTi)
            @php
                $repoUrl = $repoTiUltima?->datos['url_repositorio'] ?? null;
                [$repoClase, $repoIcono, $repoTexto, $repoBoton] = match (true) {
                    ! $repoTiUltima => ['', 'fa-archive', 'Con tu R.D. de aprobación de TI, solicita el depósito de tu Trabajo de Investigación en el Repositorio Institucional Digital.', 'Registrar en Repositorio'],
                    $repoTiUltima->estado === 'recibida' => ['is-info', 'fa-inbox', 'Tu solicitud de registro en el Repositorio Institucional está en revisión (hasta 30 días hábiles).', 'Ver mi solicitud'],
                    $repoTiUltima->estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Tu solicitud de Repositorio Institucional fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
                    $repoTiUltima->estado === 'atendida' && $repoUrl => ['is-ok', 'fa-archive', 'Trabajo registrado en el Repositorio Institucional.', 'Ver enlace Handle'],
                    default => ['is-ok', 'fa-check-circle', 'Tu solicitud de Repositorio Institucional fue atendida.', 'Ver detalle'],
                };
            @endphp
            <a href="{{ route('mi-titulacion.repositorio-ti') }}" class="mt-carta {{ $repoClase }}">
                <span class="mt-carta__icono"><i class="fas {{ $repoIcono }}"></i></span>
                <span class="mt-carta__texto">
                    <span class="mt-carta__kicker">Repositorio Institucional Digital</span>
                    <span>{{ $repoTexto }}</span>
                </span>
                <span class="mt-carta__boton">{{ $repoBoton }} <i class="fas fa-arrow-right fa-xs ml-1"></i></span>
            </a>
        @endif

        {{-- ── Qué hacer ahora: solo los trámites del tramo en curso ── --}}
        @unless ($ptiVencido)
            @include('titulacion._tramites_ayuda', ['bloque' => \App\Services\Titulacion\GuiaTramites::actual($avance), 'clavePersona' => 's'.$seguimiento->id])
        @endunless
            </div>
        </div>
        {{-- ── A quién acudir ── --}}
        @php
            $asesorActual = $tesis?->asesorNombre() ?: $pti?->asesorNombre();
        @endphp
        <div class="mt-contacto mt-3">
            <div class="mt-subtitulo"><i class="fas fa-hands-helping mr-1"></i>¿Dudas sobre tu proceso?</div>
            <div class="mt-contacto__grid">
                <div>
                    <div class="mt-contacto__eti">Tu asesor(a)</div>
                    <div>{{ $asesorActual ?: 'Aún no tienes asesor(a) asignado(a).' }}</div>
                </div>
                <div>
                    <div class="mt-contacto__eti">Unidad de Investigación</div>
                    <div><i class="fab fa-whatsapp mr-1"></i><a href="https://wa.me/51972577170" target="_blank" rel="noopener" title="Escribir por WhatsApp">+51 972 577 170</a></div>
                    <div><i class="fas fa-map-marker-alt fa-xs mr-1"></i>Siete Diablitos 222, San Blas, Cusco</div>
                    <div><i class="fas fa-globe fa-xs mr-1"></i><a href="https://www.eesppukllasunchis.edu.pe" target="_blank" rel="noopener">www.eesppukllasunchis.edu.pe</a></div>
                </div>
            </div>
        </div>
        </div>{{-- /panel avance --}}

        {{-- ── Mis datos ── --}}
        <div class="mt-tabs__panel mt-tabs__panel--datos">
            @include('titulacion._datos_personales')
            <div class="small text-muted"><i class="fas fa-info-circle mr-1"></i>Estos datos vienen de tu ficha en el sistema. Si alguno no es correcto, avísanos con el enlace de abajo.</div>
        </div>

        {{-- ── Mi grupo ── --}}
        <div class="mt-tabs__panel mt-tabs__panel--grupo">
            @include('titulacion._grupo', ['persona' => $persona, 'companeros' => $companeros])
        </div>
        </div>{{-- /mt-tabs --}}

        {{-- ── ¿Algún dato no coincide? ── <details> para que funcione igual en
             /egresado (página sin JS de Bootstrap) y en la intranet de alumno. --}}
        <details class="mt-reporte" @if ($errors->has('mensaje')) open @endif>
            <summary><i class="fas fa-exclamation-circle mr-1"></i>¿Algún dato no coincide?</summary>
            <form method="POST" action="{{ route('mi-titulacion.reportar') }}" class="mt-2">
                @csrf
                <textarea name="mensaje" rows="3" maxlength="1000" required minlength="10"
                          class="form-control form-control-sm @error('mensaje') is-invalid @enderror"
                          placeholder="Cuéntanos qué dato no es correcto y cuál es el correcto (por ejemplo: el N° de RD de mi TI es 0245-2024).">{{ old('mensaje') }}</textarea>
                @error('mensaje') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <button type="submit" class="btn btn-sm btn-outline-primary mt-2">
                    <i class="fas fa-paper-plane mr-1"></i>Enviar a la coordinación de titulación
                </button>
            </form>
        </details>
    </div>
</div>

@include('titulacion._tabs_estilos')

@once
    <style>
        .mt-siguiente { display: flex; gap: .85rem; padding: .85rem 1rem; border-radius: .6rem; background: #eef2ff; border: 1px solid #c7d2fe; margin-bottom: 1rem; flex-wrap: wrap; }
        .mt-siguiente__icono { width: 2.2rem; height: 2.2rem; border-radius: 50%; background: #4e73df; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .mt-siguiente__kicker { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #4e73df; }
        .mt-siguiente__texto { font-weight: 700; color: #1e293b; }
        .mt-siguiente--completo { background: #e8f8f1; border-color: #a7e3c8; }
        .mt-siguiente--completo .mt-siguiente__icono { background: #1cc88a; }
        .mt-siguiente--completo .mt-siguiente__kicker { color: #13855c; }
        .mt-siguiente--vencido { background: #fff5f5; border-color: #fca5a5; }
        .mt-siguiente--vencido .mt-siguiente__icono { background: #e74a3b; }
        .mt-siguiente--vencido .mt-siguiente__kicker { color: #e74a3b; }

        .mt-vigencia { padding: .75rem 1rem; border-radius: .6rem; border: 1px solid #e3e6f0; background: #f8f9fc; margin-bottom: 1rem; }
        .mt-vigencia .progress-bar { background: #4e73df; }
        .mt-vigencia--urgente { background: #fff8e6; border-color: #f6c23e; }
        .mt-vigencia--urgente .progress-bar { background: #f6c23e; }
        .mt-vigencia--vencido { background: #fdecea; border-color: #e74a3b; }
        .mt-vigencia--vencido .progress-bar { background: #e74a3b; }

        .mt-split { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 1.25rem; align-items: start; margin-bottom: 1rem; }
        .mt-split__mapa { position: sticky; top: 1rem; padding: 1rem 1.1rem; border: 1px solid #e3e6f0; border-radius: .75rem; background: #f8f9fc; }
        .mt-split__accion { min-width: 0; }
        .mt-split__accion .tr-ayuda { margin-top: 0 !important; }
        @media (max-width: 991.98px) {
            .mt-split { grid-template-columns: 1fr; }
            .mt-split__mapa { position: static; }
        }
        .dark-mode .mt-card .mt-split__mapa, .dim-mode .mt-card .mt-split__mapa { background: rgba(255, 255, 255, .03); border-color: rgba(255, 255, 255, .12); }

        .mt-timeline { position: relative; }
        .mt-etapa { display: flex; gap: .85rem; position: relative; padding-bottom: 1.1rem; }
        .mt-etapa:not(:last-child)::before { content: ''; position: absolute; left: 1rem; top: 2.1rem; bottom: 0; width: 2px; background: #e3e6f0; transform: translateX(-50%); }
        .mt-etapa--completo:not(:last-child)::before { background: #1cc88a; }
        .mt-etapa__marca { width: 2rem; height: 2rem; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: .85rem; background: #e9ecef; color: #6c757d; border: 2px solid #e9ecef; position: relative; z-index: 1; }
        .mt-etapa--en_proceso .mt-etapa__marca { background: #eef2ff; color: #4e73df; border-color: #4e73df; }
        .mt-etapa--completo .mt-etapa__marca { background: #1cc88a; color: #fff; border-color: #1cc88a; }
        .mt-etapa--vencido .mt-etapa__marca { background: #e74a3b; color: #fff; border-color: #e74a3b; }
        .mt-etapa--bloqueado .mt-etapa__marca { background: #f8f9fc; color: #b7b9cc; border-color: #e3e6f0; }
        .mt-etapa__cuerpo { flex: 1; min-width: 0; padding-top: .2rem; }
        .mt-etapa__titulo { font-weight: 700; color: #1e293b; }
        .mt-etapa--pendiente .mt-etapa__titulo, .mt-etapa--bloqueado .mt-etapa__titulo { color: #8892a6; }
        .mt-etapa__chip { font-size: .68rem; font-weight: 700; padding: .1rem .5rem; border-radius: 999px; background: #e9ecef; color: #6c757d; white-space: nowrap; }
        .mt-etapa--en_proceso .mt-etapa__chip { background: #eef2ff; color: #4e73df; }
        .mt-etapa--completo .mt-etapa__chip { background: #e8f8f1; color: #13855c; }
        .mt-etapa--vencido .mt-etapa__chip { background: #fdecea; color: #e74a3b; }
        .mt-etapa--bloqueado .mt-etapa__chip { background: #f1f3f9; color: #8892a6; }
        .mt-etapa__datos { font-size: .82rem; margin-top: .35rem; color: #374151; }
        .mt-hitos { list-style: none; padding: 0; margin: .5rem 0 .35rem; }
        .mt-hito { display: flex; align-items: baseline; gap: .45rem; font-size: .83rem; padding: .12rem 0; flex-wrap: wrap; }
        .mt-hito__icono { font-size: .8rem; width: .9rem; text-align: center; }
        .mt-hito--logrado .mt-hito__icono { color: #1cc88a; }
        .mt-hito--actual .mt-hito__icono { color: #4e73df; }
        .mt-hito--actual .mt-hito__label { font-weight: 700; color: #4e73df; }
        .mt-hito--pendiente .mt-hito__icono { color: #d1d5db; font-size: .55rem; }
        .mt-hito--pendiente .mt-hito__label { color: #8892a6; }
        .mt-hito--sin_registro .mt-hito__icono { color: #c4c9d4; }
        .mt-hito--sin_registro .mt-hito__label { color: #8892a6; }
        .mt-hito__meta { font-size: .75rem; color: #6c757d; }
        .mt-hito__meta--actual { color: #4e73df; font-weight: 600; }
        .mt-contacto { padding: .75rem .9rem; border: 1px solid #e3e6f0; border-radius: .6rem; background: #f8f9fc; font-size: .85rem; }
        .mt-contacto__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: .75rem; }
        .mt-contacto__eti { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #8892a6; margin-bottom: .15rem; }
        .dark-mode .mt-contacto, .dim-mode .mt-contacto { background: rgba(255, 255, 255, .03); border-color: rgba(255, 255, 255, .12); }
        .mt-etapa__guia { font-size: .78rem; }

        .mt-hito__pdf { font-size: .75rem; font-weight: 600; white-space: nowrap; }

        .mt-carta { display: flex; align-items: center; gap: .85rem; flex-wrap: wrap; padding: .8rem 1rem; margin-bottom: 1rem; border-radius: .6rem; border: 1px solid #f3d9b5; background: #fff8ee; color: #1e293b; text-decoration: none !important; transition: box-shadow .15s, transform .15s; }
        .mt-carta:hover { box-shadow: 0 6px 18px rgba(205, 146, 68, .22); transform: translateY(-1px); color: #1e293b; }
        .mt-carta__icono { width: 2.2rem; height: 2.2rem; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: #cd9244; color: #fff; }
        .mt-carta__texto { flex: 1; min-width: 12rem; display: flex; flex-direction: column; font-size: .86rem; }
        .mt-carta__kicker { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #b9823b; }
        .mt-carta__boton { font-size: .8rem; font-weight: 700; color: #fff; background: #cd9244; padding: .4rem .85rem; border-radius: 8px; white-space: nowrap; }
        .mt-carta.is-ok { background: #e8f8f1; border-color: #a7e3c8; }
        .mt-carta.is-ok .mt-carta__icono, .mt-carta.is-ok .mt-carta__boton { background: #1cc88a; }
        .mt-carta.is-ok .mt-carta__kicker { color: #13855c; }
        .mt-carta.is-info { background: #eef2ff; border-color: #c7d2fe; }
        .mt-carta.is-info .mt-carta__icono, .mt-carta.is-info .mt-carta__boton { background: #4e73df; }
        .mt-carta.is-info .mt-carta__kicker { color: #4e73df; }
        .mt-carta.is-warn { background: #fff8e6; border-color: #f6c23e; }
        .mt-carta.is-warn .mt-carta__icono, .mt-carta.is-warn .mt-carta__boton { background: #d39e00; }
        .dark-mode .mt-card .mt-carta, .dim-mode .mt-card .mt-carta { background: rgba(205, 146, 68, .12); border-color: rgba(205, 146, 68, .35); color: inherit; }
        .dark-mode .mt-card .mt-carta.is-ok, .dim-mode .mt-card .mt-carta.is-ok { background: rgba(28, 200, 138, .12); border-color: rgba(28, 200, 138, .35); }
        .dark-mode .mt-card .mt-carta.is-info, .dim-mode .mt-card .mt-carta.is-info { background: rgba(78, 115, 223, .14); border-color: rgba(78, 115, 223, .35); }

        .mt-reporte { margin-top: .75rem; padding-top: .75rem; border-top: 1px dashed #e3e6f0; font-size: .85rem; }
        .mt-reporte summary { cursor: pointer; color: #4e73df; font-weight: 600; outline: none; }

        .dark-mode .mt-card .mt-siguiente, .dim-mode .mt-card .mt-siguiente { background: rgba(78, 115, 223, .14); border-color: rgba(78, 115, 223, .35); }
        .dark-mode .mt-card .mt-siguiente__texto, .dim-mode .mt-card .mt-siguiente__texto,
        .dark-mode .mt-card .mt-etapa__titulo, .dim-mode .mt-card .mt-etapa__titulo,
        .dark-mode .mt-card .mt-etapa__datos, .dim-mode .mt-card .mt-etapa__datos { color: inherit; }
        .dark-mode .mt-card .mt-vigencia, .dim-mode .mt-card .mt-vigencia { background: rgba(255, 255, 255, .04); border-color: rgba(255, 255, 255, .12); }
    </style>
@endonce
