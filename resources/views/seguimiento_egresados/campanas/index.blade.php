@extends('layouts.seguimiento')
@section('titulo', 'Campañas · Seguimiento de egresados')
@section('contenido')
@php $hayCampanas = $porPeriodo->isNotEmpty(); @endphp
<x-seguimiento.encabezado seccion="campanas" titulo="Campañas de seguimiento"
    subtitulo="Cada campaña tiene su periodo, sus fechas, su formulario y los egresados que se asignan a cada docente.">
    <a href="{{ route('seguimiento.formulario') }}" class="al-btn al-btn-claro"><i class="fas fa-list-alt"></i> Plantilla del formulario</a>
</x-seguimiento.encabezado>

@if (session('success'))
    <div class="al-aviso is-ok" role="status"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
@endif
@if ($errors->any())
    <div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif

{{-- Cómo funciona: el orden del trabajo, siempre a la vista --}}
<div class="al-card">
    <div class="al-card-cuerpo">
        <ol class="seg-pasos mb-0" aria-label="Pasos de cada campaña">
            @foreach ([['Datos y público', 'Periodo, fechas y a quiénes va'], ['Formulario', 'Preguntas de la campaña'], ['Asignar docentes', 'Por programa y año de egreso'], ['Avance', 'Respondidos y no contactados'], ['Resultados', 'Cifras y ficha de matrícula']] as $i => [$t, $d])
                <li><span class="seg-paso"><span class="seg-paso-num">{{ $i + 1 }}</span><span>{{ $t }}<small>{{ $d }}</small></span></span></li>
            @endforeach
        </ol>
    </div>
</div>

{{-- Nueva campaña --}}
<details class="al-card" id="nueva" @if (! $hayCampanas || $errors->any()) open @endif>
    <summary class="al-card-cab" style="cursor:pointer;list-style:none;">
        <span class="al-card-cab-icono"><i class="fas fa-plus"></i></span>
        <div><h2>Nueva campaña</h2><p>Paso 1: periodo, fechas y público. Al crearla pasas a su formulario.</p></div>
    </summary>
    <form method="POST" action="{{ route('seguimiento.campanas.guardar') }}" class="al-form">
        @csrf
        <div class="al-card-cuerpo">
            @include('seguimiento_egresados.partials.campana_campos', ['c' => null])
            <div class="al-form-grid seg-cf-origen">
                <label>Formulario
                    <select name="formulario_origen" class="al-campo">
                        <option value="">Partir de la plantilla base</option>
                        @foreach ($porPeriodo->flatten() as $c)
                            <option value="{{ $c->id }}" @selected(old('formulario_origen') == $c->id)>Copiar el de «{{ $c->nombre }}» ({{ $c->periodo() }})</option>
                        @endforeach
                    </select>
                    <span class="seg-cf-ayuda">Copiar el de una campaña anterior permite comparar resultados entre periodos.</span>
                </label>
            </div>
        </div>
        <div class="al-form-pie seg-cf-pie">
            <button class="al-btn al-btn-oro"><i class="fas fa-arrow-right"></i> Crear campaña y revisar su formulario</button>
        </div>
    </form>
</details>

{{-- Campañas por periodo --}}
@forelse ($porPeriodo as $periodo => $campanas)
    <h2 class="seg-periodo">Periodo {{ $periodo }}</h2>
    <div class="seg-campanas">
        @foreach ($campanas as $c)
            @php
                $res = $resumenes[$c->id];
                [$faseTexto, $faseClase] = \App\Models\SeguimientoEgresado\Campana::FASES[$c->fase()];
                $total = max(1, $res['personas']);
            @endphp
            <article class="seg-camp">
                <div class="seg-camp-titulo">
                    <h3>{{ $c->nombre }}</h3>
                    <span class="al-badge {{ $faseClase }}">{{ $faseTexto }}</span>
                    @if ($c->es_ensayo)<span class="al-badge is-warn">Ensayo</span>@endif
                </div>
                <div class="seg-camp-meta">
                    <span><i class="far fa-calendar"></i> {{ \Carbon\Carbon::parse($c->fecha_inicio)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($c->fecha_fin)->format('d/m/Y') }}</span>
                    <span><i class="fas fa-users"></i> {{ $publicos[$c->id] }} · {{ $res['personas'] }} {{ $res['personas'] === 1 ? 'persona' : 'personas' }}</span>
                </div>
                <div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span>{{ $res['respondidos'] }} respondidos · {{ $res['por_estado']['no_contactado'] }} sin contacto · {{ $res['sin_asignar'] }} sin docente</span>
                        <strong>{{ $res['porcentaje'] }} %</strong>
                    </div>
                    <div class="seg-barra" role="img" aria-label="{{ $res['porcentaje'] }} % respondido">
                        @foreach (['egresado', 'docente', 'por_verificar', 'no_contactado'] as $e)
                            @if ($res['por_estado'][$e])<span class="is-{{ $e }}" style="width: {{ $res['por_estado'][$e] * 100 / $total }}%"></span>@endif
                        @endforeach
                    </div>
                </div>
                <div class="seg-camp-acciones">
                    @if ($res['asignados'] === 0 && $c->abierta())
                        <a href="{{ route('seguimiento.campanas.asignar', $c) }}" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-user-plus"></i> Asignar docentes</a>
                    @else
                        <a href="{{ route('seguimiento.campanas.avance', $c) }}" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-tasks"></i> Ver avance</a>
                    @endif
                    <a href="{{ route('seguimiento.campanas.datos', $c) }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-cog"></i> Datos</a>
                    <a href="{{ route('seguimiento.formulario', ['campana_id' => $c->id]) }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-list-alt"></i> Formulario</a>
                    @if ($res['asignados'] > 0)<a href="{{ route('seguimiento.campanas.asignar', $c) }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-user-plus"></i> Asignar</a>@endif
                    <a href="{{ route('seguimiento.campanas.resultados', $c) }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-chart-bar"></i> Resultados</a>
                </div>
            </article>
        @endforeach
    </div>
@empty
    <div class="al-vacio"><i class="fas fa-bullhorn"></i><p>Aún no hay campañas. Crea la primera arriba: hay {{ $totalEgresados }} egresados en el padrón.</p></div>
@endforelse
@endsection
