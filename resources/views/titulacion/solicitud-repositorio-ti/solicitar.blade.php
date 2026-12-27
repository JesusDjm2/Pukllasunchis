{{-- Solicitud de registro en el Repositorio Institucional Digital (cód. 19), desde la intranet del tesista
     (MiSolicitudRepositorioTiController). Diseño de las solicitudes del estudiante (clases cr-* y al-* de css/pk-ui.css). --}}
@extends($layout)
@section('titulo', 'Registro en el Repositorio Institucional Digital')
@section('contenido')
@include('alumnos.partials.ui')
@php
    use App\Models\Titulacion\Solicitud;
    use App\Http\Controllers\Titulacion\MiSolicitudPtiController as Pti;
    $v = fn ($campo) => old($campo, $valores[$campo] ?? '');
    $estado = $ultima?->estado;
    [$codigo, $monto, $concepto] = Solicitud::PAGO_REPOSITORIO_TI;
    $reenvioHabilitado = \App\Services\Titulacion\ReenvioSolicitud::habilitado($ultima);
    $formAbierto = $tiAprobado && (! $ultima || $estado === 'observada' || $reenvioHabilitado);
    $formPlegado = $tiAprobado && $ultima && $estado === 'atendida' && ! $reenvioHabilitado;
    $urlRepo = $ultima?->datos['url_repositorio'] ?? null;
@endphp

