{{-- Solicitud de Revisión de Tesis por Docentes Dictaminantes (cód. 32, S/ 100.00) desde la intranet del tesista. --}}
@extends($layout)
@section('titulo', 'Revisión de Tesis por Dictaminantes')
@section('contenido')
@include('alumnos.partials.ui')
@php
    use App\Models\Titulacion\Solicitud;
    use App\Http\Controllers\Titulacion\MiSolicitudPtiController as Pti;
    $v = fn ($campo) => old($campo, $valores[$campo] ?? '');
    $estado = $ultima?->estado;
    $resultado = $ultima?->resultadoTi();
    [$codigo, $monto, $concepto] = Solicitud::PAGO_REVISION_TESIS;
    $reenvioHabilitado = \App\Services\Titulacion\ReenvioSolicitud::habilitado($ultima);
    $formAbierto = ! $ultima || $estado === 'observada' || $resultado === 'observado' || $reenvioHabilitado;
    $formPlegado = $ultima && $estado === 'atendida' && ! $formAbierto;
@endphp

<div class="al-ui cr">
    <a href="{{ $volver }}#titulacion" class="cr-volver"><i class="fas fa-arrow-left fa-xs mr-1"></i>Volver a mi proceso de titulación</a>

    <section class="al-hero cr-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <span class="al-kicker">Proceso de titulación · Tesis · Licenciatura</span>
                <h1>Revisión de Tesis (Designación de Dictaminantes)</h1>
                <p class="al-hero-sub">Solicita al Director la designación de dictaminantes y revisión de tu Tesis. Recibirás en tu correo institucional el <strong>Informe de Tesis apta</strong> (o las observaciones) en un plazo no mayor a {{ Solicitud::DIAS_REVISION_TESIS }} días hábiles.</p>
            </div>
            @if ($ultima)
                @php [$cl, $ic, $tx] = match (true) {
                    $estado === 'recibida' => ['is-info', 'fa-hourglass-half', 'En revisión'],
                    $estado === 'observada' => ['is-warn', 'fa-exclamation-circle', 'Observada'],
                    $resultado === 'apto' => ['is-ok', 'fa-check-circle', 'Tesis apta'],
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

    @if ($ultima && $estado !== 'observada')
        <div class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas {{ $estado === 'recibida' ? 'fa-inbox' : 'fa-user-check' }}"></i></span>
                <div>
                    <h2>{{ $estado === 'recibida' ? 'Tu solicitud de revisión de Tesis está en curso' : 'Respuesta del Área de Investigación' }}</h2>
                    <p>{{ Solicitud::DICTAMINANTES_SOLICITADOS[$ultima->datos['dictaminante_solicitado'] ?? ''] ?? 'Revisión de Tesis' }} · enviada el {{ $ultima->created_at->format('d/m/Y') }}@if ($ultima->atendido_en && $estado === 'atendida') · atendida el {{ $ultima->atendido_en->format('d/m/Y') }}@endif</p>
                </div>
                @if ($inf = $ultima->urls('informe')[0] ?? null)
                    <div class="al-card-cab-extra"><a href="{{ $inf }}" target="_blank" rel="noopener" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-file-pdf"></i> Ver informe</a></div>
                @endif
            </div>
            <div class="al-card-cuerpo">
                @if ($ultima->observacion)
                    <div class="al-aviso {{ $resultado === 'apto' ? 'is-ok' : 'is-info' }} mb-3"><i class="fas fa-comment-dots"></i><div>{{ $ultima->observacion }}</div></div>
                @endif
                <dl class="cr-resumen">
                    <div><dt>Tesis</dt><dd>“{{ $ultima->titulo }}”</dd></div>
                    <div><dt>Dictaminante solicitado</dt><dd>{{ Solicitud::DICTAMINANTES_SOLICITADOS[$ultima->datos['dictaminante_solicitado'] ?? ''] ?? '—' }}</dd></div>
                    <div><dt>N° de Boleta</dt><dd>{{ $ultima->numero_boleta ?: '—' }}</dd></div>
                </dl>
            </div>
        </div>
    @endif

    @if ($estado === 'observada')
        <div class="al-aviso is-warn mb-3">
            <i class="fas fa-exclamation-triangle"></i>
            <div><strong>Tu solicitud fue observada.</strong> {{ $ultima->observacion }}<br><span class="small">Corrige los datos o archivos y vuelve a enviarla abajo.</span></div>
        </div>
    @endif

    @if ($formPlegado)
        <details class="al-card">
            <summary class="al-card-cab" style="cursor:pointer;">
                <span class="al-card-cab-icono"><i class="fas fa-redo"></i></span>
                <div>
                    <h2>Enviar nueva solicitud (p. ej. Segundo dictaminante)</h2>
                    <p>Haz clic aquí para solicitar una nueva revisión de Tesis.</p>
                </div>
            </summary>
            <div class="al-card-cuerpo">
    @endif

    @if ($formAbierto || $formPlegado)
        <form method="POST" action="{{ route('mi-titulacion.revision-tesis.enviar') }}" enctype="multipart/form-data" class="al-form" id="rtesForm">
            @csrf

            <div class="al-card">
                <div class="al-card-cab">
                    <span class="al-card-cab-icono"><i class="fas fa-users"></i></span>
                    <div>
                        <h2>1. Datos del grupo y Tesis</h2>
                        <p>Señor: <strong>Richard Suárez Sánchez</strong> — Director EESP Pukllasunchis</p>
                    </div>
                </div>
                <div class="al-card-cuerpo">
                    <div class="cr-grupo mb-3">
                        @foreach ($tesistas as $idx => $t)
                            <div class="cr-grupo-item">
                                <span class="cr-grupo-num">Tesista {{ $idx + 1 }}</span>
                                <strong>{{ Pti::nombre($t) }}</strong>
                                <small>DNI {{ $t->dni ?: '—' }}</small>
                            </div>
                        @endforeach
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="cr-label" for="rtesCel">Número(s) de celular <span class="cr-req">*</span></label>
                            <input type="text" name="celulares" id="rtesCel" class="form-control @error('celulares') is-invalid @enderror" value="{{ $v('celulares') }}" required>
                            @error('celulares')<div class="cr-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="cr-label" for="rtesProg">Programa de Estudios <span class="cr-req">*</span></label>
                            <select name="programa_estudios" id="rtesProg" class="form-control @error('programa_estudios') is-invalid @enderror" required>
                                @foreach (Solicitud::PROGRAMAS_ESTUDIOS as $prog)
                                    <option value="{{ $prog }}" @selected($v('programa_estudios') === $prog)>{{ $prog }}</option>
                                @endforeach
                            </select>
                            @error('programa_estudios')<div class="cr-error">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="cr-label" for="rtesDict">Solicito revisión de <span class="cr-req">*</span></label>
                        <select name="dictaminante_solicitado" id="rtesDict" class="form-control @error('dictaminante_solicitado') is-invalid @enderror" required>
                            @foreach (Solicitud::DICTAMINANTES_SOLICITADOS as $clave => $nombre)
                                <option value="{{ $clave }}" @selected($v('dictaminante_solicitado') === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                        @error('dictaminante_solicitado')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="cr-label" for="rtesTitulo">Título de la Tesis <span class="cr-req">*</span></label>
                        <textarea name="titulo" id="rtesTitulo" rows="2" class="form-control @error('titulo') is-invalid @enderror" required maxlength="1000">{{ $v('titulo') }}</textarea>
                        @error('titulo')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="cr-label" for="rtesResumen">A partir de las observaciones sugeridas en mi exposición de T.I., he modificado, agregado o excluido lo siguiente (de forma resumida) <span class="cr-req">*</span></label>
                        <textarea name="resumen_cambios" id="rtesResumen" rows="4" class="form-control @error('resumen_cambios') is-invalid @enderror" required maxlength="4000" placeholder="Resume los ajustes realizados tras la exposición de tu Trabajo de Investigación...">{{ $v('resumen_cambios') }}</textarea>
                        @error('resumen_cambios')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="cr-label" for="rtesObsExp">Audio de observaciones de la exposición de TI y/o documento de puntos a mejorar <small class="text-muted">(opcional, hasta 3 archivos, máx. 15 MB c/u)</small></label>
                        <input type="file" name="observaciones_exposicion[]" id="rtesObsExp" multiple accept=".pdf,.doc,.docx,.mp3,.wav,.m4a,.ogg" class="form-control-file @error('observaciones_exposicion.*') is-invalid @enderror">
                        @error('observaciones_exposicion.*')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group mb-0">
                        <label class="cr-label" for="rtesLink">Enlace en Google Docs de la Tesis final <span class="cr-req">*</span></label>
                        <input type="url" name="link_tesis" id="rtesLink" class="form-control @error('link_tesis') is-invalid @enderror" value="{{ $v('link_tesis') }}" placeholder="https://docs.google.com/document/d/..." required maxlength="1000">
                        <div class="al-aviso is-warn mt-2 py-2">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div class="small"><strong>Importante:</strong> Recuerda asegurarte de que el enlace de tu trabajo este abierto para todos. Sin ello, no se podrá proceder con el trámite.</div>
                        </div>
                        @error('link_tesis')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="al-card">
                <div class="al-card-cab">
                    <span class="al-card-cab-icono"><i class="fas fa-paperclip"></i></span>
                    <div>
                        <h2>2. Anexos y pago (Cód. {{ $codigo }} · S/ {{ number_format($monto, 2) }})</h2>
                        <p>Adjunta los archivos solicitados, tu boleta electrónica oficial y verifica las fotografías del grupo.</p>
                    </div>
                </div>
                <div class="al-card-cuerpo">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="cr-label" for="rtesWord">Anexo 1A: Tesis en versión WORD (.doc / .docx) <span class="cr-req">*</span></label>
                            <input type="file" name="tesis_word" id="rtesWord" accept=".doc,.docx" required class="form-control-file @error('tesis_word') is-invalid @enderror">
                            <small class="cr-ayuda">Máximo 25 MB.</small>
                            @error('tesis_word')<div class="cr-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="cr-label" for="rtesPdf">Anexo 1B: Tesis en versión PDF <span class="cr-req">*</span></label>
                            <input type="file" name="tesis_pdf" id="rtesPdf" accept=".pdf,application/pdf" required class="form-control-file @error('tesis_pdf') is-invalid @enderror">
                            <small class="cr-ayuda">Máximo 25 MB.</small>
                            @error('tesis_pdf')<div class="cr-error">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <hr>

                    @if (! empty($exoneradoBeca))
                        @include('titulacion._aviso_beca_exonerado')
                    @else
                        <div class="cr-subtitulo"><strong>Anexo 2: Boleta electrónica oficial (no voucher de Caja Cusco) <span class="cr-req">*</span></strong></div>
                        <div class="al-aviso is-info mb-3 py-2">
                            <i class="fas fa-receipt"></i>
                            <div class="small">
                                Concepto: <strong>{{ $concepto }}</strong> · Código: <strong>{{ $codigo }}</strong> · Monto: <strong>S/ {{ number_format($monto, 2) }}</strong>.
                                No subas el voucher de ventanilla.
                                <button type="button" class="btn btn-link btn-sm p-0 ml-1" data-toggle="modal" data-target="#modalBoletaEjemploTesis">Ver ejemplo de boleta electrónica</button>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-5">
                                <label class="cr-label" for="rtesBoleta">N° de Boleta electrónica <span class="cr-req">*</span></label>
                                <input type="text" name="numero_boleta" id="rtesBoleta" class="form-control @error('numero_boleta') is-invalid @enderror" value="{{ $v('numero_boleta') }}" placeholder="Ej.: BB04-002781" required maxlength="60">
                                @error('numero_boleta')<div class="cr-error">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-group col-md-7">
                                <label class="cr-label" for="rtesComprobantes">Archivo(s) de boleta electrónica (PDF o imagen, hasta 5) <span class="cr-req">*</span></label>
                                <input type="file" name="comprobantes[]" id="rtesComprobantes" multiple accept=".pdf,.jpg,.jpeg,.png" required class="form-control-file @error('comprobantes') is-invalid @enderror">
                                @error('comprobantes')<div class="cr-error">{{ $message }}</div>@enderror
                                @error('comprobantes.*')<div class="cr-error">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endif

                    <hr>

                    <div class="form-group">
                        <label class="cr-label" for="rtesProd">Anexo 3: Producto Pedagógico <small class="text-muted">(opcional, hasta 5 archivos; cada archivo debe llevar el primer apellido de cada tesista y numeración consecutiva)</small></label>
                        <input type="file" name="productos_pedagogicos[]" id="rtesProd" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.mp3,.wav,.m4a,.ogg,.mp4" class="form-control-file @error('productos_pedagogicos.*') is-invalid @enderror">
                        @error('productos_pedagogicos.*')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <hr>

                    <div class="cr-subtitulo"><strong>Anexo 4: Fotografía de cada integrante</strong><span class="cr-ayuda">Si ya tienes foto registrada, no es obligatorio subirla nuevamente (puedes actualizarla si deseas).</span></div>
                    <div class="al-aviso is-info mb-3 py-2" style="align-items: center;">
                        <img src="{{ asset('img/titulacion/ejemplo-foto-carne.png') }}" alt="Ejemplo de fotografía"
                             style="width: 44px; height: 54px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(15,23,42,.15); background: #fff; flex-shrink: 0;">
                        <div class="small">
                            <strong>Requisito de fotografía:</strong> Debe ser tomada con <strong>fondo blanco</strong>, <strong>mirando de frente</strong> (rostro y parte de los hombros) y <strong>con terno</strong> (como en la imagen de ejemplo). Formato JPG o PNG, máx. 5 MB.
                        </div>
                    </div>
                    <div class="rt-fotos-form">
                        @foreach ($tesistas as $t)
                            @php $fotoPrev = $fotosExistentes[$t->id] ?? null; @endphp
                            <div class="border rounded p-2 mb-2 d-flex align-items-center justify-content-between flex-wrap" style="gap:.75rem;">
                                <div class="d-flex align-items-center" style="gap:.75rem;">
                                    @if ($fotoPrev)
                                        <img src="{{ $fotoPrev['url'] }}" alt="Foto de {{ Pti::nombre($t) }}" style="width:44px;height:54px;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1;">
                                    @else
                                        <span class="d-inline-flex align-items-center justify-content-center bg-light border rounded" style="width:44px;height:54px;"><i class="fas fa-user text-muted"></i></span>
                                    @endif
                                    <div>
                                        <strong class="d-block">{{ Pti::nombre($t) }}</strong>
                                        @if ($fotoPrev)
                                            <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Ya tiene foto registrada</span>
                                        @else
                                            <span class="badge badge-warning">Sin foto registrada (obligatoria)</span>
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <label class="small font-weight-bold mb-0 d-block">{{ $fotoPrev ? 'Actualizar foto (opcional)' : 'Subir foto *' }}</label>
                                    <input type="file" name="fotos[{{ $t->id }}]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="form-control-file form-control-sm" @if (! $fotoPrev) required @endif>
                                </div>
                            </div>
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
                    <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-paper-plane mr-1"></i>Enviar solicitud de Revisión de Tesis</button>
                </div>
            </div>
        </form>
    @endif

    @if ($formPlegado)
            </div>
        </details>
    @endif
</div>

<div class="modal fade" id="modalBoletaEjemploTesis" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ejemplo de Boleta Electrónica Oficial</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body text-center">
                <img src="{{ asset('img/novedades/Foto-voucher-2024-II-2.webp') }}" alt="Ejemplo de boleta electrónica" class="img-fluid rounded border">
            </div>
        </div>
    </div>
</div>
@endsection
