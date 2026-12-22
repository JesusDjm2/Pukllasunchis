@php
    $layout = auth()->user()?->hasRole('super-admin') ? 'layouts.superadmin' : 'layouts.admin';
    $esEdicion = isset($periodo) && $periodo !== null;
    $esFid = ($modalidad ?? 'FID') === 'FID';
    $fechaFinCampo = $esFid ? 'fecha_fin' : 'fecha_cierre';
    $fechaFinEtiqueta = $esFid ? 'Fecha de fin' : 'Fecha de cierre';
    $iconoModalidad = $esFid ? 'fa-user-graduate' : 'fa-chalkboard-teacher';
    $nombreModalidad = $esFid ? 'Formación Inicial Docente (FID)' : 'Profesionalización Docente (PPD)';
    $ejemploNombre = $esFid ? 'Ej. Admisión FID ' . now()->year : 'Ej. Admisión Profesionalización Docente ' . (now()->year + 1);

    $valorNombre = old('nombre', $esEdicion ? $periodo->nombre : '');
    $valorAnio = old('anio', $esEdicion ? $periodo->anio : now()->year);
    $valorInicio = old('fecha_inicio', $esEdicion && $periodo->fecha_inicio ? \Carbon\Carbon::parse($periodo->fecha_inicio)->format('Y-m-d') : '');
    $valorFin = old($fechaFinCampo, $esEdicion && $periodo->{$fechaFinCampo} ? \Carbon\Carbon::parse($periodo->{$fechaFinCampo})->format('Y-m-d') : '');
    $valorEstado = (bool) old('estado', $esEdicion ? $periodo->estado : false);
    $valorBeca = $esFid ? (bool) old('beca_habilitada', $esEdicion ? $periodo->beca_habilitada : false) : false;

    $chipsHero = [];
    if ($esEdicion) {
        $abiertoAhora = $periodo->estaAbierto();
        $chipsHero[] = [
            'icono' => $abiertoAhora ? 'fa-door-open' : ($periodo->estado ? 'fa-clock' : 'fa-pause-circle'),
            'texto' => $abiertoAhora ? 'Inscripciones abiertas' : ($periodo->estado ? 'Activo (fuera de ventana)' : 'Inactivo'),
            'clase' => $abiertoAhora ? 'is-ok' : 'is-warn',
        ];
        if (isset($periodo->postulantes_count) || method_exists($periodo, 'postulantes')) {
            $totalPost = $periodo->postulantes_count ?? $periodo->postulantes()->count();
            $chipsHero[] = [
                'icono' => 'fa-users',
                'texto' => $totalPost . ' ' . ($totalPost === 1 ? 'postulante' : 'postulantes'),
            ];
        }
    } else {
        $chipsHero[] = [
            'icono' => $iconoModalidad,
            'texto' => $nombreModalidad,
        ];
    }
@endphp

@extends($layout)
@section('titulo', $titulo)

