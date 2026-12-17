{{-- Formulario de titulación abierto por personal de la institución (admin, docente, tutor, Secretaría,
     Investigación…) sin proceso de titulación propio. Página simple: explica para quién es y lo devuelve a su
     panel; quien atiende solicitudes ve también el acceso a la bandeja correspondiente (carta, pti u originalidad). --}}
@php
    $cfg = match ($tramite ?? 'carta') {
        'pti' => [
            'titulo' => 'Solicitud de aprobación del PTI',
            'kicker' => 'Proceso de titulación · Plan de Trabajo de Investigación',
            'h1' => 'Solicitud de aprobación del PTI y asignación de asesor',
            'sub' => 'Formulario con el que los estudiantes (FID desde Ciclo IX, PPD y egresados) presentan su Plan de Trabajo de Investigación para iniciar su proceso de titulación.',
            'cuando' => 'al iniciar su proceso de titulación (FID desde Ciclo IX, PPD o egresados).',
            'bandeja' => 'Solicitudes de PTI',
            'area' => 'el Área de Investigación y Secretaría',
            'ruta' => route('titulacion.solicitudes-pti.index'),
            'boton' => 'Ver solicitudes de PTI',
        ],
        'originalidad' => [
            'titulo' => 'Revisión de originalidad (Turnitin)',
            'kicker' => 'Proceso de titulación · Trabajo de Investigación y Tesis',
            'h1' => 'Revisión de originalidad (Turnitin)',
            'sub' => 'Formulario con el que los tesistas solicitan la verificación de similitud (Turnitin) de su Trabajo de Investigación o de su Tesis.',
            'cuando' => 'cuando culminan su Trabajo de Investigación o su Tesis dentro de su proceso de titulación.',
            'bandeja' => 'Solicitudes de originalidad',
            'area' => 'el Área de Investigación',
            'ruta' => route('titulacion.solicitudes-originalidad.index'),
            'boton' => 'Ver solicitudes de originalidad',
        ],
        'revision-ti' => [
            'titulo' => 'Revisión del TI por asesor/a',
            'kicker' => 'Proceso de titulación · Trabajo de Investigación',
            'h1' => 'Solicitud de revisión del Trabajo de Investigación por asesor/a',
            'sub' => 'Formulario con el que los tesistas, con su reporte de originalidad apto, solicitan que su asesor/a revise el Trabajo de Investigación y emita el Informe de TI apto.',
            'cuando' => 'cuando culminan su Trabajo de Investigación y ya tienen el reporte de originalidad apto.',
            'bandeja' => 'Solicitudes de revisión del TI',
            'area' => 'el Área de Investigación',
            'ruta' => route('titulacion.solicitudes-revision-ti.index'),
            'boton' => 'Ver solicitudes de revisión del TI',
        ],
        'fecha-exposicion' => [
            'titulo' => 'Fecha de exposición de TI',
            'kicker' => 'Proceso de titulación · Trabajo de Investigación',
            'h1' => 'Solicitud de asignación de fecha de exposición de TI',
            'sub' => 'Formulario con el que los tesistas, con su Informe de TI apto, solicitan fecha y hora para la exposición pública de su Trabajo de Investigación.',
            'cuando' => 'cuando cuentan con su Informe de TI apto emitido por los dictaminantes.',
            'bandeja' => 'Solicitudes de fecha de exposición',
            'area' => 'Secretaría y el Área de Investigación',
            'ruta' => route('titulacion.solicitudes-fecha-exposicion.index'),
            'boton' => 'Ver solicitudes de fecha de exposición',
        ],
        'fecha-sustentacion' => [
            'titulo' => 'Fecha de sustentación de Tesis',
            'kicker' => 'Proceso de titulación · Licenciatura',
            'h1' => 'Solicitud de asignación de fecha y hora de sustentación de Tesis',
            'sub' => 'Formulario con el que los tesistas, con sus dictámenes de Tesis aprobados, solicitan fecha y hora para sustentar su Tesis.',
            'cuando' => 'cuando cuentan con sus dictámenes de Tesis aptos.',
            'bandeja' => 'Solicitudes de fecha de sustentación',
            'area' => 'Secretaría y el Área de Investigación',
            'ruta' => route('titulacion.solicitudes-fecha-sustentacion.index'),
            'boton' => 'Ver solicitudes de fecha de sustentación',
        ],
        'revision-tesis' => [
            'titulo' => 'Revisión de Tesis (Dictaminantes)',
            'kicker' => 'Proceso de titulación · Licenciatura',
            'h1' => 'Solicitud de Revisión de Tesis por Docentes Dictaminantes',
            'sub' => 'Formulario con el que los bachilleres solicitan la designación y revisión de su Tesis por docentes dictaminantes.',
            'cuando' => 'cuando ya tienen el grado de Bachiller o su Tesis lista para dictamen.',
            'bandeja' => 'Solicitudes de revisión de Tesis',
            'area' => 'el Área de Investigación',
            'ruta' => route('titulacion.solicitudes-revision-tesis.index'),
            'boton' => 'Ver solicitudes de revisión de Tesis',
        ],
        'rd-tesis' => [
            'titulo' => 'R.D. de Sustentación de Tesis',
            'kicker' => 'Proceso de titulación · Licenciatura',
            'h1' => 'Solicitud de emisión de R.D. de aprobación de sustentación de Tesis',
            'sub' => 'Formulario con el que los tesistas, tras sustentar su Tesis, solicitan la Resolución Directoral de aprobación.',
            'cuando' => 'cuando ya sustentaron su Tesis y cuentan con su Acta de sustentación.',
            'bandeja' => 'Solicitudes de R.D. de Sustentación de Tesis',
            'area' => 'Secretaría',
            'ruta' => route('titulacion.solicitudes-rd-tesis.index'),
            'boton' => 'Ver solicitudes de R.D. de Tesis',
        ],
        'rd-ti' => [
            'titulo' => 'R.D. de aprobación de TI',
            'kicker' => 'Proceso de titulación · Trabajo de Investigación',
            'h1' => 'Solicitud de R.D. de aprobación de Trabajo de Investigación',
            'sub' => 'Formulario con el que los tesistas, tras sustentar y aprobar su exposición, solicitan la Resolución Directoral de aprobación de su Trabajo de Investigación.',
            'cuando' => 'cuando ya sustentaron su Trabajo de Investigación y cuentan con su Acta de aprobación.',
            'bandeja' => 'Solicitudes de R.D. de aprobación de TI',
            'area' => 'Secretaría y el Área de Investigación',
            'ruta' => route('titulacion.solicitudes-rd-ti.index'),
            'boton' => 'Ver solicitudes de R.D. de TI',
        ],
        'repositorio-ti' => [
            'titulo' => 'Repositorio Institucional Digital',
            'kicker' => 'Proceso de titulación · Trabajo de Investigación',
            'h1' => 'Solicitud de registro en el Repositorio Institucional Digital',
            'sub' => 'Formulario con el que los tesistas, tras obtener su R.D. de aprobación de TI, solicitan el depósito oficial de su Trabajo de Investigación en el Repositorio Institucional.',
            'cuando' => 'cuando ya cuentan con la R.D. de aprobación de su Trabajo de Investigación.',
            'bandeja' => 'Solicitudes de Repositorio Institucional',
            'area' => 'Secretaría y el Área de Investigación',
            'ruta' => route('titulacion.solicitudes-repositorio-ti.index'),
            'boton' => 'Ver solicitudes de Repositorio',
        ],
        'ampliacion' => [
            'titulo' => 'Extensión de plazo de investigación',
            'kicker' => 'Proceso de titulación · Plan de Trabajo de Investigación',
            'h1' => 'Solicitud de extensión de plazo de investigación',
            'sub' => 'Formulario con el que los estudiantes, con su PTI aprobado, solicitan ampliar el plazo de su investigación (como máximo 2 veces).',
            'cuando' => 'cuando su Plan de Trabajo de Investigación aprobado está por vencer o acaba de vencer.',
            'bandeja' => 'Solicitudes de ampliación de PTI',
            'area' => 'Secretaría',
            'ruta' => route('titulacion.solicitudes-ampliacion.index'),
            'boton' => 'Ver solicitudes de ampliación',
        ],
        default => [
            'titulo' => 'Carta de presentación',
            'kicker' => 'Proceso de titulación · Trabajo de Investigación',
            'h1' => 'Carta de presentación para la Institución Educativa',
            'sub' => 'Formulario con el que los estudiantes, con su PTI aprobado, solicitan a Secretaría la carta para la Institución Educativa donde harán su investigación.',
            'cuando' => 'después de que su Plan de Trabajo de Investigación tiene la RD de aprobación.',
            'bandeja' => 'Registros de cartas',
            'area' => 'Secretaría',
            'ruta' => route('titulacion.cartas.index'),
            'boton' => 'Ver solicitudes de carta',
        ],
    };
