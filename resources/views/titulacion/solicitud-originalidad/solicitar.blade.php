{{-- Revisión de originalidad (Turnitin) del TI o de la Tesis, desde la intranet del tesista (MiSolicitudOriginalidadController).
     Arriba, la última solicitud (en revisión, con su reporte y % de similitud, u observada); abajo, el formulario para
     una revisión nueva. Mismas preguntas que el formulario de Google; los tesistas son el grupo que conoce el sistema.
     Diseño de las solicitudes del estudiante (clases cr-* y al-* de css/pk-ui.css). --}}
@extends($layout)
@section('titulo', 'Revisión de originalidad')
@section('contenido')
@include('alumnos.partials.ui')
@php
    use App\Models\Titulacion\Solicitud;
    $v = fn ($campo) => old($campo, $valores[$campo] ?? '');
    $estado = $ultima?->estado;
    $max = Solicitud::SIMILITUD_MAXIMA;
    $conReporte = $ultima && $ultima->similitud() !== null;
    // Formulario abierto: primera vez, observada o no apta. Plegado: si ya hay una revisión apta o atendida fuera del sistema.
    $formAbierto = ! $ultima || $estado === 'observada' || ($conReporte && ! $ultima->esApto());
    $formPlegado = $ultima && $estado === 'atendida' && ! $formAbierto;
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
@endphp

