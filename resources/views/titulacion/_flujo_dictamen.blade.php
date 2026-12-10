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
    $flujo = $tesis?->flujo_dictamen ?? [];
    $d1 = $flujo['d1'] ?? [];
    $d2 = $flujo['d2'] ?? [];
    $asesorD1 = FlujoDictamenTesis::asesorParaD1($seguimiento);
    $docentesFid = FlujoDictamenTesis::docentesFidDisponibilidad();
    $formatoDefecto = $flujo['formato_dictamen_url'] ?? '';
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
            <div class="small text-success mb-2">
                <i class="fas fa-check-circle mr-1"></i>Aprobado el {{ $fmtFecha($d1['aprobado_en'] ?? null) }}. Ya puedes continuar con el <strong>Dictamen 2</strong>.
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
                        <label class="small font-weight-bold mb-1">Enlace Formato de Dictamen (Google)</label>
                        <input type="url" name="formato_dictamen" class="form-control form-control-sm" value="{{ $d1['formato_url'] ?? $formatoDefecto }}" required placeholder="https://docs.google.com/...">
                    </div>
                </div>
                <button type="submit" class="btn btn-sm {{ $est1 === 'levantado' ? 'btn-primary' : 'btn-outline-primary' }}" @disabled(! $asesorD1)>
                    <i class="fas fa-paper-plane mr-1"></i>{{ $est1 === 'levantado' ? 'Reenviar a Dictaminante 1 (8 días hábiles)' : ($est1 === 'enviado' ? 'Reenviar correo a Dictaminante 1' : 'Enviar a Dictaminante 1 (8 días hábiles)') }}
                </button>
            </form>

            @if (in_array($est1, ['enviado', 'levantado'], true))
                <form method="POST" action="{{ route('titulacion.tesis.dictamen.resultado', $egresado->id) }}" class="border-top pt-2">
                    @csrf
                    <input type="hidden" name="cual" value="d1">
                    <div class="form-group mb-2">
                        <input type="text" name="observacion" class="form-control form-control-sm" maxlength="1500" placeholder="Observaciones (opcional si aprueba, recomendado si observa)">
                    </div>
                    <button type="submit" name="resultado" value="aprobado" class="btn btn-sm btn-success mr-1">
                        <i class="fas fa-check mr-1"></i>Aprobar Dictamen 1 (Apto)
                    </button>
                    <button type="submit" name="resultado" value="observado" class="btn btn-sm btn-warning">
                        <i class="fas fa-exclamation-triangle mr-1"></i>Con observaciones (4 días hábiles)
                    </button>
                </form>
            @endif
        @endif
    </div>

    {{-- ── DICTAMEN 2: DOCENTE FID LIBRE ── --}}
    @php
        $est2 = $d2['estado'] ?? 'pendiente';
        [$cls2, $txt2] = $badgeDe($est2);
        $d2Aprobado = $est2 === 'aprobado';
        $d2Asignado = ! empty($d2['docente_id']);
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
            @if ($puedeAsignarD2 && ! $d2Aprobado)
                <form method="POST" action="{{ route('titulacion.tesis.dictamen.asignar-d2', $egresado->id) }}" class="mb-2">
                    @csrf
                    <label class="small font-weight-bold mb-1">Asignar Dictaminante 2 — Secretaría (Docentes FID · disponibilidad actual)</label>
                    <div class="input-group input-group-sm">
                        <select name="docente_id" class="form-control" required>
                            <option value="">— Elegir docente FID —</option>
                            @foreach ($docentesFid as $doc)
                                <option value="{{ $doc->id }}" @selected((int) ($d2['docente_id'] ?? 0) === $doc->id)>
                                    {{ $doc->nombre }} — {{ $doc->ocupado ? 'Ocupado hasta '.$fmtFecha($doc->hasta).' ('.$doc->cargas->count().' dict.)' : 'Libre' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-outline-secondary">Asignar</button>
                        </div>
                    </div>
                </form>
            @elseif (! $d2Asignado)
                <div class="small text-muted mb-2"><i class="fas fa-user-clock mr-1"></i>Pendiente de asignación del Dictaminante 2 por <strong>Secretaría</strong>.</div>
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
                <div class="small text-success">
                    <i class="fas fa-check-circle mr-1"></i>Dictamen 2 aprobado el {{ $fmtFecha($d2['aprobado_en'] ?? null) }}. Paso 2 completado.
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
                            <label class="small font-weight-bold mb-1">Enlace Formato de Dictamen (Google)</label>
                            <input type="url" name="formato_dictamen" class="form-control form-control-sm" value="{{ $d2['formato_url'] ?? $formatoDefecto }}" required placeholder="https://docs.google.com/...">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm {{ $est2 === 'levantado' ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="fas fa-paper-plane mr-1"></i>{{ $est2 === 'levantado' ? 'Reenviar a Dictaminante 2 (8 días hábiles)' : ($est2 === 'enviado' ? 'Reenviar correo a Dictaminante 2' : 'Enviar a Dictaminante 2 (8 días hábiles)') }}
                    </button>
                </form>

                @if (in_array($est2, ['enviado', 'levantado'], true))
                    <form method="POST" action="{{ route('titulacion.tesis.dictamen.resultado', $egresado->id) }}" class="border-top pt-2">
                        @csrf
                        <input type="hidden" name="cual" value="d2">
                        <div class="form-group mb-2">
                            <input type="text" name="observacion" class="form-control form-control-sm" maxlength="1500" placeholder="Observaciones (opcional si aprueba, recomendado si observa)">
                        </div>
                        <button type="submit" name="resultado" value="aprobado" class="btn btn-sm btn-success mr-1">
                            <i class="fas fa-check mr-1"></i>Aprobar Dictamen 2 (Apto)
                        </button>
                        <button type="submit" name="resultado" value="observado" class="btn btn-sm btn-warning">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Con observaciones (4 días hábiles)
                        </button>
                    </form>
                @endif
            @endif
        @endif
    </div>
</div>
