{{-- Revisión del Trabajo de Investigación por el asesor/a (cód. 15), desde la intranet del tesista
     (MiSolicitudRevisionTiController). Arriba, la última solicitud (en revisión, con el Informe de TI apto o las
     observaciones del asesor/a, u observada); abajo, el formulario. Mismas preguntas que el formulario de Google, sin
     el anexo de Tesis; los tesistas son el grupo que conoce el sistema y cada uno adjunta su foto.
     Diseño de las solicitudes del estudiante (clases cr-* y al-* de css/pk-ui.css). --}}
@extends($layout)
@section('titulo', 'Revisión del TI por asesor/a')
@section('contenido')
@include('alumnos.partials.ui')
@php
    use App\Models\Titulacion\Solicitud;
    use App\Http\Controllers\Titulacion\MiSolicitudPtiController as Pti;
    $v = fn ($campo) => old($campo, $valores[$campo] ?? '');
    $estado = $ultima?->estado;
    $resultado = $ultima?->resultadoTi();
    [$codigo, $monto, $concepto] = Solicitud::PAGO_REVISION_TI;
    // Formulario abierto: primera vez, observada o con observaciones del asesor. Plegado: ya hay un informe apto o
    // una revisión atendida fuera del sistema. Oculto: con una revisión en curso.
    $reenvioHabilitado = \App\Services\Titulacion\ReenvioSolicitud::habilitado($ultima);
    $formAbierto = $tiAbierto && (! $ultima || $estado === 'observada' || $resultado === 'observado' || $reenvioHabilitado);
    $formPlegado = $tiAbierto && $ultima && $estado === 'atendida' && ! $formAbierto;
@endphp

