@extends('layouts.home')

@section('metas')
    @php $titulo = 'Plan de Trabajo de Investigación (PTI)'; @endphp
    <title>{{ $titulo }} - EESPP Pukllasunchis</title>
    <meta name="description"
        content="Guía y requisitos oficiales para la elaboración y aprobación del Plan de Trabajo de Investigación (PTI) en la EESPP Pukllasunchis. Descarga de formatos y formulario de postulación.">
    <meta name="keywords" content="{{ $titulo }}, PTI Pukllasunchis, Investigacion Educacion Cusco, Formato PTI">
    <link rel="stylesheet" href="{{ asset('css/pk-tramites-titulacion.css') }}?v=20261127a">
@endsection

@section('contenido')
    <div class="bradcam_area tramites bradcam_overlay pk-bradcam-titulacion">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="bradcam_text">
                        <div class="pk-hero-badge">
                            <i class="fa fa-file-signature"></i> Fase 1 de 3 · Proyecto Inicial
                        </div>
                        <h1 class="pk-hero-title tituloAnimado">{{ $titulo }}</h1>
                        <p class="pk-hero-desc slideUp">
                            Primer paso indispensable para la formulación, aprobación y asignación formal de docente asesor/a institucional.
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
                        <i class="fa fa-file-signature"></i> Fase 1 · Plan de Trabajo de Investigación
                    </span>
                </div>
                <h2 class="linea-debajo">Plan de Trabajo de Investigación (PTI)</h2>
                <p>
                    Propuesta formal de investigación que formulan los estudiantes sobre una problemática educativa identificada en la práctica profesional, priorizando contextos andinos y amazónicos. Es el primer paso indispensable para iniciar la titulación y obtener asesor/a institucional.
                </p>

                <!-- Pasos de la Fase 1: (1) aprobación del PTI y asesor, (2) carta de aplicación para la I.E. -->
                <h3 class="mt-4 linea-debajo">Pasos de la Fase 1:</h3>
                <p>
                    Para completar esta fase realiza los siguientes <strong>2 pasos</strong>, en este orden:
                </p>

                <div class="pk-milestones-timeline">
                    <!-- Paso 1 -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">1</div>
                        <div class="pk-milestone-header">
                            <h4>Solicitud de Aprobación del PTI y Asignación de Asesor</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 50.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Código: 10</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <ol class="pk-subpasos">
                                <li class="pk-subpaso">
                                    <h5 class="pk-subpaso__titulo">Pago por derecho de aprobación de PTI y asesor</h5>
                                    <p>
                                        Realiza el abono como <strong>pago ordinario</strong> en ventanilla de cualquier agencia de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> a nivel nacional a nombre de la <em>Asociación Pukllasunchis - EESPP</em>.
                                    </p>

                                    <!-- Tarjeta Destacada de Datos de Pago en Caja Cusco -->
                                    <div class="pk-pago-box">
                                        <div class="pk-pago-box__header">
                                            <i class="fa fa-cash-register"></i>
                                            <span>Indica obligatoriamente al cajero en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>:</span>
                                        </div>
                                        <div class="pk-pago-box__grid">
                                            <div class="pk-pago-field pk-pago-field--concepto">
                                                <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> 1. Concepto Exacto</span>
                                                <strong class="pk-pago-field__value">APROBACIÓN DE PTI Y ASESOR</strong>
                                            </div>
                                            <div class="pk-pago-field pk-pago-field--codigo">
                                                <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> 2. Código</span>
                                                <strong class="pk-pago-field__value">10</strong>
                                            </div>
                                            <div class="pk-pago-field pk-pago-field--monto">
                                                <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> 3. Monto a Pagar</span>
                                                <strong class="pk-pago-field__value">S/ 50.00</strong>
                                            </div>
                                        </div>
                                        <div class="pk-pago-box__instrucciones">
                                            <p><i class="fa fa-building-columns text-muted me-1"></i> Tipo de pago: <strong>Pago Ordinario</strong> a nombre de <strong>Asociación Pukllasunchis - EESPP</strong>.</p>
                                            <p><i class="fa fa-id-card text-muted me-1"></i> Identificación: Brinda tu número de <strong>DNI</strong> y tus nombres completos.</p>
                                        </div>
                                        <div class="pk-pago-box__alerta-voucher">
                                            <i class="fa fa-triangle-exclamation"></i>
                                            <div>
                                                <strong>¡Atención con el comprobante!</strong> El voucher de ventanilla que te entrega el banco <u>NO</u> se sube al formulario. En un lapso de <strong>2 días hábiles</strong> recibirás la <strong>Boleta Electrónica Oficial</strong> en tu correo institucional, la cual deberás adjuntar obligatoriamente en el formulario.
                                            </div>
                                        </div>
                                    </div>
                                </li>

                                <li class="pk-subpaso">
                                    <h5 class="pk-subpaso__titulo">Elabora tu PTI con el formato oficial</h5>
                                    <p>
                                        Descarga la plantilla oficial editable y redacta tu propuesta (individual o grupal) según la estructura institucional:
                                    </p>
                                    <div class="pk-milestone-actions mt-3 d-flex flex-wrap gap-2">
                                        <a href="{{ asset('pdf/Plan-de-Trabajo-de-Investigacion-PTI.docx') }}" download="Plan-de-Trabajo-de-Investigacion-PTI.docx" class="pk-btn-download-action word">
                                            <i class="fa fa-file-word"></i> Descargar Formato PTI (.docx)
                                        </a>
                                        <a href="{{ asset('pdf/Plan-de-Trabajo-de-Investigacion-PTI.pdf') }}" target="_blank" class="pk-btn-download-action pdf">
                                            <i class="fa fa-file-pdf"></i> Ver Modelo Referencial (.pdf)
                                        </a>
                                    </div>
                                </li>

                                <li class="pk-subpaso">
                                    <h5 class="pk-subpaso__titulo">Envía la solicitud desde tu Intranet</h5>
                                    <p>
                                        Con tu boleta electrónica y tu archivo finalizado, envía la <strong>Solicitud de Aprobación de Plan de Trabajo de Investigación y Asignación de Asesor</strong> desde tu <strong>Intranet</strong>:
                                    </p>

                                    {{-- Formulario del sistema (MiSolicitudPtiController): si ya envió, muestra el estado en vez de invitar a reenviar. --}}
                                    @auth
                                        @php
                                            $uAuth = auth()->user();
                                            $yaTienePti = $uAuth->seguimientoTitulacion()->whereHas('pti')->exists();
                                            $solPti = $yaTienePti ? null : \App\Models\Titulacion\Solicitud::ptiDe($uAuth)->first();
                                        @endphp
                                        @if ($yaTienePti)
                                            <div class="pk-milestone-result mb-2">
                                                <i class="fa fa-check-circle"></i>
                                                <span><strong>Tu PTI ya está registrado en el sistema.</strong> No necesitas volver a enviar esta solicitud.</span>
                                            </div>
                                            <a href="{{ \App\Support\PanelDeUsuario::url($uAuth) }}#titulacion" class="pk-btn-intranet-cta mt-2">
                                                <i class="fa fa-route"></i>
                                                <span>Ver mi proceso en la Intranet</span>
                                            </a>
                                        @elseif ($solPti && $solPti->estado !== 'observada')
                                            <div class="pk-milestone-result mb-2" style="background:#eff6ff; border-left-color:#2563eb; color:#1e40af;">
                                                <i class="fa fa-paper-plane" style="color:#2563eb;"></i>
                                                <span><strong>Ya enviaste tu solicitud el {{ $solPti->created_at->format('d/m/Y') }}</strong> ({{ $solPti->estado === 'atendida' ? 'Atendida' : 'En revisión por el Área de Investigación' }}). No puedes volver a enviarla.</span>
                                            </div>
                                            <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="pk-btn-intranet-cta mt-2">
                                                <i class="fa fa-eye"></i>
                                                <span>Ver estado de mi solicitud</span>
                                            </a>
                                        @elseif ($solPti && $solPti->estado === 'observada')
                                            <div class="pk-milestone-notice mb-2">
                                                <i class="fa fa-exclamation-triangle"></i>
                                                <span><strong>Tu solicitud fue observada.</strong> Ingresa a tu Intranet para corregir lo indicado y reenviarla.</span>
                                            </div>
                                            <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="pk-btn-intranet-cta mt-2">
                                                <i class="fa fa-pen-to-square"></i>
                                                <span>Corregir y reenviar mi PTI</span>
                                            </a>
                                        @else
                                            <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="pk-btn-intranet-cta mt-2">
                                                <i class="fa fa-file-signature"></i>
                                                <span>Solicitar aprobación del PTI en mi Intranet</span>
                                            </a>
                                        @endif
                                    @else
                                        <button type="button" class="pk-btn-intranet-cta mt-2" data-bs-toggle="modal" data-bs-target="#modalPtiIntranet">
                                            <i class="fa fa-sign-in"></i>
                                            <span>Iniciar sesión en Intranet para solicitar</span>
                                        </button>
                                    @endauth
                                </li>
                            </ol>

                            <div class="pk-milestone-result">
                                <i class="fa fa-envelope-circle-check"></i>
                                <div>
                                    <strong>Respuesta:</strong> Secretaría Académica y la Coordinación de Investigación evalúan tu solicitud y te envían a tu correo institucional la <strong>Resolución Directoral (R.D.)</strong> de aprobación del PTI, con la designación formal de tu docente asesor/a.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 2 -->
                    <div class="pk-milestone-item">
                        <div class="pk-milestone-item__bullet">2</div>
                        <div class="pk-milestone-header">
                            <h4>Solicitud de Carta de Presentación</h4>
                            <div class="pk-milestone-meta">
                                <span class="pk-badge-fee"><i class="fa fa-receipt"></i> S/ 10.00</span>
                                <span class="pk-badge-time"><i class="fa fa-tag"></i> Código: 31</span>
                            </div>
                        </div>
                        <div class="pk-milestone-content">
                            <p>
                                Necesaria para la <strong>Institución Educativa</strong> donde aplicarás tu trabajo de investigación. Se solicita <strong>con tu PTI ya aprobado (R.D.)</strong>.
                            </p>
                            <ol class="pk-subpasos">
                                <li class="pk-subpaso">
                                    <h5 class="pk-subpaso__titulo">Pago por carta de presentación</h5>
                                    <div class="pk-pago-box">
                                        <div class="pk-pago-box__header">
                                            <i class="fa fa-cash-register"></i>
                                            <span>Indica obligatoriamente al cajero en ventanilla de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong>:</span>
                                        </div>
                                        <div class="pk-pago-box__grid">
                                            <div class="pk-pago-field pk-pago-field--concepto">
                                                <span class="pk-pago-field__label"><i class="fa fa-tag text-primary"></i> 1. Concepto Exacto</span>
                                                <strong class="pk-pago-field__value">CARTA DE PRESENTACIÓN PARA INV</strong>
                                            </div>
                                            <div class="pk-pago-field pk-pago-field--codigo">
                                                <span class="pk-pago-field__label"><i class="fa fa-barcode"></i> 2. Código</span>
                                                <strong class="pk-pago-field__value">31</strong>
                                            </div>
                                            <div class="pk-pago-field pk-pago-field--monto">
                                                <span class="pk-pago-field__label"><i class="fa fa-money-bill-wave"></i> 3. Monto a Pagar</span>
                                                <strong class="pk-pago-field__value">S/ 10.00</strong>
                                            </div>
                                        </div>
                                        <div class="pk-pago-box__instrucciones">
                                            <p><i class="fa fa-building-columns text-muted me-1"></i> Tipo de pago: <strong>Pago Ordinario</strong> a nombre de <strong>Asociación Pukllasunchis - EESPP</strong>. Espera <strong>2 días hábiles</strong> para recibir tu boleta electrónica.</p>
                                        </div>
                                    </div>
                                </li>

                                <li class="pk-subpaso">
                                    <h5 class="pk-subpaso__titulo">Solicita la carta desde tu Intranet</h5>
                                    <p>
                                        Ingresa con tu <strong>correo institucional (@pukllavirtual.edu.pe)</strong>, indica la institución educativa y el nombre de su director(a), y adjunta tu boleta electrónica. Secretaría te responde en un plazo de <strong>3 días hábiles</strong>.
                                    </p>
                                    @auth
                                        @php
                                            $cartaAuth = auth()->user()->seguimientoTitulacion?->cartasAceptacion()->first();
                                        @endphp
                                        @if ($cartaAuth && $cartaAuth->estado === 'emitida')
                                            <div class="pk-milestone-result mb-3">
                                                <i class="fa fa-check-circle"></i>
                                                <span><strong>Tu Carta de Presentación ya fue aprobada.</strong> No necesitas volver a solicitarla.</span>
                                            </div>
                                            <a href="{{ route('mi-titulacion.carta') }}" class="pk-btn-intranet-cta">
                                                <i class="fa fa-file-check"></i>
                                                <span>Ver y descargar mi Carta</span>
                                            </a>
                                        @elseif ($cartaAuth && $cartaAuth->estado === 'enviada')
                                            <div class="pk-milestone-result mb-3" style="background:#eff6ff; border-left-color:#2563eb; color:#1e40af;">
                                                <i class="fa fa-paper-plane" style="color:#2563eb;"></i>
                                                <span><strong>Ya enviaste tu solicitud el {{ $cartaAuth->created_at->format('d/m/Y') }}</strong> (En revisión · Secretaría responde en hasta 3 días hábiles). No puedes volver a enviarla.</span>
                                            </div>
                                            <a href="{{ route('mi-titulacion.carta') }}" class="pk-btn-intranet-cta">
                                                <i class="fa fa-eye"></i>
                                                <span>Ver estado de mi solicitud</span>
                                            </a>
                                        @elseif ($cartaAuth && $cartaAuth->estado === 'observada')
                                            <div class="pk-milestone-notice mb-3">
                                                <i class="fa fa-exclamation-triangle"></i>
                                                <span><strong>Secretaría observó tu solicitud de carta.</strong> Ingresa para corregirla y enviarla de nuevo.</span>
                                            </div>
                                            <a href="{{ route('mi-titulacion.carta') }}" class="pk-btn-intranet-cta">
                                                <i class="fa fa-pen-to-square"></i>
                                                <span>Corregir y reenviar Carta</span>
                                            </a>
                                        @else
                                            <a href="{{ route('mi-titulacion.carta') }}" class="pk-btn-intranet-cta">
                                                <i class="fa fa-file-text"></i>
                                                <span>Solicitar Carta en mi Intranet</span>
                                            </a>
                                        @endif
                                    @else
                                        <button type="button" class="pk-btn-intranet-cta" data-bs-toggle="modal" data-bs-target="#modalCartaIntranet">
                                            <i class="fa fa-sign-in"></i>
                                            <span>Iniciar sesión en Intranet para solicitar</span>
                                        </button>
                                    @endauth
                                </li>
                            </ol>

                            <div class="pk-milestone-result">
                                <i class="fa fa-envelope-circle-check"></i>
                                <div>
                                    <strong>Respuesta:</strong> recibirás en tu correo institucional 2 documentos: la <strong>Carta de Presentación</strong>, que entregas al director(a) de la I.E., y el <strong>modelo de Carta de Aceptación</strong>, que la I.E. llena y firma. Esa carta de aceptación forma parte de tu expediente de titulación.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deck de Formatos y Guías Oficiales (Al final) -->
                <h3 class="mt-5 linea-debajo">Documentos y Formatos Oficiales</h3>
                <p class="text-muted" style="font-size: 14.5px;">Descarga la plantilla editable del PTI y las guías institucionales metodológicas y de redacción:</p>
                <div class="pk-downloads-deck mb-5">
                    <!-- Formato PTI -->
                    <a href="{{ asset('pdf/Plan-de-Trabajo-de-Investigacion-PTI.docx') }}" download="Plan-de-Trabajo-de-Investigacion-PTI.docx" class="pk-download-card">
                        <div class="pk-download-card__icon-wrapper">
                            <div class="pk-download-card__icon word">
                                <i class="fa fa-file-word"></i>
                            </div>
                            <span class="pk-download-card__tag">Word (.docx)</span>
                        </div>
                        <h5>Formato Oficial PTI</h5>
                        <p>Plantilla oficial editable para formular la propuesta de investigación.</p>
                        <span class="pk-download-card__btn">
                            <i class="fa fa-download"></i> Descargar Formato
                        </span>
                    </a>

                    <!-- Guía de Investigación -->
                    <a href="{{ asset('pdf/Guia-de-investigacion-2.pdf') }}" target="_blank" class="pk-download-card">
                        <div class="pk-download-card__icon-wrapper">
                            <div class="pk-download-card__icon pdf">
                                <i class="fa fa-file-pdf"></i>
                            </div>
                            <span class="pk-download-card__tag">PDF Oficial</span>
                        </div>
                        <h5>Guía de Investigación</h5>
                        <p>Lineamientos metodológicos y criterios de evaluación de la escuela.</p>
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
                        <p>Normas APA 7ma edición, directivas de citado y estilo editorial.</p>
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
                            <h3>Pagos Ordinarios en <span class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</span></h3>
                            <p>Exclusivo para trámites académicos y derechos del proceso de titulación.</p>
                        </div>
                    </div>

                    <div class="pk-caja-alert">
                        <i class="fa fa-triangle-exclamation text-warning"></i>
                        <span>Los pagos ordinarios <strong>SOLO SE REALIZAN EN VENTANILLAS</strong> de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> a nivel nacional.</span>
                    </div>

                    <div class="pk-caja-points">
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">1</div>
                            <p>Indica en ventanilla: <strong>PAGO ORDINARIO</strong> de la <strong>ASOCIACIÓN PUKLLASUNCHIS - EESPP</strong>.</p>
                        </div>
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">2</div>
                            <p>Indica los 3 datos obligatorios del paso que corresponda. <strong>Paso 1:</strong> APROBACIÓN DE PTI Y ASESOR | Código 10 | S/ 50.00. <strong>Paso 2:</strong> CARTA DE PRESENTACIÓN PARA INV | Código 31 | S/ 10.00.</p>
                        </div>
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">3</div>
                            <p>Brinda tu número de <strong>DNI</strong> y tus nombres completos para la emisión de la boleta electrónica.</p>
                        </div>
                        <div class="pk-caja-point-item">
                            <div class="pk-point-num">4</div>
                            <p>Espera <strong>2 días hábiles</strong> para recibir tu comprobante electrónico en el correo institucional antes de llenar el formulario.</p>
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

                <!-- Navegación guiada a la siguiente etapa -->
                <div class="pk-etapas-nav mt-5">
                    <a href="{{ route('tinvestigacion') }}" class="pk-etapas-nav-card pk-etapas-nav-next">
                        <div class="pk-etapas-nav-info">
                            <span class="pk-etapas-nav-badge">Siguiente Etapa de Titulación</span>
                            <h4 class="pk-etapas-nav-title">Fase 2: Trabajo de Investigación (Grado de Bachiller)</h4>
                            <p class="pk-etapas-nav-desc">Una vez aprobado tu Plan (PTI) y formalizado tu docente asesor/a, continúa con la redacción y dictamen del TI.</p>
                        </div>
                        <span class="pk-etapas-nav-btn">
                            <span>Continuar a Fase 2</span>
                            <i class="fa fa-arrow-right"></i>
                        </span>
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Modal informativo previo al login para la Solicitud de Aprobación del PTI --}}
    @php $tramitePti = \App\Services\Titulacion\TramitesExtraordinarios::tipo('aprobacion_pti'); @endphp
    <div class="modal fade" id="modalPtiIntranet" tabindex="-1" aria-labelledby="modalPtiIntranetLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 1rem 3rem rgba(0,0,0,0.25); overflow: hidden; font-family: 'Poppins', sans-serif;">
                <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #364651, #243038); padding: 1.25rem 1.5rem;">
                    <h5 class="modal-title d-flex align-items-center gap-2 mb-0" id="modalPtiIntranetLabel" style="font-size: 1.15rem; font-weight: 600; color: #fff;">
                        <i class="fa fa-file-signature" style="color: #cd9244;"></i> Solicitud de Aprobación del PTI
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <div class="mb-3">
                        <span style="display: inline-flex; width: 64px; height: 64px; border-radius: 50%; background: #fff8eb; align-items: center; justify-content: center; color: #cd9244; font-size: 28px;">
                            <i class="fa fa-id-card"></i>
                        </span>
                    </div>
                    <h5 class="font-weight-bold text-dark mb-2">Ingreso a la Intranet Institucional</h5>
                    <p class="text-muted mb-3" style="font-size: 15px; line-height: 24px;">
                        La <strong>Solicitud de Aprobación de Plan de Trabajo de Investigación y Asignación de Asesor</strong> se completa desde tu <strong>Intranet</strong>: ingresa con tu cuenta y, en «Tu proceso de titulación», pulsa <strong>«Solicitar aprobación del PTI»</strong>. Adjuntarás tu PTI (PDF o Word) y tu comprobante de pago.
                    </p>
                    <div class="alert alert-warning text-start mb-0 py-2 px-3" style="font-size: 14px; border-radius: 8px; border-left: 4px solid #cd9244; background-color: #fff9ed; color: #856404;">
                        <i class="fa fa-info-circle me-1"></i> Recuerda adjuntar tu <strong>boleta electrónica oficial</strong> de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> (Concepto: {{ $tramitePti['concepto_caja'] }} | Código: {{ $tramitePti['codigo'] }} | Monto: {{ \App\Services\Titulacion\TramitesExtraordinarios::monto($tramitePti) }}), no el voucher impreso de ventanilla.
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light p-3 justify-content-center">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal" style="border-radius: 8px; font-size: 14px;">Cerrar</button>
                    <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="pk-btn-intranet-cta">
                        <i class="fa fa-sign-in"></i>
                        <span>Ir al Login de la Intranet</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal informativo previo al login para la Carta de Aplicación --}}
    <div class="modal fade" id="modalCartaIntranet" tabindex="-1" aria-labelledby="modalCartaIntranetLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 1rem 3rem rgba(0,0,0,0.25); overflow: hidden; font-family: 'Poppins', sans-serif;">
                <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #364651, #243038); padding: 1.25rem 1.5rem;">
                    <h5 class="modal-title d-flex align-items-center gap-2 mb-0" id="modalCartaIntranetLabel" style="font-size: 1.15rem; font-weight: 600; color: #fff;">
                        <i class="fa fa-envelope-open-text" style="color: #cd9244;"></i> Solicitud de Carta de Presentación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <div class="mb-3">
                        <span style="display: inline-flex; width: 64px; height: 64px; border-radius: 50%; background: #fff8eb; align-items: center; justify-content: center; color: #cd9244; font-size: 28px;">
                            <i class="fa fa-id-card"></i>
                        </span>
                    </div>
                    <h5 class="font-weight-bold text-dark mb-2">Ingreso a la Intranet Institucional</h5>
                    <p class="text-muted mb-3" style="font-size: 15px; line-height: 24px;">
                        El <strong>Formulario de Carta de Presentación</strong> debe ser completado exclusivamente desde tu <strong>Intranet</strong> utilizando tu <strong>correo institucional (@pukllavirtual.edu.pe)</strong>.
                    </p>
                    <div class="alert alert-warning text-start mb-0 py-2 px-3" style="font-size: 14px; border-radius: 8px; border-left: 4px solid #cd9244; background-color: #fff9ed; color: #856404;">
                        <i class="fa fa-info-circle me-1"></i> Recuerda adjuntar tu <strong>boleta electrónica oficial</strong> de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> (Concepto: Carta de presentación para INV | Código: 31 | Monto: S/ 10.00), no el voucher impreso de ventanilla.
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light p-3 justify-content-center">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal" style="border-radius: 8px; font-size: 14px;">
                        Cerrar
                    </button>
                    <a href="{{ route('mi-titulacion.carta') }}" class="pk-btn-intranet-cta">
                        <i class="fa fa-sign-in"></i>
                        <span>Ir al Login de la Intranet</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
