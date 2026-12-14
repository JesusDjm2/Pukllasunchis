{{--
    Encabezado común de todas las pantallas del personal en Seguimiento de Egresados.
    Hero del sistema (.al-hero) + pestañas fijas (.al-tabs) con todas las secciones a las que la persona tiene acceso,
    para moverse entre ellas sin perderse. Las acciones propias de cada pantalla van en el slot (botones .al-btn).

    Uso: <x-seguimiento.encabezado seccion="laboratorio" titulo="…" subtitulo="…"> …acciones… </x-seguimiento.encabezado>
    seccion: campanas | respuestas | panel | servicio | historicos | entrevistas | laboratorio | observatorio | conciliacion (formulario = campanas)
    (La Bolsa de trabajo no va en estas pestañas: está en el menú lateral de admin y de Coordinación.)
--}}
@props(['seccion', 'titulo', 'subtitulo' => null])
@php
    $autEnc = app(\App\Services\SeguimientoEgresado\SeguimientoAutorizacionService::class);
    $gestionEnc = $autEnc->esPersonalGestion();
    // Cruces, Visor territorial y Conciliación quedan fuera del núcleo por ahora (config/seguimiento.php).
    $extrasEnc = config('seguimiento.modulos_extra');
    $labEnc = $extrasEnc && $autEnc->puedeAccederLaboratorio();
    // «Mis entrevistas» es del docente asignado; Coordinación y administración asignan, no entrevistan.
    $entrevistaEnc = $autEnc->veMisEntrevistas();
    $filtroEnc = array_filter(['grupo_formacion' => request('grupo_formacion')]);

    // Orden del trabajo de Coordinación: las campañas (con su formulario, asignación, avance y resultados) van primero.
    // El formulario de cada campaña es un paso dentro de la campaña: su pantalla marca la pestaña «Campañas».
    $seccion = $seccion === 'formulario' ? 'campanas' : $seccion;
    $pestanasEnc = array_filter([
        'campanas' => $gestionEnc ? ['Campañas', 'fa-bullhorn', route('seguimiento.campanas.index')] : null,
        'respuestas' => $gestionEnc ? ['Respuestas', 'fa-clipboard-list', route('seguimiento.respuestas', $filtroEnc)] : null,
        'panel' => $gestionEnc ? ['Egresados y apoyos', 'fa-hands-helping', route('seguimiento.panel.coordinacion', $filtroEnc)] : null,
        'servicio' => $gestionEnc ? ['Servicio al Perú', 'fa-flag', route('seguimiento.servicio-peru')] : null,
        'historicos' => $gestionEnc ? ['Importar datos', 'fa-file-import', route('seguimiento.historicos')] : null,
        'entrevistas' => $entrevistaEnc ? ['Mis egresados', 'fa-user-graduate', route('seguimiento-egresados.mis-asignaciones')] : null,
        'laboratorio' => $labEnc ? ['Cruces y exportaciones', 'fa-chart-bar', route('seguimiento.laboratorio', $filtroEnc)] : null,
        'observatorio' => $labEnc ? ['Visor territorial', 'fa-map-marked-alt', route('seguimiento.observatorio-conectado', $filtroEnc)] : null,
        'conciliacion' => $extrasEnc && $gestionEnc ? ['Conciliación histórica', 'fa-link', route('seguimiento.panel.conciliacion')] : null,
    ]);
@endphp
<section class="al-hero pk-seg-hero">
    <div class="al-hero-fila">
        <div class="al-hero-texto">
            <div class="al-kicker"><i class="fas fa-user-graduate"></i> Seguimiento de egresados</div>
            <h1>{{ $titulo }}</h1>
            @if ($subtitulo)<p class="al-hero-sub">{{ $subtitulo }}</p>@endif
        </div>
        @if (trim($slot) !== '')
            <div class="al-hero-acciones">{{ $slot }}</div>
        @endif
    </div>
</section>
@if (count($pestanasEnc) > 1)
    <nav class="al-tabs pk-seg-tabs" aria-label="Secciones de Seguimiento de egresados">
        @foreach ($pestanasEnc as $clave => [$texto, $icono, $url])
            <a class="al-tab {{ $clave === $seccion ? 'is-activa' : '' }}" href="{{ $url }}" @if ($clave === $seccion) aria-current="page" @endif>
                <i class="fas {{ $icono }}"></i> {{ $texto }}
            </a>
        @endforeach
    </nav>
@endif
