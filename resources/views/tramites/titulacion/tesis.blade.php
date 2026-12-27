@extends('layouts.home')

@section('metas')
    @php $titulo = 'Tesis - Licenciatura en Educación'; @endphp
    <title>{{ $titulo }} - EESPP Pukllasunchis</title>
    <meta name="description"
        content="Ruta oficial y requisitos para el desarrollo de la Tesis Profesional y la obtención del Título de Licenciado en Educación en la EESPP Pukllasunchis.">
    <meta name="keywords" content="{{ $titulo }}, Tesis Pukllasunchis, Titulo Licenciado Educacion, Sustentacion Tesis Cusco">
    <link rel="stylesheet" href="{{ asset('css/pk-tramites-titulacion.css') }}?v=20261117d">
@endsection

@section('contenido')
    <div class="bradcam_area tramites bradcam_overlay pk-bradcam-titulacion">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="bradcam_text">
                        <div class="pk-hero-badge">
                            <i class="fa fa-award"></i> Fase 3 de 3 · Título de Licenciado
                        </div>
                        <h1 class="pk-hero-title tituloAnimado">{{ $titulo }}</h1>
                        <p class="pk-hero-desc slideUp">
                            Etapa final de dictamen, sustentación ante jurado y emisión de diploma para la obtención del Título Profesional en Educación.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container pt-5 pb-5 pk-titula-wrapper">
        <div class="row">
            @include('tramites.titulacion.tramites-lateral')

            <div class="col-lg-9">
                <!-- Título Oficial con Estilo del Sitio -->
                <div class="pk-badge-wrapper">
                    <span class="pk-badge-subtitulo">
                        <i class="fa fa-award"></i> Fase 3 · Título Profesional de Licenciado en Educación
                    </span>
                </div>
                <h2 class="linea-debajo">Tesis de Licenciatura</h2>
                <p>
                    La tesis es el documento culminante que llevas adelante como bachiller para alcanzar tu grado de Licenciado. En ella demuestras la aplicación avanzada del Trabajo de Investigación: planteas un problema educativo relevante (preferiblemente surgido de tu práctica docente) y lo analizas con rigor académico, siguiendo la estructura establecida en nuestra Guía de Investigación. La sustentación de este trabajo es tan importante como el documento mismo, ya que completa el proceso formal de titulación.
                </p>

                @include('partials.audio-quechua', [
                    'src' => asset('audio/quechua/tesis-licenciatura.mp3'),
                    'etiqueta' => 'Runasimipi · Audio en Quechua',
                    'titulo' => 'Tesis de Licenciatura nisqamanta Runasimipi willakuy',
                    'descripcion' => 'Kay uyarinapaqqa Tesis de Licenciatura nisqa ruwaymanta chaynallataq Licenciado título tarinamanta Runasimipi willakuymi, runasimipi rimaqkunapaq wakichisqa.',
                    'descarga' => 'Tesis-Licenciatura-Quechua-Pukllasunchis.mp3',
                ])

                <!-- Hitos Paso a Paso Tesis -->
                <h3 class="mt-4 linea-debajo">Requisitos para la Obtención del Título de Licenciado:</h3>
                <p>
                    Una vez terminada la Tesis, para la obtención del Título de Licenciado se siguen estos pasos:
                </p>

                <div class="pk-milestones-timeline">
                    <!-- Hito 1: Turnitin Tesis -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">1</div>
                        <div class="pk-milestone-header">
                            <h4>Revisión de Originalidad (Turnitin de Tesis)</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 25.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Código: 37</span>
                                <span class="pk-badge-time"><i class="fa fa-clock"></i> Hasta 20 días hábiles</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <p>
                                Evaluación de similitud y originalidad académica de la versión culminada de la tesis profesional.
                            </p>
                            <ul>
                                <li>Versión final de la Tesis en formato <strong>WORD (.docx)</strong>.</li>
                                <li>Boleta electrónica oficial emitida por la EESPP (no voucher de ventanilla).</li>
                            </ul>

                            <!-- Ficha compacta de pago en Caja Cusco -->
                            <div class="pk-pago-compact">
                                <div class="pk-pago-compact__top">
                                    <span class="pk-pago-compact__title">
                                        <i class="fa fa-cash-register"></i> Pago ordinario en ventanilla — <strong class="caja-cusco-brand">Caja Cusco</strong>
                                    </span>
                                    <span class="pk-pago-compact__sub">Asociación Pukllasunchis - EESPP · Brinda tu DNI</span>
                                </div>
                                <div class="pk-pago-compact__row">
                                    <div class="pk-pago-compact__item">
                                        <span class="pk-pago-compact__label">Concepto exacto</span>
                                        <span class="pk-pago-compact__val">UNA REVISION TURNITIN DE TESIS</span>
                                    </div>
                                    <div class="pk-pago-compact__item">
                                        <span class="pk-pago-compact__label">Código</span>
                                        <span class="pk-pago-compact__val pk-pago-compact__val--code">37</span>
                                    </div>
                                    <div class="pk-pago-compact__item">
                                        <span class="pk-pago-compact__label">Monto</span>
                                        <span class="pk-pago-compact__val pk-pago-compact__val--price">S/ 25.00</span>
                                    </div>
                                </div>
                                <div class="pk-pago-compact__foot">
                                    <i class="fa fa-triangle-exclamation"></i>
                                    <span><strong>Comprobante:</strong> No subas el voucher de ventanilla. En <strong>2 días hábiles</strong> recibirás la <strong>Boleta Electrónica Oficial</strong> en tu correo institucional.</span>
                                </div>
                            </div>

                            <!-- Condiciones y entrega en 2 columnas -->
                            <div class="pk-condiciones-grid">
                                <div class="pk-cond-card pk-cond-card--rule">
                                    <div class="pk-cond-card__icon">
                                        <i class="fa fa-percent"></i>
                                    </div>
                                    <div class="pk-cond-card__body">
                                        <strong>Similitud máx. 20% · Exclusión (Art. 94)</strong>
                                        Si tu tesis continúa tu TI de bachiller, excluye solo la sección <em>«Base Teórica»</em> en esta revisión preliminar.
                                    </div>
                                </div>
                                <div class="pk-cond-card pk-cond-card--time">
                                    <div class="pk-cond-card__icon">
                                        <i class="fa fa-envelope-circle-check"></i>
                                    </div>
                                    <div class="pk-cond-card__body">
                                        <strong>Entrega en hasta 20 días hábiles</strong>
                                        Llegará a tu correo institucional (cada pago cubre 1 revisión).
                                        <div>
                                            <span class="pk-cond-card__meta">
                                                <i class="fa fa-calendar-check"></i> Modificado el 10 de noviembre de 2026
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- Formulario del sistema (MiSolicitudOriginalidadController): con sesión va directo; sin sesión, modal previo al login. --}}
                            @auth
                                <a href="{{ route('mi-titulacion.originalidad') }}" class="pk-btn-form-cta">
                                    <i class="fa fa-spell-check"></i> Solicitar Turnitin en mi Intranet
                                </a>
                            @else
                                <button type="button" class="pk-btn-form-cta border-0" data-bs-toggle="modal" data-bs-target="#modalOriginalidadTesisIntranet">
                                    <i class="fa fa-sign-in"></i> Iniciar sesión en Intranet para solicitar
                                </button>
                            @endauth
                        </div>
                    </div>

                    <!-- Hito 2: Dictaminantes -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">2</div>
                        <div class="pk-milestone-header">
                            <h4>Revisión de Tesis por Docentes Dictaminantes</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 100.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Código: 32</span>
                                <span class="pk-badge-time"><i class="fa fa-clock"></i> Hasta 60 días hábiles</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <p>
                                Dictamen de contenido y rigurosidad científica a cargo de la comisión de docentes evaluadores.
                            </p>
                            <ul>
                                <li>Tesis completa en formato WORD.</li>
                                <li>Reporte de originalidad Turnitin adjunto (≤ 20% de similitud).</li>
                                <li>Boleta electrónica oficial emitida por la EESPP (no voucher de ventanilla).</li>
                            </ul>

                            <!-- Tarjeta Destacada de Datos de Pago en Caja Cusco -->
                            <div class="pk-pago-box">
                                <div class="pk-pago-box__header">
                                    <i class="fa fa-cash-register"></i>
                                    <span>Indica obligatoriamente al cajero en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>:</span>
                                </div>
                                <div class="pk-pago-box__grid">
                                    <div class="pk-pago-field pk-pago-field--concepto">
                                        <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> 1. Concepto Exacto</span>
                                        <strong class="pk-pago-field__value">REVISIÓN DE TESIS</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--codigo">
                                        <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> 2. Código</span>
                                        <strong class="pk-pago-field__value">32</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--monto">
                                        <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> 3. Monto a Pagar</span>
                                        <strong class="pk-pago-field__value">S/ 100.00</strong>
                                    </div>
                                </div>
                                <div class="pk-pago-box__instrucciones">
                                    <p><i class="fa fa-building-columns text-muted me-1"></i> Tipo de pago: <strong>Pago Ordinario</strong> a nombre de <strong>Asociación Pukllasunchis - EESPP</strong>.</p>
                                    <p><i class="fa fa-id-card text-muted me-1"></i> Identificación: Brinda tu <strong>DNI</strong> y tus nombres completos.</p>
                                </div>
                                <div class="pk-pago-box__alerta-voucher">
                                    <i class="fa fa-triangle-exclamation"></i>
                                    <div>
                                        <strong>¡Atención con el comprobante!</strong> El voucher que te entrega el banco <u>NO</u> se sube al formulario. En un lapso de <strong>2 días hábiles</strong> recibirás la <strong>Boleta Electrónica Oficial</strong> en tu correo institucional.
                                    </div>
                                </div>
                            </div>

                            <div class="pk-milestone-result">
                                <i class="fa fa-check-circle"></i>
                                <span>Como resultado, recibirás en tu correo institucional el <strong>Informe de Tesis Apta</strong> para solicitar fecha de sustentación.</span>
                            </div>
                            {{-- Formulario del sistema (MiSolicitudRevisionTesisController): con sesión va directo; sin sesión, modal previo al login. --}}
                            @auth
                                <a href="{{ route('mi-titulacion.revision-tesis') }}" class="pk-btn-form-cta">
                                    <i class="fa fa-user-check"></i> Solicitar Revisión de Dictaminantes
                                </a>
                            @else
                                <button type="button" class="pk-btn-form-cta border-0" data-bs-toggle="modal" data-bs-target="#modalRevisionTesisIntranet">
                                    <i class="fa fa-sign-in"></i> Iniciar sesión en Intranet para solicitar
                                </button>
                            @endauth
                        </div>
                    </div>

                    <!-- Hito 3: Sustentación -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">3</div>
                        <div class="pk-milestone-header">
                            <h4>Asignación de Fecha y Hora de Sustentación</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 100.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Código: 21</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <p>
                                Fijación formal de la fecha del acto público de defensa de tesis ante el jurado calificador designado.
                            </p>
                            <ul>
                                <li>Dictamen 1 y 2 de tesis apta.</li>
                                <li>Reporte Turnitin aprobado (máximo 20% de similitud).</li>
                                <li>Versión final de la Tesis en WORD y Diapositivas en PPT.</li>
                                <li><strong>Constancia de inscripción en SUNEDU del diploma de Bachiller en formato PDF.</strong></li>
                                <li>Boleta electrónica oficial emitida por la EESPP (no voucher).</li>
                            </ul>

                            <!-- Tarjeta Destacada de Datos de Pago en Caja Cusco -->
                            <div class="pk-pago-box">
                                <div class="pk-pago-box__header">
                                    <i class="fa fa-cash-register"></i>
                                    <span>Indica obligatoriamente al cajero en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>:</span>
                                </div>
                                <div class="pk-pago-box__grid">
                                    <div class="pk-pago-field pk-pago-field--concepto">
                                        <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> 1. Concepto Exacto</span>
                                        <strong class="pk-pago-field__value">RD FECHA DE SUSTENTACIÓN TESIS</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--codigo">
                                        <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> 2. Código</span>
                                        <strong class="pk-pago-field__value">21</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--monto">
                                        <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> 3. Monto a Pagar</span>
                                        <strong class="pk-pago-field__value">S/ 100.00</strong>
                                    </div>
                                </div>
                                <div class="pk-pago-box__instrucciones">
                                    <p><i class="fa fa-building-columns text-muted me-1"></i> Tipo de pago: <strong>Pago Ordinario</strong> a nombre de <strong>Asociación Pukllasunchis - EESPP</strong>.</p>
                                    <p><i class="fa fa-id-card text-muted me-1"></i> Identificación: Brinda tu <strong>DNI</strong> y tus nombres completos.</p>
                                </div>
                                <div class="pk-pago-box__alerta-voucher">
                                    <i class="fa fa-triangle-exclamation"></i>
                                    <div>
                                        <strong>¡Atención con el comprobante!</strong> Espera <strong>2 días hábiles</strong> tu <strong>Boleta Electrónica Oficial</strong> enviada a tu correo institucional.
                                    </div>
                                </div>
                            </div>

                            @auth
                                <a href="{{ route('mi-titulacion.fecha-sustentacion') }}" class="pk-btn-form-cta">
                                    <i class="fa fa-calendar-check"></i> Solicitar Fecha de Sustentación
                                </a>
                            @else
                                <button type="button" class="pk-btn-form-cta border-0" data-bs-toggle="modal" data-bs-target="#modalFechaSustentacionIntranet">
                                    <i class="fa fa-sign-in"></i> Solicitar Fecha de Sustentación
                                </button>
                            @endauth
                        </div>
                    </div>

                    <!-- Hito 4: RD Aprobación Sustentación -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">4</div>
                        <div class="pk-milestone-header">
                            <h4>Resolución Directoral (R.D.) de Aprobación de Sustentación</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 50.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Código: 33</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <p>
                                Formalización legal e institucional de la aprobación de la defensa de la tesis profesional.
                            </p>
                            <ul>
                                <li>Acta oficial de sustentación firmada por los miembros del jurado.</li>
                                <li>Informe de tesis apta.</li>
                                <li>Boleta electrónica oficial emitida por la EESPP (no voucher).</li>
                            </ul>

                            <!-- Tarjeta Destacada de Datos de Pago en Caja Cusco -->
                            <div class="pk-pago-box">
                                <div class="pk-pago-box__header">
                                    <i class="fa fa-cash-register"></i>
                                    <span>Indica obligatoriamente al cajero en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>:</span>
                                </div>
                                <div class="pk-pago-box__grid">
                                    <div class="pk-pago-field pk-pago-field--concepto">
                                        <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> 1. Concepto Exacto</span>
                                        <strong class="pk-pago-field__value">RD DE APROBACION DE TESIS</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--codigo">
                                        <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> 2. Código</span>
                                        <strong class="pk-pago-field__value">33</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--monto">
                                        <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> 3. Monto a Pagar</span>
                                        <strong class="pk-pago-field__value">S/ 50.00</strong>
                                    </div>
                                </div>
                                <div class="pk-pago-box__instrucciones">
                                    <p><i class="fa fa-building-columns text-muted me-1"></i> Tipo de pago: <strong>Pago Ordinario</strong> a nombre de <strong>Asociación Pukllasunchis - EESPP</strong>.</p>
                                    <p><i class="fa fa-id-card text-muted me-1"></i> Identificación: Brinda tu <strong>DNI</strong> y tus nombres completos.</p>
                                </div>
                                <div class="pk-pago-box__alerta-voucher">
                                    <i class="fa fa-triangle-exclamation"></i>
                                    <div>
                                        <strong>¡Atención con el comprobante!</strong> Espera <strong>2 días hábiles</strong> tu <strong>Boleta Electrónica Oficial</strong> en tu correo institucional.
                                    </div>
                                </div>
                            </div>

                            <div class="pk-milestone-result">
                                <i class="fa fa-check-circle"></i>
                                <span>Recibirás tu Resolución Directoral en el correo institucional el día lunes de la semana siguiente a la presentación de la solicitud.</span>
                            </div>
                            {{-- Formulario del sistema (MiSolicitudRdTesisController): con sesión va directo; sin sesión, modal previo al login. --}}
                            @auth
                                <a href="{{ route('mi-titulacion.rd-tesis') }}" class="pk-btn-form-cta">
                                    <i class="fa fa-gavel"></i> Solicitar R.D. de Sustentación
                                </a>
                            @else
                                <button type="button" class="pk-btn-form-cta border-0" data-bs-toggle="modal" data-bs-target="#modalRdTesisIntranet">
                                    <i class="fa fa-sign-in"></i> Iniciar sesión en Intranet para solicitar
                                </button>
                            @endauth
                        </div>
                    </div>

                    <!-- Hito 5: Repositorio Digital -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">5</div>
                        <div class="pk-milestone-header">
                            <h4>Depósito de Tesis en Repositorio Institucional</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 50.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Código: 34</span>
                                <span class="pk-badge-time"><i class="fa fa-clock"></i> 30 días hábiles</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <p>
                                Indexación y preservación digital de la tesis en el Repositorio de la Escuela y la Red Nacional ALICIA-CONCYTEC.
                            </p>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <a href="{{ asset('pdf/Autorizacion-Puklla.docx') }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 text-start py-2">
                                        <i class="fa fa-download me-1"></i> Autorización de Repositorio (.docx)
                                    </a>
                                </div>
                                <div class="col-sm-6">
                                    <a href="{{ asset('pdf/Declaración-jurada-de-autenticidad.docx') }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 text-start py-2">
                                        <i class="fa fa-download me-1"></i> Declaración de Autenticidad (.docx)
                                    </a>
                                </div>
                            </div>
                            <ul>
                                <li>Versión final corregida de la tesis en WORD.</li>
                                <li>Autorización de depósito y Declaración Jurada firmadas.</li>
                                <li>Boleta electrónica oficial emitida por la EESPP (no voucher).</li>
                            </ul>

                            <!-- Tarjeta Destacada de Datos de Pago en Caja Cusco -->
                            <div class="pk-pago-box">
                                <div class="pk-pago-box__header">
                                    <i class="fa fa-cash-register"></i>
                                    <span>Indica obligatoriamente al cajero en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>:</span>
                                </div>
                                <div class="pk-pago-box__grid">
                                    <div class="pk-pago-field pk-pago-field--concepto">
                                        <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> 1. Concepto Exacto</span>
                                        <strong class="pk-pago-field__value">REGISTRO DE TESIS AL REPOSITOR</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--codigo">
                                        <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> 2. Código</span>
                                        <strong class="pk-pago-field__value">34</strong>
                                    </div>
                                    <div class="pk-pago-field pk-pago-field--monto">
                                        <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> 3. Monto a Pagar</span>
                                        <strong class="pk-pago-field__value">S/ 50.00</strong>
                                    </div>
                                </div>
                                <div class="pk-pago-box__instrucciones">
                                    <p><i class="fa fa-building-columns text-muted me-1"></i> Tipo de pago: <strong>Pago Ordinario</strong> a nombre de <strong>Asociación Pukllasunchis - EESPP</strong>.</p>
                                    <p><i class="fa fa-id-card text-muted me-1"></i> Identificación: Brinda tu <strong>DNI</strong> y tus nombres completos.</p>
                                </div>
                                <div class="pk-pago-box__alerta-voucher">
                                    <i class="fa fa-triangle-exclamation"></i>
                                    <div>
                                        <strong>¡Atención con el comprobante!</strong> Espera <strong>2 días hábiles</strong> tu <strong>Boleta Electrónica Oficial</strong> enviada a tu correo institucional.
                                    </div>
                                </div>
                            </div>

                            <div class="pk-milestone-result">
                                <i class="fa fa-check-circle"></i>
                                <span>Al no registrar observaciones metodológicas o formales, recibirás el enlace permanente (URL Handle) de registro institucional.</span>
                            </div>
                            {{-- Formulario del sistema (MiSolicitudRepositorioTiController): con sesión va directo; sin sesión, modal previo al login. --}}
                            @auth
                                <a href="{{ route('mi-titulacion.repositorio-ti') }}" class="pk-btn-form-cta">
                                    <i class="fa fa-archive"></i> Registrar Tesis en Repositorio
                                </a>
                            @else
                                <button type="button" class="pk-btn-form-cta border-0" data-bs-toggle="modal" data-bs-target="#modalRepositorioTesisIntranet">
                                    <i class="fa fa-sign-in"></i> Iniciar sesión en Intranet para solicitar
                                </button>
                            @endauth
                        </div>
                    </div>

                    <!-- Hito 6 y 7: Emisión e Inscripción SUNEDU -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">6</div>
                        <div class="pk-milestone-header">
                            <h4>Emisión de Título de Licenciado e Inscripción ante SUNEDU</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 400.00 + S/ 200.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Códs: 35 y 36</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <p>
                                Procedimiento final de emisión del diploma oficial de Licenciado en Educación y su reconocimiento en el Registro Nacional de SUNEDU.
                            </p>

                            <!-- Sub A: Emisión -->
                            <div class="p-3 bg-light rounded-3 border mb-3">
                                <h5 class="font-weight-bold text-dark mb-1">
                                    <i class="fa fa-stamp text-primary me-2"></i> A. Solicitud de Emisión de Diploma de Licenciado
                                </h5>
                                <p class="text-muted mb-2" style="font-size: 14px;">
                                    Plazo: 15 días hábiles. Se te notificará la fecha para acudir a la firma presencial del libro de títulos.
                                </p>

                                <div class="pk-pago-box my-2">
                                    <div class="pk-pago-box__header">
                                        <i class="fa fa-cash-register"></i>
                                        <span>Pago en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> para Diploma de Licenciado:</span>
                                    </div>
                                    <div class="pk-pago-box__grid">
                                        <div class="pk-pago-field pk-pago-field--concepto">
                                            <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> Concepto Exacto</span>
                                            <strong class="pk-pago-field__value">EMISION TITULO DE LICENCIADO</strong>
                                        </div>
                                        <div class="pk-pago-field pk-pago-field--codigo">
                                            <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> Código</span>
                                            <strong class="pk-pago-field__value">35</strong>
                                        </div>
                                        <div class="pk-pago-field pk-pago-field--monto">
                                            <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> Monto</span>
                                            <strong class="pk-pago-field__value">S/ 400.00</strong>
                                        </div>
                                    </div>
                                </div>
                                <a href="https://forms.gle/oVAax2L4GiaPGTWp9" target="_blank" class="btn btn-sm btn-outline-dark">
                                    <i class="fa fa-file-signature me-1"></i> Formulario de Emisión de Diploma
                                </a>
                            </div>

                            <!-- Sub B: SUNEDU -->
                            <div class="p-3 bg-light rounded-3 border">
                                <h5 class="font-weight-bold text-dark mb-1">
                                    <i class="fa fa-globe text-success me-2"></i> B. Registro e Inscripción de Título en SUNEDU
                                </h5>
                                <p class="text-muted mb-2" style="font-size: 14px;">
                                    Culmina en aprox. 30 días hábiles tras la remisión del expediente por Secretaría.
                                </p>

                                <div class="pk-pago-box my-2">
                                    <div class="pk-pago-box__header">
                                        <i class="fa fa-cash-register"></i>
                                        <span>Pago en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> para Registro en SUNEDU:</span>
                                    </div>
                                    <div class="pk-pago-box__grid">
                                        <div class="pk-pago-field pk-pago-field--concepto">
                                            <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> Concepto Exacto</span>
                                            <strong class="pk-pago-field__value">REGISTRO E INSCRIPCION DE TITULO</strong>
                                        </div>
                                        <div class="pk-pago-field pk-pago-field--codigo">
                                            <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> Código</span>
                                            <strong class="pk-pago-field__value">36</strong>
                                        </div>
                                        <div class="pk-pago-field pk-pago-field--monto">
                                            <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> Monto</span>
                                            <strong class="pk-pago-field__value">S/ 200.00</strong>
                                        </div>
                                    </div>
                                </div>
                                <a href="https://forms.gle/L7WHbS67NKYnWug69" target="_blank" class="btn btn-sm btn-outline-dark">
                                    <i class="fa fa-award me-1"></i> Formulario de Inscripción en SUNEDU (Correo institucional)
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deck de Formatos y Guías Oficiales -->
                <h3 class="mt-5 linea-debajo">Formatos y Carátulas Oficiales de Tesis</h3>
                <div class="pk-downloads-deck mb-4">
                    <!-- Formato Tesis -->
                    <a href="{{ asset('pdf/FormatoTesis.docx') }}" target="_blank" class="pk-download-card">
                        <div class="pk-download-card__icon-wrapper">
                            <div class="pk-download-card__icon word">
                                <i class="fa fa-file-word"></i>
                            </div>
                            <span class="pk-download-card__tag">Word (.docx)</span>
                        </div>
                        <h5>Formato Oficial de Tesis</h5>
                        <p>Estructura normalizada con preliminares, cuerpo y anexos.</p>
                        <span class="pk-download-card__btn">
                            <i class="fa fa-download"></i> Descargar Formato
                        </span>
                    </a>

                    <!-- Carátula FID -->
                    <a href="{{ asset('pdf/CaratulaTesis-2025.docx') }}" target="_blank" class="pk-download-card">
                        <div class="pk-download-card__icon-wrapper">
                            <div class="pk-download-card__icon word">
                                <i class="fa fa-file-word"></i>
                            </div>
                            <span class="pk-download-card__tag">Carátula FID</span>
                        </div>
                        <h5>Carátula Tesis (5 años)</h5>
                        <p>Para egresados de Formación Inicial Docente Regular.</p>
                        <span class="pk-download-card__btn">
                            <i class="fa fa-download"></i> Descargar Carátula
                        </span>
                    </a>

                    <!-- Carátula PPD -->
                    <a href="{{ asset('pdf/CaratulaTesis-2025-PPD.docx') }}" target="_blank" class="pk-download-card">
                        <div class="pk-download-card__icon-wrapper">
                            <div class="pk-download-card__icon word">
                                <i class="fa fa-file-word"></i>
                            </div>
                            <span class="pk-download-card__tag">Carátula PPD</span>
                        </div>
                        <h5>Carátula Tesis (1 año)</h5>
                        <p>Para egresados de Profesionalización Docente.</p>
                        <span class="pk-download-card__btn">
                            <i class="fa fa-download"></i> Descargar Carátula
                        </span>
                    </a>

                    <!-- Guía de Tesis -->
                    <a href="{{ asset('pdf/Guia-de-Elaboracion-de-Tesis.pdf') }}" target="_blank" class="pk-download-card">
                        <div class="pk-download-card__icon-wrapper">
                            <div class="pk-download-card__icon pdf">
                                <i class="fa fa-file-pdf"></i>
                            </div>
                            <span class="pk-download-card__tag">PDF Guía</span>
                        </div>
                        <h5>Guía de Elaboración de Tesis</h5>
                        <p>Lineamientos de investigación, sustento empírico y jurado.</p>
                        <span class="pk-download-card__btn">
                            <i class="fa fa-download"></i> Descargar Guía
                        </span>
                    </a>

                    <!-- Guía de Redacción -->
                    <a href="{{ asset('pdf/Guia-de-Investigacion-2025.pdf') }}" target="_blank" class="pk-download-card">
                        <div class="pk-download-card__icon-wrapper">
                            <div class="pk-download-card__icon pdf">
                                <i class="fa fa-file-pdf"></i>
                            </div>
                            <span class="pk-download-card__tag">PDF 2025-2026</span>
                        </div>
                        <h5>Guía de Redacción Académica</h5>
                        <p>Normas APA 7ma edición y directivas de edición institucional.</p>
                        <span class="pk-download-card__btn">
                            <i class="fa fa-download"></i> Descargar Guía
                        </span>
                    </a>
                </div>

                <!-- Caja Cusco Callout Card -->
                <div class="pk-caja-cusco-card">
                    <div class="pk-caja-cusco-header">
                        <div class="pk-caja-icon">
                            <i class="fa fa-university"></i>
                        </div>
                        <div>
                            <h3>Pagos del Proceso de Licenciatura en <span class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</span></h3>
                            <p>Realiza tus abonos exclusivamente mediante pago ordinario en ventanilla.</p>
                        </div>
                    </div>

                    <div class="pk-caja-alert">
                        <i class="fa fa-triangle-exclamation text-warning"></i>
                        <span>Recuerda que para adjuntar tus comprobantes a los formularios debes esperar tu <strong>boleta electrónica institucional</strong> (llega en 2 días hábiles), no el voucher impreso de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>.</span>
                    </div>

                    <div class="pk-caja-points">
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">1</div>
                            <p>Indica en ventanilla: <strong>PAGO ORDINARIO</strong> de la <strong>ASOCIACIÓN PUKLLASUNCHIS - EESPP</strong>.</p>
                        </div>
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">2</div>
                            <p>Indica obligatoriamente los 3 datos: <strong>Concepto exacto</strong>, <strong>Código numérico</strong> y <strong>Monto</strong> (Turnitin Tesis: Cód. 37 - S/ 25.00, Dictamen de Tesis: Cód. 32 - S/ 100.00, Sustentación: Cód. 21 - S/ 100.00, RD Aprobación: Cód. 33 - S/ 50.00, Repositorio: Cód. 34 - S/ 50.00, Emisión Título: Cód. 35 - S/ 400.00, Registro Título: Cód. 36 - S/ 200.00).</p>
                        </div>
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">3</div>
                            <p>Dicta el número de <strong>DNI</strong> y los nombres y apellidos completos del estudiante graduando.</p>
                        </div>
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">4</div>
                            <p>Guarda la boleta electrónica PDF oficial emitida por la EESPP que llegará a tu correo institucional.</p>
                        </div>
                    </div>

                    <div class="pk-caja-footer">
                        <a href="javascript:void(0)" onclick="openPagoModal(event)" class="text-primary font-weight-bold" style="font-size: 14.5px;">
                            <i class="fa fa-circle-info me-1"></i> Ver instructivo ilustrado de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>
                        </a>
                        <a href="{{ asset('pdf/Conceptos-ordinarios-caja-cusco-2026-2.pdf') }}" target="_blank" class="pk-btn-caja-pdf">
                            <i class="fa fa-file-pdf"></i> Ver PDF de conceptos de pago
                        </a>
                    </div>
                </div>

                <!-- Navegación entre etapas -->
                <div class="pk-etapas-nav mt-5">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <a href="{{ route('tinvestigacion') }}" class="pk-etapas-nav-card pk-etapas-nav-prev">
                                <div class="pk-etapas-nav-info">
                                    <span class="pk-etapas-nav-badge">Etapa Anterior</span>
                                    <h4 class="pk-etapas-nav-title">Fase 2: Trabajo de Investigación</h4>
                                    <p class="pk-etapas-nav-desc">Obtención del Grado Académico de Bachiller.</p>
                                </div>
                                <span class="pk-etapas-nav-btn-outline">
                                    <i class="fa fa-arrow-left"></i>
                                    <span>Volver a Fase 2</span>
                                </span>
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="{{ route('tramites') }}" class="pk-etapas-nav-card pk-etapas-nav-next">
                                <div class="pk-etapas-nav-info">
                                    <span class="pk-etapas-nav-badge">Siguiente Paso</span>
                                    <h4 class="pk-etapas-nav-title">Trámites Presenciales</h4>
                                    <p class="pk-etapas-nav-desc">Armado físico del expediente y requisitos en secretaría.</p>
                                </div>
                                <span class="pk-etapas-nav-btn">
                                    <span>Ver Expediente</span>
                                    <i class="fa fa-arrow-right"></i>
                                </span>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@include('tramites.titulacion._modal_originalidad', ['etapa' => 'tesis'])
@include('tramites.titulacion._modal_revision_tesis')
@include('tramites.titulacion._modal_fecha_sustentacion')
@include('tramites.titulacion._modal_rd_tesis')
@include('tramites.titulacion._modal_repositorio_ti', ['etapa' => 'tesis'])
@endsection
