{{--
    Cabecera de una campaña y sus 5 pasos, en el orden en que la trabaja Coordinación.
    Variables: $campana, $paso (datos|formulario|asignar|avance|resultados), $resumen (CampanaFlujoService::resumen), $publicoTexto.
--}}
@php
    [$faseTexto, $faseClase] = \App\Models\SeguimientoEgresado\Campana::FASES[$campana->fase()];
    $pasosCamp = [
        'datos' => ['Datos y público', $publicoTexto, route('seguimiento.campanas.datos', $campana)],
        'formulario' => ['Formulario', 'Preguntas', route('seguimiento.formulario', ['campana_id' => $campana->id])],
        'asignar' => ['Asignar docentes', $resumen['asignados'] . ' de ' . $resumen['personas'] . ' asignados', route('seguimiento.campanas.asignar', $campana)],
        'avance' => ['Avance', $resumen['porcentaje'] . ' % respondido', route('seguimiento.campanas.avance', $campana)],
        'resultados' => ['Resultados', $resumen['respondidos'] . ' respuestas', route('seguimiento.campanas.resultados', $campana)],
    ];
    $hechoCamp = ['datos' => true, 'formulario' => true, 'asignar' => $resumen['asignados'] > 0, 'avance' => $resumen['respondidos'] > 0, 'resultados' => false];
@endphp
<div class="seg-campana-cab">
    <a href="{{ route('seguimiento.campanas.index') }}" class="al-btn al-btn-borde al-btn-sm" style="min-height:40px;"><i class="fas fa-arrow-left"></i> Campañas</a>
    <h2>{{ $campana->nombre }}</h2>
    <span class="al-badge {{ $faseClase }}">{{ $faseTexto }}</span>
    <span class="al-badge is-muted">{{ $campana->periodo() }}</span>
    @if ($campana->es_ensayo)<span class="al-badge is-warn">Ensayo</span>@endif
    <span class="small text-muted">{{ \Carbon\Carbon::parse($campana->fecha_inicio)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($campana->fecha_fin)->format('d/m/Y') }}</span>
    @if (in_array($paso, ['avance', 'resultados'], true))
        <a href="{{ route('seguimiento.campanas.exportar', $campana) }}" class="al-btn al-btn-borde al-btn-sm seg-campana-excel" title="Resumen, respuestas por persona y avance por docente. Contiene datos personales."><i class="fas fa-file-excel"></i> Descargar Excel</a>
    @endif
</div>
<nav aria-label="Pasos de la campaña">
    <ol class="seg-pasos">
        @foreach ($pasosCamp as $clave => [$titulo, $detalle, $url])
            <li>
                <a href="{{ $url }}" class="seg-paso {{ $clave === $paso ? 'is-activo' : '' }} {{ $clave !== $paso && $hechoCamp[$clave] ? 'is-hecho' : '' }}" @if ($clave === $paso) aria-current="step" @endif>
                    <span class="seg-paso-num">@if ($clave !== $paso && $hechoCamp[$clave])<i class="fas fa-check" aria-hidden="true"></i>@else{{ $loop->iteration }}@endif</span>
                    <span>{{ $titulo }}<small>{{ \Illuminate\Support\Str::limit($detalle, 34) }}</small></span>
                </a>
            </li>
        @endforeach
    </ol>
</nav>
@if (session('success'))
    <div class="al-aviso is-ok" role="status"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
@endif
@if (session('error'))
    <div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>{{ session('error') }}</div></div>
@endif
@if ($errors->any())
    <div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif
@if ($campana->fase() === 'vencida')
    <div class="al-aviso is-warn" role="note"><i class="fas fa-calendar-times"></i><div>El plazo terminó el {{ \Carbon\Carbon::parse($campana->fecha_fin)->format('d/m/Y') }}: ya no se reciben respuestas. Puedes ampliar la fecha de fin en «Datos y público» o cerrar la campaña para guardar su informe.</div></div>
@elseif ($campana->fase() === 'programada')
    <div class="al-aviso is-info" role="note"><i class="fas fa-clock"></i><div>Empieza el {{ \Carbon\Carbon::parse($campana->fecha_inicio)->format('d/m/Y') }}. Ya puedes preparar el formulario y asignar docentes; egresados y docentes responden desde esa fecha.</div></div>
@endif
