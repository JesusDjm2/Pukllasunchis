{{-- Solicitud de asignación de fecha y hora de sustentación de Tesis (cód. 21) desde la intranet del tesista. --}}
@extends($layout)
@section('titulo', 'Fecha de sustentación de Tesis')
@section('contenido')
@include('alumnos.partials.ui')
@php
    use App\Models\Titulacion\Solicitud;
    $v = fn ($campo) => old($campo, $valores[$campo] ?? '');
    $estado = $ultima?->estado;
    [$codigo, $monto, $concepto] = Solicitud::PAGO_FECHA_SUSTENTACION;
    $reenvioHabilitado = \App\Services\Titulacion\ReenvioSolicitud::habilitado($ultima);
    $formAbierto = $habilitado && (! $ultima || $estado === 'observada' || $reenvioHabilitado);
    $formPlegado = false;
@endphp

<div class="al-ui cr">
    <a href="{{ $volver }}#titulacion" class="cr-volver"><i class="fas fa-arrow-left fa-xs mr-1"></i>Volver a mi proceso de titulación</a>

    <section class="al-hero cr-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <span class="al-kicker">Proceso de titulación · Licenciatura · Código {{ $codigo }}</span>
                <h1>Solicitud de Fecha de Sustentación de Tesis</h1>
                <p class="al-hero-sub"><strong>Señor: Richard Suárez Sánchez</strong> · Director de la Escuela de Educación Superior Pedagógica Pukllasunchis. Derecho de trámite: S/ {{ number_format($monto, 2) }}.</p>
            </div>
            @if ($ultima)
                @php [$cl, $ic, $tx] = match ($estado) {
                    'recibida' => ['is-info', 'fa-hourglass-half', 'En revisión'],
                    'observada' => ['is-warn', 'fa-exclamation-circle', 'Observada'],
                    'atendida' => ['is-ok', 'fa-check-circle', 'Fecha asignada'],
                    default => ['is-muted', 'fa-check', 'Atendida'],
                }; @endphp
                <span class="al-badge {{ $cl }} cr-hero-estado"><i class="fas {{ $ic }}"></i> {{ $tx }}</span>
            @endif
        </div>
    </section>

    @include('titulacion._aviso_atencion')
    @if (session('success'))<div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>@endif
    @if (session('error'))<div class="al-aviso is-mal"><i class="fas fa-times-circle"></i><div>{{ session('error') }}</div></div>@endif

    @if (! $habilitado)
        <div class="al-aviso is-warn">
            <i class="fas fa-lock"></i>
            <div><strong>Primero necesitas aprobar los dictámenes de tu Tesis</strong> (Dictamen 1 y Dictamen 2) para solicitar tu fecha y hora de sustentación.</div>
        </div>
    @endif

    {{-- ── Última solicitud ── --}}
    @if ($ultima && $estado !== 'observada')
        <div class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas {{ $estado === 'recibida' ? 'fa-inbox' : 'fa-calendar-check' }}"></i></span>
                <div>
                    <h2>{{ $estado === 'recibida' ? 'Tu solicitud está en revisión' : 'Fecha y hora de sustentación asignada' }}</h2>
                    <p>Enviada el {{ $ultima->created_at->format('d/m/Y') }}@if ($ultima->atendido_en && $estado === 'atendida') · respondida el {{ $ultima->atendido_en->format('d/m/Y') }}@endif</p>
                </div>
            </div>
            <div class="al-card-cuerpo">
                @if ($estado === 'recibida')
                    <div class="al-aviso is-info mb-3"><i class="fas fa-info-circle"></i><div>Secretaría y el Área de Investigación revisarán tu solicitud y te asignarán la fecha y hora de sustentación.</div></div>
                @elseif ($estado === 'atendida')
                    <div class="al-aviso is-ok mb-3">
                        <i class="fas fa-calendar-check"></i>
                        <div>
                            <strong>Sustentación programada</strong>
                            @if ($ultima->datos['fecha_sustentacion'] ?? null)
                                para el <strong>{{ \Carbon\Carbon::parse($ultima->datos['fecha_sustentacion'])->format('d/m/Y') }}</strong>
                            @endif
                            @if ($ultima->datos['hora_sustentacion'] ?? null)
                                a las <strong>{{ $ultima->datos['hora_sustentacion'] }}</strong>
                            @endif
                            .
                        </div>
                    </div>
                @endif
                @if ($ultima->observacion)
                    <div class="al-aviso is-info mb-3"><i class="fas fa-comment-dots"></i><div class="cr-mensaje"><strong>Mensaje:</strong><br>{{ $ultima->observacion }}</div></div>
                @endif
                <dl class="al-datos">
                    <div class="al-dato cr-dato-ancho"><dt>Grupo de Investigación</dt><dd>{{ implode('; ', $ultima->nombresIntegrantes()) }}</dd></div>
                    <div class="al-dato cr-dato-ancho"><dt>Tesis</dt><dd>“{{ $ultima->titulo }}”</dd></div>
                    @if ($ultima->datos['titulo_optar'] ?? null)<div class="al-dato cr-dato-ancho"><dt>Título a optar</dt><dd>{{ $ultima->datos['titulo_optar'] }}</dd></div>@endif
                    @if ($ultima->numero_boleta)<div class="al-dato"><dt>Boleta electrónica</dt><dd>{{ $ultima->numero_boleta }}</dd></div>@endif
                </dl>
            </div>
        </div>
    @endif

    {{-- ── Formulario ── --}}
    @if ($formAbierto)
        @if ($estado === 'observada')
            <div class="al-aviso is-warn"><i class="fas fa-exclamation-triangle"></i><div><strong>Tu solicitud fue observada:</strong> {{ $ultima->observacion }}<br><span class="cr-suave">Corrige lo indicado y envíala de nuevo (los archivos deben adjuntarse otra vez).</span></div></div>
        @endif
        @if ($errors->any())
            <div class="al-aviso is-mal"><i class="fas fa-times-circle"></i><div><strong>Revisa el formulario:</strong><ul class="mb-0 pl-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif

        <form method="POST" action="{{ route('mi-titulacion.fecha-sustentacion.enviar') }}" enctype="multipart/form-data" class="al-form" id="fsForm" novalidate>
            @csrf

            {{-- 1. Grupo de Investigación y Formación --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">1</span><div><h2>Grupo de Investigación</h2><p>Integrantes registrados en tu grupo de investigación.</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="cr-correo"><i class="fas fa-envelope"></i><div><span>Correo electrónico</span><strong>{{ $user->email }}</strong></div></div>
                    <ul class="mb-3 pl-3">
                        @foreach ($tesistas as $t)<li>{{ \App\Http\Controllers\Titulacion\MiSolicitudPtiController::nombre($t) }}@if ($t->id === $user->id) <span class="cr-suave">(tú)</span>@endif</li>@endforeach
                    </ul>
                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Número de celular <span class="cr-req">*</span>
                            <input type="text" name="celulares" class="al-campo @error('celulares') is-invalid @enderror" value="{{ $v('celulares') }}" required maxlength="200" placeholder="Ej.: 984 123 456 · 974 654 321">
                        </label>
                        <label>
                            Egresado del Programa de Estudios <span class="cr-req">*</span>
                            <select name="programa_estudios" class="al-campo @error('programa_estudios') is-invalid @enderror" required>
                                <option value="">— Selecciona —</option>
                                @foreach (Solicitud::PROGRAMAS_ESTUDIOS as $prog)
                                    <option value="{{ $prog }}" @selected($v('programa_estudios') === $prog)>{{ $prog }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Modalidad de Formación <span class="cr-req">*</span>
                            <select name="modalidad" class="al-campo @error('modalidad') is-invalid @enderror" required>
                                @foreach (Solicitud::MODALIDADES_FORMACION as $claveMod => $nombreMod)
                                    <option value="{{ $claveMod }}" @selected($v('modalidad') === $claveMod)>{{ $nombreMod }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </div>
            </div>

            {{-- 2. Solicitud --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">2</span><div><h2>Solicitud</h2><p>Es grato dirigirme a usted para solicitarle se me asigne fecha y hora para la sustentación de tesis titulada:</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Título de la Tesis <span class="cr-req">*</span>
                            <textarea name="titulo" rows="3" class="al-campo @error('titulo') is-invalid @enderror" required maxlength="1000">{{ $v('titulo') }}</textarea>
                        </label>
                    </div>
                    <fieldset class="cr-grupo-opc mt-2">
                        <legend>Con el fin de optar Título de: <span class="cr-req">*</span></legend>
                        <div class="cr-opciones">
                            @foreach (Solicitud::TITULOS_LICENCIATURA as $titOptar)
                                <label class="cr-opcion">
                                    <input type="radio" name="titulo_optar" value="{{ $titOptar }}" @checked($v('titulo_optar') === $titOptar) required>
                                    <span><i class="fas fa-graduation-cap"></i><span>{{ $titOptar }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        @error('titulo_optar')<div class="cr-error">{{ $message }}</div>@enderror
                    </fieldset>
                    <p class="cr-ayuda mb-0 mt-2">Para este fin remito a su despacho todos los requisitos necesarios para este proceso. Es propicia la ocasión para reiterarle mi estima y consideración personal.</p>
                </div>
            </div>

            {{-- 3. Anexos y Declaración --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">3</span><div><h2>Anexos y declaración</h2><p>Adjunta los 6 anexos requeridos para programar tu sustentación de Tesis.</p></div></div>
                <div class="al-card-cuerpo">
                    {{-- Anexo 1: Dictámenes PDF --}}
                    <label class="cr-archivo js-fs-archivo @error('dictamenes') is-invalid @enderror" data-max="10">
                        <input type="file" name="dictamenes" accept=".pdf,application/pdf" required>
                        <span class="cr-archivo-icono"><i class="fas fa-file-pdf"></i></span>
                        <span class="cr-archivo-texto">
                            <strong>Anexo 1: Dictámenes de Tesis apta en formato PDF <span class="cr-req">*</span></strong>
                            <small class="js-fs-nombre">Sube 1 archivo compatible: PDF (máx. 1 MB recomendado).</small>
                        </span>
                    </label>
                    @error('dictamenes')<div class="cr-error">{{ $message }}</div>@enderror

                    {{-- Anexo 2: Link de Tesis Google Docs --}}
                    <div class="al-form-grid mt-3">
                        <label class="al-form-ancho">
                            Anexo 2: Link de Tesis en formato Documento Google <span class="cr-req">*</span>
                            <input type="url" name="link_tesis" class="al-campo @error('link_tesis') is-invalid @enderror" value="{{ $v('link_tesis') }}" required maxlength="1000" placeholder="https://docs.google.com/document/d/...">
                            <span class="cr-ayuda">
                                <i class="fas fa-link mr-1"></i>Este enlace se jala automáticamente de tu <strong>Revisión de Originalidad (Turnitin)</strong> y debe corresponder al mismo documento. Configúralo dando permiso de <strong>Editor</strong> al correo <strong>{{ Solicitud::CORREO_INVESTIGACION_DOCS }}</strong>.
                            </span>
                        </label>
                    </div>
                    @include('titulacion._alerta_enlace_abierto', ['espacio' => 'mt-2 mb-2'])
                    @error('link_tesis')<div class="cr-error">{{ $message }}</div>@enderror

                    {{-- Guía + Anexo 3: Diapositivas (archivo PPT/PDF o enlace) --}}
                    <div class="al-aviso is-info mt-3 mb-2 py-2">
                        <i class="fas fa-chalkboard"></i>
                        <div class="small">
                            <strong>Guía para diapositivas:</strong> En este enlace puedes encontrar una guía referencial para realizar tus diapositivas:
                            <a href="{{ Solicitud::GUIA_DIAPOSITIVAS_TI }}" target="_blank" rel="noopener"><u>Guía para Diapositivas Tesis</u></a>.
                        </div>
                    </div>
                    <label class="cr-archivo js-fs-archivo @error('diapositivas') is-invalid @enderror" data-max="50">
                        <input type="file" name="diapositivas" id="fsDiapositivasFile" accept=".pdf,.ppt,.pptx,application/pdf,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation">
                        <span class="cr-archivo-icono"><i class="fas fa-file-powerpoint"></i></span>
                        <span class="cr-archivo-texto">
                            <strong>Anexo 3: Diapositivas para sustentación de Tesis (subir PPT / PDF)</strong>
                            <small class="js-fs-nombre">Sube 1 archivo (.ppt, .pptx o .pdf) <u>o pega abajo el enlace de tus diapositivas</u>.</small>
                        </span>
                    </label>
                    @error('diapositivas')<div class="cr-error">{{ $message }}</div>@enderror
                    <div class="al-form-grid mt-2">
                        <label class="al-form-ancho">
                            O enlace de tus diapositivas (Google Slides / Canva / Drive)
                            <input type="url" name="link_diapositivas" id="fsDiapositivasLink" class="al-campo @error('link_diapositivas') is-invalid @enderror" value="{{ $v('link_diapositivas') }}" maxlength="1000" placeholder="https://docs.google.com/presentation/d/... (opcional si subes archivo)">
                        </label>
                    </div>
                    @error('link_diapositivas')<div class="cr-error">{{ $message }}</div>@enderror

                    {{-- Anexo 4: Carpeta Drive Evidencias --}}
                    <div class="al-aviso is-info mt-3 mb-2 py-2" style="align-items: flex-start;">
                        <i class="fab fa-google-drive mt-1"></i>
                        <div class="small" style="line-height: 1.45;">
                            <strong>Anexo 4 — Evidencias de campo:</strong> Crea una primera carpeta con el nombre de los integrantes de tu grupo en orden alfabético dentro de:
                            <a href="{{ Solicitud::DRIVE_EVIDENCIAS_TESIS }}" target="_blank" rel="noopener"><u>Abrir carpeta de Evidencias (Google Drive)</u></a>.
                            <br>Sube allí audios, videos, fotografías, transcripciones, instrumentos aplicados y registros documentales (sin necesidad de editar). Luego pega el enlace de tu carpeta abajo. <strong>Sin este enlace, tu trámite quedará pendiente.</strong>
                        </div>
                    </div>
                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Enlace de tu carpeta de Evidencias de campo (Anexo 4) <span class="cr-req">*</span>
                            <input type="url" name="link_evidencias" class="al-campo @error('link_evidencias') is-invalid @enderror" value="{{ $v('link_evidencias') }}" required maxlength="1000" placeholder="https://drive.google.com/drive/folders/...">
                        </label>
                    </div>
                    @error('link_evidencias')<div class="cr-error">{{ $message }}</div>@enderror

                    {{-- Anexo 5: Carpeta Drive Producto Final --}}
                    <div class="al-aviso is-info mt-3 mb-2 py-2" style="align-items: flex-start;">
                        <i class="fab fa-google-drive mt-1"></i>
                        <div class="small" style="line-height: 1.45;">
                            <strong>Anexo 5 — Producto final de investigación:</strong> Crea una segunda carpeta con el nombre de los integrantes de tu grupo en orden alfabético dentro de:
                            <a href="{{ Solicitud::DRIVE_PRODUCTO_TESIS }}" target="_blank" rel="noopener"><u>Abrir carpeta de Producto Final (Google Drive)</u></a>.
                            <br>Sube allí el producto final (cancionero, cuadernillo pedagógico, guía didáctica, módulo, cuento, manual, propuesta de intervención, etc.) y pega el enlace de tu carpeta abajo. <strong>Sin este enlace, tu trámite quedará pendiente.</strong>
                        </div>
                    </div>
                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Enlace de tu carpeta de Producto final (Anexo 5) <span class="cr-req">*</span>
                            <input type="url" name="link_producto" class="al-campo @error('link_producto') is-invalid @enderror" value="{{ $v('link_producto') }}" required maxlength="1000" placeholder="https://drive.google.com/drive/folders/...">
                        </label>
                    </div>
                    @error('link_producto')<div class="cr-error">{{ $message }}</div>@enderror

                    {{-- Constancia de inscripción de Bachiller en SUNEDU --}}
                    <div class="al-aviso is-info mt-3 mb-2 py-2" style="align-items: flex-start;">
                        <i class="fas fa-certificate mt-1"></i>
                        <div class="small" style="line-height: 1.45;">
                            <strong>Constancia de inscripción de Bachiller en SUNEDU:</strong> Consulta tu grado en
                            <a href="https://enlinea.sunedu.gob.pe/" target="_blank" rel="noopener"><u>https://enlinea.sunedu.gob.pe/</u></a>,
                            toma una captura de pantalla de la consulta o descarga tu constancia y adjúntala abajo en imagen (JPG/PNG) o PDF.
                        </div>
                    </div>
                    <label class="cr-archivo js-fs-archivo @error('constancia_sunedu') is-invalid @enderror" data-max="10">
                        <input type="file" name="constancia_sunedu" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                        <span class="cr-archivo-icono"><i class="fas fa-id-badge"></i></span>
                        <span class="cr-archivo-texto">
                            <strong>Constancia de inscripción de Bachiller en SUNEDU <span class="cr-req">*</span></strong>
                            <small class="js-fs-nombre">Captura o constancia en PDF, JPG o PNG (máx. 10 MB).</small>
                        </span>
                    </label>
                    @error('constancia_sunedu')<div class="cr-error">{{ $message }}</div>@enderror

                    {{-- Fotografías condicionales (solo integrantes sin foto en el sistema) --}}
                    @if ($tesistasSinFoto->isNotEmpty())
                        <div class="cr-subtitulo mt-4">
                            <strong>Fotografía de integrante(s) sin foto registrada <span class="cr-req">*</span></strong>
                            <span class="cr-ayuda">Fondo blanco, mirando de frente y con terno. JPG o PNG de hasta 5 MB.</span>
                        </div>
                        <div class="al-aviso is-info mb-2 py-2" style="align-items: center;">
                            <img src="{{ asset('img/titulacion/ejemplo-foto-carne.png') }}" alt="Ejemplo de fotografía"
                                style="width: 44px; height: 54px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(15,23,42,.15); background: #fff; flex-shrink: 0;">
                            <div class="small">
                                <strong>Requisito de fotografía:</strong> Debe ser tomada con <strong>fondo blanco</strong>, <strong>mirando de frente</strong> y <strong>con terno</strong> (ver ejemplo).
                            </div>
                        </div>
                        <div class="rt-fotos-form mb-3">
                            @foreach ($tesistasSinFoto as $t)
                                <label class="cr-archivo js-fs-archivo @error('fotos.'.$t->id) is-invalid @enderror" data-max="5">
                                    <input type="file" name="fotos[{{ $t->id }}]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                                    <span class="cr-archivo-icono"><i class="fas fa-portrait"></i></span>
                                    <span class="cr-archivo-texto"><strong>{{ \App\Http\Controllers\Titulacion\MiSolicitudPtiController::nombre($t) }}</strong><small class="js-fs-nombre">Elegir foto</small></span>
                                </label>
                            @endforeach
                        </div>
                        @error('fotos')<div class="cr-error">{{ $message }}</div>@enderror
                        @error('fotos.*')<div class="cr-error">{{ $message }}</div>@enderror
                    @endif

                    {{-- Anexo 6: Boleta única + Comprobante de pago --}}
                    @if (! empty($exoneradoBeca))
                        @include('titulacion._aviso_beca_exonerado', ['espacio' => 'mt-3'])
                    @else
                        <div class="al-form-grid mt-3">
                            <label class="al-form-ancho">
                                Número de boleta electrónica <span class="cr-req">*</span>
                                <button type="button" class="btn btn-link btn-sm p-0 ml-2" data-toggle="modal" data-target="#modalEjemploBoletaSust"><u>Ver ejemplo de boleta</u></button>
                                <input type="text" name="numero_boleta" class="al-campo @error('numero_boleta') is-invalid @enderror" value="{{ $v('numero_boleta') }}" required maxlength="40" placeholder="Ej.: B001-0012345">
                                <span class="cr-ayuda">Cód. {{ $codigo }} · S/ {{ number_format($monto, 2) }} ({{ $concepto }}). Solo se admite una boleta electrónica única por trámite.</span>
                            </label>
                        </div>
                        @error('numero_boleta')<div class="cr-error">{{ $message }}</div>@enderror

                        <label class="cr-archivo js-fs-archivo mt-2 @error('comprobantes') is-invalid @enderror @error('comprobantes.*') is-invalid @enderror" data-max="10" data-varios="5">
                            <input type="file" name="comprobantes[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple required>
                            <span class="cr-archivo-icono"><i class="fas fa-file-invoice-dollar"></i></span>
                            <span class="cr-archivo-texto">
                                <strong>Anexo 6: Comprobante de pago por derecho de sustentación de Tesis <span class="cr-req">*</span></strong>
                                <small class="js-fs-nombre">Sube hasta 5 archivos compatibles: PDF o imagen (JPG, PNG).</small>
                            </span>
                        </label>
                        @error('comprobantes')<div class="cr-error">{{ $message }}</div>@enderror
                        @error('comprobantes.*')<div class="cr-error">{{ $message }}</div>@enderror
                    @endif

                    <label class="cr-declaracion mt-3 @error('declaracion') is-invalid @enderror">
                        <input type="checkbox" name="declaracion" value="1" @checked(old('declaracion')) required>
                        <span><strong>Declaración de veracidad.</strong> Declaro bajo juramento que la información registrada expresa la verdad.</span>
                    </label>
                    @error('declaracion')<div class="cr-error">{{ $message }}</div>@enderror
                </div>
                <div class="al-form-pie">
                    <a href="{{ $volver }}#titulacion" class="al-btn al-btn-borde">Cancelar</a>
                    <button type="submit" class="al-btn al-btn-oro" id="fsEnviar"><i class="fas fa-paper-plane"></i> Enviar solicitud</button>
                </div>
            </div>
        </form>
    @endif
</div>

{{-- Modal ejemplo de boleta electrónica --}}
<div class="modal fade" id="modalEjemploBoletaSust" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ejemplo de Boleta Electrónica</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
            </div>
            <div class="modal-body text-center">
                <img src="{{ asset('img/novedades/Foto-voucher-2024-II-2.webp') }}" alt="Ejemplo de boleta electrónica" class="img-fluid rounded">
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('fsForm');
    if (!form) return;
    document.querySelectorAll('.js-fs-archivo').forEach(function (caja) {
        var input = caja.querySelector('input'), nombre = caja.querySelector('.js-fs-nombre'), inicial = nombre.innerHTML;
        var max = +caja.dataset.max, varios = +(caja.dataset.varios || 1);
        input.addEventListener('change', function () {
            var fs = Array.prototype.slice.call(input.files);
            var pesado = fs.filter(function (f) { return f.size > max * 1048576; })[0];
            if (pesado || fs.length > varios) {
                input.value = ''; caja.classList.remove('is-cargado'); caja.classList.add('is-invalid');
                nombre.innerHTML = pesado ? '<strong>' + pesado.name + ' pesa ' + (pesado.size / 1048576).toFixed(1) + ' MB: supera el máximo.</strong>' : '<strong>Puedes adjuntar hasta ' + varios + ' archivos.</strong>';
                return;
            }
            caja.classList.remove('is-invalid'); caja.classList.toggle('is-cargado', fs.length > 0);
            nombre.textContent = fs.map(function (f) { return f.name + ' · ' + (f.size / 1048576).toFixed(2) + ' MB'; }).join(' | ');
            if (!fs.length) nombre.innerHTML = inicial;
        });
    });
    setInterval(function () { fetch(@json(route('ping.sesion')), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(function () {}); }, 10 * 60 * 1000);
    form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); return; }
        var b = document.getElementById('fsEnviar'); b.disabled = true; b.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Enviando…';
    });
})();
</script>
@endsection
