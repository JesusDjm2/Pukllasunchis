{{--
    Encabezado común de todas las pantallas del personal en Seguimiento de Egresados.
    Hero del sistema (.al-hero) + pestañas fijas (.al-tabs) con todas las secciones a las que la persona tiene acceso,
    para moverse entre ellas sin perderse. Las acciones propias de cada pantalla van en el slot (botones .al-btn).

    Uso: <x-seguimiento.encabezado seccion="laboratorio" titulo="…" subtitulo="…"> …acciones… </x-seguimiento.encabezado>
    seccion: panel | campanas | respuestas | entrevistas | laboratorio | observatorio | conciliacion | bolsa
--}}
@props(['seccion', 'titulo', 'subtitulo' => null])
@php
    $autEnc = app(\App\Services\SeguimientoEgresado\SeguimientoAutorizacionService::class);
    $gestionEnc = $autEnc->esPersonalGestion();
    // Cruces, Visor territorial y Conciliación quedan fuera del núcleo por ahora (config/seguimiento.php).
    $extrasEnc = config('seguimiento.modulos_extra');
    $labEnc = $extrasEnc && $autEnc->puedeAccederLaboratorio();
    $entrevistaEnc = $gestionEnc || $autEnc->esDocenteOEntrevistador();
    $filtroEnc = array_filter(['grupo_formacion' => request('grupo_formacion')]);

    $pestanasEnc = array_filter([
        'panel' => $gestionEnc ? ['Coordinación', 'fa-th-large', route('seguimiento.panel.coordinacion', $filtroEnc)] : null,
        'campanas' => $gestionEnc ? ['Campañas y asignaciones', 'fa-bullhorn', route('seguimiento.campanas.gestion', $filtroEnc)] : null,
        'respuestas' => $gestionEnc ? ['Respuestas', 'fa-clipboard-list', route('seguimiento.respuestas', $filtroEnc)] : null,
        'entrevistas' => $entrevistaEnc ? ['Mis entrevistas', 'fa-phone', route('seguimiento-egresados.mis-asignaciones', $filtroEnc)] : null,
        'laboratorio' => $labEnc ? ['Cruces y exportaciones', 'fa-chart-bar', route('seguimiento.laboratorio', $filtroEnc)] : null,
        'observatorio' => $labEnc ? ['Visor territorial', 'fa-map-marked-alt', route('seguimiento.observatorio-conectado', $filtroEnc)] : null,
        'conciliacion' => $extrasEnc && $gestionEnc ? ['Conciliación histórica', 'fa-link', route('seguimiento.panel.conciliacion')] : null,
        'bolsa' => $gestionEnc ? ['Bolsa de trabajo', 'fa-briefcase', route('bolsa-trabajo.ofertas.index')] : null,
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
