{{-- Flujo guiado de Revisión de Tesis por Dictaminantes (Paso 2 de Licenciatura):
     - Dictamen 1: Asesor/a (8 días hábiles para responder; si observa, 4 días hábiles para el tesista).
     - Dictamen 2: Docente FID libre (con fechas de ocupación visibles; mismo ciclo).
     Espera $seguimiento, $egresado, $tesis. --}}
@php
    use App\Services\Titulacion\AreasTitulacion;
    use App\Services\Titulacion\FlujoDictamenTesis;
    use Carbon\Carbon;

    $puedeInv = AreasTitulacion::puedeRuta('titulacion.tesis.dictamen.enviar');
    $puedeAsignarD2 = AreasTitulacion::puedeRuta('titulacion.tesis.dictamen.asignar-d2');
    $puedeAsignarExtras = AreasTitulacion::puedeRuta('titulacion.tesis.dictamen.asignar-extras');
    $flujo = $tesis?->flujo_dictamen ?? [];
    $d1 = $flujo['d1'] ?? [];
    $d2 = $flujo['d2'] ?? [];
    $asesorD1 = FlujoDictamenTesis::asesorParaD1($seguimiento);
    $docentesFid = FlujoDictamenTesis::docentesFidDisponibilidad();
    $formatoDefecto = ($flujo['formato_dictamen_url'] ?? null) ?: FlujoDictamenTesis::FORMATO_DICTAMEN_URL;
    $linkTesisDefecto = $tesis?->link_tesis ?? '';

    $d1Aprobado = ($d1['estado'] ?? null) === 'aprobado';
    $fmtFecha = fn ($f) => filled($f) ? Carbon::parse($f)->format('d/m/Y') : '—';
    $badgeDe = fn (?string $est) => match ($est) {
        'aprobado' => ['badge-success', 'Aprobado (Apto)'],
        'enviado' => ['badge-info', 'En revisión'],
        'observado' => ['badge-warning', 'Con observaciones'],
        'levantado' => ['badge-primary', 'Obs. levantadas (reenviar)'],
        default => ['badge-secondary', 'Pendiente'],
    };
@endphp

