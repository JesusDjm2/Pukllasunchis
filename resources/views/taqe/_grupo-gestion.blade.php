{{--
    Tarjeta de un grupo de Investigaciones para docente, Investigador y Super Admin — misma estructura que la del
    alumno (alumnos/taqe/index): cabecera con el tono de su Proyecto Integrador, avance en 3 pasos, equipo a
    todo el ancho y debajo Evidencias (izquierda) | Trabajo final (derecha).
    Espera: $grupo; opcionales:
      $rutaVer       name de ruta {trabajo}/ver (null = sin enlaces a archivos)
      $rutaEliminar  name de ruta DELETE de trabajos (solo Super Admin)
      $rutaZip       name de ruta de descargas ZIP {grupo}/{que}
      $superAdmin    bool: muestra gestionar integrantes / eliminar grupo (rutas admin.taqe.*)
      $mostrarContexto bool: chips de periodo, programa y ciclo (vistas institucionales)
      $soloLectura   bool: etiqueta "Solo lectura" (grupos del alumno de periodos anteriores)
--}}
@php
    $superAdmin = $superAdmin ?? false;
    $mostrarContexto = $mostrarContexto ?? true;
    $soloLectura = $soloLectura ?? false;
    $compacto = $compacto ?? false;
    $integrantes = $grupo->alumnos->reject(fn ($i) => $i->pivot->estado === 'rechazado')
        ->sortBy(fn ($i) => [$i->id === $grupo->creador_alumno_id ? 0 : 1, $i->pivot->estado === 'aceptado' ? 0 : 1]);
    $aceptados = $integrantes->where('pivot.estado', 'aceptado')->count();
    $pendientes = $integrantes->where('pivot.estado', 'pendiente')->count();
    $nEvid = $grupo->evidencias->count();
    $nFinal = $grupo->finales->count();
    $entregado = $grupo->estaEntregado();
    $promedioValoracion = $grupo->promedioValoracion();
    $programasIntegrantes = $integrantes->map(fn ($i) => optional($i->programa)->nombre)->filter()->unique()->values();
    $textoBusqueda = $compacto
        ? mb_strtolower(implode(' ', array_filter([
            $grupo->nombre,
            $grupo->titulo_investigacion,
            optional($grupo->curso)->nombre,
            optional($grupo->proyecto)->nombre,
            optional($grupo->proyecto)->producto,
            optional($grupo->periodoActual)->nombre,
            optional($grupo->programa)->nombre,
            optional($grupo->ciclo)->nombre ? 'ciclo '.$grupo->ciclo->nombre : null,
            $integrantes->map(fn ($i) => $i->apellidos.' '.$i->nombres.' '.optional($i->programa)->nombre)->implode(' '),
        ])))
        : '';
@endphp

