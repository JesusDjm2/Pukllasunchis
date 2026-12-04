{{-- Bandeja de solicitudes de revisión del TI por asesor/a (SolicitudRevisionTiController::index). Investigación
     registra el resultado del asesor: Informe de TI apto (queda como «Informe ITI» del proceso) u observaciones
     (el grupo envía una segunda revisión). Mismo diseño compacto que las otras bandejas (css/pk-titulacion.css). --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\Solicitud;
        use App\Services\Titulacion\DiasHabiles;
        use Illuminate\Support\Str;
        $total = $conteo->sum();
        $url = fn (array $extra) => route('titulacion.solicitudes-revision-ti.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
        $hayFiltros = collect($filtros)->except('resaltar')->filter(fn ($v) => filled($v))->isNotEmpty();
        $etiquetas = ['recibida' => 'Por atender', 'atendida' => 'Atendidas', 'observada' => 'Observadas'];
        [$codigo, $monto] = Solicitud::PAGO_REVISION_TI;
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-user-check"></i> Titulación · Solicitudes · Investigación</div>
                <h1 class="tl-hero__titulo">Revisión del TI por asesor/a</h1>
                <p class="tl-hero__sub">Solicitudes de revisión del Trabajo de Investigación (código {{ $codigo }}, S/ {{ number_format($monto, 2) }}). Registre el resultado del asesor/a: el <strong>Informe de TI apto</strong> o sus <strong>observaciones</strong>. Plazo: {{ Solicitud::DIAS_REVISION_TI }} días hábiles.</p>
            </div>
            <div class="tl-hero__acciones">
                <a href="{{ route('titulacion.index') }}" class="tl-hero__btn"><i class="fas fa-arrow-left"></i>Volver a Titulación</a>
                @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.solicitudes-revision-ti.importar'))
                    <a href="{{ route('titulacion.solicitudes-revision-ti.importar') }}" class="tl-hero__btn" title="Registrar las solicitudes hechas con el formulario de Google (Excel de respuestas)"><i class="fas fa-file-import"></i>Importar del formulario de Google</a>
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
            @if ($errors->any())<div class="al-aviso is-mal"><i class="fas fa-exclamation-circle"></i><div>{{ $errors->first() }}</div></div>@endif
            @unless ($puedeAtender)
                <div class="al-aviso is-info"><i class="fas fa-eye"></i><div>Las revisiones del TI las atiende el Área de Investigación.@if ($puedeEditar) Secretaría puede corregir sus datos con «Editar la solicitud».@endif</div></div>
            @endunless
        </div>

        <section class="tl-tabla-card">
            <form method="GET" action="{{ route('titulacion.solicitudes-revision-ti.index') }}" class="tl-filtros ca-filtros">
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="rt-q">Buscar</label>
                    <div class="tl-buscar">
                        <i class="fas fa-search"></i>
                        <input type="search" id="rt-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Nombre, DNI, expediente, título, correo, celular…">
                    </div>
                </div>
                <div class="tl-filtro">
                    <label for="rt-estado">Estado</label>
                    <select id="rt-estado" name="estado" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::ESTADOS as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['estado'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rt-resultado">Resultado</label>
                    <select id="rt-resultado" name="resultado" class="form-control">
                        <option value="">Todos</option>
                        <option value="apto" @selected(($filtros['resultado'] ?? '') === 'apto')>Apto</option>
                        <option value="observado" @selected(($filtros['resultado'] ?? '') === 'observado')>Con observaciones</option>
                        <option value="fuera" @selected(($filtros['resultado'] ?? '') === 'fuera')>Atendida fuera del sistema</option>
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rt-revision">Revisión</label>
                    <select id="rt-revision" name="revision" class="form-control">
                        <option value="">Todas</option>
                        <option value="primera" @selected(($filtros['revision'] ?? '') === 'primera')>Primera</option>
                        <option value="segunda" @selected(($filtros['revision'] ?? '') === 'segunda')>Segunda</option>
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rt-origen">Origen</label>
                    <select id="rt-origen" name="origen" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::ORIGENES as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['origen'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rt-anio">Año</label>
                    <select id="rt-anio" name="anio" class="form-control">
                        <option value="">Todos</option>
                        @foreach ($anios as $a)<option value="{{ $a }}" @selected((string) ($filtros['anio'] ?? '') === (string) $a)>{{ $a }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.solicitudes-revision-ti.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            <div class="tl-resumen">
                <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
            </div>

            <div class="table-responsive">
                <table class="table titulacion-tabla ca-tabla">
                    <thead>
                        <tr><th>Recibida</th><th>Tesistas</th><th>Trabajo de Investigación</th><th>Programa</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $r)
                            @php
                                $resaltada = $resaltar === $r->id;
                                $s = $r->solicitante;
                                $idFila = 'rt-'.$r->id;
                                $pendiente = $r->estado === 'recibida';
                                $documentos = $r->urls('archivo');
                                $originalidad = $r->urls('originalidad');
                                $reportesIa = $r->urls('reporte_ia');
                                $comprobantes = $r->urls('comprobante');
                                $fotos = $r->urls('fotos');
                                $informe = $r->urls('informe');
                                $resultado = $r->resultadoTi();
                                $fichaDe = $r->seguimiento?->user_id ?? ($s?->seguimientoTitulacion ? $s->id : null);
                                $integrantes = collect($r->integrantes ?? [])->filter(fn ($i) => filled($i['nombre'] ?? null))->values();
                                $primero = $integrantes->first()['nombre'] ?? ($s ? trim($s->apellidos.', '.$s->name) : '—');
                                $resto = $integrantes->slice(1)->pluck('nombre');
                                $sinCuenta = $integrantes->filter(fn ($i) => empty($i['user_id']))->count();
                                $expediente = $r->seguimiento?->numero_expediente ? \App\Services\Titulacion\Expediente::mostrar($r->seguimiento->numero_expediente) : null;
                                $revision = $r->datos['revision'] ?? null;
                                $limite = $r->fechaLimite();
                                $quedan = $pendiente && $limite ? DiasHabiles::restantes($limite) : null;
                                // Nombres de las fotos subidas desde el sistema (en el orden de datos.fotos_de).
                                $fotosDe = collect($r->datos['fotos_de'] ?? [])->map(fn ($id) => $integrantes->firstWhere('user_id', $id)['nombre'] ?? null);
                                $fotosLocales = Solicitud::locales($r->datos['fotos'] ?? null);
                                $estadoCss = ['recibida' => 'enviada', 'atendida' => 'emitida', 'observada' => 'observada'][$r->estado] ?? $r->estado;
                            @endphp
                            <tr class="ca-fila {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}">
                                <td class="ca-c-fecha">
                                    <strong>{{ $r->created_at->format('d/m/Y') }}</strong>
                                    <small>{{ $r->created_at->format('H:i') }}</small>
                                    @if ($quedan !== null)
                                        <span class="ca-plazo {{ $quedan < 0 ? 'is-vencido' : ($quedan <= 3 ? 'is-hoy' : '') }}">{{ $quedan < 0 ? 'Venció el '.$limite->format('d/m') : 'Hasta el '.$limite->format('d/m') }}</span>
                                    @endif
                                </td>
                                <td class="ca-c-grupo">
                                    <div class="ca-persona">
                                        <strong>{{ $primero }}</strong>
                                        @if ($resto->isNotEmpty())<small class="ca-una-linea" title="{{ $resto->implode("\n") }}">con {{ $resto->implode(', ') }}</small>@endif
                                        @if ($expediente || $sinCuenta || $revision === 'segunda')
                                            <span class="ca-marcas">
                                                @if ($expediente)<span class="ca-marca">Exp. {{ $expediente }}</span>@endif
                                                @if ($revision === 'segunda')<span class="ca-marca ca-marca--ambar" title="{{ Solicitud::REVISIONES['segunda'] }}"><i class="fas fa-redo-alt"></i>2.ª revisión</span>@endif
                                                @if ($sinCuenta)<span class="ca-marca ca-marca--rojo" title="No se reconoció en el sistema"><i class="fas fa-user-slash"></i>{{ $sinCuenta }} sin cuenta</span>@endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="ca-c-titulo">
                                    <span class="ca-titulo" title="{{ $r->titulo }}">{{ $r->titulo ?: '—' }}</span>
                                    @if ($resultado)
                                        <small class="ca-una-linea ca-linea">
                                            @if ($resultado === 'apto')<span class="ca-marca ca-marca--verde"><i class="fas fa-check"></i>Apto</span>@else<span class="ca-marca ca-marca--ambar"><i class="fas fa-clipboard-list"></i>Con observaciones</span>@endif
                                            {{ ($r->datos['asesor'] ?? null) ? 'Revisó: '.$r->datos['asesor'] : '' }}
                                        </small>
                                    @endif
                                </td>
                                <td class="ca-c-programa">
                                    <small title="{{ $r->programa_estudios }}">{{ $r->programa_estudios ? Str::after($r->programa_estudios, 'Educación ') : '—' }}</small>
                                    @if ($r->ciclo || ($r->datos['modalidad'] ?? null))<span class="ca-chip">{{ ($r->datos['modalidad'] ?? null) ?: $r->ciclo }}</span>@endif
                                </td>
                                <td class="ca-c-estado">
                                    <span class="ca-estado ca-estado--{{ $estadoCss }}">{{ Solicitud::ESTADOS[$r->estado] ?? $r->estado }}</span>
                                    @if ($r->origen === 'formulario')<i class="fab fa-google ca-origen-ico" title="Importada del formulario de Google"></i>@elseif ($r->origen !== 'sistema')<i class="fas fa-keyboard ca-origen-ico" title="Registrada a mano"></i>@endif
                                    @if ($r->atendido_en)<small class="d-block text-muted">{{ $r->atendido_en->format('d/m/Y') }}{{ $r->atendidoPor ? ' · '.Str::before($r->atendidoPor->name, ' ') : '' }}</small>@endif
                                </td>
                                <td class="ca-acciones">
                                    @if ($documentos)
                                        <a href="{{ $documentos[0] }}" target="_blank" rel="noopener" class="btn btn-sm tp-btn tp-btn--claro" title="Abrir el Trabajo de Investigación"><i class="fas fa-file-word"></i></a>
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
                                            <div class="tp-carta-ancho"><dt>Trabajo de Investigación</dt><dd>“{{ $r->titulo ?: '—' }}”</dd></div>
                                            <div class="tp-carta-ancho"><dt>Tesistas</dt><dd>
                                                @forelse ($integrantes as $i)
                                                    <span class="ca-integrante">{{ $i['nombre'] }}@unless ($i['user_id'] ?? null)<i class="fas fa-user-slash" title="No se reconoció en el sistema"></i>@endunless</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </dd></div>
                                            <div><dt>Revisión</dt><dd>{{ Solicitud::REVISIONES[$revision] ?? 'Sin indicar' }}</dd></div>
                                            @if ($s)<div><dt>Envió</dt><dd>{{ trim($s->apellidos.', '.$s->name) }}<br><small class="text-muted">DNI {{ $s->dni ?: '—' }}</small></dd></div>@endif
                                            @if ($r->celulares)<div><dt>Celulares</dt><dd>{{ $r->celulares }}</dd></div>@endif
                                            @if ($r->correo)<div><dt>Correo</dt><dd>{{ $r->correo }}</dd></div>@endif
                                            @if ($r->programa_estudios || $r->ciclo)<div><dt>Programa · ciclo</dt><dd>{{ collect([$r->programa_estudios, $r->ciclo, $r->datos['modalidad'] ?? null])->filter()->unique()->implode(' · ') }}</dd></div>@endif
                                            @if ($r->datos['domicilio'] ?? null)<div><dt>Domicilio</dt><dd>{{ $r->datos['domicilio'] }}</dd></div>@endif
                                            @if ($r->origen === 'formulario')
                                                <div class="tp-carta-ancho"><dt>Origen</dt><dd><small>Formulario de Google · hoja «{{ $r->datos['hoja'] ?? '—' }}», fila {{ $r->datos['fila'] ?? '—' }} · reconocida por {{ Str::lower(\App\Services\Titulacion\ReconocerPersonas::METODOS[$r->datos['reconocido_por'] ?? ''] ?? '—') }}.
                                                    @if (($r->datos['atendida_fuera'] ?? null) === 'avance') Se da por atendida porque ya tiene su informe ITI o avanzó a un paso posterior. @elseif (($r->datos['atendida_fuera'] ?? null) === 'antigua') Se da por atendida por su antigüedad. @endif
                                                    El informe se envió por correo.@if ($r->datos['nota_formulario'] ?? null) Nota en el Excel: «{{ $r->datos['nota_formulario'] }}».@endif</small></dd></div>
                                            @endif
                                            @if ($r->observacion)<div class="tp-carta-ancho"><dt>{{ $r->estado === 'observada' ? 'Observación' : 'Mensaje con el resultado' }}</dt><dd class="tp-carta-mensaje">{{ $r->observacion }}</dd></div>@endif
                                        </dl>
                                        <div class="ca-lateral">
                                            <span class="ca-lateral__titulo">Anexos</span>
                                            <div class="ca-anexos">
                                                @foreach ($documentos as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-file-word"></i>TI en Word{{ count($documentos) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                                @foreach ($originalidad as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-spell-check"></i>Originalidad{{ count($originalidad) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                                @foreach ($reportesIa as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-robot"></i>Reporte IA{{ count($reportesIa) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                                @foreach ($comprobantes as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-invoice-dollar"></i>Comprobante{{ count($comprobantes) > 1 ? ' '.($n + 1) : '' }}{{ !empty($r->datos['comprobante_reutilizado']) ? ' (1.ª rev.)' : '' }}</a>@endforeach
                                                @foreach (Solicitud::enlaces($r->datos['tesis_word'] ?? null) as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo" title="Lo pedía el formulario antiguo"><i class="fas fa-file-word"></i>Tesis (antiguo)</a>@endforeach
                                                @foreach (Solicitud::enlaces($r->datos['carta_ie'] ?? null) as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo" title="Lo pedía el formulario antiguo"><i class="fas fa-envelope-open-text"></i>Carta IE (antiguo)</a>@endforeach
                                            </div>
                                            @if (! $documentos || ! $originalidad || ! $comprobantes)
                                                <small class="ca-falta"><i class="fas fa-exclamation-triangle"></i>Falta: {{ collect(['el TI' => ! $documentos, 'el reporte de originalidad' => ! $originalidad, 'el comprobante' => ! $comprobantes])->filter()->keys()->implode(', ') }}</small>
                                            @endif

                                            @if ($fotos)
                                                <span class="ca-lateral__titulo">Fotos de los integrantes</span>
                                                @if ($fotosLocales)
                                                    <div class="rt-fotos">
                                                        @foreach ($fotos as $n => $e)
                                                            <a href="{{ $e }}" target="_blank" rel="noopener" class="rt-foto" title="{{ $fotosDe[$n] ?? 'Foto '.($n + 1) }}">
                                                                <img src="{{ $e }}" alt="Foto de {{ $fotosDe[$n] ?? 'integrante' }}" loading="lazy">
                                                                <span>{{ Str::limit($fotosDe[$n] ?? 'Foto '.($n + 1), 22) }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div class="ca-anexos">
                                                        @foreach ($fotos as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-portrait"></i>Foto {{ $n + 1 }}</a>@endforeach
                                                    </div>
                                                @endif
                                            @endif

                                            @if ($informe)
                                                <span class="ca-lateral__titulo">Resultado</span>
                                                <div class="ca-anexos">
                                                    @foreach ($informe as $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas {{ $resultado === 'apto' ? 'fa-check-circle' : 'fa-clipboard-list' }}"></i>{{ $resultado === 'apto' ? 'Informe de TI apto' : 'Observaciones del asesor/a' }}</a>@endforeach
                                                </div>
                                            @endif

                                            @if (! empty($r->datos['correos_dictaminantes']))
                                                <div class="small text-muted mb-2 p-2 rounded" style="background:#f8fafc;border:1px solid #e2e8f0;">
                                                    <strong><i class="fas fa-envelope-open-text mr-1 text-primary"></i>Enviado a dictaminantes:</strong>
                                                    @foreach ($r->datos['correos_dictaminantes'] as $envio)
                                                        <div class="mt-1">{{ $envio['fecha'] ?? '' }} · {{ implode(', ', $envio['destinatarios'] ?? []) }}</div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if ($pendiente && $puedeAtender)
                                                @php
                                                    $destAsignados = collect();
                                                    if ($r->seguimiento) {
                                                        foreach ($r->seguimiento->participantes as $part) {
                                                            $claveD = $part->docente_id ? 'docente:'.$part->docente_id : ($part->asesor_externo_id ? 'asesor:'.$part->asesor_externo_id : null);
                                                            if ($claveD && ! $destAsignados->has($claveD)) {
                                                                $destAsignados->put($claveD, [
                                                                    'clave' => $claveD,
                                                                    'nombre' => $part->asesorNombre(),
                                                                    'rol' => $part->cargo ?: ucfirst($part->funcion ?? 'Revisor'),
                                                                    'correo' => $part->correo(),
                                                                ]);
                                                            }
                                                        }
                                                        if ($r->seguimiento->pti?->asesor_id && ! $destAsignados->has('docente:'.$r->seguimiento->pti->asesor_id)) {
                                                            $docPti = $r->seguimiento->pti->asesor;
                                                            $destAsignados->put('docente:'.$docPti->id, [
                                                                'clave' => 'docente:'.$docPti->id,
                                                                'nombre' => trim($docPti->apellidos.' '.$docPti->nombres),
                                                                'rol' => 'Asesor PTI',
                                                                'correo' => $docPti->email,
                                                            ]);
                                                        }
                                                        if ($r->seguimiento->pti?->asesor_externo_id && ! $destAsignados->has('asesor:'.$r->seguimiento->pti->asesor_externo_id)) {
                                                            $asPti = $r->seguimiento->pti->asesorExterno;
                                                            $destAsignados->put('asesor:'.$asPti->id, [
                                                                'clave' => 'asesor:'.$asPti->id,
                                                                'nombre' => trim($asPti->apellidos.' '.$asPti->nombres),
                                                                'rol' => 'Asesor PTI',
                                                                'correo' => $asPti->email,
                                                            ]);
                                                        }
                                                    }
                                                    $listaTesistasTxt = $integrantes->pluck('nombre')->implode(', ') ?: $primero;
                                                    $revTxt = Solicitud::REVISIONES[$revision] ?? 'Primera revisión';
                                                    $msgDictDefault = "Por medio del presente le remitimos el Trabajo de Investigación para su revisión y dictamen correspondiente:\n\n"
                                                        ."• Tesista(s): {$listaTesistasTxt}\n"
                                                        ."• Título: ".($r->titulo ?: '—')."\n"
                                                        ."• Revisión: {$revTxt}\n\n"
                                                        ."Adjuntamos el formato de informe para que pueda registrar su evaluación (Aprobado / Con observaciones) y remitirlo respondiendo a este correo.";
                                                @endphp
                                                <details class="ca-observar mb-2">
                                                    <summary><i class="fas fa-envelope mr-1"></i>Enviar mensaje a dictaminantes</summary>
                                                    <form method="POST" action="{{ route('titulacion.solicitudes-revision-ti.correo-dictaminantes', $r->id) }}" enctype="multipart/form-data" class="mt-2">
                                                        @csrf
                                                        @if ($destAsignados->isNotEmpty())
                                                            <div class="small font-weight-bold text-muted mb-1">Asignados al proceso</div>
                                                            @foreach ($destAsignados as $dest)
                                                                <div class="custom-control custom-checkbox mb-1">
                                                                    <input type="checkbox" class="custom-control-input" id="{{ $idFila }}-dest-{{ $loop->index }}" name="destinatarios[]" value="{{ $dest['clave'] }}" @checked($dest['correo']) @disabled(! $dest['correo'])>
                                                                    <label class="custom-control-label small" for="{{ $idFila }}-dest-{{ $loop->index }}">
                                                                        {{ $dest['nombre'] }} <span class="text-muted">({{ $dest['rol'] }}) — {{ $dest['correo'] ?: 'sin correo' }}</span>
                                                                    </label>
                                                                </div>
                                                            @endforeach
                                                        @endif
                                                        <label class="rt-campo mt-2">Agregar otro dictaminante <small>(opcional, Ctrl+clic para varios)</small>
                                                            <select name="destinatarios[]" multiple size="4" class="form-control form-control-sm">
                                                                <optgroup label="Docentes">
                                                                    @foreach ($docentesCorreo as $dc)
                                                                        <option value="docente:{{ $dc->id }}" @disabled(! $dc->email)>{{ $dc->apellidos }}, {{ $dc->nombres }}{{ $dc->email ? ' ('.$dc->email.')' : ' — sin correo' }}</option>
                                                                    @endforeach
                                                                </optgroup>
                                                                <optgroup label="Asesores externos">
                                                                    @foreach ($asesoresCorreo as $ac)
                                                                        <option value="asesor:{{ $ac->id }}" @disabled(! $ac->email)>{{ $ac->apellidos }}, {{ $ac->nombres }}{{ $ac->email ? ' ('.$ac->email.')' : ' — sin correo' }}</option>
                                                                    @endforeach
                                                                </optgroup>
                                                            </select>
                                                        </label>
                                                        <label class="rt-campo">Otro correo destinatario <small>(opcional)</small>
                                                            <input type="email" name="correo_manual" maxlength="150" class="form-control form-control-sm" placeholder="dictaminante@ejemplo.com">
                                                        </label>
                                                        <label class="rt-campo">Asunto
                                                            <input type="text" name="asunto" maxlength="200" required class="form-control form-control-sm" value="Revisión de Trabajo de Investigación — {{ Str::limit((string) $r->titulo, 80) }}">
                                                        </label>
                                                        <label class="rt-campo">Mensaje predefinido <small>(editable)</small>
                                                            <textarea name="mensaje" rows="6" maxlength="5000" required class="form-control form-control-sm">{{ $msgDictDefault }}</textarea>
                                                        </label>
                                                        <label class="rt-campo">Formato de Informe para dictaminante <small>(Word o PDF, hasta 10 MB)</small>
                                                            <input type="file" name="formato_informe" accept=".doc,.docx,.pdf" class="form-control-file">
                                                        </label>
                                                        <div class="custom-control custom-checkbox my-2">
                                                            <input type="checkbox" class="custom-control-input" id="{{ $idFila }}-adjti" name="adjuntar_ti" value="1" checked>
                                                            <label class="custom-control-label small" for="{{ $idFila }}-adjti">Adjuntar también el TI en Word, Originalidad y Reporte IA</label>
                                                        </div>
                                                        <button type="submit" class="btn btn-sm tp-btn btn-block"><i class="fas fa-paper-plane mr-1"></i>Enviar correo a dictaminantes</button>
                                                    </form>
                                                </details>

                                                <span class="ca-lateral__titulo">Atender</span>
                                                <form method="POST" action="{{ route('titulacion.solicitudes-revision-ti.atender', $r->id) }}" enctype="multipart/form-data" class="rt-atender">
                                                    @csrf
                                                    <input type="hidden" name="fila" value="{{ $r->id }}">
                                                    <div class="rt-resultado">
                                                        <label><input type="radio" name="resultado" value="apto" required @checked(old('fila') == $r->id && old('resultado') === 'apto')><span><i class="fas fa-check-circle"></i>Apto</span></label>
                                                        <label><input type="radio" name="resultado" value="observado" @checked(old('fila') == $r->id && old('resultado') === 'observado')><span><i class="fas fa-clipboard-list"></i>Con observaciones</span></label>
                                                    </div>
                                                    <label class="rt-campo">Informe del asesor/a <small>(PDF o Word, hasta 10 MB)</small>
                                                        <input type="file" name="informe" accept=".pdf,.doc,.docx" required class="form-control-file">
                                                    </label>
                                                    <label class="rt-campo">Asesor/a que revisó <small>(opcional)</small>
                                                        <input type="text" name="asesor" maxlength="200" class="form-control form-control-sm" value="{{ old('fila') == $r->id ? old('asesor') : '' }}">
                                                    </label>
                                                    <label class="rt-campo">Mensaje para los tesistas <small>(opcional)</small>
                                                        <textarea name="mensaje" rows="2" maxlength="1500" class="form-control form-control-sm">{{ old('fila') == $r->id ? old('mensaje') : '' }}</textarea>
                                                    </label>
                                                    <small class="text-muted d-block mb-2"><i class="fas fa-info-circle mr-1"></i>Si es apto, el informe queda como «Informe ITI del asesor» del proceso de cada integrante que aún no lo tenga.</small>
                                                    <button type="submit" class="btn tp-btn btn-block"><i class="fas fa-paper-plane mr-1"></i>Registrar resultado</button>
                                                </form>
                                                @if ($r->origen === 'sistema')
                                                    <details class="ca-observar">
                                                        <summary><i class="fas fa-undo mr-1"></i>Observar la solicitud (algo de ella está mal)</summary>
                                                        <form method="POST" action="{{ route('titulacion.solicitudes-revision-ti.observar', $r->id) }}" class="mt-2">
                                                            @csrf
                                                            <textarea name="observacion" rows="3" maxlength="1500" required class="form-control form-control-sm" placeholder="¿Qué debe corregir? Ej.: el comprobante no corresponde al derecho de revisión del TI."></textarea>
                                                            <button type="submit" class="btn btn-sm tp-btn tp-btn--claro mt-2"><i class="fas fa-paper-plane mr-1"></i>Enviar observación</button>
                                                        </form>
                                                    </details>
                                                @endif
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
            @if ($registros->hasPages())<div class="px-3 pb-3">{{ $registros->links() }}</div>@endif
        </section>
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
    var nueva = document.querySelector('.ca-detalle:not([hidden])');
    if (nueva) setTimeout(function () { nueva.previousElementSibling.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 250);
    </script>
@endsection
