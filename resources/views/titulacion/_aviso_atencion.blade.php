@php
    $avisoAtencion = \App\Services\Titulacion\AtencionTitulacion::avisoActivo();
@endphp
@if ($avisoAtencion)
    <div class="alert alert-warning d-flex align-items-start shadow-sm mb-3" role="alert" style="border-left: 4px solid #d97706;">
        <i class="fas fa-calendar-alt mt-1 mr-2 text-warning" style="font-size: 1.1rem;"></i>
        <div class="small" style="line-height: 1.45;">
            <strong class="d-block mb-1">Aviso sobre fechas de atención en Titulación</strong>
            {{ \App\Services\Titulacion\AtencionTitulacion::textoParaEstudiante($avisoAtencion) }}
        </div>
    </div>
@endif
