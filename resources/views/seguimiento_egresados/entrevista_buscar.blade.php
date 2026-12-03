@extends('layouts.seguimiento')
@section('titulo', 'Nueva entrevista · Seguimiento de egresados')
@section('contenido')
<x-seguimiento.encabezado seccion="entrevistas" titulo="Nueva entrevista"
    subtitulo="Escribe el DNI del egresado, confirma que es la persona correcta y continúa con las preguntas." />

<div class="row">
    <div class="col-lg-5 mb-3">
        <form method="GET" action="{{ route('seguimiento.entrevista.buscar') }}" class="al-card mb-0" role="search">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas fa-id-card"></i></span>
                <div><h2>1 · DNI del egresado</h2><p>Solo encontrarás a los egresados que tienes asignados.</p></div>
            </div>
            <div class="al-card-cuerpo">
                <label for="dni" class="font-weight-bold small mb-1">DNI</label>
                <div class="d-flex" style="gap:.5rem;">
                    <input id="dni" name="dni" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="off"
                           class="form-control" value="{{ $dni }}" placeholder="8 dígitos" required autofocus>
                    <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-search"></i> Buscar</button>
                </div>
                @if ($mensaje)
                    <div class="al-aviso {{ $egresado ? 'is-warn' : 'is-mal' }} mt-3 mb-0" role="alert"><i class="fas fa-info-circle"></i><div>{{ $mensaje }}</div></div>
                @endif
            </div>
        </form>
    </div>

    <div class="col-lg-7 mb-3">
        @if ($egresado && $ficha)
            <div class="al-card mb-0">
                <div class="al-card-cab">
                    <span class="al-card-cab-icono"><i class="fas fa-user-graduate"></i></span>
                    <div><h2>2 · Confirma que es la persona correcta</h2><p>Revisa los datos antes de empezar la entrevista.</p></div>
                </div>
                <div class="al-card-cuerpo">
                    <h3 class="mb-2" style="font-size:1.1rem;">{{ $egresado->name }} {{ $egresado->apellidos }}</h3>
                    <dl class="al-datos">
                        <div class="al-dato"><dt>Grupo de formación</dt><dd><span class="al-badge is-info">{{ $ficha['grupo'] }}</span></dd></div>
                        <div class="al-dato"><dt>Programa</dt><dd>{{ $ficha['programa'] }}</dd></div>
                        <div class="al-dato"><dt>Egreso</dt><dd>{{ $ficha['egreso'] }}</dd></div>
                        <div class="al-dato"><dt>Titulación</dt><dd>{{ $ficha['titulacion'] }}</dd></div>
                        @if ($ficha['avance'])
                            <div class="al-dato"><dt>Ficha de seguimiento</dt><dd>{{ $ficha['avance']['porcentaje'] }} % completa</dd></div>
                        @endif
                    </dl>

                    @if ($ficha['campanas']->isNotEmpty())
                        <form method="GET" action="{{ route('seguimiento.panel.entrevista', ['egresado' => $egresado->id]) }}" class="mt-3">
                            @if ($ficha['campanas']->count() > 1)
                                <label for="campana_id" class="font-weight-bold small mb-1">Campaña</label>
                                <select id="campana_id" name="campana_id" class="form-control mb-3">
                                    @foreach ($ficha['campanas'] as $c)
                                        <option value="{{ $c->id }}">{{ $c->nombre }} ({{ $c->codigo }})</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" name="campana_id" value="{{ $ficha['campanas']->first()->id }}">
                                <p class="small text-muted mb-3"><i class="fas fa-bullhorn mr-1"></i> Campaña: {{ $ficha['campanas']->first()->nombre }}</p>
                            @endif
                            <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-arrow-right"></i> 3 · Continuar con las preguntas</button>
                        </form>
                    @endif
                </div>
            </div>
        @else
            <div class="al-card mb-0">
                <div class="al-vacio"><i class="fas fa-user-check"></i>Busca un DNI para ver aquí la ficha del egresado.</div>
            </div>
        @endif
    </div>
</div>
@endsection
