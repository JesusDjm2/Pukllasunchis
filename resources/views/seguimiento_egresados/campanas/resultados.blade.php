@extends('layouts.seguimiento')
@section('titulo', 'Resultados · ' . $campana->nombre)
@section('contenido')
@php
    $n = $r['n'];
    $pocos = $n > 0 && $n < $minimo;
@endphp
<x-seguimiento.encabezado seccion="campanas" titulo="Campañas de seguimiento" />
@include('seguimiento_egresados.partials.campana_pasos', ['paso' => 'resultados'])

<div class="al-aviso is-info" role="note"><i class="fas fa-shield-alt"></i><div>
    Solo cifras agregadas, sin nombres. Se cuenta la última respuesta de cada persona en esta campaña
    ({{ $n }} {{ $n === 1 ? 'respuesta' : 'respuestas' }} de {{ $resumen['personas'] }} {{ $resumen['personas'] === 1 ? 'persona' : 'personas' }}).
    @if ($pocos) <strong>Con menos de {{ $minimo }} respuestas los porcentajes no son representativos.</strong>@endif
</div></div>

{{-- Avance por modalidad y año de egreso --}}
<div class="al-card">
    <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-layer-group"></i></span>
        <div><h2>Participación por modalidad y año de egreso</h2></div></div>
    <div class="al-tabla-marco"><table class="al-tabla">
        <thead><tr><th>Modalidad</th><th>Egreso</th><th>Personas</th><th>Respondieron</th><th>No contactados</th><th style="min-width:130px;">%</th></tr></thead>
        <tbody>
            @foreach ($r['grupos'] as $g)
                <tr><td>{{ $g['modalidad'] }}</td><td>{{ $g['anio'] }}</td><td>{{ $g['personas'] }}</td><td>{{ $g['respondidos'] }}</td><td>{{ $g['no_contactados'] }}</td>
                    <td><div class="d-flex align-items-center" style="gap:.5rem;"><div class="seg-barra flex-fill"><span class="is-egresado" style="width:{{ $g['porcentaje'] }}%"></span></div><strong>{{ $g['porcentaje'] }} %</strong></div></td></tr>
            @endforeach
        </tbody>
    </table></div>
</div>

@if ($n === 0)
    <div class="al-vacio"><i class="fas fa-chart-bar"></i><p>Aún no hay respuestas en esta campaña. Mientras tanto puedes revisar abajo el perfil de su público según la ficha de matrícula.</p></div>
@else
    <div class="seg-resultados">
        <div class="al-card mb-0">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-briefcase"></i></span><div><h2>Situación laboral</h2></div></div>
            <div class="al-card-cuerpo">
                @foreach ($r['laboral'] as $titulo => $filas)
                    @include('seguimiento_egresados.partials.barras', compact('titulo', 'filas'))
                @endforeach
            </div>
        </div>
        <div class="al-card mb-0">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-school"></i></span>
                <div><h2>Empleo actual</h2><p>{{ $r['empleo']['n_empleos'] }} empleos vigentes · {{ $r['empleo']['n_educativos'] }} en educación · {{ $r['empleo']['docencia'] }} con docencia directa.</p></div></div>
            <div class="al-card-cuerpo">
                @foreach ($r['empleo']['variables'] as $titulo => $filas)
                    @include('seguimiento_egresados.partials.barras', ['titulo' => $titulo, 'filas' => $filas, 'nota' => $titulo === 'Departamento donde trabaja' ? 'De todos los empleos vigentes.' : 'De los empleos en educación.'])
                @endforeach
            </div>
        </div>
        <div class="al-card mb-0">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-map-marker-alt"></i></span><div><h2>Dónde viven</h2></div></div>
            <div class="al-card-cuerpo">
                @foreach ($r['residencia'] as $titulo => $filas)
                    @include('seguimiento_egresados.partials.barras', compact('titulo', 'filas'))
                @endforeach
            </div>
        </div>
        <div class="al-card mb-0">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-hands-helping"></i></span>
                <div><h2>Solicitudes de apoyo</h2><p>{{ $r['apoyo']['solicitan'] }} {{ $r['apoyo']['solicitan'] === 1 ? 'persona pidió' : 'personas pidieron' }} que el equipo se comunique. Se atienden en «Egresados y apoyos».</p></div></div>
            <div class="al-card-cuerpo">@include('seguimiento_egresados.partials.barras', ['titulo' => 'Tema', 'filas' => $r['apoyo']['temas']])</div>
        </div>
    </div>

    @if ($r['extras'])
        <div class="al-card mt-3">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-plus-circle"></i></span><div><h2>Preguntas propias de la campaña</h2></div></div>
            <div class="al-card-cuerpo seg-resultados">
                @foreach ($r['extras'] as $p)
                    <div>
                        @if (isset($p['conteo']))
                            @include('seguimiento_egresados.partials.barras', ['titulo' => $p['etiqueta'], 'filas' => $p['conteo'], 'nota' => $p['respondieron'] . ' respondieron'])
                        @else
                            <div class="seg-var"><h4>{{ $p['etiqueta'] }}</h4>
                                <p>{{ $p['respondieron'] }} {{ $p['respondieron'] === 1 ? 'respuesta' : 'respuestas' }}@if (! empty($p['resumen'])) · promedio {{ $p['resumen']['promedio'] }} (mín. {{ $p['resumen']['minimo'] }}, máx. {{ $p['resumen']['maximo'] }})@elseif ($p['respondieron']) · respuesta abierta: léelas en <a href="{{ route('seguimiento.respuestas') }}">Respuestas</a>@endif</p></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endif