@section('contenido')
<div class="container-fluid py-3 al-ui">
    @include('alumnos.postulantes.partials.admision-hero', [
        'seccion' => 'convocatorias',
        'kicker' => 'Módulo de Admisión · ' . ($esFid ? 'Periodos FID' : 'Periodos PPD'),
        'titulo' => $titulo,
        'subtitulo' => $subtitulo,
        'chips' => $chipsHero,
    ])

    <style>
        .adm-form-wrap { max-width: 1180px; }
        .adm-grid-2-1 { display: grid; grid-template-columns: 2fr 1fr; gap: 1rem 1.1rem; }
        .adm-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem 1.1rem; }
        @media (max-width: 767.98px) {
            .adm-grid-2-1, .adm-grid-2 { grid-template-columns: 1fr; }
        }
        .adm-label { display: flex; flex-direction: column; gap: .35rem; margin: 0; font-size: .78rem; font-weight: 700; color: var(--al-suave); }
        .adm-label .adm-req { color: var(--al-mal); margin-left: 2px; }
        .adm-help { font-size: .75rem; color: var(--al-suave); font-weight: 500; margin-top: .25rem; line-height: 1.4; }
        .adm-switch-card {
            display: flex; align-items: flex-start; gap: .85rem; padding: .95rem 1rem;
            border: 1px solid var(--al-borde); border-radius: 12px; background: var(--al-fondo-2);
            cursor: pointer; transition: border-color .15s ease, background-color .15s ease;
        }
        .adm-switch-card:hover { border-color: var(--al-oro); }
        .adm-switch-card + .adm-switch-card { margin-top: .75rem; }
        .adm-switch-card input[type="checkbox"] {
            width: 1.15rem; height: 1.15rem; margin-top: .15rem; accent-color: var(--al-ok); flex: none; cursor: pointer;
        }
        .adm-switch-titulo { font-size: .9rem; font-weight: 700; color: var(--al-texto); display: block; }
        .adm-switch-desc { font-size: .78rem; color: var(--al-suave); margin-top: .2rem; line-height: 1.45; display: block; }
        .adm-preview-box { padding: 1rem 1.1rem; border-radius: 12px; background: var(--al-fondo-2); border: 1px solid var(--al-borde); }
        .adm-preview-nombre { font-size: 1rem; font-weight: 800; color: var(--al-texto); margin: .45rem 0 .25rem; word-break: break-word; }
        .adm-preview-meta { font-size: .8rem; color: var(--al-suave); display: flex; flex-direction: column; gap: .35rem; margin-top: .65rem; }
        .adm-preview-meta div { display: flex; align-items: center; gap: .45rem; }
        .adm-preview-meta i { width: 1rem; text-align: center; color: var(--al-oro-2); }
        .adm-invalid { border-color: var(--al-mal) !important; }
        .adm-error-txt { font-size: .75rem; color: var(--al-mal); font-weight: 600; margin-top: .2rem; }
    </style>

    <div class="adm-form-wrap">
        {{-- Navegación de regreso --}}
        <div class="mb-3 d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem;">
            <a href="{{ route('admin-fids.index') }}" class="al-btn al-btn-borde al-btn-sm">
                <i class="fas fa-arrow-left"></i> Volver a Convocatorias
            </a>
        </div>

        {{-- Alertas --}}
        @if ($errors->any())
            <div class="al-aviso is-mal" role="alert">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Revisa los campos del formulario:</strong>
                    <ul class="mb-0 mt-1 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="al-aviso is-mal" role="alert">
                <i class="fas fa-times-circle"></i>
                <div><strong>Error:</strong> {{ session('error') }}</div>
            </div>
        @endif

        <form action="{{ $action }}" method="POST" class="al-form" id="formPeriodoAdmision">
            @csrf
            @if ($esEdicion)
                @method('PUT')
            @endif

            <div class="row">
                {{-- Columna principal --}}
                <div class="col-lg-8">
                    {{-- Datos generales y fechas --}}
                    <div class="al-card">
                        <div class="al-card-cab">
                            <div class="al-card-cab-icono"><i class="fas {{ $iconoModalidad }}"></i></div>
                            <div>
                                <h2>Datos de la convocatoria</h2>
                                <p>{{ $nombreModalidad }} — define el nombre, año y ventana de inscripción.</p>
                            </div>
                        </div>
                        <div class="al-card-cuerpo">
                            <div class="adm-grid-2-1 mb-3">
                                <label class="adm-label">
                                    <span>Nombre del proceso <span class="adm-req">*</span></span>
                                    <input type="text" name="nombre" id="inpNombre"
                                        class="al-campo @error('nombre') adm-invalid @enderror"
                                        value="{{ $valorNombre }}"
                                        placeholder="{{ $ejemploNombre }}"
                                        maxlength="255" required>
                                    @error('nombre')
                                        <span class="adm-error-txt">{{ $message }}</span>
                                    @enderror
                                </label>

                                <label class="adm-label">
                                    <span>Año <span class="adm-req">*</span></span>
                                    <input type="number" name="anio" id="inpAnio" min="2015" max="2100"
                                        class="al-campo @error('anio') adm-invalid @enderror"
                                        value="{{ $valorAnio }}" required>
                                    @error('anio')
                                        <span class="adm-error-txt">{{ $message }}</span>
                                    @enderror
                                </label>
                            </div>

                            <div class="adm-grid-2">
                                <label class="adm-label">
                                    <span>Fecha de inicio de inscripciones</span>
                                    <input type="date" name="fecha_inicio" id="inpInicio"
                                        class="al-campo @error('fecha_inicio') adm-invalid @enderror"
                                        value="{{ $valorInicio }}">
                                    @error('fecha_inicio')
                                        <span class="adm-error-txt">{{ $message }}</span>
                                    @enderror
                                </label>

                                <label class="adm-label">
                                    <span>{{ $fechaFinEtiqueta }} de inscripciones</span>
                                    <input type="date" name="{{ $fechaFinCampo }}" id="inpFin"
                                        class="al-campo @error($fechaFinCampo) adm-invalid @enderror"
                                        value="{{ $valorFin }}">
                                    @error($fechaFinCampo)
                                        <span class="adm-error-txt">{{ $message }}</span>
                                    @enderror
                                </label>
                            </div>
                            <p class="adm-help mb-0 mt-2">
                                <i class="fas fa-info-circle mr-1"></i>
                                Si indicas fechas, los postulantes solo podrán inscribirse <strong>desde la fecha de inicio hasta la fecha de cierre</strong> (inclusive). Si las dejas en blanco, estará abierto mientras el proceso esté activo.
                            </p>
                            <div id="alertaRangoFechas" class="al-aviso is-mal mt-2 mb-0" style="display:none;">
                                <i class="fas fa-calendar-times"></i>
                                <div>La fecha de cierre no puede ser anterior a la fecha de inicio.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Estado y opciones --}}
                    <div class="al-card">
                        <div class="al-card-cab">
                            <div class="al-card-cab-icono"><i class="fas fa-sliders-h"></i></div>
                            <div>
                                <h2>Estado y visibilidad</h2>
                                <p>Controla si esta convocatoria es el proceso vigente para los postulantes.</p>
                            </div>
                        </div>
                        <div class="al-card-cuerpo">
                            <label class="adm-switch-card" for="chkEstado">
                                <input type="hidden" name="estado" value="0">
                                <input type="checkbox" name="estado" value="1" id="chkEstado"
                                    {{ $valorEstado ? 'checked' : '' }}>
                                <span>
                                    <span class="adm-switch-titulo">Proceso activo</span>
                                    <span class="adm-switch-desc">
                                        Marca esta convocatoria como el proceso vigente de {{ $modalidad }}.
                                        Si hay otro periodo activo, se desactivará automáticamente.
                                        <strong>Si la fecha de inicio es futura, no se abrirán inscripciones hoy</strong>; se habilitarán automáticamente al llegar esa fecha.
                                    </span>
                                </span>
                            </label>

                            @if ($esFid)
                                <label class="adm-switch-card" for="chkBeca">
                                    <input type="hidden" name="beca_habilitada" value="0">
                                    <input type="checkbox" name="beca_habilitada" value="1" id="chkBeca"
                                        {{ $valorBeca ? 'checked' : '' }}>
                                    <span>
                                        <span class="adm-switch-titulo">Habilitar postulación por BECA 18</span>
                                        <span class="adm-switch-desc">
                                            Muestra la opción de postulación por modalidad BECA 18 dentro del formulario público de admisión FID.
                                        </span>
                                    </span>
                                </label>
                            @endif
                        </div>
                        <div class="al-form-pie">
                            <a href="{{ route('admin-fids.index') }}" class="al-btn al-btn-borde">
                                Cancelar
                            </a>
                            <button type="submit" class="al-btn {{ $esEdicion ? 'al-btn-petroleo' : 'al-btn-verde' }}" id="btnGuardarPeriodo">
                                <i class="fas {{ $esEdicion ? 'fa-save' : 'fa-check' }}"></i>
                                {{ $esEdicion ? 'Actualizar periodo' : 'Guardar periodo' }}
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Columna lateral: vista previa en vivo --}}
                <div class="col-lg-4">
                    <div class="al-card">
                        <div class="al-card-cab">
                            <div class="al-card-cab-icono"><i class="fas fa-eye"></i></div>
                            <div>
                                <h2>Resumen en vivo</h2>
                                <p>Cómo funcionará según tu configuración.</p>
                            </div>
                        </div>
                        <div class="al-card-cuerpo">
                            <div class="adm-preview-box">
                                <span id="prevBadge" class="al-badge is-muted">Inactivo</span>
                                <div class="adm-preview-nombre" id="prevNombre">
                                    {{ $valorNombre ?: 'Nombre del periodo' }}
                                </div>
                                <div class="adm-preview-meta">
                                    <div>
                                        <i class="fas fa-calendar"></i>
                                        <span>Año: <strong id="prevAnio">{{ $valorAnio }}</strong></span>
                                    </div>
                                    <div>
                                        <i class="fas fa-hourglass-start"></i>
                                        <span>Inicio: <strong id="prevInicio">—</strong></span>
                                    </div>
                                    <div>
                                        <i class="fas fa-hourglass-end"></i>
                                        <span>Cierre: <strong id="prevFin">—</strong></span>
                                    </div>
                                    <div id="prevDuracionRow" style="display:none;">
                                        <i class="fas fa-clock"></i>
                                        <span>Duración: <strong id="prevDuracion">—</strong></span>
                                    </div>
                                </div>
                            </div>

                            <div class="al-aviso is-info mt-3 mb-0">
                                <i class="fas fa-shield-alt"></i>
                                <div id="prevExplicacion" style="font-size:.82rem; line-height:1.45;">
                                    Cargando estado...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const hoyIso = @json(now()->toDateString());
    const inpNombre = document.getElementById('inpNombre');
    const inpAnio = document.getElementById('inpAnio');
    const inpInicio = document.getElementById('inpInicio');
    const inpFin = document.getElementById('inpFin');
    const chkEstado = document.getElementById('chkEstado');

    const prevBadge = document.getElementById('prevBadge');
    const prevNombre = document.getElementById('prevNombre');
    const prevAnio = document.getElementById('prevAnio');
    const prevInicio = document.getElementById('prevInicio');
    const prevFin = document.getElementById('prevFin');
    const prevDuracionRow = document.getElementById('prevDuracionRow');
    const prevDuracion = document.getElementById('prevDuracion');
    const prevExplicacion = document.getElementById('prevExplicacion');
    const alertaRango = document.getElementById('alertaRangoFechas');
    const btnGuardar = document.getElementById('btnGuardarPeriodo');

    function formatearFecha(iso) {
        if (!iso) return 'Sin límite';
        const partes = iso.split('-');
        if (partes.length !== 3) return iso;
        return partes[2] + '/' + partes[1] + '/' + partes[0];
    }

    function diasEntre(isoA, isoB) {
        const a = new Date(isoA + 'T00:00:00');
        const b = new Date(isoB + 'T00:00:00');
        return Math.round((b - a) / 86400000);
    }

    function actualizarResumen() {
        const nombre = inpNombre.value.trim();
        const anio = inpAnio.value.trim();
        const inicio = inpInicio.value;
        const fin = inpFin.value;
        const activo = chkEstado.checked;

        prevNombre.textContent = nombre || 'Nombre del periodo';
        prevAnio.textContent = anio || '—';
        prevInicio.textContent = formatearFecha(inicio);
        prevFin.textContent = formatearFecha(fin);

        const rangoInvalido = inicio && fin && fin < inicio;
        alertaRango.style.display = rangoInvalido ? 'flex' : 'none';
        btnGuardar.disabled = rangoInvalido;

        if (inicio && fin && !rangoInvalido) {
            const dias = diasEntre(inicio, fin) + 1;
            prevDuracionRow.style.display = 'flex';
            prevDuracion.textContent = dias + (dias === 1 ? ' día' : ' días');
        } else {
            prevDuracionRow.style.display = 'none';
        }

        if (!activo) {
            prevBadge.className = 'al-badge is-muted';
            prevBadge.textContent = 'Inactivo';
            prevExplicacion.innerHTML = 'Este proceso está <strong>inactivo</strong>. El formulario público permanecerá cerrado aunque esté dentro de las fechas.';
            return;
        }

        if (rangoInvalido) {
            prevBadge.className = 'al-badge is-mal';
            prevBadge.textContent = 'Rango inválido';
            prevExplicacion.innerHTML = 'Corrige las fechas: la fecha de cierre debe ser igual o posterior a la de inicio.';
            return;
        }

        if (inicio && hoyIso < inicio) {
            const faltan = diasEntre(hoyIso, inicio);
            prevBadge.className = 'al-badge is-info';
            prevBadge.textContent = 'Programado · Abre el ' + formatearFecha(inicio);
            prevExplicacion.innerHTML = 'El proceso quedará marcado como vigente, pero <strong>hoy no podrán inscribirse</strong>. El formulario se abrirá automáticamente en <strong>' + faltan + (faltan === 1 ? ' día' : ' días') + '</strong> (' + formatearFecha(inicio) + ').';
        } else if (fin && hoyIso > fin) {
            prevBadge.className = 'al-badge is-warn';
            prevBadge.textContent = 'Finalizado · Cerró el ' + formatearFecha(fin);
            prevExplicacion.innerHTML = 'El proceso está activo, pero su fecha de cierre ya pasó. El formulario público aparece <strong>cerrado</strong>.';
        } else {
            prevBadge.className = 'al-badge is-ok';
            prevBadge.textContent = 'En curso · Inscripciones abiertas';
            prevExplicacion.innerHTML = 'Las inscripciones están <strong>abiertas desde hoy</strong>' + (fin ? ' hasta el <strong>' + formatearFecha(fin) + '</strong>.' : ' sin fecha de cierre definida.');
        }
    }

    [inpNombre, inpAnio, inpInicio, inpFin].forEach(el => el.addEventListener('input', actualizarResumen));
    [inpInicio, inpFin, chkEstado].forEach(el => el.addEventListener('change', actualizarResumen));
    actualizarResumen();
})();
</script>
@endsection