<div class="al-ui cr">
    <a href="{{ $volver }}#titulacion" class="cr-volver"><i class="fas fa-arrow-left fa-xs mr-1"></i>Volver a mi proceso de titulación</a>

    <section class="al-hero cr-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <span class="al-kicker">Proceso de titulación · Trabajo de Investigación y Tesis</span>
                <h1>Solicitud de Revisión de Originalidad (Turnitin)</h1>
                <p class="al-hero-sub"><strong>Señor: Richard Suárez Sánchez</strong> · Director de la Escuela de Educación Superior Pedagógica Pukllasunchis. Similitud máxima permitida: {{ $max }} %.</p>
            </div>
            @if ($ultima)
                @php [$cl, $ic, $tx] = match (true) {
                    $estado === 'recibida' => ['is-info', 'fa-hourglass-half', 'En revisión'],
                    $estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Observada'],
                    $conReporte && $ultima->esApto() => ['is-ok', 'fa-check-circle', 'Apto · '.$fmt($ultima->similitud()).' %'],
                    $conReporte => ['is-mal', 'fa-times-circle', 'No apto · '.$fmt($ultima->similitud()).' %'],
                    default => ['is-muted', 'fa-check', 'Atendida'],
                }; @endphp
                <span class="al-badge {{ $cl }} cr-hero-estado"><i class="fas {{ $ic }}"></i> {{ $tx }}</span>
            @endif
        </div>
    </section>

    @include('titulacion._aviso_atencion')
    @if (session('success'))<div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>@endif
    @if (session('error'))<div class="al-aviso is-mal"><i class="fas fa-times-circle"></i><div>{{ session('error') }}</div></div>@endif

    {{-- ── Última solicitud ── --}}
    @if ($ultima && $estado !== 'observada')
        <div class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas {{ $estado === 'recibida' ? 'fa-inbox' : 'fa-spell-check' }}"></i></span>
                <div>
                    <h2>{{ $estado === 'recibida' ? 'Tu revisión está en curso' : ($conReporte ? 'Tu reporte de originalidad' : 'Tu última revisión') }}</h2>
                    <p>{{ Solicitud::ETAPAS[$ultima->etapa()] ?? 'Documento' }} · enviada el {{ $ultima->created_at->format('d/m/Y') }}{{ $ultima->origen === 'formulario' ? ' (formulario de Google)' : '' }}@if ($ultima->atendido_en && $estado === 'atendida') · respondida el {{ $ultima->atendido_en->format('d/m/Y') }}@endif</p>
                </div>
                @if ($r = $ultima->urls('reporte')[0] ?? null)
                    <div class="al-card-cab-extra"><a href="{{ $r }}" target="_blank" rel="noopener" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-file-pdf"></i> Ver reporte</a></div>
                @endif
            </div>
            <div class="al-card-cuerpo">
                @if ($estado === 'recibida')
                    <div class="al-aviso is-info mb-3"><i class="fas fa-info-circle"></i><div>El Área de Investigación revisará tu documento en Turnitin y te enviará el reporte a más tardar el <strong>{{ $ultima->fechaLimite()->format('d/m/Y') }}</strong>. Te avisaremos en la campanita.</div></div>
                @elseif ($conReporte && $ultima->esApto())
                    <div class="al-aviso is-ok mb-3"><i class="fas fa-check-circle"></i><div><strong>Tu documento tiene {{ $fmt($ultima->similitud()) }} % de similitud: está apto</strong> (máximo {{ $max }} %). Adjunta este reporte en tu siguiente trámite{{ $ultima->etapa() === 'ti' ? ' (revisión del TI por tu asesor/a)' : '' }}.</div></div>
                @elseif ($conReporte)
                    <div class="al-aviso is-mal mb-3"><i class="fas fa-times-circle"></i><div><strong>Tu documento tiene {{ $fmt($ultima->similitud()) }} % de similitud: supera el máximo de {{ $max }} %.</strong> Corrígelo y solicita una nueva revisión abajo (con un nuevo pago).</div></div>
                @else
                    <div class="al-aviso is-info mb-3"><i class="fas fa-envelope"></i><div>Esta revisión se atendió fuera del sistema: el reporte se te envió a tu correo institucional.</div></div>
                @endif
                @if ($ultima->observacion)<div class="al-aviso is-ok mb-3"><i class="fas fa-comment-dots"></i><div class="cr-mensaje"><strong>Mensaje del Área de Investigación:</strong><br>{{ $ultima->observacion }}</div></div>@endif
                <dl class="al-datos">
                    <div class="al-dato cr-dato-ancho"><dt>Tesistas</dt><dd>{{ implode('; ', $ultima->nombresIntegrantes()) }}</dd></div>
                    <div class="al-dato cr-dato-ancho"><dt>Título</dt><dd>“{{ $ultima->titulo }}”</dd></div>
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

        @if ($formPlegado)<details class="mb-3" @if ($errors->any()) open @endif><summary class="al-btn al-btn-borde mb-3" style="cursor:pointer; list-style:none;"><i class="fas fa-plus"></i> Solicitar otra revisión (por ejemplo, de tu Tesis)</summary>@endif

        <form method="POST" action="{{ route('mi-titulacion.originalidad.enviar') }}" enctype="multipart/form-data" class="al-form" id="soForm" novalidate>
            @csrf
            {{-- Aviso importante (reglas del formulario oficial) --}}
            <div class="al-aviso is-info mb-3" style="align-items: flex-start;">
                <i class="fas fa-info-circle mt-1"></i>
                <div class="small" style="line-height: 1.5;">
                    <strong>IMPORTANTE (Lee atentamente la siguiente información):</strong>
                    <ul class="mb-0 pl-3 mt-1">
                        <li>Una vez finalizado el trámite, te enviaremos el <strong>Reporte de Originalidad (Turnitin)</strong> a tu correo institucional en un plazo no mayor a <strong>{{ Solicitud::DIAS_ORIGINALIDAD }} días hábiles</strong>.</li>
                        <li><strong>Aclaración importante:</strong> La extensión máxima es de <strong>30 páginas</strong> para Trabajo de Investigación (TI) y <strong>30,000 palabras</strong> para Tesis. Si tu archivo supera este límite, tendrás que dividirlo en dos documentos y gestionar el trámite y el pago dos veces (una por cada parte).</li>
                        <li>Si el trámite se duplica antes de ser atendido, será considerado el último registro.</li>
                    </ul>
                </div>
            </div>

            {{-- 1. Tesistas --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">1</span><div><h2>Datos de los tesistas</h2><p>Información registrada en el sistema (Tesista 1{{ $tesistas->count() > 1 ? ', '.($tesistas->count() === 2 ? '2' : '2 y 3') : '' }}).</p></div></div>
                <div class="al-card-cuerpo">
                    <div class="al-form-grid mb-3">
                        @foreach ($tesistas as $idx => $t)
                            <div class="al-form-ancho p-2 rounded" style="background: var(--al-fondo-2); border: 1px solid var(--al-borde);">
                                <div class="small font-weight-bold mb-1">
                                    Tesista {{ $idx + 1 }} @if ($t->id === $user->id)<span class="cr-suave font-weight-normal">(tú)</span>@endif
                                </div>
                                <div class="small text-muted" style="line-height: 1.5;">
                                    <strong>Apellidos completos y Nombre:</strong> {{ \App\Http\Controllers\Titulacion\MiSolicitudPtiController::nombre($t) }}<br>
                                    <strong>Número de DNI:</strong> {{ $t->dni ?: '—' }} &nbsp;·&nbsp;
                                    <strong>Correo institucional:</strong> {{ $t->email ?: '—' }}
                                </div>
                            </div>
                        @endforeach
                        <div>
                            <span class="small text-muted d-block">Modalidad de Formación</span>
                            <strong class="small">{{ $modalidadTexto ?? '—' }}</strong>
                        </div>
                        <div>
                            <span class="small text-muted d-block">Programa de Estudios · Ciclo</span>
                            <strong class="small">{{ $programaTexto ?? '—' }} · {{ $cicloTexto ?? '—' }}</strong>
                        </div>
                    </div>

                    <div class="al-form-grid">
                        <label class="al-form-ancho">
                            Número de celular (tesista 1{{ $tesistas->count() > 1 ? ', 2, 3' : '' }}) <span class="cr-req">*</span>
                            <input type="text" name="celulares" class="al-campo @error('celulares') is-invalid @enderror" value="{{ $v('celulares') }}" required maxlength="200" placeholder="Ej.: 984 123 456 · 974 654 321">
                        </label>
                    </div>
                    <div class="cr-ayuda mt-2"><i class="fas fa-info-circle mr-1"></i>Si tu grupo o algún dato no es correcto, avísanos desde «¿Algún dato no coincide?» en tu proceso de titulación.</div>
                </div>
            </div>

            {{-- 2. Documento --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">2</span><div><h2>Solicitud</h2><p>Con el debido respeto me presento y solicito la revisión porcentaje de similitud en TURNITIN de:</p></div></div>
                <div class="al-card-cuerpo">
                    <fieldset class="cr-grupo-opc">
                        <legend>Documento a revisar <span class="cr-req">*</span></legend>
                        <div class="cr-opciones">
                            @foreach (Solicitud::ETAPAS as $clave => $nombre)
                                @php [$cod, $monto] = Solicitud::PAGO_ORIGINALIDAD[$clave]; @endphp
                                <label class="cr-opcion">
                                    <input type="radio" name="etapa" value="{{ $clave }}" @checked($v('etapa') === $clave) required data-titulo="{{ $titulos[$clave] }}">
                                    <span><i class="fas {{ $clave === 'ti' ? 'fa-book' : 'fa-graduation-cap' }}"></i><span>{{ $nombre }}<small>Pago: S/ {{ number_format($monto, 2) }} · Cód. {{ $cod }}</small></span></span>
                                </label>
                            @endforeach
                        </div>
                        @error('etapa')<div class="cr-error">{{ $message }}</div>@enderror
                    </fieldset>
                    <div class="al-form-grid">
                        @if (empty($exoneradoBeca))
                            <label>
                                Fecha de pago <span class="cr-req">*</span>
                                <input type="date" name="fecha_pago" class="al-campo @error('fecha_pago') is-invalid @enderror" value="{{ $v('fecha_pago') }}" max="{{ now()->toDateString() }}" required>
                                <span class="cr-ayuda">El pago vale una semana e incluye 1 revisión.</span>
                            </label>
                        @endif
                        <label class="al-form-ancho">
                            Título del documento <span class="cr-req">*</span>
                            <textarea name="titulo" id="soTitulo" rows="3" class="al-campo @error('titulo') is-invalid @enderror" required maxlength="1000">{{ $v('titulo') }}</textarea>
                            <span class="cr-ayuda">Lo tomamos de tu proceso; corrígelo si cambió.</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- 3. Anexos --}}
            <div class="al-card">
                <div class="al-card-cab"><span class="cr-num">3</span><div><h2>Anexos y declaración</h2><p>Para este fin remito a su despacho la versión digital, según el formato establecido por la institución. Agradecido(a) por su deferencia, quedo de usted.</p></div></div>
                <div class="al-card-cuerpo">
                    <label class="cr-archivo js-so-archivo @error('documentos') is-invalid @enderror @error('documentos.*') is-invalid @enderror" data-max="10">
                        <input type="file" name="documentos[]" accept=".doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" multiple required>
                        <span class="cr-archivo-icono"><i class="fas fa-file-word"></i></span>
                        <span class="cr-archivo-texto">
                            <strong>Anexo 1: Versión final del Trabajo de Investigación/Tesis en formato WORD <span class="cr-req">*</span></strong>
                            <small class="js-so-nombre">Sube hasta 5 archivos compatibles (.doc o .docx). El tamaño máximo es de 10 MB por archivo.</small>
                        </span>
                    </label>
                    @error('documentos')<div class="cr-error">{{ $message }}</div>@enderror
                    @error('documentos.*')<div class="cr-error">{{ $message }}</div>@enderror

                    <div class="al-aviso is-warn mt-2 mb-3 py-2" style="align-items: flex-start;">
                        <i class="fas fa-exclamation-triangle mt-1"></i>
                        <div class="small" style="line-height: 1.45;">
                            <strong>Tamaño y extensión máxima:</strong> Los archivos adjuntos no deben de pesar más de <strong>10 MB</strong>. La extensión máxima del TI es <strong>30 páginas</strong> y la tesis no debe de superar las <strong>30 mil palabras</strong>. Si supera esta cantidad, deben de dividir el archivo y subir el archivo por separado.<br>
                            <strong>Nota (Tesis):</strong> Si tu tesis es continuidad de un TI con el que obtuviste el grado de bachiller, para la revisión preliminar de originalidad deberás excluir únicamente la sección <strong>«Base Teórica»</strong>. La versión oficial de la tesis deberá presentarse íntegra en las etapas posteriores, conforme al <strong>artículo 94 del Reglamento de Investigación</strong>.<br>
                            <strong>Limpieza del archivo:</strong> Verifique que el documento esté limpio, sin observaciones, sin comentarios, sin secciones resaltadas ni otro tipo de observaciones; este tipo de características impide que el documento se pueda subir al sistema.
                        </div>
                    </div>

                    <div class="al-form-grid mb-3">
                        <label class="al-form-ancho">
                            Enlace a Google Drive editable (para agregar comentarios) <span class="cr-req">*</span>
                            <input type="url" name="enlace_drive" class="al-campo @error('enlace_drive') is-invalid @enderror"
                                value="{{ $v('enlace_drive') }}" required maxlength="1000"
                                placeholder="https://docs.google.com/document/d/... (con permiso de edición o comentarios)">
                            <span class="cr-ayuda">
                                <i class="fas fa-link mr-1"></i>Comparte el enlace de Google Drive / Docs con acceso habilitado para <strong>editar o comentar</strong>, para poder agregar observaciones y comentarios durante la revisión.
                            </span>
                        </label>
                    </div>
                    @include('titulacion._alerta_enlace_abierto', ['espacio' => 'mt-2 mb-2'])
                    @error('enlace_drive')<div class="cr-error mb-3">{{ $message }}</div>@enderror

                    @if (! empty($exoneradoBeca))
                        @include('titulacion._aviso_beca_exonerado', ['espacio' => 'mt-2'])
                    @else
                        <div class="cr-subtitulo mt-2"><strong>N° de boleta electrónica por cada integrante <span class="cr-req">*</span></strong><span class="cr-ayuda">No se pueden repetir boletas ya usadas en revisiones anteriores.</span></div>
                        <div class="al-form-grid mb-2">
                            @foreach ($tesistas as $t)
                                @if (\App\Models\Titulacion\Solicitud::esExoneradoBeca($t))
                                    <div class="al-aviso is-ok py-2 mb-0">
                                        <i class="fas fa-graduation-cap"></i>
                                        <div class="small"><strong>{{ \App\Http\Controllers\Titulacion\MiSolicitudPtiController::nombre($t) }}</strong>: Exonerado de pago (Beca).</div>
                                    </div>
                                @else
                                    <label>
                                        Boleta de {{ \App\Http\Controllers\Titulacion\MiSolicitudPtiController::nombre($t) }} <span class="cr-req">*</span>
                                        <input type="text" name="boletas[{{ $t->id }}]" class="al-campo @error('boletas.'.$t->id) is-invalid @enderror"
                                               value="{{ old('boletas.'.$t->id, $ultima?->estado === 'observada' ? ($ultima->datos['boletas'][$t->id] ?? '') : '') }}"
                                               placeholder="Ej.: BB04-003400" required maxlength="60">
                                        @error('boletas.'.$t->id)<span class="cr-error">{{ $message }}</span>@enderror
                                    </label>
                                @endif
                            @endforeach
                        </div>

                        <label class="cr-archivo js-so-archivo mt-2 @error('comprobantes') is-invalid @enderror @error('comprobantes.*') is-invalid @enderror" data-max="10">
                            <input type="file" name="comprobantes[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple required>
                            <span class="cr-archivo-icono"><i class="fas fa-file-invoice-dollar"></i></span>
                            <span class="cr-archivo-texto">
                                <strong>Anexo 2: Comprobante de pago por derecho de revisión de originalidad, emitido por la EESPP, NO VOUCHER DE PAGO <span class="cr-req">*</span></strong>
                                <small class="js-so-nombre">Subir el COMPROBANTE DE PAGO de cada Tesista (emitido en el ÁREA DE COBRANZAS EESPP; <u>no será válido el voucher de Caja Cusco</u>). Llega dentro de dos días hábiles del depósito. Hasta 5 archivos PDF o imagen.</small>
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
                    <button type="submit" class="al-btn al-btn-oro" id="soEnviar"><i class="fas fa-paper-plane"></i> Enviar solicitud</button>
                </div>
            </div>
        </form>
        @if ($formPlegado)</details>@endif
    @endif

    {{-- ── Historial ── --}}
    @if ($historial->count() > 1)
        <div class="al-card">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-history"></i></span><div><h2>Revisiones anteriores</h2><p>{{ $historial->count() }} solicitudes de revisión de originalidad.</p></div></div>
            <div class="al-tabla-marco"><table class="al-tabla">
                <thead><tr><th>Enviada</th><th>Documento</th><th>Resultado</th><th></th></tr></thead>
                <tbody>@foreach ($historial as $h)
                    <tr>
                        <td>{{ $h->created_at->format('d/m/Y') }}</td>
                        <td>{{ $h->etapa() === 'tesis' ? 'Tesis' : 'TI' }}</td>
                        <td>@if ($h->similitud() !== null){{ $fmt($h->similitud()) }} % · {{ $h->esApto() ? 'apto' : 'no apto' }}@else{{ \App\Models\Titulacion\Solicitud::ESTADOS[$h->estado] ?? $h->estado }}@endif</td>
                        <td>@if ($rep = $h->urls('reporte')[0] ?? null)<a href="{{ $rep }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> Reporte</a>@endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        </div>
    @endif
</div>

<script>
(function () {
    var form = document.getElementById('soForm');
    if (!form) return;
    // Al cambiar TI ↔ Tesis se propone el título que el sistema conoce (si no se escribió otro).
    var titulo = document.getElementById('soTitulo'), propuesto = titulo.value;
    form.querySelectorAll('input[name="etapa"]').forEach(function (r) {
        r.addEventListener('change', function () {
            if (titulo.value === propuesto && r.dataset.titulo) { titulo.value = r.dataset.titulo; propuesto = titulo.value; }
        });
    });
    document.querySelectorAll('.js-so-archivo').forEach(function (caja) {
        var input = caja.querySelector('input'), nombre = caja.querySelector('.js-so-nombre'), inicial = nombre.innerHTML, max = +caja.dataset.max;
        input.addEventListener('change', function () {
            var fs = Array.prototype.slice.call(input.files);
            var pesado = fs.filter(function (f) { return f.size > max * 1048576; })[0];
            if (pesado || fs.length > 5) {
                input.value = ''; caja.classList.remove('is-cargado'); caja.classList.add('is-invalid');
                nombre.innerHTML = pesado ? '<strong>' + pesado.name + ' pesa ' + (pesado.size / 1048576).toFixed(1) + ' MB: supera el máximo de ' + max + ' MB.</strong>' : '<strong>Puedes adjuntar hasta 5 archivos.</strong>';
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
        var b = document.getElementById('soEnviar'); b.disabled = true; b.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Enviando…';
    });
})();
</script>
@endsection