@if ($r['no_contacto'])
    <div class="al-card mt-3">
        <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-phone-slash"></i></span><div><h2>Por qué no se pudo contactar</h2></div></div>
        <div class="al-card-cuerpo">@include('seguimiento_egresados.partials.barras', ['titulo' => 'Motivo registrado por el docente', 'filas' => $r['no_contacto']])</div>
    </div>
@endif

{{-- Ficha de matrícula: describe su etapa de estudiante --}}
<div class="al-card mt-3" id="ficha">
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-id-card"></i></span>
        <div><h2>Perfil según la ficha de matrícula</h2>
            <p>Datos que llenaron al matricularse: describen cuando estudiaban, no su situación actual. {{ $ficha['n'] }} {{ $ficha['n'] === 1 ? 'ficha' : 'fichas' }}.</p></div>
        <div class="al-card-cab-extra">
            <div class="al-tabs mb-0" role="group" aria-label="De quiénes">
                <a class="al-tab {{ $fichaDe === 'respondieron' ? 'is-activa' : '' }}" href="{{ route('seguimiento.campanas.resultados', [$campana, 'ficha' => 'respondieron']) }}#ficha">Quienes respondieron</a>
                <a class="al-tab {{ $fichaDe === 'todos' ? 'is-activa' : '' }}" href="{{ route('seguimiento.campanas.resultados', [$campana, 'ficha' => 'todos']) }}#ficha">Toda la campaña</a>
            </div>
        </div>
    </div>
    <div class="al-card-cuerpo">
        @if ($ficha['n'] === 0)
            <p class="mb-0">No hay fichas para mostrar{{ $fichaDe === 'respondieron' ? ': aún nadie respondió. Elige «Toda la campaña».' : '.' }}</p>
        @else
            @if ($ficha['n'] < $minimo)<div class="al-aviso is-warn"><i class="fas fa-exclamation-triangle"></i><div>Muy pocas fichas: los porcentajes no son representativos.</div></div>@endif
            @foreach ($ficha['secciones'] as $sec)
                <details class="seg-fp-seccion" @if ($loop->first) open @endif>
                    <summary><i class="fas {{ $sec['icono'] }}"></i> <strong>{{ $sec['titulo'] }}</strong> <span class="al-badge is-muted">{{ count($sec['variables']) }}</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary>
                    <div class="seg-resultados px-3 pb-2">
                        @foreach ($sec['variables'] as $v)
                            <div>@include('seguimiento_egresados.partials.barras', ['titulo' => $v['titulo'], 'filas' => $v['categorias'],
                                'nota' => trim(($v['pregunta'] ? $v['pregunta'] . ' · ' : '') . 'Con dato: ' . $v['con_dato'] . ' de ' . $ficha['n'] . ($v['multiple'] ? ' · respuesta múltiple' : ''))])</div>
                        @endforeach
                    </div>
                </details>
            @endforeach
        @endif
    </div>
</div>
@endsection
