@extends('layouts.seguimiento')
@section('titulo', 'Vista previa del formulario · Seguimiento de egresados')
@section('contenido')
<x-seguimiento.encabezado seccion="formulario" titulo="Vista previa del formulario"
    :subtitulo="($campana ? 'Campaña «' . $campana->nombre . '»' : 'Plantilla base') . ' · ' . ($entrevista ? 'como lo ve el docente en la entrevista' : 'como lo ve el egresado') . '. Nada de lo que escribas aquí se guarda.'">
    <a href="{{ route('seguimiento.formulario.vista-previa', array_filter(['campana_id' => $campanaId, 'entrevista' => $entrevista ? null : 1])) }}" class="al-btn al-btn-claro">
        <i class="fas {{ $entrevista ? 'fa-user-graduate' : 'fa-phone' }}"></i> {{ $entrevista ? 'Ver como egresado' : 'Ver como entrevista' }}</a>
    <a href="{{ route('seguimiento.formulario', array_filter(['campana_id' => $campanaId])) }}" class="al-btn al-btn-claro"><i class="fas fa-arrow-left"></i> Volver al formulario</a>
</x-seguimiento.encabezado>

<div class="al-aviso is-info" role="note"><i class="fas fa-eye"></i><div>Vista previa, versión {{ $formulario['version'] ?? 1 }}: las preguntas y textos son los que se usarán. El botón de guardar no envía nada.</div></div>

<div class="seguimiento-panel"><div class="seg-contenedor">
    @include('seguimiento_egresados.partials.formulario_perfil', [
        'esPublico' => false, 'esEntrevista' => $entrevista, 'ultima' => null, 'antecedentesHistoricos' => [], 'campanaId' => $campanaId,
    ])
</div></div>
@endsection
@push('scripts')
<script>
window.PUKLLA_PERFIL = {
    // Datos de ejemplo: muestran cómo ve el egresado lo precargado («¿Sigue siendo correcto?»). Programa y año los pone la escuela.
    vistaPrevia: true, formulario: @json($formulario), oficiales: {programa: true, egreso: true},
    datos: {contacto: {correo: 'nombre@ejemplo.com', telefono: '900 000 000'}, residencia: {distrito: 'Cusco', provincia: 'Cusco', departamento: 'Cusco'}}, borrador: null, esEntrevista: @json($entrevista), campanaId: @json($campanaId),
    guardar: null, draft: null, divisiones: @json(route('seguimiento.divisiones')), lugares: @json(route('seguimiento.lugares')),
};
</script>
<script src="{{ asset('js/perfil-egresado.js') }}?v={{ filemtime(public_path('js/perfil-egresado.js')) }}"></script>
@endpush