@if ($compacto)
<details class="al-card tq-grupo tq-grupo-compacto" data-tono="{{ $grupo->proyecto_id ? $grupo->proyecto_id % 6 : '' }}"
    data-tq-grupo data-estado="{{ $grupo->estado }}" data-entregado="{{ $entregado ? '1' : '0' }}"
    data-promedio="{{ $promedioValoracion !== null ? $promedioValoracion : '' }}"
    data-repositorio="{{ $grupo->seleccionado_repositorio ? '1' : '0' }}"
    data-buscar="{{ $textoBusqueda }}">
    <summary class="tq-grupo-resumen">
        <span class="tq-resumen-icono"><i class="fas fa-flask"></i></span>
        <div class="tq-resumen-main">
            <div class="tq-resumen-titulo" title="{{ $grupo->titulo_investigacion ?: $grupo->nombre }}">
                {{ $grupo->titulo_investigacion ?: $grupo->nombre }}
            </div>
            <div class="tq-resumen-meta">
                @if ($grupo->titulo_investigacion)<span class="tq-meta-grupo"><i class="fas fa-users"></i> {{ $grupo->nombre }}</span>@endif
                @if ($grupo->curso)<span class="tq-meta-curso">{{ $grupo->curso->nombre }}</span>@endif
                @if ($mostrarContexto)
                    @if ($grupo->periodoActual)<span><i class="far fa-calendar-alt"></i> {{ $grupo->periodoActual->nombre }}</span>@endif
                    @if ($programasIntegrantes->isNotEmpty())
                        <span title="{{ $programasIntegrantes->implode(' · ') }}"><i class="fas fa-graduation-cap"></i> {{ $programasIntegrantes->count() > 1 ? $programasIntegrantes->count().' programas' : $programasIntegrantes->first() }}</span>
                    @elseif ($grupo->programa)
                        <span><i class="fas fa-graduation-cap"></i> {{ $grupo->programa->nombre }}</span>
                    @endif
                    @if ($grupo->ciclo)<span><i class="fas fa-layer-group"></i> Ciclo {{ $grupo->ciclo->nombre }}</span>@endif
                @endif
            </div>
        </div>
        <div class="tq-resumen-kpis">
            <span class="tq-kpi {{ $aceptados > 1 ? 'is-ok' : '' }}" title="Integrantes aceptados{{ $pendientes ? ' (+'.$pendientes.' pendientes)' : '' }}">
                <i class="fas fa-users"></i> {{ $aceptados }}@if ($pendientes > 0)<small>+{{ $pendientes }}</small>@endif
            </span>
            <span class="tq-kpi {{ $nEvid > 0 ? 'is-ok' : '' }}" title="Evidencias subidas">
                <i class="fas fa-images"></i> {{ $nEvid }}
            </span>
            <span class="tq-kpi {{ $entregado ? 'is-ok' : ($nFinal > 0 ? 'is-warn' : '') }}" title="Trabajo final">
                <i class="fas fa-flag-checkered"></i> {{ $entregado ? 'Entregado' : ($nFinal > 0 ? $nFinal.' borrador' : 'Pendiente') }}
            </span>
            @if ($promedioValoracion !== null)
                <span class="tq-kpi is-warn" title="Valoración promedio ({{ $grupo->valoraciones->count() }})">
                    <i class="fas fa-star"></i> {{ number_format($promedioValoracion, 1) }}
                </span>
            @endif
            @if ($grupo->seleccionado_repositorio)
                <span class="tq-kpi is-repo" title="Seleccionado para Repositorio / Tesis">
                    <i class="fas fa-bookmark"></i> <span class="d-none d-lg-inline">Repositorio</span>
                </span>
            @endif
        </div>
        <span class="al-badge {{ $grupo->estado === 'finalizado' ? 'is-ok' : 'is-info' }} tq-resumen-estado">
            <i class="fas {{ $grupo->estado === 'finalizado' ? 'fa-flag-checkered' : 'fa-spinner' }}"></i>
            <span class="d-none d-md-inline">{{ $grupo->estado === 'finalizado' ? 'Finalizado' : 'En proceso' }}</span>
        </span>
        <span class="tq-resumen-flecha" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>
    </summary>
    <div class="tq-grupo-detalle">
        <div class="tq-detalle-subcab">
            <div class="tq-detalle-titulo">
                @if ($grupo->titulo_investigacion)
                    <span><i class="fas fa-book-open mr-1" style="color: var(--tq-tono);"></i> {{ $grupo->titulo_investigacion }}</span>
                    <small class="d-block font-weight-normal text-muted mt-1">Grupo: {{ $grupo->nombre }}</small>
                @else
                    {{ $grupo->nombre }}
                @endif
            </div>
            @if ($grupo->proyecto)
                <div class="tq-proyecto"><i class="fas fa-project-diagram"></i> {{ $grupo->proyecto->producto ?: $grupo->proyecto->nombre }}</div>
            @endif
            @if ($soloLectura)
                <span class="al-badge is-muted"><i class="fas fa-lock"></i> Solo lectura</span>
            @endif
        </div>
@else
<article class="al-card tq-grupo" data-tono="{{ $grupo->proyecto_id ? $grupo->proyecto_id % 6 : '' }}">
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-flask"></i></span>
        <div style="flex:1; min-width:0;">
            <h2>{{ $grupo->nombre }}</h2>
            <p>{{ optional($grupo->curso)->nombre }}</p>
            @if ($grupo->titulo_investigacion)
                <div class="tq-investigacion"><i class="fas fa-book-open"></i> <span><strong>Investigación:</strong> {{ $grupo->titulo_investigacion }}</span></div>
            @endif
            @if ($grupo->proyecto)
                <div class="tq-proyecto"><i class="fas fa-project-diagram"></i> {{ $grupo->proyecto->producto ?: $grupo->proyecto->nombre }}</div>
            @endif
            @if ($mostrarContexto)
                <div class="tq-contexto">
                    @if ($grupo->periodoActual)<span><i class="far fa-calendar-alt"></i>{{ $grupo->periodoActual->nombre }}</span>@endif
                    @if ($grupo->programa)<span><i class="fas fa-graduation-cap"></i>{{ $grupo->programa->nombre }}</span>@endif
                    @if ($grupo->ciclo)<span><i class="fas fa-layer-group"></i>Ciclo {{ $grupo->ciclo->nombre }}</span>@endif
                </div>
            @endif
        </div>
        @if ($soloLectura)
            <span class="al-badge is-muted"><i class="fas fa-lock"></i> Solo lectura</span>
        @endif
        <span class="al-badge {{ $grupo->estado === 'finalizado' ? 'is-ok' : 'is-info' }}">
            <i class="fas {{ $grupo->estado === 'finalizado' ? 'fa-flag-checkered' : 'fa-spinner' }}"></i>
            {{ $grupo->estado === 'finalizado' ? 'Finalizado' : 'En proceso' }}
        </span>
    </div>