<div class="al-ui cr">
    <a href="{{ $volver }}#titulacion" class="cr-volver"><i class="fas fa-arrow-left fa-xs mr-1"></i>Volver a mi proceso de titulación</a>

    <section class="al-hero cr-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <span class="al-kicker">Proceso de titulación · Repositorio Institucional</span>
                <h1>Registro en el Repositorio Institucional Digital</h1>
                <p class="al-hero-sub">Señor: <strong>Richard Suárez Sánchez</strong> — Director de la Escuela de Educación Superior Pedagógica Pukllasunchis. Recibirás en tu correo institucional la notificación cuando tu trabajo sea subido al repositorio (plazo máximo: 30 días hábiles, si no hay observaciones). <a href="https://drive.google.com/drive/folders/1WkmdneXA1U4EAyaWvWm5DRWzctmM5aoO" target="_blank" rel="noopener" style="color:#ffd98e;text-decoration:underline;">Ver videos guía</a>.</p>
            </div>
            @if ($ultima)
                @php [$cl, $ic, $tx] = match ($estado) {
                    'recibida' => ['is-info', 'fa-hourglass-half', 'Por atender'],
                    'observada' => ['is-warn', 'fa-exclamation-circle', 'Observada'],
                    'atendida' => ['is-ok', 'fa-archive', 'Registrado'],
                    default => ['is-muted', 'fa-check', 'Atendida'],
                }; @endphp
                <span class="al-badge {{ $cl }} cr-hero-estado"><i class="fas {{ $ic }}"></i> {{ $tx }}</span>
            @endif
        </div>
    </section>

    @include('titulacion._aviso_atencion')
    @if (session('success'))<div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>@endif
    @if (session('error'))<div class="al-aviso is-mal"><i class="fas fa-times-circle"></i><div>{{ session('error') }}</div></div>@endif

    @unless ($tiAprobado)
        <div class="al-aviso is-warn"><i class="fas fa-lock"></i><div><strong>Todavía no puedes solicitar el registro en el Repositorio Institucional.</strong> Primero debes contar con la <strong>R.D. de aprobación de tu Trabajo de Investigación</strong>.
            <a href="{{ route('mi-titulacion.rd-ti') }}">Ir a solicitud de R.D. de TI</a></div></div>
    @endunless

    {{-- ── Última solicitud ── --}}
    @if ($ultima && $estado !== 'observada')
        <div class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas {{ $estado === 'recibida' ? 'fa-inbox' : 'fa-archive' }}"></i></span>
                <div>
                    <h2>{{ $estado === 'recibida' ? 'Tu solicitud está en revisión' : 'Trabajo registrado en el Repositorio' }}</h2>
                    <p>Enviada el {{ $ultima->created_at->format('d/m/Y') }}@if ($ultima->atendido_en && $estado === 'atendida') · atendida el {{ $ultima->atendido_en->format('d/m/Y') }}@endif</p>
                </div>
            </div>
            <div class="al-card-cuerpo">
                @if ($estado === 'recibida')
                    <div class="al-aviso is-info mb-3"><i class="fas fa-info-circle"></i><div>Investigación y Secretaría revisarán tu solicitud y los formatos firmados. Al completarse el depósito (hasta 30 días hábiles), recibirás el enlace Handle oficial.</div></div>
                @elseif ($urlRepo)
                    <div class="al-aviso is-ok mb-3"><i class="fas fa-link"></i><div><strong>URL Handle oficial:</strong> <a href="{{ $urlRepo }}" target="_blank" rel="noopener">{{ $urlRepo }}</a></div></div>
                @endif
                @if ($ultima->observacion)<div class="al-aviso is-ok mb-3"><i class="fas fa-comment-dots"></i><div class="cr-mensaje"><strong>Mensaje de atención:</strong><br>{{ $ultima->observacion }}</div></div>@endif
                <dl class="al-datos">
                    <div class="al-dato cr-dato-ancho"><dt>Grupo de Investigación</dt><dd>{{ implode('; ', $ultima->nombresIntegrantes()) }}</dd></div>
                    <div class="al-dato cr-dato-ancho"><dt>Trabajo de Investigación</dt><dd>“{{ $ultima->titulo }}”</dd></div>
                    @if ($ultima->programa_estudios)<div class="al-dato"><dt>Programa de Estudios</dt><dd>{{ $ultima->programa_estudios }}</dd></div>@endif
                    @if ($ultima->numero_boleta)<div class="al-dato"><dt>N° de Boleta</dt><dd>{{ $ultima->numero_boleta }}</dd></div>@endif
                </dl>
            </div>
        </div>
    @endif

    {{-- ── Formulario ── --}}
    @if ($formAbierto || $formPlegado)
        @if ($estado === 'observada')
            <div class="al-aviso is-warn"><i class="fas fa-exclamation-triangle"></i><div><strong>Tu solicitud fue observada:</strong> {{ $ultima->observacion }}<br><span class="cr-suave">Corrige lo indicado y envíala de nuevo; tus datos ya están escritos (los archivos debes adjuntarlos otra vez).</span></div></div>
        @endif
        @if ($errors->any())
            <div class="al-aviso is-mal"><i class="fas fa-times-circle"></i><div><strong>Revisa el formulario:</strong><ul class="mb-0 pl-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif

        @if ($formPlegado)<details class="mb-3" @if ($errors->any()) open @endif><summary class="al-btn al-btn-borde mb-3 cr-plegado"><i class="fas fa-plus"></i> Enviar nueva solicitud</summary>@endif

        <form method="POST" action="{{ route('mi-titulacion.repositorio-ti.enviar') }}" enctype="multipart/form-data" class="al-form" id="repoTiForm" novalidate>
            @csrf

            {{-- 1. Identificación y Grupo --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">1</span><div><h2>Datos del solicitante y grupo</h2><p>Tus datos personales ya constan en tu ficha institucional.</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="cr-correo"><i class="fas fa-envelope"></i><div><span>Correo electrónico institucional</span><strong>{{ $user->email }}</strong>@if ($user->dni) · <small>DNI {{ $user->dni }}</small>@endif</div></div>
                    <ul class="mb-3 pl-3">
                        @foreach ($tesistas as $t)<li>{{ Pti::nombre($t) }}@if ($t->id === $user->id) <span class="cr-suave">(tú)</span>@endif</li>@endforeach
                    </ul>
                    <div class="al-form-grid">
                        <label>
                            Número de celular <span class="cr-req">*</span>
                            <input type="text" name="celulares" class="al-campo @error('celulares') is-invalid @enderror" value="{{ $v('celulares') }}" required maxlength="200" placeholder="Ej.: 984 123 456">
                        </label>
                        <label>
                            Programa de Estudios <span class="cr-req">*</span>
                            <select name="programa_estudios" class="al-campo @error('programa_estudios') is-invalid @enderror" required>
                                <option value="">Selecciona…</option>
                                @foreach (Solicitud::PROGRAMAS_ESTUDIOS as $prog)
                                    <option value="{{ $prog }}" @selected($v('programa_estudios') === $prog)>{{ $prog }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <fieldset class="cr-grupo-opc mt-3">
                        <legend>Modalidad de Formación <span class="cr-req">*</span></legend>
                        <div class="cr-opciones">
                            @foreach (Solicitud::MODALIDADES_FORMACION as $clave => $etiqueta)
                                <label class="cr-opcion">
                                    <input type="radio" name="modalidad" value="{{ $clave }}" @checked($v('modalidad') === $clave) required>
                                    <span><i class="fas {{ $clave === 'FID' ? 'fa-university' : 'fa-chalkboard-teacher' }}"></i><span>{{ $etiqueta }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        @error('modalidad')<div class="cr-error">{{ $message }}</div>@enderror
                    </fieldset>
                    <fieldset class="cr-grupo-opc mt-3">
                        <legend>En mi condición de <span class="cr-req">*</span></legend>
                        <div class="cr-opciones">
                            @foreach (['Egresado' => 'Egresado', 'Bachiller' => 'Bachiller'] as $clave => $etiqueta)
                                <label class="cr-opcion">
                                    <input type="radio" name="condicion" value="{{ $clave }}" @checked($v('condicion') === $clave) required>
                                    <span><i class="fas fa-user-graduate"></i><span>{{ $etiqueta }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        @error('condicion')<div class="cr-error">{{ $message }}</div>@enderror
                    </fieldset>
                </div>
            </div>

            {{-- 2. Trabajo de Investigación o Tesis --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">2</span><div><h2>Trabajo de Investigación o Tesis</h2><p>Con el debido respeto me presento y solicito el registro en el Repositorio Institucional de:</p></div></div>
                <div class="al-card-cuerpo">
                    <fieldset class="cr-grupo-opc mb-3">
                        <legend>Tipo de trabajo <span class="cr-req">*</span></legend>
                        <div class="cr-opciones">
                            <label class="cr-opcion">
                                <input type="radio" name="etapa" value="ti" @checked($v('etapa') === 'ti') required>
                                <span><i class="fas fa-book"></i><span>Trabajo de Investigación para optar al grado de Bachiller</span></span>
                            </label>
                            <label class="cr-opcion">
                                <input type="radio" name="etapa" value="tesis" @checked($v('etapa') === 'tesis') required>
                                <span><i class="fas fa-graduation-cap"></i><span>Tesis para optar al título de Licenciado</span></span>
                            </label>
                        </div>
                        @error('etapa')<div class="cr-error">{{ $message }}</div>@enderror
                    </fieldset>
                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Título completo de tu Trabajo de Investigación o Tesis <span class="cr-req">*</span>
                            <textarea name="titulo" rows="3" class="al-campo @error('titulo') is-invalid @enderror" required maxlength="1000">{{ $v('titulo') }}</textarea>
                        </label>
                        <label>
                            Área de Investigación <span class="cr-req">*</span>
                            <select name="area" id="repoArea" class="al-campo @error('area') is-invalid @enderror" required>
                                <option value="">Selecciona un área…</option>
                                @foreach (Solicitud::AREAS as $clave => $nombre)
                                    <option value="{{ $clave }}" @selected($v('area') === $clave)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Línea de Investigación <span class="cr-req">*</span>
                            <select name="linea" id="repoLinea" class="al-campo @error('linea') is-invalid @enderror" required>
                                <option value="">Selecciona una línea…</option>
                                @foreach (Solicitud::LINEAS as $clave => $nombre)
                                    <option value="{{ $clave }}" data-area="{{ substr($clave, 0, 2) }}" @selected($v('linea') === $clave)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="al-form-ancho">
                            Anexo 1: Enlace de Google Docs de la versión final del TI o Tesis <span class="cr-req">*</span>
                            <input type="url" name="link_ti_final" class="al-campo @error('link_ti_final') is-invalid @enderror" value="{{ $v('link_ti_final') }}" required maxlength="1000" placeholder="https://docs.google.com/document/d/...">
                            <span class="cr-ayuda">Si estás tramitando Bachillerato, adjunta solo el TI; si es Licenciatura, solo la Tesis. Asegúrate de abrir el permiso de lectura.</span>
                        </label>
                        <div class="al-form-ancho">
                            @include('titulacion._alerta_enlace_abierto', ['espacio' => 'mt-1 mb-0'])
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="cr-archivo js-repo-archivo @error('ti_word') is-invalid @enderror" data-max="20">
                            <input type="file" name="ti_word" accept=".doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                            <span class="cr-archivo-icono"><i class="fas fa-file-word"></i></span>
                            <span class="cr-archivo-texto"><strong>Archivo Word de la versión final (opcional)</strong><small class="js-repo-nombre">Si deseas, además del enlace puedes adjuntar el archivo .doc o .docx (máx. 20 MB).</small></span>
                        </label>
                        @error('ti_word')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- 3. Formatos firmados y Comprobante --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">3</span><div><h2>Formatos firmados y comprobante de pago</h2><p>Descarga, completa y firma los dos formatos oficiales antes de subirlos.</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="d-flex flex-wrap mb-3" style="gap:.5rem;">
                        <a href="{{ asset('pdf/Autorizacion-Puklla.docx') }}" target="_blank" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-download"></i> Autorización de Repositorio (.docx)</a>
                        <a href="https://docs.google.com/document/d/11tirZJ5viv9eYTVJM4waDp3lL421F716/edit?usp=drive_link&ouid=109591190794430336480&rtpof=true&sd=true" target="_blank" rel="noopener" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-external-link-alt"></i> Declaración de Autenticidad (Google Docs)</a>
                        <a href="{{ asset('pdf/Declaración-jurada-de-autenticidad.docx') }}" target="_blank" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-download"></i> Declaración de Autenticidad (.docx)</a>
                    </div>

                    <label class="cr-archivo js-repo-archivo @error('autorizaciones') is-invalid @enderror @error('autorizaciones.*') is-invalid @enderror" data-max="10" data-varios="5">
                        <input type="file" name="autorizaciones[]" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" multiple required>
                        <span class="cr-archivo-icono"><i class="fas fa-file-signature"></i></span>
                        <span class="cr-archivo-texto"><strong>Anexo 2: Formato de autorización de depósito en repositorio <span class="cr-req">*</span></strong><small class="js-repo-nombre">Deben subir una autorización por cada tesista (hasta 5 archivos Word o PDF · máx. 10 MB c/u).</small></span>
                    </label>
                    @error('autorizaciones')<div class="cr-error">{{ $message }}</div>@enderror
                    @error('autorizaciones.*')<div class="cr-error">{{ $message }}</div>@enderror

                    <div class="mt-3">
                        <label class="cr-archivo js-repo-archivo @error('declaracion_autenticidad') is-invalid @enderror" data-max="10">
                            <input type="file" name="declaracion_autenticidad" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
                            <span class="cr-archivo-icono"><i class="fas fa-file-alt"></i></span>
                            <span class="cr-archivo-texto"><strong>Anexo 3: Declaración jurada de autenticidad en formato WORD/PDF <span class="cr-req">*</span></strong><small class="js-repo-nombre">Completa la información reemplazando lo que está en color rojo y sube el archivo (máx. 10 MB).</small></span>
                        </label>
                        @error('declaracion_autenticidad')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <hr class="my-4">

                    @if (! empty($exoneradoBeca))
                        @include('titulacion._aviso_beca_exonerado')
                    @else
                        <div class="al-form-grid">
                            <label class="al-form-ancho">
                                Número de boleta electrónica oficial <span class="cr-req">*</span>
                                <small class="ml-1"><a href="#" data-toggle="modal" data-target="#modalEjemploBoleta" data-bs-toggle="modal" data-bs-target="#modalEjemploBoleta"><i class="fas fa-image"></i> Ver ejemplo de dónde está el número</a></small>
                                <input type="text" name="numero_boleta" class="al-campo @error('numero_boleta') is-invalid @enderror" value="{{ $v('numero_boleta') }}" required maxlength="60" placeholder="Ej.: BB02-000073">
                                <span class="cr-ayuda">Cada boleta electrónica puede usarse una sola vez en el sistema.</span>
                            </label>
                        </div>

                        <label class="cr-archivo js-repo-archivo mt-3 @error('comprobantes') is-invalid @enderror @error('comprobantes.*') is-invalid @enderror" data-max="10" data-varios="5">
                            <input type="file" name="comprobantes[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple required>
                            <span class="cr-archivo-icono"><i class="fas fa-file-invoice-dollar"></i></span>
                            <span class="cr-archivo-texto"><strong>Boleta electrónica oficial por Registro del TI al Repositorio <span class="cr-req">*</span></strong><small class="js-repo-nombre">S/ {{ number_format($monto, 2) }} · Cód. {{ $codigo }} en Caja Cusco. Adjunta la boleta electrónica emitida por la EESPP; <u>no vale el voucher de ventanilla</u>. Hasta 5 archivos PDF, JPG o PNG.</small></span>
                        </label>
                        @error('comprobantes')<div class="cr-error">{{ $message }}</div>@enderror
                        @error('comprobantes.*')<div class="cr-error">{{ $message }}</div>@enderror
                    @endif

                    <label class="cr-declaracion mt-4 @error('declaracion') is-invalid @enderror">
                        <input type="checkbox" name="declaracion" value="1" @checked(old('declaracion')) required>
                        <span><strong>Declaración de veracidad.</strong> Declaro bajo juramento que la información y documentos adjuntos expresan la verdad.</span>
                    </label>
                    @error('declaracion')<div class="cr-error">{{ $message }}</div>@enderror
                    <div class="cr-ayuda mt-2"><i class="fas fa-info-circle mr-1"></i>Tu solicitud será atendida siempre que los documentos cumplan el formato establecido. En caso de observación, no se contabilizan los días hábiles hasta que se reenvíe subsanada.</div>
                </div>
                <div class="al-form-pie">
                    <a href="{{ $volver }}#titulacion" class="al-btn al-btn-borde">Cancelar</a>
                    <button type="submit" class="al-btn al-btn-oro" id="repoTiEnviar"><i class="fas fa-paper-plane"></i> Enviar solicitud</button>
                </div>
            </div>
        </form>
        @if ($formPlegado)</details>@endif
    @endif

    {{-- ── Historial ── --}}
    @if ($historial->count() > 1)
        <div class="al-card">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-history"></i></span><div><h2>Solicitudes anteriores</h2><p>{{ $historial->count() }} solicitudes de Repositorio Institucional.</p></div></div>
            <div class="al-tabla-marco"><table class="al-tabla">
                <thead><tr><th>Enviada</th><th>Boleta</th><th>Estado</th><th>URL Handle</th></tr></thead>
                <tbody>@foreach ($historial as $h)
                    <tr>
                        <td>{{ $h->created_at->format('d/m/Y') }}</td>
                        <td>{{ $h->numero_boleta ?: '—' }}</td>
                        <td>{{ Solicitud::ESTADOS[$h->estado] ?? $h->estado }}</td>
                        <td>@if (! empty($h->datos['url_repositorio']))<a href="{{ $h->datos['url_repositorio'] }}" target="_blank" rel="noopener">Abrir</a>@else — @endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        </div>
    @endif
</div>

{{-- Modal de ejemplo del número de boleta electrónica --}}
<div class="modal fade" id="modalEjemploBoleta" tabindex="-1" role="dialog" aria-labelledby="modalEjemploBoletaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEjemploBoletaLabel">¿Dónde está el número de boleta electrónica?</h5>
                <button type="button" class="close btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center">
                <p class="small text-muted mb-2">Ubica el código debajo de <strong>BOLETA DE VENTA ELECTRÓNICA</strong> (ejemplo: <code>BB02-000073</code>):</p>
                <img src="{{ asset('img/novedades/Foto-voucher-2024-II-2.webp') }}" alt="Ejemplo de número de boleta electrónica" class="img-fluid rounded border">
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('repoTiForm');
    if (!form) return;
    var selArea = document.getElementById('repoArea'), selLinea = document.getElementById('repoLinea');
    function filtrarLineas() {
        if (!selArea || !selLinea) return;
        var area = selArea.value;
        Array.prototype.forEach.call(selLinea.options, function (opt) {
            if (!opt.value) return;
            var ok = !area || opt.dataset.area === area;
            opt.hidden = !ok; opt.disabled = !ok;
            if (!ok && opt.selected) selLinea.value = '';
        });
    }
    if (selArea) { selArea.addEventListener('change', filtrarLineas); filtrarLineas(); }
    document.querySelectorAll('.js-repo-archivo').forEach(function (caja) {
        var input = caja.querySelector('input'), nombre = caja.querySelector('.js-repo-nombre'), inicial = nombre.innerHTML;
        var max = +caja.dataset.max, varios = +(caja.dataset.varios || 1);
        input.addEventListener('change', function () {
            var fs = Array.prototype.slice.call(input.files);
            var pesado = fs.filter(function (f) { return f.size > max * 1048576; })[0];
            if (pesado || fs.length > varios) {
                input.value = ''; caja.classList.remove('is-cargado'); caja.classList.add('is-invalid');
                nombre.innerHTML = pesado ? '<strong>' + pesado.name + ' pesa ' + (pesado.size / 1048576).toFixed(1) + ' MB: supera el máximo de ' + max + ' MB.</strong>' : '<strong>Puedes adjuntar hasta ' + varios + ' archivos.</strong>';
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
        var b = document.getElementById('repoTiEnviar'); b.disabled = true; b.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Enviando…';
    });
})();
</script>
@endsection
