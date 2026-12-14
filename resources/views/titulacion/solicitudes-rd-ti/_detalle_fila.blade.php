@php
    use App\Models\Titulacion\Solicitud;

    $s = $r->solicitante;
    $pendiente = $r->estado === 'recibida';
    $informes = $r->urls('archivo');
    $actas = $r->urls('acta_ti');
    $comprobantes = $r->urls('comprobante');
    $fichaDe = $r->seguimiento?->user_id ?? ($s?->seguimientoTitulacion ? $s->id : null);
    $integrantes = collect($r->integrantes ?? [])->filter(fn ($i) => filled($i['nombre'] ?? null))->values();
    $volverA = $volverA ?? '';
@endphp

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
                @if ($volverA)<input type="hidden" name="volver_a" value="{{ $volverA }}">@endif
                <label class="rt-campo">N° de R.D. <small>(opcional; también puedes emitirla en su ficha)</small>
                    <input type="text" name="numero_rd" maxlength="100" placeholder="Ej.: 0125-2026-DG-EESPP" class="form-control form-control-sm" value="{{ old('fila') == $r->id ? old('numero_rd') : $rdNumDef }}">
                </label>
                <label class="rt-campo">Mensaje para la intranet <small>(opcional)</small>
                    <textarea name="mensaje" rows="2" maxlength="1500" class="form-control form-control-sm">{{ old('fila') == $r->id ? old('mensaje') : '' }}</textarea>
                </label>
                @if ($puedeCorreo)
                    <div class="custom-control custom-checkbox mt-1">
                        <input type="checkbox" class="custom-control-input js-rdti-toggle" id="enviar-correo-{{ $volverA ?: 'b' }}-{{ $r->id }}" name="enviar_correo" value="1" @checked($enviarPorDefecto)>
                        <label class="custom-control-label small font-weight-bold" for="enviar-correo-{{ $volverA ?: 'b' }}-{{ $r->id }}">
                            Responder por correo adjuntando la RD
                        </label>
                    </div>
                    <fieldset class="rounded p-2 js-rdti-fieldset" style="border:1px solid var(--t-borde, #dee2e6);background:var(--t-fondo-2, #f8fafc);" @if (! $enviarPorDefecto) hidden disabled @endif>
                        @include('titulacion.solicitudes-rd-ti._correo_rd', [
                            'r' => $r,
                            'rds' => $rdsSol,
                            'destinos' => $destsSol,
                            'prefix' => ($volverA ?: 'atender').'-'.$r->id,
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
                        @if ($volverA)<input type="hidden" name="volver_a" value="{{ $volverA }}">@endif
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
                <form method="POST" action="{{ route('titulacion.solicitudes-rd-ti.correo', $r->id) }}" enctype="multipart/form-data" class="rt-atender mt-2 p-2 rounded" style="border:1px solid var(--t-borde, #dee2e6);background:var(--t-fondo-2, #f8fafc);">
                    @csrf
                    <input type="hidden" name="fila" value="{{ $r->id }}">
                    @if ($volverA)<input type="hidden" name="volver_a" value="{{ $volverA }}">@endif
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
