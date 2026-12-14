{{-- Bandeja de solicitudes de R.D. de aprobación del TI (SolicitudRdTiController::index).
     Mismo diseño compacto que las otras bandejas (css/pk-titulacion.css). --}}
@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'RD de aprobación de TI — Titulación')
@section('contenido')
    <link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
    @include('alumnos.partials.ui')
    @php
        use App\Models\Titulacion\Solicitud;
        use Illuminate\Support\Str;
        $total = $conteo->sum();
        $url = fn (array $extra) => route('titulacion.solicitudes-rd-ti.index', array_filter(array_merge(request()->except('page', 'resaltar'), $extra), fn ($v) => $v !== null && $v !== ''));
        $hayFiltros = collect($filtros)->except('resaltar')->filter(fn ($v) => filled($v))->isNotEmpty();
        $etiquetas = ['recibida' => 'Por atender', 'atendida' => 'Atendidas', 'observada' => 'Observadas'];
        [$codigo, $monto] = Solicitud::PAGO_RD_TI;
    @endphp

    <div class="container-fluid tl">
        <header class="tl-hero">
            <div class="tl-hero__texto">
                <div class="tl-hero__kicker"><i class="fas fa-gavel"></i> Titulación · Solicitudes · Secretaría</div>
                <h1 class="tl-hero__titulo">R.D. de aprobación de TI</h1>
                <p class="tl-hero__sub">Solicitudes de emisión de Resolución Directoral de aprobación del Trabajo de Investigación (código {{ $codigo }}, S/ {{ number_format($monto, 2) }}).</p>
            </div>
            <div class="tl-hero__acciones">
                <a href="{{ route('titulacion.index') }}" class="tl-hero__btn"><i class="fas fa-arrow-left"></i>Volver a Titulación</a>
            </div>
            <div class="tl-hero__stats">
                <div class="tl-hero__pista">
                    <a href="{{ $url(['estado' => null]) }}" class="tl-stat tl-stat--link {{ empty($filtros['estado']) ? 'is-activo' : '' }}">
                        <span class="tl-stat__num">{{ $total }}</span><span class="tl-stat__eti">Todas</span>
                    </a>
                    @foreach (Solicitud::ESTADOS as $clave => $nombre)
                        <a href="{{ $url(['estado' => $clave]) }}" class="tl-stat tl-stat--link {{ $clave === 'recibida' ? 'tl-stat--oro' : '' }} {{ ($filtros['estado'] ?? null) === $clave ? 'is-activo' : '' }}">
                            <span class="tl-stat__num">{{ $conteo[$clave] ?? 0 }}</span><span class="tl-stat__eti">{{ $etiquetas[$clave] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </header>

        <div class="al-ui">
            @include('titulacion.solicitudes._pestanas')
            @if (session('success'))<div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>@endif
            @if (session('error'))<div class="al-aviso is-mal"><i class="fas fa-exclamation-circle"></i><div>{{ session('error') }}</div></div>@endif
            @if ($errors->any())<div class="al-aviso is-mal"><i class="fas fa-exclamation-circle"></i><div>{{ $errors->first() }}</div></div>@endif
        </div>

        <section class="tl-tabla-card">
            <form method="GET" action="{{ route('titulacion.solicitudes-rd-ti.index') }}" class="tl-filtros ca-filtros">
                <div class="tl-filtro tl-filtro--buscar">
                    <label for="rdti-q">Buscar</label>
                    <div class="tl-buscar">
                        <i class="fas fa-search"></i>
                        <input type="search" id="rdti-q" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Nombre, DNI, boleta, expediente, título, correo…">
                    </div>
                </div>
                <div class="tl-filtro">
                    <label for="rdti-estado">Estado</label>
                    <select id="rdti-estado" name="estado" class="form-control">
                        <option value="">Todos</option>
                        @foreach (Solicitud::ESTADOS as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['estado'] ?? '') === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro">
                    <label for="rdti-anio">Año</label>
                    <select id="rdti-anio" name="anio" class="form-control">
                        <option value="">Todos</option>
                        @foreach ($anios as $a)<option value="{{ $a }}" @selected((string) ($filtros['anio'] ?? '') === (string) $a)>{{ $a }}</option>@endforeach
                    </select>
                </div>
                <div class="tl-filtro ca-filtros__botones">
                    <button type="submit" class="btn tp-btn"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    @if ($hayFiltros)<a href="{{ route('titulacion.solicitudes-rd-ti.index') }}" class="btn tp-btn tp-btn--claro">Limpiar</a>@endif
                </div>
            </form>

            <div class="tl-resumen">
                <span><strong>{{ $registros->total() }}</strong> <span class="tl-resumen__suave">{{ $registros->total() === 1 ? 'solicitud' : 'solicitudes' }}{{ $hayFiltros ? ' con estos filtros' : '' }} · de la más reciente a la más antigua</span></span>
            </div>

            <div class="table-responsive">
                <table class="table titulacion-tabla ca-tabla">
                    <thead>
                        <tr><th>Recibida</th><th>Tesistas</th><th>Trabajo de Investigación</th><th>Programa / Mod.</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $r)
                            @php
                                $resaltada = $resaltar === $r->id;
                                $s = $r->solicitante;
                                $idFila = 'rdti-'.$r->id;
                                $pendiente = $r->estado === 'recibida';
                                $informes = $r->urls('archivo');
                                $actas = $r->urls('acta_ti');
                                $comprobantes = $r->urls('comprobante');
                                $fichaDe = $r->seguimiento?->user_id ?? ($s?->seguimientoTitulacion ? $s->id : null);
                                $integrantes = collect($r->integrantes ?? [])->filter(fn ($i) => filled($i['nombre'] ?? null))->values();
                                $primero = $integrantes->first()['nombre'] ?? ($s ? trim($s->apellidos.', '.$s->name) : '—');
                                $resto = $integrantes->slice(1)->pluck('nombre');
                                $expediente = $r->seguimiento?->numero_expediente ? \App\Services\Titulacion\Expediente::mostrar($r->seguimiento->numero_expediente) : null;
                                $numeroRd = $r->datos['numero_rd'] ?? null;
                                $estadoCss = ['recibida' => 'enviada', 'atendida' => 'emitida', 'observada' => 'observada'][$r->estado] ?? $r->estado;
                            @endphp
                            <tr class="ca-fila {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}">
                                <td class="ca-c-fecha">
                                    <strong>{{ $r->created_at->format('d/m/Y') }}</strong>
                                    <small>{{ $r->created_at->format('H:i') }}</small>
                                </td>
                                <td class="ca-c-grupo">
                                    <div class="ca-persona">
                                        <strong>{{ $primero }}</strong>
                                        @if ($resto->isNotEmpty())<small class="ca-una-linea" title="{{ $resto->implode("\n") }}">con {{ $resto->implode(', ') }}</small>@endif
                                        @if ($expediente || $r->numero_boleta)
                                            <span class="ca-marcas">
                                                @if ($expediente)<span class="ca-marca">Exp. {{ $expediente }}</span>@endif
                                                @if ($r->numero_boleta)<span class="ca-marca" title="Número de boleta electrónica"><i class="fas fa-receipt"></i>{{ $r->numero_boleta }}</span>@endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="ca-c-titulo">
                                    <span class="ca-titulo" title="{{ $r->titulo }}">{{ $r->titulo ?: '—' }}</span>
                                    @if ($numeroRd)
                                        <small class="ca-una-linea ca-linea">
                                            <span class="ca-marca ca-marca--verde"><i class="fas fa-gavel"></i>R.D. {{ $numeroRd }}</span>
                                        </small>
                                    @endif
                                </td>
                                <td class="ca-c-programa">
                                    <small title="{{ $r->programa_estudios }}">{{ $r->programa_estudios ? Str::after($r->programa_estudios, 'Educación ') : '—' }}</small>
                                    @if ($r->datos['modalidad'] ?? null)<span class="ca-chip">{{ $r->datos['modalidad'] }}</span>@endif
                                </td>
                                <td class="ca-c-estado">
                                    <span class="ca-estado ca-estado--{{ $estadoCss }}">{{ Solicitud::ESTADOS[$r->estado] ?? $r->estado }}</span>
                                    @if ($r->atendido_en)<small class="d-block text-muted">{{ $r->atendido_en->format('d/m/Y') }}{{ $r->atendidoPor ? ' · '.Str::before($r->atendidoPor->name, ' ') : '' }}</small>@endif
                                </td>
                                <td class="ca-acciones">
                                    <button type="button" class="btn btn-sm tp-btn {{ $pendiente && $puedeAtender ? '' : 'tp-btn--claro' }} js-ca-revisar" aria-expanded="{{ $resaltada ? 'true' : 'false' }}" aria-controls="{{ $idFila }}-det">
                                        <i class="fas fa-chevron-down mr-1"></i>{{ $pendiente && $puedeAtender ? 'Atender' : 'Ver' }}
                                    </button>
                                </td>
                            </tr>
                            <tr class="ca-detalle {{ $resaltada ? 'is-resaltada' : '' }}" id="{{ $idFila }}-det" @unless ($resaltada || old('fila') == $r->id) hidden @endunless>
                                <td colspan="6">
                                    <div class="ca-detalle__grid">
                                        <dl class="tp-carta-datos mb-0">
                                            <div class="tp-carta-ancho"><dt>Trabajo de Investigación</dt><dd>“{{ $r->titulo ?: '—' }}”</dd></div>
                                            <div class="tp-carta-ancho"><dt>Grupo de Investigación</dt><dd>
                                                @forelse ($integrantes as $i)
                                                    <span class="ca-integrante">{{ $i['nombre'] }}@unless ($i['user_id'] ?? null)<i class="fas fa-user-slash" title="No se reconoció en el sistema"></i>@endunless</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </dd></div>
                                            @if ($s)<div><dt>Envió</dt><dd>{{ trim($s->apellidos.', '.$s->name) }}<br><small class="text-muted">DNI {{ $s->dni ?: '—' }}</small></dd></div>@endif
                                            @if ($r->celulares)<div><dt>Celular</dt><dd>{{ $r->celulares }}</dd></div>@endif
                                            @if ($r->correo)<div><dt>Correo</dt><dd>{{ $r->correo }}</dd></div>@endif
                                            <div><dt>Programa · Modalidad</dt><dd>{{ collect([$r->programa_estudios, Solicitud::MODALIDADES_FORMACION[$r->datos['modalidad'] ?? ''] ?? ($r->datos['modalidad'] ?? null)])->filter()->implode(' · ') }}</dd></div>
                                            @if ($r->numero_boleta)<div><dt>N° de Boleta</dt><dd><strong>{{ $r->numero_boleta }}</strong></dd></div>@endif
                                            @if ($r->observacion)<div class="tp-carta-ancho"><dt>{{ $r->estado === 'observada' ? 'Observación' : 'Mensaje de atención' }}</dt><dd class="tp-carta-mensaje">{{ $r->observacion }}</dd></div>@endif
                                        </dl>
                                        <div class="ca-lateral">
                                            <span class="ca-lateral__titulo">Anexos</span>
                                            <div class="ca-anexos">
                                                @foreach ($informes as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo ca-anexo--pti"><i class="fas fa-file-pdf"></i>Informe TI apto{{ count($informes) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                                @foreach ($actas as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-signature"></i>Acta de aprobación{{ count($actas) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                                @foreach ($comprobantes as $n => $e)<a href="{{ $e }}" target="_blank" rel="noopener" class="ca-anexo"><i class="fas fa-file-invoice-dollar"></i>Boleta{{ count($comprobantes) > 1 ? ' '.($n + 1) : '' }}</a>@endforeach
                                            </div>

                                            @if ($pendiente && $puedeAtender)
                                                @php
                                                    $rdsSol = $rdsPorSolicitud[$r->id] ?? collect();
                                                    $destsSol = $destinatariosPorSolicitud[$r->id] ?? [];
                                                    $rdDisp = $rdsSol->firstWhere('disponible', true);
                                                    $rdNumDef = $rdDisp['numero_rd'] ?? ($rdsSol->first()['numero_rd'] ?? '');
                                                    $enviarPorDefecto = old('fila') == $r->id ? (bool) old('enviar_correo') : (bool) $rdDisp;
                                                @endphp
                                                <span class="ca-lateral__titulo">Atender solicitud</span>
                                                <form method="POST" action="{{ route('titulacion.solicitudes-rd-ti.atender', $r->id) }}" enctype="multipart/form-data" class="rt-atender">
                                                    @csrf
                                                    <input type="hidden" name="fila" value="{{ $r->id }}">
                                                    <label class="rt-campo">N° de R.D. <small>(opcional; también puedes emitirla en su ficha)</small>
                                                        <input type="text" name="numero_rd" maxlength="100" placeholder="Ej.: 0125-2026-DG-EESPP" class="form-control form-control-sm" value="{{ old('fila') == $r->id ? old('numero_rd') : $rdNumDef }}">
                                                    </label>
                                                    <label class="rt-campo">Mensaje para la intranet <small>(opcional)</small>
                                                        <textarea name="mensaje" rows="2" maxlength="1500" class="form-control form-control-sm">{{ old('fila') == $r->id ? old('mensaje') : '' }}</textarea>
                                                    </label>
                                                    @if ($puedeCorreo)
                                                        <div class="custom-control custom-checkbox mt-1">
                                                            <input type="checkbox" class="custom-control-input js-rdti-toggle" id="enviar-correo-{{ $r->id }}" name="enviar_correo" value="1" @checked($enviarPorDefecto)>
                                                            <label class="custom-control-label small font-weight-bold" for="enviar-correo-{{ $r->id }}">
                                                                Responder por correo adjuntando la RD
                                                            </label>
                                                        </div>
                                                        <fieldset class="border rounded p-2 bg-light js-rdti-fieldset" @if (! $enviarPorDefecto) hidden disabled @endif>
                                                            @include('titulacion.solicitudes-rd-ti._correo_rd', [
                                                                'r' => $r,
                                                                'rds' => $rdsSol,
                                                                'destinos' => $destsSol,
                                                                'prefix' => 'atender-'.$r->id,
                                                            ])
                                                        </fieldset>
                                                    @endif
                                                    <button type="submit" class="btn tp-btn btn-block js-rdti-submit"><i class="fas fa-gavel mr-1"></i>{{ $enviarPorDefecto && $puedeCorreo ? 'Atender y enviar correo con RD' : 'Marcar como atendida' }}</button>
                                                </form>
                                                @if ($r->origen === 'sistema')
                                                    <details class="ca-observar">
                                                        <summary><i class="fas fa-undo mr-1"></i>Observar la solicitud</summary>
                                                        <form method="POST" action="{{ route('titulacion.solicitudes-rd-ti.observar', $r->id) }}" class="mt-2">
                                                            @csrf
                                                            <textarea name="observacion" rows="3" maxlength="1500" required class="form-control form-control-sm" placeholder="¿Qué debe corregir? Ej.: el acta no está legible o la boleta no corresponde."></textarea>
                                                            <button type="submit" class="btn btn-sm tp-btn tp-btn--claro mt-2"><i class="fas fa-paper-plane mr-1"></i>Enviar observación</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            @elseif ($r->estado === 'atendida' && $puedeCorreo)
                                                @php
                                                    $rdsSol = $rdsPorSolicitud[$r->id] ?? collect();
                                                    $destsSol = $destinatariosPorSolicitud[$r->id] ?? [];
                                                    $enviadoEn = $r->datos['correo_rd_enviado_en'] ?? null;
                                                @endphp
                                                <details class="ca-observar mt-2" @if (old('fila') == $r->id) open @endif>
                                                    <summary>
                                                        <i class="fas fa-envelope mr-1"></i>Responder por correo con RD
                                                        @if ($enviadoEn)
                                                            <span class="badge badge-success ml-1">Enviado {{ \Carbon\Carbon::parse($enviadoEn)->format('d/m/Y') }}</span>
                                                        @endif
                                                    </summary>
                                                    <form method="POST" action="{{ route('titulacion.solicitudes-rd-ti.correo', $r->id) }}" enctype="multipart/form-data" class="rt-atender mt-2 p-2 border rounded bg-light">
                                                        @csrf
                                                        <input type="hidden" name="fila" value="{{ $r->id }}">
                                                        @include('titulacion.solicitudes-rd-ti._correo_rd', [
                                                            'r' => $r,
                                                            'rds' => $rdsSol,
                                                            'destinos' => $destsSol,
                                                            'prefix' => 'correo-'.$r->id,
                                                        ])
                                                        <button type="submit" class="btn btn-sm tp-btn btn-block"><i class="fas fa-paper-plane mr-1"></i>Enviar correo con RD</button>
                                                    </form>
                                                </details>
                                            @endif

                                            @if ($fichaDe || $puedeEditar)
                                                <div class="ca-enlaces">
                                                    @if ($fichaDe)<a href="{{ route('titulacion.index', ['ver' => $fichaDe, 'tab' => 'proceso']) }}"><i class="fas fa-user-graduate"></i>Ficha de titulación</a>@endif
                                                    @if ($puedeEditar)<a href="{{ route('titulacion.solicitudes.editar', $r->id) }}"><i class="fas fa-pen"></i>Editar la solicitud</a>@endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ $hayFiltros ? 'Ninguna solicitud coincide con los filtros.' : 'Todavía no hay solicitudes de R.D. de aprobación de TI.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($registros->hasPages())<div class="px-3 pb-3">{{ $registros->links() }}</div>@endif
        </section>
    </div>

    <script src="{{ asset('js/pk-bandeja.js') }}?v={{ filemtime(public_path('js/pk-bandeja.js')) }}"></script>
    <script>
        (function () {
            var params = new URLSearchParams(location.search);
            var resaltar = params.get('resaltar');
            if (resaltar) {
                var fila = document.getElementById('rdti-' + resaltar);
                if (fila) fila.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            document.querySelectorAll('.js-rdti-toggle').forEach(function (chk) {
                var form = chk.closest('form');
                var fieldset = form && form.querySelector('.js-rdti-fieldset');
                var submit = form && form.querySelector('.js-rdti-submit');
                if (!fieldset) return;
                chk.addEventListener('change', function () {
                    fieldset.hidden = !chk.checked;
                    fieldset.disabled = !chk.checked;
                    if (submit) {
                        submit.innerHTML = chk.checked
                            ? '<i class="fas fa-gavel mr-1"></i>Atender y enviar correo con RD'
                            : '<i class="fas fa-gavel mr-1"></i>Marcar como atendida';
                    }
                });
            });

            function generarMensaje(box, forzar) {
                var sel = box.querySelector('.js-rdti-select');
                var inpNum = box.closest('form')?.querySelector('input[name="numero_rd"]');
                var num = (sel && sel.selectedOptions[0]?.dataset.numero) || (inpNum ? inpNum.value.trim() : '');
                num = num.replace(/^R\.?\s?D\.?\s*(N°|N\.°|No\.?)?\s*/i, '').trim();
                var titulo = box.dataset.titulo || 'su Trabajo de Investigación';
                var asunto = box.querySelector('.js-rdti-asunto');
                var mensaje = box.querySelector('.js-rdti-mensaje');
                if (asunto && (forzar || !asunto.dataset.editado)) {
                    asunto.value = 'Aprobación de Trabajo de Investigación' + (num ? ' — RD N° ' + num : '');
                }
                if (mensaje && (forzar || !mensaje.dataset.editado)) {
                    var conNum = num ? ' N.° ' + num : '';
                    mensaje.value = 'Por medio del presente, le comunicamos formalmente que se ha aprobado su Trabajo de Investigación titulado «' + titulo + '».\n\n'
                        + 'Adjuntamos a este correo la Resolución Directoral' + conNum + ' que formaliza dicha aprobación, para su conocimiento y fines correspondientes.';
                }
            }

            document.querySelectorAll('.rt-correo-box').forEach(function (box) {
                var asunto = box.querySelector('.js-rdti-asunto');
                var mensaje = box.querySelector('.js-rdti-mensaje');
                var sel = box.querySelector('.js-rdti-select');
                var btn = box.querySelector('.js-rdti-regenerar');

                if (asunto) asunto.addEventListener('input', function () { asunto.dataset.editado = '1'; });
                if (mensaje) mensaje.addEventListener('input', function () { mensaje.dataset.editado = '1'; });
                if (sel) sel.addEventListener('change', function () { generarMensaje(box, false); });
                if (btn) btn.addEventListener('click', function () {
                    if (asunto) delete asunto.dataset.editado;
                    if (mensaje) delete mensaje.dataset.editado;
                    generarMensaje(box, true);
                });
            });
        })();
    </script>
@endsection