<div class="al-ui cr">
    <a href="{{ $volver }}#titulacion" class="cr-volver"><i class="fas fa-arrow-left fa-xs mr-1"></i>Volver a mi proceso de titulación</a>

    <section class="al-hero cr-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <span class="al-kicker">Proceso de titulación · Trabajo de Investigación</span>
                <h1>Revisión del TI por asesor/a</h1>
                <p class="al-hero-sub">Solicita al Director que tu asesor/a revise tu Trabajo de Investigación. Como resultado recibirás el <strong>Informe de TI apto</strong> (o las observaciones de tu asesor/a) en un plazo no mayor a {{ Solicitud::DIAS_REVISION_TI }} días hábiles.</p>
            </div>
            @if ($ultima)
                @php [$cl, $ic, $tx] = match (true) {
                    $estado === 'recibida' => ['is-info', 'fa-hourglass-half', 'En revisión'],
                    $estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Observada'],
                    $resultado === 'apto' => ['is-ok', 'fa-check-circle', 'TI apto'],
                    $resultado === 'observado' => ['is-warn', 'fa-clipboard-list', 'Con observaciones'],
                    default => ['is-muted', 'fa-check', 'Atendida'],
                }; @endphp
                <span class="al-badge {{ $cl }} cr-hero-estado"><i class="fas {{ $ic }}"></i> {{ $tx }}</span>
            @endif
        </div>
    </section>

    @include('titulacion._aviso_atencion')
    @if (session('success'))<div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>@endif
    @if (session('error'))<div class="al-aviso is-mal"><i class="fas fa-times-circle"></i><div>{{ session('error') }}</div></div>@endif

    @unless ($tiAbierto)
        <div class="al-aviso is-warn"><i class="fas fa-lock"></i><div><strong>Todavía no puedes solicitar esta revisión.</strong> El Trabajo de Investigación se abre cuando Secretaría aprueba tu Carta de presentación para la Institución Educativa.
            <a href="{{ route('mi-titulacion.carta') }}">Ver mi carta de presentación</a></div></div>
    @endunless

    {{-- ── Última solicitud ── --}}
    @if ($ultima && $estado !== 'observada')
        <div class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas {{ $estado === 'recibida' ? 'fa-inbox' : 'fa-user-check' }}"></i></span>
                <div>
                    <h2>{{ $estado === 'recibida' ? 'Tu revisión está en curso' : ($resultado ? 'Respuesta de tu asesor/a' : 'Tu última revisión') }}</h2>
                    <p>{{ Solicitud::REVISIONES[$ultima->datos['revision'] ?? ''] ?? 'Revisión' }} · enviada el {{ $ultima->created_at->format('d/m/Y') }}{{ $ultima->origen === 'formulario' ? ' (formulario de Google)' : '' }}@if ($ultima->atendido_en && $estado === 'atendida') · respondida el {{ $ultima->atendido_en->format('d/m/Y') }}@endif</p>
                </div>
                @if ($inf = $ultima->urls('informe')[0] ?? null)
                    <div class="al-card-cab-extra"><a href="{{ $inf }}" target="_blank" rel="noopener" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-file-pdf"></i> {{ $resultado === 'apto' ? 'Ver Informe de TI apto' : 'Ver observaciones' }}</a></div>
                @endif
            </div>
            <div class="al-card-cuerpo">
                @if ($estado === 'recibida')
                    <div class="al-aviso is-info mb-3"><i class="fas fa-info-circle"></i><div>Tu asesor/a revisará tu Trabajo de Investigación. Recibirás la respuesta a más tardar el <strong>{{ $ultima->fechaLimite()->format('d/m/Y') }}</strong>; te avisaremos en la campanita.</div></div>
                @elseif ($resultado === 'apto')
                    <div class="al-aviso is-ok mb-3"><i class="fas fa-check-circle"></i><div><strong>Tu Trabajo de Investigación está apto.</strong> Con este informe ya puedes solicitar la fecha de exposición de tu TI.</div></div>
                @elseif ($resultado === 'observado')
                    <div class="al-aviso is-warn mb-3"><i class="fas fa-clipboard-list"></i><div><strong>Tu asesor/a envió observaciones.</strong> Revísalas, corrige tu Trabajo de Investigación y solicita abajo la <strong>segunda revisión con observaciones levantadas</strong>.</div></div>
                @else
                    <div class="al-aviso is-info mb-3"><i class="fas fa-envelope"></i><div>Esta revisión se atendió fuera del sistema: el informe se te envió a tu correo institucional.</div></div>
                @endif
                @if ($ultima->observacion)<div class="al-aviso is-ok mb-3"><i class="fas fa-comment-dots"></i><div class="cr-mensaje"><strong>Mensaje del Área de Investigación:</strong><br>{{ $ultima->observacion }}</div></div>@endif
                <dl class="al-datos">
                    <div class="al-dato cr-dato-ancho"><dt>Tesistas</dt><dd>{{ implode('; ', $ultima->nombresIntegrantes()) }}</dd></div>
                    <div class="al-dato cr-dato-ancho"><dt>Trabajo de Investigación</dt><dd>“{{ $ultima->titulo }}”</dd></div>
                </dl>
            </div>
        </div>
    @endif

    {{-- ── Formulario ── --}}
    @if ($formAbierto || $formPlegado)
        @if ($estado === 'observada')
            <div class="al-aviso is-warn"><i class="fas fa-exclamation-triangle"></i><div><strong>El Área de Investigación observó tu solicitud:</strong> {{ $ultima->observacion }}<br><span class="cr-suave">Corrige lo indicado y envíala de nuevo; tus datos ya están escritos (los archivos debes adjuntarlos otra vez).</span></div></div>
        @endif
        @if ($errors->any())
            <div class="al-aviso is-mal"><i class="fas fa-times-circle"></i><div><strong>Revisa el formulario:</strong><ul class="mb-0 pl-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif

        @if ($formPlegado)<details class="mb-3" @if ($errors->any()) open @endif><summary class="al-btn al-btn-borde mb-3 cr-plegado"><i class="fas fa-plus"></i> Solicitar otra revisión</summary>@endif

        <form method="POST" action="{{ route('mi-titulacion.revision-ti.enviar') }}" enctype="multipart/form-data" class="al-form" id="rtForm" novalidate>
            @csrf
            {{-- 1. Tesistas --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">1</span><div><h2>Datos de los tesistas</h2><p>Señor Director de la Escuela de Educación Superior Pedagógica Pukllasunchis: tu grupo de investigación según el sistema.</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="cr-correo"><i class="fas fa-envelope"></i><div><span>Correo electrónico</span><strong>{{ $user->email }}</strong></div></div>
                    <ul class="mb-3 pl-3">
                        @foreach ($tesistas as $t)<li>{{ Pti::nombre($t) }}@if ($t->id === $user->id) <span class="cr-suave">(tú)</span>@endif</li>@endforeach
                    </ul>
                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Números de celular de los tesistas <span class="cr-req">*</span>
                            <input type="text" name="celulares" class="al-campo @error('celulares') is-invalid @enderror" value="{{ $v('celulares') }}" required maxlength="200" placeholder="Ej.: 984 123 456 · 974 654 321">
                        </label>
                        <label class="al-form-ancho">
                            Domicilio actual <span class="cr-req">*</span>
                            <input type="text" name="domicilio" class="al-campo @error('domicilio') is-invalid @enderror" value="{{ $v('domicilio') }}" required maxlength="300" placeholder="Calle y número o barrio y lote / comunidad / distrito / provincia / departamento">
                        </label>
                    </div>
                    <div class="cr-ayuda mt-2"><i class="fas fa-info-circle mr-1"></i>Si tu grupo no es correcto, avísanos desde «¿Algún dato no coincide?» en tu proceso de titulación.</div>
                </div>
            </div>

            {{-- 2. Solicitud --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">2</span><div><h2>Solicitud</h2><p>Con el debido respeto me presento y solicito la revisión del Trabajo de Investigación titulado:</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Título del Trabajo de Investigación <span class="cr-req">*</span>
                            <textarea name="titulo" rows="3" class="al-campo @error('titulo') is-invalid @enderror" required maxlength="1000">{{ $v('titulo') }}</textarea>
                            <span class="cr-ayuda">Lo tomamos de tu proceso; corrígelo si cambió.</span>
                        </label>
                    </div>
                    <fieldset class="cr-grupo-opc mt-2">
                        <legend>¿Qué revisión solicitas? <span class="cr-req">*</span></legend>
                        <div class="cr-opciones">
                            @foreach (Solicitud::REVISIONES as $clave => $nombre)
                                <label class="cr-opcion">
                                    <input type="radio" name="revision" value="{{ $clave }}" @checked($v('revision') === $clave) required>
                                    <span><i class="fas {{ $clave === 'primera' ? 'fa-file-alt' : 'fa-redo-alt' }}"></i><span>{{ $nombre }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        @error('revision')<div class="cr-error">{{ $message }}</div>@enderror
                    </fieldset>
                </div>
            </div>

            {{-- 3. Anexos --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">3</span><div><h2>Anexos</h2><p>Remito a su despacho el enlace editable de mi Trabajo de Investigación y los documentos requeridos.</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="al-form-grid mb-3">
                        <label class="al-form-ancho">
                            Anexo 1: Enlace del Trabajo de Investigación (editable) <span class="cr-req">*</span>
                            <input type="url" name="enlace_ti" class="al-campo @error('enlace_ti') is-invalid @enderror"
                                value="{{ $v('enlace_ti') }}" required maxlength="1000"
                                placeholder="https://docs.google.com/document/d/... (con permiso de edición o comentarios)">
                            <span class="cr-ayuda">
                                <i class="fas fa-link mr-1"></i>Envía el <strong>enlace de Google Docs / Drive</strong> (no en archivo Word) con acceso habilitado para <strong>editar o comentar</strong>, para que tu asesor/a pueda agregar observaciones directamente.
                            </span>
                        </label>
                    </div>
                    @include('titulacion._alerta_enlace_abierto', ['espacio' => 'mt-2 mb-2'])
                    @error('enlace_ti')<div class="cr-error mb-3">{{ $message }}</div>@enderror

                    <label class="cr-archivo js-rt-archivo mt-3 @error('originalidad') is-invalid @enderror" data-max="10">
                        <input type="file" name="originalidad" accept=".pdf,application/pdf" required>
                        <span class="cr-archivo-icono"><i class="fas fa-spell-check"></i></span>
                        <span class="cr-archivo-texto"><strong>Anexo 2: Reporte de originalidad <span class="cr-req">*</span></strong><small class="js-rt-nombre">El reporte de Turnitin apto (máximo {{ Solicitud::SIMILITUD_MAXIMA }} % de similitud), en PDF de hasta 10 MB.</small></span>
                    </label>
                    @error('originalidad')<div class="cr-error">{{ $message }}</div>@enderror

                    <label class="cr-archivo js-rt-archivo mt-3 @error('reporte_ia') is-invalid @enderror" data-max="10">
                        <input type="file" name="reporte_ia" accept=".pdf,application/pdf" required>
                        <span class="cr-archivo-icono"><i class="fas fa-robot"></i></span>
                        <span class="cr-archivo-texto"><strong>Anexo 3: Reporte de IA <span class="cr-req">*</span></strong><small class="js-rt-nombre">Reporte de detección de inteligencia artificial en PDF de hasta 10 MB.</small></span>
                    </label>
                    @error('reporte_ia')<div class="cr-error">{{ $message }}</div>@enderror

                    @if (! empty($exoneradoBeca))
                        @include('titulacion._aviso_beca_exonerado', ['espacio' => 'mt-3'])
                    @else
                        @php
                            $urlsCompPrev = $comprobantePrimeraRevision?->urls('comprobante') ?? [];
                            $tieneCompPrev = count($urlsCompPrev) > 0;
                            $esSegundaInicial = $v('revision') === 'segunda' && $tieneCompPrev;
                        @endphp
                        @if ($tieneCompPrev)
                            <div class="al-aviso is-ok mt-3" id="rtComprobantePrevio" @unless ($esSegundaInicial) hidden @endunless>
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <strong>Se enviará el comprobante de tu primera revisión</strong> (del {{ $comprobantePrimeraRevision->created_at->format('d/m/Y') }}):
                                    @foreach ($urlsCompPrev as $idx => $urlPrev)
                                        <a href="{{ $urlPrev }}" target="_blank" rel="noopener" class="ml-1"><u>Ver comprobante{{ count($urlsCompPrev) > 1 ? ' '.($idx + 1) : '' }}</u></a>
                                    @endforeach
                                    <br><span class="cr-suave">No necesitas volver a subirlo; si deseas reemplazarlo, adjunta uno nuevo abajo.</span>
                                </div>
                            </div>
                        @endif
                        <label class="cr-archivo js-rt-archivo mt-3 @error('comprobantes') is-invalid @enderror @error('comprobantes.*') is-invalid @enderror" data-max="10" data-varios="5" id="rtComprobanteCaja">
                            <input type="file" name="comprobantes[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple @unless ($esSegundaInicial) required @endunless>
                            <span class="cr-archivo-icono"><i class="fas fa-file-invoice-dollar"></i></span>
                            <span class="cr-archivo-texto"><strong>Anexo 4: Comprobante de pago por derecho de revisión del TI <span class="cr-req" id="rtComprobanteReq" @if ($esSegundaInicial) hidden @endif>*</span><span class="cr-suave font-weight-normal" id="rtComprobanteOpc" @unless ($esSegundaInicial) hidden @endunless>(opcional: se usará el de 1.ª revisión)</span></strong><small class="js-rt-nombre">S/ {{ number_format($monto, 2) }} · Cód. {{ $codigo }} en Caja Cusco. Lo emite la responsable de pagos de la EESPP (llega a tu correo dentro de dos días hábiles del pago); <u>no vale el voucher de Caja Cusco</u>. Hasta 5 archivos PDF, JPG o PNG.</small></span>
                        </label>
                        @error('comprobantes')<div class="cr-error">{{ $message }}</div>@enderror
                        @error('comprobantes.*')<div class="cr-error">{{ $message }}</div>@enderror
                    @endif

                    <div class="cr-subtitulo mt-4"><strong>Anexo 5: Fotografía de cada integrante <span class="cr-req">*</span></strong><span class="cr-ayuda">Con fondo blanco, mirando de frente y con terno. JPG o PNG de hasta 5 MB.</span></div>
                    <div class="al-aviso is-info mb-3 py-2" style="align-items: center;">
                        <img src="{{ asset('img/titulacion/ejemplo-foto-carne.png') }}" alt="Ejemplo de fotografía"
                            style="width: 44px; height: 54px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(15,23,42,.15); background: #fff; flex-shrink: 0;">
                        <div class="small">
                            <strong>Requisito de fotografía:</strong> Debe ser tomada con <strong>fondo blanco</strong>, <strong>mirando de frente</strong> y <strong>con terno</strong> (como en la imagen de ejemplo).
                        </div>
                    </div>
                    <div class="rt-fotos-form">
                        @foreach ($tesistas as $t)
                            <label class="cr-archivo js-rt-archivo js-rt-foto @error('fotos.'.$t->id) is-invalid @enderror" data-max="5">
                                <input type="file" name="fotos[{{ $t->id }}]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                                <span class="cr-archivo-icono"><i class="fas fa-portrait"></i><img alt="" hidden></span>
                                <span class="cr-archivo-texto"><strong>{{ Pti::nombre($t) }}</strong><small class="js-rt-nombre">Elegir foto</small></span>
                            </label>
                        @endforeach
                    </div>
                    @error('fotos')<div class="cr-error">{{ $message }}</div>@enderror
                    @error('fotos.*')<div class="cr-error">{{ $message }}</div>@enderror

                    <label class="cr-declaracion mt-3 @error('declaracion') is-invalid @enderror">
                        <input type="checkbox" name="declaracion" value="1" @checked(old('declaracion')) required>
                        <span><strong>Declaración de veracidad.</strong> Declaro bajo juramento que la información registrada expresa la verdad.</span>
                    </label>
                    @error('declaracion')<div class="cr-error">{{ $message }}</div>@enderror
                </div>
                <div class="al-form-pie">
                    <a href="{{ $volver }}#titulacion" class="al-btn al-btn-borde">Cancelar</a>
                    <button type="submit" class="al-btn al-btn-oro" id="rtEnviar"><i class="fas fa-paper-plane"></i> Enviar solicitud</button>
                </div>
            </div>
        </form>
        @if ($formPlegado)</details>@endif
    @endif

    {{-- ── Historial ── --}}
    @if ($historial->count() > 1)
        <div class="al-card">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-history"></i></span><div><h2>Revisiones anteriores</h2><p>{{ $historial->count() }} solicitudes de revisión del TI.</p></div></div>
            <div class="al-tabla-marco"><table class="al-tabla">
                <thead><tr><th>Enviada</th><th>Revisión</th><th>Resultado</th><th></th></tr></thead>
                <tbody>@foreach ($historial as $h)
                    <tr>
                        <td>{{ $h->created_at->format('d/m/Y') }}</td>
                        <td>{{ ($h->datos['revision'] ?? null) === 'segunda' ? 'Segunda' : 'Primera' }}</td>
                        <td>{{ Solicitud::RESULTADOS_TI[$h->resultadoTi()] ?? (Solicitud::ESTADOS[$h->estado] ?? $h->estado) }}</td>
                        <td>@if ($inf = $h->urls('informe')[0] ?? null)<a href="{{ $inf }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> Informe</a>@endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        </div>
    @endif
</div>

<script>
(function () {
    var form = document.getElementById('rtForm');
    if (!form) return;
    document.querySelectorAll('.js-rt-archivo').forEach(function (caja) {
        var input = caja.querySelector('input'), nombre = caja.querySelector('.js-rt-nombre'), inicial = nombre.innerHTML;
        var max = +caja.dataset.max, varios = +(caja.dataset.varios || 1), img = caja.querySelector('img');
        input.addEventListener('change', function () {
            var fs = Array.prototype.slice.call(input.files);
            var pesado = fs.filter(function (f) { return f.size > max * 1048576; })[0];
            if (pesado || fs.length > varios) {
                input.value = ''; caja.classList.remove('is-cargado'); caja.classList.add('is-invalid');
                nombre.innerHTML = pesado ? '<strong>' + pesado.name + ' pesa ' + (pesado.size / 1048576).toFixed(1) + ' MB: supera el máximo de ' + max + ' MB.</strong>' : '<strong>Puedes adjuntar hasta ' + varios + ' archivos.</strong>';
                if (img) img.hidden = true;
                return;
            }
            caja.classList.remove('is-invalid'); caja.classList.toggle('is-cargado', fs.length > 0);
            nombre.textContent = fs.map(function (f) { return f.name + ' · ' + (f.size / 1048576).toFixed(2) + ' MB'; }).join(' | ');
            if (!fs.length) nombre.innerHTML = inicial;
            // Foto: vista previa en el recuadro.
            if (img) {
                if (fs[0]) { img.src = URL.createObjectURL(fs[0]); img.hidden = false; } else { img.hidden = true; }
            }
        });
    });
    setInterval(function () { fetch(@json(route('ping.sesion')), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(function () {}); }, 10 * 60 * 1000);
    var avisoPrev = document.getElementById('rtComprobantePrevio');
    var cajaComp = document.getElementById('rtComprobanteCaja');
    if (avisoPrev && cajaComp) {
        var inpComp = cajaComp.querySelector('input[type="file"]');
        var reqComp = document.getElementById('rtComprobanteReq');
        var opcComp = document.getElementById('rtComprobanteOpc');
        var sincronizarComp = function () {
            var sel = form.querySelector('input[name="revision"]:checked');
            var usarPrev = sel && sel.value === 'segunda';
            avisoPrev.hidden = !usarPrev;
            if (inpComp) inpComp.required = !usarPrev;
            if (reqComp) reqComp.hidden = usarPrev;
            if (opcComp) opcComp.hidden = !usarPrev;
        };
        form.querySelectorAll('input[name="revision"]').forEach(function (r) { r.addEventListener('change', sincronizarComp); });
        sincronizarComp();
    }
    form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); return; }
        var b = document.getElementById('rtEnviar'); b.disabled = true; b.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Enviando…';
    });
})();
</script>
@endsection
