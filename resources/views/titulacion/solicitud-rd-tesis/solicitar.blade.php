{{-- Solicitud de R.D. de aprobación de sustentación de Tesis (cód. 33, S/ 50.00) desde la intranet. --}}
@extends($layout)
@section('titulo', 'R.D. de Sustentación de Tesis')
@section('contenido')
@include('alumnos.partials.ui')
@php
    use App\Models\Titulacion\Solicitud;
    use App\Http\Controllers\Titulacion\MiSolicitudPtiController as Pti;
    $v = fn ($campo) => old($campo, $valores[$campo] ?? '');
    $estado = $ultima?->estado;
    [$codigo, $monto, $concepto] = Solicitud::PAGO_RD_TESIS;
    $reenvioHabilitado = \App\Services\Titulacion\ReenvioSolicitud::habilitado($ultima);
    $formAbierto = ! $ultima || $estado === 'observada' || $reenvioHabilitado;
    $formPlegado = $ultima && $estado === 'atendida' && ! $reenvioHabilitado;
@endphp

<div class="al-ui cr">
    <a href="{{ $volver }}#titulacion" class="cr-volver"><i class="fas fa-arrow-left fa-xs mr-1"></i>Volver a mi proceso de titulación</a>

    <section class="al-hero cr-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <span class="al-kicker">Proceso de titulación · Tesis · Licenciatura</span>
                <h1>R.D. de Aprobación de Sustentación de Tesis</h1>
                <p class="al-hero-sub">Solicita al Director la emisión de tu Resolución Directoral de aprobación de sustentación de Tesis. La recibirás en tu correo institucional el <strong>lunes de la semana siguiente</strong> a tu solicitud.</p>
            </div>
            @if ($ultima)
                @php [$cl, $ic, $tx] = match ($estado) {
                    'recibida' => ['is-info', 'fa-hourglass-half', 'Por atender'],
                    'observada' => ['is-warn', 'fa-exclamation-circle', 'Observada'],
                    'atendida' => ['is-ok', 'fa-check-circle', 'Atendida'],
                    default => ['is-muted', 'fa-check', ucfirst((string) $estado)],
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
                <span class="al-card-cab-icono"><i class="fas {{ $estado === 'recibida' ? 'fa-inbox' : 'fa-gavel' }}"></i></span>
                <div>
                    <h2>{{ $estado === 'recibida' ? 'Tu solicitud de R.D. está por atender' : 'Solicitud atendida por Secretaría' }}</h2>
                    <p>Enviada el {{ $ultima->created_at->format('d/m/Y') }}@if ($ultima->atendido_en && $estado === 'atendida') · atendida el {{ $ultima->atendido_en->format('d/m/Y') }}@endif</p>
                </div>
            </div>
            <div class="al-card-cuerpo">
                @if ($ultima->observacion)
                    <div class="al-aviso is-info mb-3"><i class="fas fa-comment-dots"></i><div>{{ $ultima->observacion }}</div></div>
                @endif
                <dl class="cr-resumen">
                    <div><dt>Tesis</dt><dd>“{{ $ultima->titulo }}”</dd></div>
                    <div><dt>Título a optar</dt><dd>{{ $ultima->datos['titulo_licenciatura'] ?? '—' }}</dd></div>
                    <div><dt>N° de Boleta</dt><dd>{{ $ultima->numero_boleta ?: '—' }}</dd></div>
                    @if ($ultima->datos['numero_rd'] ?? null)<div><dt>N° de R.D.</dt><dd><strong>{{ $ultima->datos['numero_rd'] }}</strong></dd></div>@endif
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

    @if ($formAbierto || $formPlegado)
        @if ($formPlegado)
            <details class="al-card">
                <summary class="al-card-cab" style="cursor:pointer;">
                    <span class="al-card-cab-icono"><i class="fas fa-redo"></i></span>
                    <div><h2>Enviar otra solicitud</h2><p>Haz clic aquí si necesitas enviar una nueva solicitud de R.D.</p></div>
                </summary>
                <div class="al-card-cuerpo">
        @endif

        <form method="POST" action="{{ route('mi-titulacion.rd-tesis.enviar') }}" enctype="multipart/form-data" class="al-form">
            @csrf

            <div class="al-card">
                <div class="al-card-cab">
                    <span class="al-card-cab-icono"><i class="fas fa-user-graduate"></i></span>
                    <div>
                        <h2>1. Datos del solicitante y Tesis</h2>
                        <p>Señor: <strong>Richard Suárez Sánchez</strong> — Director EESP Pukllasunchis</p>
                    </div>
                </div>
                <div class="al-card-cuerpo">
                    <div class="cr-grupo mb-3">
                        <div class="cr-grupo-item">
                            <span class="cr-grupo-num">Solicitante</span>
                            <strong>{{ Pti::nombre($user) }}</strong>
                            <small>DNI {{ $user->dni ?: '—' }}</small>
                        </div>
                        @if ($tesistas->count() > 1)
                            @foreach ($tesistas->where('id', '!=', $user->id) as $comp)
                                <div class="cr-grupo-item">
                                    <span class="cr-grupo-num">Integrante</span>
                                    <strong>{{ Pti::nombre($comp) }}</strong>
                                    <small>DNI {{ $comp->dni ?: '—' }}</small>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="cr-label" for="rdtesCel">Número de celular <span class="cr-req">*</span></label>
                            <input type="text" name="celulares" id="rdtesCel" class="form-control @error('celulares') is-invalid @enderror" value="{{ $v('celulares') }}" required>
                            @error('celulares')<div class="cr-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group col-md-4">
                            <label class="cr-label" for="rdtesMail">Correo electrónico <span class="cr-req">*</span></label>
                            <input type="email" name="correo" id="rdtesMail" class="form-control @error('correo') is-invalid @enderror" value="{{ $v('correo') }}" required>
                            @error('correo')<div class="cr-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group col-md-4">
                            <label class="cr-label" for="rdtesProg">Programa de Estudios <span class="cr-req">*</span></label>
                            <select name="programa_estudios" id="rdtesProg" class="form-control @error('programa_estudios') is-invalid @enderror" required>
                                @foreach (Solicitud::PROGRAMAS_ESTUDIOS as $prog)
                                    <option value="{{ $prog }}" @selected($v('programa_estudios') === $prog)>{{ $prog }}</option>
                                @endforeach
                            </select>
                            @error('programa_estudios')<div class="cr-error">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="cr-label" for="rdtesTitulo">Título completo de la Tesis <span class="cr-req">*</span></label>
                        <textarea name="titulo" id="rdtesTitulo" rows="2" class="form-control @error('titulo') is-invalid @enderror" required maxlength="1000">{{ $v('titulo') }}</textarea>
                        @error('titulo')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group mb-0">
                        <label class="cr-label" for="rdtesLic">Con el fin de optar al título de <span class="cr-req">*</span></label>
                        <select name="titulo_licenciatura" id="rdtesLic" class="form-control @error('titulo_licenciatura') is-invalid @enderror" required>
                            @foreach (Solicitud::TITULOS_LICENCIATURA as $lic)
                                <option value="{{ $lic }}" @selected($v('titulo_licenciatura') === $lic)>{{ $lic }}</option>
                            @endforeach
                        </select>
                        @error('titulo_licenciatura')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="al-card">
                <div class="al-card-cab">
                    <span class="al-card-cab-icono"><i class="fas fa-paperclip"></i></span>
                    <div>
                        <h2>2. Anexos y pago (Cód. {{ $codigo }} · S/ {{ number_format($monto, 2) }})</h2>
                        <p>Adjunta el acta de aprobación de sustentación y tu boleta electrónica oficial.</p>
                    </div>
                </div>
                <div class="al-card-cuerpo">
                    <div class="form-group">
                        <label class="cr-label" for="rdtesActa">Anexo 1: Acta de aprobación de sustentación de Tesis en formato PDF <span class="cr-req">*</span></label>
                        <input type="file" name="acta_sustentacion" id="rdtesActa" accept=".pdf,application/pdf" required class="form-control-file @error('acta_sustentacion') is-invalid @enderror">
                        @error('acta_sustentacion')<div class="cr-error">{{ $message }}</div>@enderror
                    </div>

                    <hr>

                    <div class="cr-subtitulo"><strong>Anexo 2: Comprobante de pago (boleta electrónica oficial) <span class="cr-req">*</span></strong></div>
                    @if (! empty($exoneradoBeca))
                        @include('titulacion._aviso_beca_exonerado')
                    @else
                        <div class="al-aviso is-info mb-3 py-2">
                            <i class="fas fa-receipt"></i>
                            <div class="small">
                                Concepto: <strong>{{ $concepto }}</strong> · Código: <strong>{{ $codigo }}</strong> · Monto: <strong>S/ {{ number_format($monto, 2) }}</strong>.
                                <button type="button" class="btn btn-link btn-sm p-0 ml-1" data-toggle="modal" data-target="#modalBoletaEjemploRdTesis">Ver ejemplo de boleta electrónica</button>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-5">
                                <label class="cr-label" for="rdtesBoleta">N° de Boleta electrónica <span class="cr-req">*</span></label>
                                <input type="text" name="numero_boleta" id="rdtesBoleta" class="form-control @error('numero_boleta') is-invalid @enderror" value="{{ $v('numero_boleta') }}" placeholder="Ej.: BB04-002781" required maxlength="60">
                                @error('numero_boleta')<div class="cr-error">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-group col-md-7">
                                <label class="cr-label" for="rdtesComprobantes">Archivo(s) de boleta electrónica (PDF o imagen) <span class="cr-req">*</span></label>
                                <input type="file" name="comprobantes[]" id="rdtesComprobantes" multiple accept=".pdf,.jpg,.jpeg,.png" required class="form-control-file @error('comprobantes') is-invalid @enderror">
                                @error('comprobantes')<div class="cr-error">{{ $message }}</div>@enderror
                                @error('comprobantes.*')<div class="cr-error">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endif

                    <label class="cr-declaracion mt-3 @error('declaracion') is-invalid @enderror">
                        <input type="checkbox" name="declaracion" value="1" @checked(old('declaracion')) required>
                        <span><strong>Declaración de veracidad.</strong> Declaro bajo juramento que la información registrada expresa la verdad.</span>
                    </label>
                    @error('declaracion')<div class="cr-error">{{ $message }}</div>@enderror
                </div>
                <div class="al-form-pie">
                    <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-paper-plane mr-1"></i>Enviar solicitud de R.D. de Sustentación</button>
                </div>
            </div>
        </form>

        @if ($formPlegado)
                </div>
            </details>
        @endif
    @endif
</div>

<div class="modal fade" id="modalBoletaEjemploRdTesis" tabindex="-1" aria-hidden="true">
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