@endphp
@extends('titulacion.carta._simple')
@section('titulo', $cfg['titulo'])
@section('contenido')
@include('alumnos.partials.ui')
<div class="al-ui cr cr-solo">
    <section class="al-hero cr-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <span class="al-kicker">{{ $cfg['kicker'] }}</span>
                <h1>{{ $cfg['h1'] }}</h1>
                <p class="al-hero-sub">{{ $cfg['sub'] }}</p>
            </div>
        </div>
    </section>

    <div class="al-card">
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-user-graduate"></i></span>
            <div>
                <h2>Este formulario es para estudiantes</h2>
                <p>Hola, {{ \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower(trim((string) $user->name))) }}. Ingresaste con una cuenta del personal de la institución, que no tiene un proceso de titulación propio.</p>
            </div>
        </div>
        <div class="al-card-cuerpo">
            <div class="al-aviso is-info mb-0"><i class="fas fa-info-circle"></i><div>
                Cada estudiante lo llena con <strong>su cuenta institucional</strong> {{ $cfg['cuando'] }}
                @if ($puedeRegistros)
                    Las solicitudes que envían llegan a <strong>{{ $cfg['bandeja'] }}</strong>, donde {{ $cfg['area'] }} las revisa y atiende.
                @else
                    Si un estudiante te consulta, compártele el enlace de esta página.
                @endif
            </div></div>
        </div>
        <div class="al-form-pie">
            @if ($puedeRegistros)
                <a href="{{ $cfg['ruta'] }}" class="al-btn al-btn-borde"><i class="fas fa-list-ul"></i> {{ $cfg['boton'] }}</a>
            @endif
            <a href="{{ $panel }}" class="al-btn al-btn-oro"><i class="fas fa-arrow-left"></i> Volver a mi panel</a>
        </div>
    </div>
</div>
@endsection
