@extends('layouts.seguimiento')
@section('titulo', 'Datos · ' . $campana->nombre)
@section('contenido')
<x-seguimiento.encabezado seccion="campanas" titulo="Campañas de seguimiento" />
@include('seguimiento_egresados.partials.campana_pasos', ['paso' => 'datos'])

<form method="POST" action="{{ route('seguimiento.campanas.actualizar', $campana) }}" class="al-card">
    @csrf @method('PUT')
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-cog"></i></span>
        <div><h2>Datos y público</h2><p>Código {{ $campana->codigo }}. Cambiar el público no quita a los egresados ya asignados.</p></div>
    </div>
    <div class="al-card-cuerpo">
        @include('seguimiento_egresados.partials.campana_campos', ['c' => $campana, 'bloqueado' => ! $campana->abierta()])
        @if ($campana->abierta())
            <button class="al-btn al-btn-oro mt-3" style="min-height:44px;"><i class="fas fa-save"></i> Guardar datos</button>
        @endif
    </div>
</form>

{{-- Cierre: congela un informe agregado (sin nombres) --}}
@if ($campana->abierta())
    <details class="al-card">
        <summary class="al-card-cab" style="cursor:pointer;list-style:none;">
            <span class="al-card-cab-icono"><i class="fas fa-lock"></i></span>
            <div><h2>Cerrar la campaña</h2><p>Guarda un informe con las cifras de FID, PPD y el total. Después ya no se asigna ni se responde.</p></div>
        </summary>
        <form method="POST" action="{{ route('seguimiento.panel.cerrar', ['campana' => $campana->id]) }}" class="al-card-cuerpo"
              onsubmit="return confirm('¿Cerrar la campaña «{{ e($campana->nombre) }}»? Ya no se podrá asignar ni responder.');">
            @csrf
            <div class="seg-campo">
                <label for="cerrar-balance">Balance, pendientes y decisiones</label>
                <textarea id="cerrar-balance" class="form-control" name="balance" rows="3" maxlength="4000" required></textarea>
            </div>
            <div class="seg-dos">
                @foreach (['horas' => 'Horas de trabajo', 'costo' => 'Costo ejecutado (S/)', 'presupuesto_siguiente' => 'Presupuesto para la siguiente (S/)'] as $k => $t)
                    <div class="seg-campo"><label for="cerrar-{{ $k }}">{{ $t }}</label>
                        <input id="cerrar-{{ $k }}" class="form-control" type="number" min="0" step="0.01" inputmode="decimal" name="{{ $k }}" required value="0"></div>
                @endforeach
            </div>
            <button class="al-btn al-btn-rojo" style="min-height:44px;"><i class="fas fa-lock"></i> Cerrar campaña y guardar informe</button>
        </form>
    </details>
@endif
@if ($cortes->isNotEmpty())
    <div class="al-card">
        <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-file-alt"></i></span><div><h2>Informes guardados</h2></div></div>
        <div class="al-card-cuerpo">
            @foreach ($cortes as $corte)
                <a href="{{ route('seguimiento.panel.informe', ['corte' => $corte->id]) }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-file-alt"></i> Informe del {{ \Carbon\Carbon::parse($corte->created_at)->format('d/m/Y H:i') }}</a>
            @endforeach
        </div>
    </div>
@endif
@endsection