<div class="border rounded p-3 mb-3 bg-white">
    @if (! \Illuminate\Support\Facades\Schema::hasColumn('titulacion_tesis', 'flujo_dictamen'))
        <div class="alert alert-warning py-2 px-3 small mb-2">
            <i class="fas fa-database mr-1"></i>Falta ejecutar la migración en BD de producción (<code>database/sql_produccion/2026_12_10_flujo_dictamen_tesis.sql</code> o <code>php artisan migrate</code>) para guardar el flujo de dictamen.
        </div>
    @endif
    <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:.5rem;">
        <strong class="small text-uppercase text-muted"><i class="fas fa-clipboard-check mr-1"></i>Flujo de Dictaminantes (Paso 2)</strong>
        <span class="small text-muted">Plazos: <strong>8 días hábiles</strong> dictaminante · <strong>4 días hábiles</strong> levantamiento</span>
    </div>

    {{-- ── DICTAMEN 1: ASESOR ── --}}
    @php
        $est1 = $d1['estado'] ?? 'pendiente';
        [$cls1, $txt1] = $badgeDe($est1);
    @endphp
    <div class="border rounded p-2 mb-3" style="background:#f8fafc;">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:.5rem;">
            <div>
                <strong>1. Dictamen 1 — Asesor/a</strong>
                <span class="small text-muted ml-1">
                    @if ($asesorD1)
                        ({{ $asesorD1['nombre'] }}{{ $asesorD1['email'] ? ' · '.$asesorD1['email'] : ' · sin correo' }})
                    @else
                        (Sin asesor asignado aún)
                    @endif
                </span>
            </div>
            <span class="badge {{ $cls1 }}">{{ $txt1 }}@if (!empty($d1['ronda'])) · Ronda {{ $d1['ronda'] }}@endif</span>
        </div>

        @if ($est1 === 'enviado')
            <div class="small text-info mb-2">
                <i class="fas fa-clock mr-1"></i>Enviado el {{ $fmtFecha($d1['enviado_en'] ?? null) }}. Fecha límite del asesor: <strong>{{ $fmtFecha($d1['fecha_limite_dictamen'] ?? null) }}</strong>.
            </div>
        @elseif ($est1 === 'observado')
            <div class="alert alert-warning py-1 px-2 small mb-2">
                <strong>Con observaciones:</strong> {{ $d1['observacion'] ?: 'Sin detalle.' }}
                <br>Los tesistas tienen hasta el <strong>{{ $fmtFecha($d1['fecha_limite_levantar'] ?? null) }}</strong> para notificar el levantamiento desde su intranet.
            </div>
        @elseif ($est1 === 'levantado')
            <div class="alert alert-info py-1 px-2 small mb-2">
                <i class="fas fa-bell mr-1"></i><strong>Los tesistas levantaron las observaciones el {{ $fmtFecha($d1['levantado_en'] ?? null) }}.</strong> Reenvía al Dictaminante 1 para nueva revisión.
            </div>
        @elseif ($est1 === 'aprobado')
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-1" style="gap:.5rem;">
                <div class="small text-success">
                    <i class="fas fa-check-circle mr-1"></i>Aprobado el {{ $fmtFecha($d1['aprobado_en'] ?? null) }}. Ya puedes continuar con el <strong>Dictamen 2</strong>.
                </div>
                @if ($puedeInv)
                    <form method="POST" action="{{ route('titulacion.tesis.dictamen.resultado', $egresado->id) }}">
                        @csrf
                        <input type="hidden" name="cual" value="d1">
                        <button type="submit" name="resultado" value="pendiente" class="btn btn-xs btn-outline-secondary py-0 px-2 small">
                            <i class="fas fa-undo mr-1"></i>Cambiar a Pendiente
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @if ($puedeInv && ! $d1Aprobado)
            <form method="POST" action="{{ route('titulacion.tesis.dictamen.enviar', $egresado->id) }}" class="mb-2">
                @csrf
                <input type="hidden" name="cual" value="d1">
                <div class="form-row">
                    <div class="col-md-6 mb-2">
                        <label class="small font-weight-bold mb-1">Enlace de Tesis (Google Drive editable)</label>
                        <input type="url" name="enlace_tesis" class="form-control form-control-sm" value="{{ $linkTesisDefecto }}" required placeholder="https://docs.google.com/...">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="small font-weight-bold mb-1">Enlace Formato de Dictamen (opcional · además se adjunta el Word)</label>
                        <input type="url" name="formato_dictamen" class="form-control form-control-sm" value="{{ $d1['formato_url'] ?? $formatoDefecto }}" placeholder="https://docs.google.com/...">
                    </div>
                </div>
                <button type="submit" class="btn btn-sm {{ $est1 === 'levantado' ? 'btn-primary' : 'btn-outline-primary' }}" @disabled(! $asesorD1)>
                    <i class="fas fa-paper-plane mr-1"></i>{{ $est1 === 'levantado' ? 'Reenviar a Dictaminante 1 (8 días hábiles)' : ($est1 === 'enviado' ? 'Reenviar correo a Dictaminante 1' : 'Enviar a Dictaminante 1 (8 días hábiles)') }}
                </button>
            </form>

            <form method="POST" action="{{ route('titulacion.tesis.dictamen.resultado', $egresado->id) }}" enctype="multipart/form-data" class="border-top pt-2">
                @csrf
                <input type="hidden" name="cual" value="d1">
                <div class="form-group mb-2">
                    <input type="text" name="observacion" class="form-control form-control-sm" maxlength="1500" placeholder="Observaciones (opcional si aprueba, recomendado si observa)">
                </div>
                <div class="form-group mb-2">
                    <label class="small text-muted mb-1">Subir informe/dictamen (PDF o Word, opcional · PDF queda guardado en Documentos; en observaciones se adjunta al correo)</label>
                    <input type="file" name="informe_observaciones" accept=".doc,.docx,.pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/pdf" class="form-control-file form-control-sm">
                </div>
                <button type="submit" name="resultado" value="aprobado" class="btn btn-sm btn-success mr-1">
                    <i class="fas fa-check mr-1"></i>Aprobar Dictamen 1 (Apto)
                </button>
                <button type="submit" name="resultado" value="observado" class="btn btn-sm btn-warning mr-1">
                    <i class="fas fa-exclamation-triangle mr-1"></i>Con observaciones (4 días hábiles)
                </button>
                <button type="submit" name="resultado" value="pendiente" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-clock mr-1"></i>Pendiente
                </button>
            </form>
        @endif
    </div>

    {{-- ── DICTAMEN 2: DOCENTE FID LIBRE ── --}}
    @php
        $est2 = $d2['estado'] ?? 'pendiente';
        [$cls2, $txt2] = $badgeDe($est2);
        $d2Aprobado = $est2 === 'aprobado';
        $d2Asignado = ! empty($d2['docente_id']);
        $extrasD2 = array_values(array_filter((array) ($flujo['dictaminantes_extra'] ?? []), 'is_array'));
        $idsExtrasD2 = array_map(fn ($e) => (int) ($e['docente_id'] ?? 0), $extrasD2);
    @endphp
    <div class="border rounded p-2" style="background:{{ $d1Aprobado ? '#f8fafc' : '#f1f5f9' }}; opacity:{{ $d1Aprobado ? '1' : '.72' }};">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:.5rem;">
            <div>
                <strong>2. Dictamen 2 — Docente FID</strong>
                @if ($d2Asignado)
                    <span class="small text-muted ml-1">({{ $d2['nombre'] ?? '' }}{{ !empty($d2['email']) ? ' · '.$d2['email'] : '' }})</span>
                @endif
            </div>
            <span class="badge {{ $cls2 }}">{{ $txt2 }}@if (!empty($d2['ronda'])) · Ronda {{ $d2['ronda'] }}@endif</span>
        </div>

        @if (! $d1Aprobado)
            <div class="small text-muted">Se habilita automáticamente cuando el <strong>Dictamen 1 (Asesor)</strong> quede aprobado.</div>
        @else
            @if ($extrasD2 !== [])
                <div class="small mb-2">
                    <span class="text-muted">Dictaminantes adicionales (van a la RD de fecha de sustentación):</span>
                    @foreach ($extrasD2 as $i => $ex)
                        <span class="badge badge-light border">Dictaminante {{ $i + 3 }} · {{ $ex['nombre'] ?? '' }}</span>
                    @endforeach
                </div>
            @endif

            @if ($puedeAsignarD2 && ! $d2Aprobado)
                <details class="mb-2" @if (! $d2Asignado) open @endif>
                    <summary class="small font-weight-bold" style="cursor:pointer;">
                        <i class="fas fa-user-plus mr-1"></i>{{ $d2Asignado ? 'Cambiar Dictaminante 2' : 'Asignar Dictaminante 2' }} — Área de Investigación
                    </summary>
                    <form method="POST" action="{{ route('titulacion.tesis.dictamen.asignar-d2', $egresado->id) }}" class="mt-2">
                        @csrf
                        <label class="small font-weight-bold mb-1" for="d2-principal-{{ $egresado->id }}">Dictaminante 2 <span class="font-weight-normal text-muted">(revisa la tesis y emite el Dictamen 2)</span></label>
                        <div class="input-group input-group-sm mb-2">
                            <select name="docente_id" id="d2-principal-{{ $egresado->id }}" class="form-control form-control-sm" required>
                                <option value="">— Elegir docente FID —</option>
                                @foreach ($docentesFid as $doc)
                                    <option value="{{ $doc->id }}" @selected((int) ($d2['docente_id'] ?? 0) === $doc->id)>
                                        {{ $doc->nombre }} — {{ $doc->ocupado ? 'Ocupado hasta '.$fmtFecha($doc->hasta).' ('.$doc->cargas->count().' dict.)' : 'Libre' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-save mr-1"></i>Guardar</button>
                            </div>
                        </div>
                    </form>
                </details>
            @elseif (! $d2Asignado)
                <div class="small text-muted mb-2"><i class="fas fa-user-clock mr-1"></i>Pendiente de asignación del Dictaminante 2 por <strong>el Área de Investigación</strong>.</div>
            @endif

            @if ($puedeAsignarExtras)
                <details class="mb-2">
                    <summary class="small font-weight-bold" style="cursor:pointer;">
                        <i class="fas fa-users-cog mr-1"></i>Dictaminantes adicionales (para RD) — Secretaría
                    </summary>
                    <form method="POST" action="{{ route('titulacion.tesis.dictamen.asignar-extras', $egresado->id) }}" class="mt-2">
                        @csrf
                        <div class="small text-muted mb-1">Opcional · Dictaminante 3, 4… que irán en la RD de fecha de sustentación además del Dictaminante 2.</div>
                        <input type="search" class="form-control form-control-sm mb-1" placeholder="Buscar docente…" autocomplete="off"
                               oninput="var t=this.value.toLowerCase();this.nextElementSibling.querySelectorAll('label').forEach(function(l){l.style.display=l.textContent.toLowerCase().indexOf(t)>-1?'':'none';});">
                        <div class="border rounded px-2 py-1 mb-2 bg-white" style="max-height:12rem;overflow-y:auto;">
                            @foreach ($docentesFid as $doc)
                                <label class="d-flex align-items-center small mb-0 py-1" style="gap:.4rem;cursor:pointer;">
                                    <input type="checkbox" name="docentes_ids[]" value="{{ $doc->id }}" @checked(in_array($doc->id, $idsExtrasD2, true))>
                                    <span>{{ $doc->nombre }} <span class="text-muted">— {{ $doc->ocupado ? 'Ocupado hasta '.$fmtFecha($doc->hasta) : 'Libre' }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-save mr-1"></i>Guardar adicionales</button>
                    </form>
                </details>
            @endif

            @if ($est2 === 'enviado')
                <div class="small text-info mb-2">
                    <i class="fas fa-clock mr-1"></i>Enviado el {{ $fmtFecha($d2['enviado_en'] ?? null) }}. Fecha límite del dictaminante: <strong>{{ $fmtFecha($d2['fecha_limite_dictamen'] ?? null) }}</strong>.
                </div>
            @elseif ($est2 === 'observado')
                <div class="alert alert-warning py-1 px-2 small mb-2">
                    <strong>Con observaciones:</strong> {{ $d2['observacion'] ?: 'Sin detalle.' }}
                    <br>Los tesistas tienen hasta el <strong>{{ $fmtFecha($d2['fecha_limite_levantar'] ?? null) }}</strong> para notificar el levantamiento desde su intranet.
                </div>
            @elseif ($est2 === 'levantado')
                <div class="alert alert-info py-1 px-2 small mb-2">
                    <i class="fas fa-bell mr-1"></i><strong>Los tesistas levantaron las observaciones el {{ $fmtFecha($d2['levantado_en'] ?? null) }}.</strong> Reenvía al Dictaminante 2 para nueva revisión.
                </div>
            @elseif ($est2 === 'aprobado')
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem;">
                    <div class="small text-success">
                        <i class="fas fa-check-circle mr-1"></i>Dictamen 2 aprobado el {{ $fmtFecha($d2['aprobado_en'] ?? null) }}. Paso 2 completado.
                    </div>
                    @if ($puedeInv)
                        <form method="POST" action="{{ route('titulacion.tesis.dictamen.resultado', $egresado->id) }}">
                            @csrf
                            <input type="hidden" name="cual" value="d2">
                            <button type="submit" name="resultado" value="pendiente" class="btn btn-xs btn-outline-secondary py-0 px-2 small">
                                <i class="fas fa-undo mr-1"></i>Cambiar a Pendiente
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            @if ($puedeInv && ! $d2Aprobado && $d2Asignado)
                <form method="POST" action="{{ route('titulacion.tesis.dictamen.enviar', $egresado->id) }}" class="mb-2">
                    @csrf
                    <input type="hidden" name="cual" value="d2">
                    <div class="form-row">
                        <div class="col-md-6 mb-2">
                            <label class="small font-weight-bold mb-1">Enlace de Tesis (Google Drive editable)</label>
                            <input type="url" name="enlace_tesis" class="form-control form-control-sm" value="{{ $linkTesisDefecto }}" required placeholder="https://docs.google.com/...">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="small font-weight-bold mb-1">Enlace Formato de Dictamen (opcional · además se adjunta el Word)</label>
                            <input type="url" name="formato_dictamen" class="form-control form-control-sm" value="{{ $d2['formato_url'] ?? $formatoDefecto }}" placeholder="https://docs.google.com/...">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm {{ $est2 === 'levantado' ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="fas fa-paper-plane mr-1"></i>{{ $est2 === 'levantado' ? 'Reenviar a Dictaminante 2 (10 días hábiles)' : ($est2 === 'enviado' ? 'Reenviar correo a Dictaminante 2' : 'Enviar a Dictaminante 2 (10 días hábiles)') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('titulacion.tesis.dictamen.resultado', $egresado->id) }}" enctype="multipart/form-data" class="border-top pt-2">
                    @csrf
                    <input type="hidden" name="cual" value="d2">
                    <div class="form-group mb-2">
                        <input type="text" name="observacion" class="form-control form-control-sm" maxlength="1500" placeholder="Observaciones (opcional si aprueba, recomendado si observa)">
                    </div>
                    <div class="form-group mb-2">
                        <label class="small text-muted mb-1">Subir informe/dictamen (PDF o Word, opcional · PDF queda guardado en Documentos; en observaciones se adjunta al correo)</label>
                        <input type="file" name="informe_observaciones" accept=".doc,.docx,.pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/pdf" class="form-control-file form-control-sm">
                    </div>
                    <button type="submit" name="resultado" value="aprobado" class="btn btn-sm btn-success mr-1">
                        <i class="fas fa-check mr-1"></i>Aprobar Dictamen 2 (Apto)
                    </button>
                    <button type="submit" name="resultado" value="observado" class="btn btn-sm btn-warning mr-1">
                        <i class="fas fa-exclamation-triangle mr-1"></i>Con observaciones (4 días hábiles)
                    </button>
                    <button type="submit" name="resultado" value="pendiente" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-clock mr-1"></i>Pendiente
                    </button>
                </form>
            @endif
        @endif
    </div>
    @php $docsDictamen = ($seguimiento->documentos ?? collect())->where('tipo', 'Dictamen')->values(); @endphp
    @if ($docsDictamen->isNotEmpty())
        <div class="mt-2 pt-2 border-top small">
            <strong class="text-muted">Dictámenes subidos:</strong>
            @foreach ($docsDictamen as $dd)
                <a href="{{ $dd->url }}" target="_blank" rel="noopener" class="badge badge-light border mr-1">
                    <i class="fas fa-file-pdf text-danger mr-1"></i>{{ $dd->descripcion ?: 'Dictamen' }}
                </a>
            @endforeach
        </div>
    @endif
</div>
