{{--
    Layout de las vistas del módulo Seguimiento de Egresados (y Red de Egresados).
    No tiene menú propio: usa el layout de main que le corresponde a la persona (mismo menú lateral, mismos temas).
    Envuelve el contenido del módulo en .al-ui (sistema de diseño compartido, public/css/pk-ui.css) y carga
    public/css/seguimiento-egresados.css, que traduce las piezas propias del módulo a los tokens del sistema.
    Así todas sus pantallas heredan la paleta institucional, la tipografía y los modos claro, tenue y oscuro.
--}}
@php
    $u = auth()->user();
    $docente = $u?->docente;
    if ($u?->hasRole('super-admin')) {
        $parentLayout = 'layouts.superadmin';
    } elseif ($u?->hasRole('docente') && $docente) {
        $parentLayout = 'layouts.docente';
    } elseif ($u?->hasAnyRole(['admin', 'adminB', 'gestor-titulacion', 'tutor', 'secretaria', 'seguimiento-egresados'])) {
        $parentLayout = 'layouts.admin';
    } elseif ($u?->hasRole('alumnoB') || $u?->alumnoB) {
        $parentLayout = 'layouts.profesionalizacion';
        $alumno = $u?->alumnoB;
    } elseif ($u?->hasRole('alumno') || $u?->alumno || $u?->esEgresado()) {
        $parentLayout = 'layouts.alumno';
        $alumno = $u?->alumno;
    } else {
        $parentLayout = 'layouts.seguimiento_base';
    }

    // Contenido ya definido por la vista hija; se reemplaza abajo por la misma sección envuelta en .al-ui.
    $contenidoModulo = $__env->yieldContent('contenido');
@endphp
@extends($parentLayout)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pk-ui.css') }}?v={{ filemtime(public_path('css/pk-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/seguimiento-egresados.css') }}?v={{ filemtime(public_path('css/seguimiento-egresados.css')) }}">
@endpush
{{-- Antes de los scripts de cada vista (que se apilan primero): paginación de listas en el navegador. --}}
@prepend('scripts')
    <script src="{{ asset('js/seg-paginar.js') }}?v={{ filemtime(public_path('js/seg-paginar.js')) }}"></script>
@endprepend

@section('contenido')
    {{-- Mismo margen que el resto del sistema: las vistas de admin/docente usan container-fluid; el layout de alumno ya lo trae. --}}
    <div class="al-ui pk-seg {{ in_array($parentLayout, ['layouts.alumno', 'layouts.profesionalizacion'], true) ? '' : 'container-fluid pb-4' }}">{!! $contenidoModulo !!}</div>
@overwrite
