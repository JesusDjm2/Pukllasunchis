@extends('layouts.seguimiento')
@section('titulo', 'Datos · ' . $campana->nombre)
@section('contenido')
<x-seguimiento.encabezado seccion="campanas" titulo="Campañas de seguimiento" />
@include('seguimiento_egresados.partials.campana_pasos', ['paso' => 'datos'])

<form method="POST" action="{{ route('seguimiento.campanas.actualizar', $campana) }}" class="al-card al-form">
    @csrf @method('PUT')
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-cog"></i></span>
        <div><h2>Datos y público</h2><p>Código {{ $campana->codigo }}. Cambiar el público no quita a los egresados ya asignados.</p></div>
    </div>
    <div class="al-card-cuerpo">
        @include('seguimiento_egresados.partials.campana_campos', ['c' => $campana, 'bloqueado' => ! $campana->abierta()])
    </div>
    @if ($campana->abierta())
        <div class="al-form-pie seg-cf-pie">
            <span class="seg-cf-sucio" data-sucio hidden><i class="fas fa-circle" aria-hidden="true"></i> Cambios sin guardar</span>
            <button class="al-btn al-btn-oro"><i class="fas fa-save"></i> Guardar datos</button>
        </div>
    @else
        <div class="al-form-pie seg-cf-pie"><span class="al-suave small"><i class="fas fa-lock"></i> La campaña está cerrada: sus datos ya no se editan.</span></div>
    @endif
</form>

{{-- Cierre: congela un informe agregado (sin nombres) --}}
@if ($campana->abierta())
    <details class="al-card">
        <summary class="al-card-cab" style="cursor:pointer;list-style:none;">
            <span class="al-card-cab-icono"><i class="fas fa-lock"></i></span>
            <div><h2>Cerrar la campaña</h2><p>Guarda un informe con las cifras de FID, PPD y el total. Después ya no se asigna ni se responde.</p></div>
        </summary>
        <form method="POST" action="{{ route('seguimiento.panel.cerrar', ['campana' => $campana->id]) }}" class="al-form"
              onsubmit="return confirm('¿Cerrar la campaña «{{ e($campana->nombre) }}»? Ya no se podrá asignar ni responder.');">
            @csrf
            <div class="al-card-cuerpo">
                <div class="al-form-grid seg-cf-cierre">
                    <label class="al-form-ancho">Balance, pendientes y decisiones
                        <textarea class="al-campo" name="balance" rows="3" maxlength="4000" required></textarea>
                    </label>
                    @foreach (['horas' => ['Horas de trabajo', '0.01'], 'costo' => ['Costo ejecutado (S/)', '0.01'], 'presupuesto_siguiente' => ['Presupuesto siguiente (S/)', '0.01']] as $k => [$t, $paso])
                        <label>{{ $t }}
                            <input class="al-campo" type="number" min="0" step="{{ $paso }}" inputmode="decimal" name="{{ $k }}" required value="0">
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="al-form-pie"><button class="al-btn al-btn-rojo"><i class="fas fa-lock"></i> Cerrar campaña y guardar informe</button></div>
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