@endif

    @include('taqe._pasos')

    {{-- Equipo a todo el ancho, con las acciones a la derecha --}}
    <section class="tq-equipo">
        <div class="tq-equipo-cab">
            <div class="tq-bloque-titulo"><i class="fas fa-users"></i> Equipo · {{ $integrantes->where('pivot.estado', 'aceptado')->count() }} {{ $integrantes->where('pivot.estado', 'aceptado')->count() === 1 ? 'integrante' : 'integrantes' }}</div>
            @if ($superAdmin || ! empty($rutaZip))
                <div class="tq-grupo-acciones">
                    @if ($superAdmin)
                        <button type="button" class="al-btn al-btn-borde al-btn-sm" data-toggle="modal" data-target="#modalGestionar{{ $grupo->id }}">
                            <i class="fas fa-user-cog"></i> Integrantes
                        </button>
                    @endif
                    @if (! empty($rutaZip))
                        @include('taqe._descargas', ['grupo' => $grupo, 'rutaZip' => $rutaZip])
                    @endif
                    @if ($superAdmin)
                        <form action="{{ route('admin.taqe.destroy', $grupo->id) }}" method="POST"
                            data-confirm="¿Eliminar el grupo &quot;{{ $grupo->nombre }}&quot; por completo? Se borran sus integrantes y todos sus archivos (también de Drive), y se avisa a los aceptados." data-confirm-danger>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="al-btn al-btn-sm tq-btn-salir"><i class="fas fa-trash-alt"></i> Eliminar grupo</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
        <div class="taqe-team tq-equipo-lista">
            @forelse ($integrantes as $integrante)
                @include('alumnos.taqe._integrante-row', [
                    'integrante' => $integrante,
                    'grupo' => $grupo,
                    'alumnoActual' => null,
                    'mostrarAcciones' => $superAdmin,
                    'rutaRetirar' => 'admin.taqe.integrantes.retirar',
                ])
            @empty
                <p class="tq-nota p-2 mb-0">Sin integrantes.</p>
            @endforelse
        </div>
    </section>

    {{-- Evidencias (izquierda) | Trabajo final (derecha) --}}
    @include('taqe._archivos', ['grupo' => $grupo, 'rutaVer' => $rutaVer ?? null, 'rutaEliminar' => $rutaEliminar ?? null])

    {{-- Valoración 1–5 (Encargados/Organizadores/Super Admin) y Selección para Repositorio --}}
    @if (! $soloLectura)
        @include('taqe._valoracion', [
            'grupo' => $grupo,
            'rutaValorar' => $rutaValorar ?? null,
            'rutaRepositorio' => $rutaRepositorio ?? null,
        ])
    @endif
@if ($compacto)
    </div>
</details>
@else
</article>
@endif

@if ($superAdmin)
    {{-- ── Gestionar integrantes (Super Admin): la lista de compañeros se carga al abrir ── --}}
    <div class="modal fade al-ui" id="modalGestionar{{ $grupo->id }}" tabindex="-1" role="dialog"
        aria-labelledby="modalGestionarLabel{{ $grupo->id }}" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content tq-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalGestionarLabel{{ $grupo->id }}">
                        <i class="fas fa-user-cog mr-1"></i> Integrantes de "{{ $grupo->nombre }}"
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    @php $rechazaronAntes = $grupo->alumnos->where('pivot.estado', 'rechazado'); @endphp
                    @if ($rechazaronAntes->isNotEmpty())
                        <p class="tq-modal-etiqueta">Rechazaron antes</p>
                        @foreach ($rechazaronAntes as $integrante)
                            <div class="taqe-team-reinvite">
                                <span>{{ $integrante->apellidos }}, {{ $integrante->nombres }}</span>
                                <form action="{{ route('admin.taqe.integrantes.agregar', $grupo->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="integrantes[]" value="{{ $integrante->id }}">
                                    <button type="submit" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-redo"></i> Reinvitar</button>
                                </form>
                            </div>
                        @endforeach
                    @endif

                    <p class="tq-modal-etiqueta mt-3">Invitar a compañeros del mismo ciclo (cualquier programa)</p>
                    <form action="{{ route('admin.taqe.integrantes.agregar', $grupo->id) }}" method="POST" class="taqe-sa-form-invitar" data-grupo="{{ $grupo->id }}">
                        @csrf
                        <div class="taqe-companion-list mb-2" data-lista-companeros>
                            <span class="tq-nota">Cargando…</span>
                        </div>
                        <button type="submit" class="al-btn al-btn-petroleo al-btn-sm"><i class="fas fa-user-plus"></i> Invitar seleccionados</button>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="al-btn al-btn-borde al-btn-sm" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@endif
