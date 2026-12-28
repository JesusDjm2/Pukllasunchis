@php
    $uFicha = auth()->user();
    $layout = match (true) {
        $uFicha?->hasRole('super-admin') => 'layouts.superadmin',
        $uFicha?->hasAnyRole(['admin', 'adminB', 'secretaria', 'gestor-titulacion', 'investigador']) => 'layouts.admin',
        $uFicha?->hasAnyRole(['docente', 'tutor']) => 'layouts.docente',
        $uFicha?->hasRole('alumnoB') => 'layouts.profesionalizacion',
        default => 'layouts.alumno',
    };
    $cursos = $alumno->ciclo
        ? ($cursosAsignados->isNotEmpty() ? $cursosAsignados : ($alumno->ciclo?->cursos ?? collect()))
        : collect();

    $totalHoras = (int) $cursos->sum(fn ($c) => is_numeric($c->horas) ? $c->horas : 0);
    $totalCreditos = (int) $cursos->sum(fn ($c) => is_numeric($c->creditos) ? $c->creditos : 0);
    $nombreCompleto = trim(($alumno->apellidos ?? '') . ', ' . ($alumno->nombres ?? ''), ', ');
@endphp
@extends($layout)
@section('contenido')
<style>
    :root {
        --fm-accent: #b88136;
        --fm-accent-soft: #faf4eb;
        --fm-accent-border: #e7d3b3;
        --fm-ink: #0f172a;
        --fm-ink-2: #334155;
        --fm-muted: #64748b;
        --fm-line: #e2e8f0;
        --fm-surface: #ffffff;
        --fm-bg-soft: #f8fafc;
        --fm-radius: 14px;
    }

    .fm-page {
        max-width: 960px;
        margin: 0 auto;
        padding: 1rem 0.75rem 3rem;
        color: var(--fm-ink);
        font-variant-numeric: tabular-nums;
    }

    /* Barra de acciones superior */
    .fm-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .fm-toolbar-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .fm-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        min-height: 40px;
        padding: 0.5rem 1rem;
        border-radius: 10px;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        transition: transform 0.15s ease, background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .fm-btn:focus-visible {
        outline: 2px solid var(--fm-accent);
        outline-offset: 2px;
    }

    .fm-btn-ghost {
        background: var(--fm-surface);
        color: var(--fm-ink-2);
        border-color: var(--fm-line);
    }

    .fm-btn-ghost:hover {
        background: var(--fm-bg-soft);
        color: var(--fm-ink);
        text-decoration: none;
    }

    .fm-btn-outline {
        background: var(--fm-surface);
        color: var(--fm-accent);
        border-color: var(--fm-accent-border);
    }

    .fm-btn-outline:hover {
        background: var(--fm-accent-soft);
        color: #8f6123;
        text-decoration: none;
    }

    .fm-btn-primary {
        background: var(--fm-accent);
        color: #fff;
        box-shadow: 0 2px 6px rgba(184, 129, 54, 0.28);
    }

    .fm-btn-primary:hover {
        background: #9c6b29;
        color: #fff;
        text-decoration: none;
        transform: translateY(-1px);
    }

    /* Hoja del documento */
    .fm-sheet {
        background: var(--fm-surface);
        border: 1px solid var(--fm-line);
        border-radius: var(--fm-radius);
        box-shadow: 0 12px 32px -12px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .fm-accent-bar {
        height: 5px;
        background: linear-gradient(90deg, #8f6123 0%, #c78d40 55%, #e3be84 100%);
    }

    .fm-body {
        padding: 1.5rem 1.25rem 2rem;
    }

    /* Cabecera institucional */
    .fm-header {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid var(--fm-line);
    }

    .fm-logo {
        height: 58px;
        width: auto;
        object-fit: contain;
    }

    .fm-header-meta {
        width: 100%;
    }

    .fm-eyebrow {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--fm-accent);
        margin: 0 0 0.2rem;
    }

    .fm-title {
        font-size: clamp(1.35rem, 2.6vw, 1.8rem);
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--fm-ink);
        margin: 0;
        line-height: 1.15;
    }

    .fm-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        margin-top: 0.65rem;
    }

    .fm-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.65rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        background: var(--fm-accent-soft);
        color: #8a5e22;
        border: 1px solid var(--fm-accent-border);
    }

    .fm-badge-neutral {
        background: var(--fm-bg-soft);
        color: var(--fm-ink-2);
        border-color: var(--fm-line);
    }

    /* Secciones */
    .fm-section {
        margin-top: 1.5rem;
    }

    .fm-section-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--fm-muted);
        margin: 0 0 0.65rem;
    }

    .fm-section-title::before {
        content: '';
        width: 4px;
        height: 14px;
        border-radius: 2px;
        background: var(--fm-accent);
        flex-shrink: 0;
    }

    /* Grilla de metadatos */
    .fm-grid {
        display: grid;
        grid-template-columns: 1fr;
        border: 1px solid var(--fm-line);
        border-radius: 10px;
        overflow: hidden;
        background: var(--fm-surface);
    }

    .fm-cell {
        padding: 0.7rem 0.9rem;
        border-bottom: 1px solid var(--fm-line);
        min-width: 0;
    }

    .fm-cell:last-child {
        border-bottom: none;
    }

    .fm-label {
        display: block;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--fm-muted);
        margin-bottom: 0.2rem;
    }

    .fm-value {
        display: block;
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--fm-ink);
        word-break: break-word;
    }

    .fm-value-highlight {
        font-size: 1rem;
        font-weight: 700;
        color: var(--fm-ink);
    }

    .fm-value-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        letter-spacing: 0.02em;
    }

    /* Tarjetas resumen */
    .fm-kpis {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.65rem;
        margin-top: 1.25rem;
    }

    .fm-kpi {
        background: var(--fm-bg-soft);
        border: 1px solid var(--fm-line);
        border-radius: 10px;
        padding: 0.7rem 0.85rem;
        text-align: center;
    }

    .fm-kpi-num {
        display: block;
        font-size: clamp(1.1rem, 2vw, 1.35rem);
        font-weight: 800;
        color: var(--fm-ink);
        line-height: 1.1;
    }

    .fm-kpi-label {
        display: block;
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--fm-muted);
        margin-top: 0.2rem;
    }

    /* Tabla de cursos */
    .fm-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid var(--fm-line);
        border-radius: 10px;
    }

    .fm-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
        color: var(--fm-ink);
    }

    .fm-table thead th {
        background: var(--fm-bg-soft);
        color: var(--fm-ink-2);
        font-size: 0.73rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 0.75rem 0.85rem;
        border-bottom: 1.5px solid var(--fm-accent-border);
        text-align: left;
        white-space: nowrap;
    }

    .fm-table tbody td {
        padding: 0.72rem 0.85rem;
        border-bottom: 1px solid var(--fm-line);
        vertical-align: middle;
    }

    .fm-table tbody tr:last-child td {
        border-bottom: none;
    }

    .fm-table tbody tr:nth-child(even) {
        background: #fcfdff;
    }

    .fm-table tbody tr:hover {
        background: var(--fm-accent-soft);
    }

    .fm-table tfoot td {
        background: var(--fm-accent-soft);
        border-top: 1.5px solid var(--fm-accent-border);
        padding: 0.75rem 0.85rem;
        font-weight: 800;
        color: var(--fm-ink);
    }

    .fm-col-num {
        width: 52px;
        text-align: center !important;
        color: var(--fm-muted);
        font-weight: 700;
    }

    .fm-col-stat {
        width: 100px;
        text-align: center !important;
        white-space: nowrap;
    }

    .fm-empty {
        text-align: center;
        padding: 1.75rem 1rem;
        color: var(--fm-muted);
        font-size: 0.9rem;
    }

    .fm-muted-dash {
        color: #94a3b8;
    }

    /* Firmas */
    .fm-signatures {
        display: grid;
        grid-template-columns: 1fr;
        gap: 2.75rem;
        margin-top: 4rem;
        padding-top: 0.5rem;
        break-inside: avoid;
    }

    .fm-sig {
        text-align: center;
    }

    .fm-sig-line {
        width: min(260px, 85%);
        margin: 0 auto 0.55rem;
        border-top: 1.5px solid #475569;
    }

    .fm-sig-name {
        font-size: 0.86rem;
        font-weight: 700;
        color: var(--fm-ink);
        margin: 0;
    }

    .fm-sig-role {
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        color: var(--fm-muted);
        margin: 0.15rem 0 0;
    }

    .fm-foot-note {
        margin-top: 2rem;
        padding-top: 0.85rem;
        border-top: 1px dashed var(--fm-line);
        font-size: 0.75rem;
        color: var(--fm-muted);
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 0.5rem;
    }

    /* Desktop / tablet */
    @media (min-width: 768px) {
        .fm-page {
            padding: 1.5rem 1rem 3.5rem;
        }

        .fm-body {
            padding: 2rem 2.25rem 2.25rem;
        }

        .fm-header {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }

        .fm-header-meta {
            width: auto;
            text-align: right;
        }

        .fm-badges {
            justify-content: flex-end;
        }

        .fm-grid-inst {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .fm-grid-student {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .fm-span-2 {
            grid-column: span 2;
        }

        .fm-cell {
            border-right: 1px solid var(--fm-line);
        }

        .fm-grid-inst .fm-cell:nth-child(4n),
        .fm-grid-inst .fm-cell:last-child,
        .fm-grid-student .fm-cell:last-child,
        .fm-grid-student .fm-row-end {
            border-right: none;
        }

        .fm-grid-inst .fm-cell:nth-last-child(-n+4) {
            border-bottom: none;
        }

        .fm-grid-student .fm-cell:nth-last-child(-n+2) {
            border-bottom: none;
        }

        .fm-signatures {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 2rem;
            margin-top: 4.5rem;
        }
    }

    /* Adaptación a cambio de tema (dim-mode y dark-mode) */
    body.dim-mode {
        --fm-accent: #d4a15a;
        --fm-accent-soft: #2e2a23;
        --fm-accent-border: #5a4b34;
        --fm-ink: #e8eef5;
        --fm-ink-2: #cbd5e1;
        --fm-muted: #94a3b8;
        --fm-line: #3b4454;
        --fm-surface: #252b36;
        --fm-bg-soft: #1f252f;
    }

    body.dark-mode {
        --fm-accent: #e0ad63;
        --fm-accent-soft: #262119;
        --fm-accent-border: #59472e;
        --fm-ink: #f1f5f9;
        --fm-ink-2: #cbd5e1;
        --fm-muted: #94a3b8;
        --fm-line: #334155;
        --fm-surface: #111827;
        --fm-bg-soft: #1b2434;
    }

    body.dim-mode .fm-sheet,
    body.dark-mode .fm-sheet {
        box-shadow: 0 12px 32px -12px rgba(0, 0, 0, 0.55), 0 2px 6px rgba(0, 0, 0, 0.35);
    }

    body.dim-mode .fm-badge,
    body.dark-mode .fm-badge {
        color: #f3c987;
    }

    body.dim-mode .fm-badge-neutral,
    body.dark-mode .fm-badge-neutral {
        color: var(--fm-ink-2);
    }

    body.dim-mode .fm-btn-outline:hover,
    body.dark-mode .fm-btn-outline:hover {
        color: #f3c987;
    }

    body.dim-mode .fm-table tbody tr:nth-child(even),
    body.dark-mode .fm-table tbody tr:nth-child(even) {
        background: rgba(255, 255, 255, 0.025);
    }

    body.dim-mode .fm-sig-line,
    body.dark-mode .fm-sig-line {
        border-top-color: #64748b;
    }

    body.dim-mode .fm-logo,
    body.dark-mode .fm-logo {
        background: rgba(255, 255, 255, 0.94);
        padding: 0.35rem 0.6rem;
        border-radius: 10px;
    }

    /* Impresión A4 profesional (siempre fondo claro) */
    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        body,
        body.dim-mode,
        body.dark-mode {
            --fm-accent: #b88136;
            --fm-accent-soft: #faf4eb;
            --fm-accent-border: #e7d3b3;
            --fm-ink: #0f172a;
            --fm-ink-2: #334155;
            --fm-muted: #64748b;
            --fm-line: #e2e8f0;
            --fm-surface: #ffffff;
            --fm-bg-soft: #f8fafc;
            background: #fff !important;
            color: #0f172a !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body.dim-mode .fm-logo,
        body.dark-mode .fm-logo {
            background: transparent;
            padding: 0;
        }

        body.dim-mode .fm-badge,
        body.dark-mode .fm-badge {
            color: #8a5e22;
        }

        header,
        footer,
        nav,
        #accordionSidebar,
        .sidebar,
        .topbar,
        .fm-toolbar,
        .btn {
            display: none !important;
        }

        #content-wrapper,
        #content,
        .container-fluid {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        .fm-page {
            max-width: 100%;
            margin: 0;
            padding: 0;
        }

        .fm-sheet {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: none;
        }

        .fm-body {
            padding: 1.25rem 1.4rem 1.4rem;
        }

        .fm-table tbody tr {
            break-inside: avoid;
        }

        .fm-signatures {
            margin-top: 3.5rem;
            break-inside: avoid;
        }

        .fm-table tbody tr:hover {
            background: transparent;
        }
    }
</style>

<div class="fm-page">
    <div class="fm-toolbar">
        <a href="javascript:history.back()" class="fm-btn fm-btn-ghost">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver
        </a>
        <div class="fm-toolbar-actions">
            <button type="button" class="fm-btn fm-btn-outline" onclick="window.print()">
                <i class="fas fa-print" aria-hidden="true"></i> Imprimir
            </button>
            <a href="{{ route('alumno.ficha.pdf', $alumno->id) }}" class="fm-btn fm-btn-primary">
                <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar PDF
            </a>
        </div>
    </div>

    <article class="fm-sheet">
        <div class="fm-accent-bar"></div>
        <div class="fm-body">
            {{-- Cabecera institucional --}}
            <header class="fm-header">
                <img src="{{ asset('img/logo-iesp-pukllasunchis.png') }}"
                     alt="EESP Pukllasunchis"
                     class="fm-logo">
                <div class="fm-header-meta">
                    <p class="fm-eyebrow">Documento Oficial de Matrícula</p>
                    <h1 class="fm-title">Ficha de Matrícula</h1>
                    <div class="fm-badges">
                        <span class="fm-badge">
                            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                            {{ $periodoActual?->nombre ?? 'Sin período activo' }}
                        </span>
                        <span class="fm-badge fm-badge-neutral">
                            Ciclo {{ $alumno->ciclo?->nombre ?? '—' }}
                        </span>
                    </div>
                </div>
            </header>

            {{-- Datos de la institución --}}
            <section class="fm-section" aria-labelledby="fm-sec-inst">
                <h2 class="fm-section-title" id="fm-sec-inst">Datos de la Institución</h2>
                <div class="fm-grid fm-grid-inst">
                    <div class="fm-cell fm-span-2">
                        <span class="fm-label">Institución Educativa</span>
                        <span class="fm-value">EESP Pukllasunchis</span>
                    </div>
                    <div class="fm-cell">
                        <span class="fm-label">DRE / UGEL</span>
                        <span class="fm-value">Cusco / Cusco</span>
                    </div>
                    <div class="fm-cell">
                        <span class="fm-label">Código Modular</span>
                        <span class="fm-value fm-value-mono">0928655</span>
                    </div>
                    <div class="fm-cell">
                        <span class="fm-label">Denominación / Gestión</span>
                        <span class="fm-value">EESP · Privado</span>
                    </div>
                    <div class="fm-cell">
                        <span class="fm-label">D.S. / R.M. de Creación</span>
                        <span class="fm-value">D.S. 003-1994-ED</span>
                    </div>
                    <div class="fm-cell fm-span-2">
                        <span class="fm-label">Dirección</span>
                        <span class="fm-value">Calle 7 Diablitos 22, San Blas — Cusco, Cusco</span>
                    </div>
                </div>
            </section>

            {{-- Datos del estudiante --}}
            <section class="fm-section" aria-labelledby="fm-sec-student">
                <h2 class="fm-section-title" id="fm-sec-student">Datos del Estudiante y Programa</h2>
                <div class="fm-grid fm-grid-student">
                    <div class="fm-cell fm-span-2">
                        <span class="fm-label">Apellidos y Nombres</span>
                        <span class="fm-value fm-value-highlight">{{ $nombreCompleto ?: '—' }}</span>
                    </div>
                    <div class="fm-cell fm-row-end">
                        <span class="fm-label">Código de Matrícula (DNI)</span>
                        <span class="fm-value fm-value-mono">{{ $alumno->dni ?? '—' }}</span>
                    </div>
                    <div class="fm-cell fm-span-2">
                        <span class="fm-label">Programa de Estudios / Turno</span>
                        <span class="fm-value">
                            {{ $alumno->programa?->nombre ?? '—' }} (RVM 163-2019-MINEDU) · Turno: Tarde
                        </span>
                    </div>
                    <div class="fm-cell">
                        <span class="fm-label">Resolución de Autorización</span>
                        <span class="fm-value">RD</span>
                    </div>
                </div>
            </section>

            {{-- Resumen rápido --}}
            <div class="fm-kpis" aria-label="Resumen de matrícula">
                <div class="fm-kpi">
                    <span class="fm-kpi-num">{{ $cursos->count() }}</span>
                    <span class="fm-kpi-label">Cursos</span>
                </div>
                <div class="fm-kpi">
                    <span class="fm-kpi-num">{{ $totalHoras }}</span>
                    <span class="fm-kpi-label">Horas Totales</span>
                </div>
                <div class="fm-kpi">
                    <span class="fm-kpi-num">{{ $totalCreditos }}</span>
                    <span class="fm-kpi-label">Créditos Totales</span>
                </div>
            </div>

            {{-- Tabla de cursos --}}
            <section class="fm-section" aria-labelledby="fm-sec-cursos">
                <h2 class="fm-section-title" id="fm-sec-cursos">Cursos en los que se matricula</h2>
                <div class="fm-table-wrap">
                    <table class="fm-table">
                        <thead>
                            <tr>
                                <th class="fm-col-num">N°</th>
                                <th>Curso</th>
                                <th class="fm-col-stat">Horas</th>
                                <th class="fm-col-stat">Créditos</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cursos as $index => $curso)
                                <tr>
                                    <td class="fm-col-num">{{ $index + 1 }}</td>
                                    <td>{{ $curso->nombre }}</td>
                                    <td class="fm-col-stat">
                                        @if (filled($curso->horas))
                                            {{ $curso->horas }}
                                        @else
                                            <span class="fm-muted-dash">—</span>
                                        @endif
                                    </td>
                                    <td class="fm-col-stat">
                                        @if (filled($curso->creditos))
                                            {{ $curso->creditos }}
                                        @else
                                            <span class="fm-muted-dash">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="fm-empty">
                                        No hay cursos asignados para este estudiante en el período actual.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($cursos->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td colspan="2" style="text-align: right;">Total</td>
                                    <td class="fm-col-stat">{{ $totalHoras }}</td>
                                    <td class="fm-col-stat">{{ $totalCreditos }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </section>

            {{-- Firmas --}}
            <div class="fm-signatures">
                <div class="fm-sig">
                    <div class="fm-sig-line"></div>
                    <p class="fm-sig-name">SUÁREZ SÁNCHEZ, RICHARD</p>
                    <p class="fm-sig-role">DIRECTOR(A) GENERAL</p>
                </div>
                <div class="fm-sig">
                    <div class="fm-sig-line"></div>
                    <p class="fm-sig-name">EGUILUZ DUFFY, CECILIA MARIA</p>
                    <p class="fm-sig-role">SECRETARIO(A) ACADÉMICO</p>
                </div>
            </div>

            <div class="fm-foot-note">
                <span>EESP Pukllasunchis · Cusco, Perú</span>
                <span>Emitido el {{ now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>
    </article>
</div>
@endsection
