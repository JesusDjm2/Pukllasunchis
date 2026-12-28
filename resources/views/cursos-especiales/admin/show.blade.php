@extends($layout ?? 'layouts.superadmin')
@section('titulo', 'Estructura: ' . $curso->nombre)
@php $rp = $rp ?? 'ce.cursos'; @endphp

@push('styles')
    <style>
        /* ── Sticky toolbar ── */
        .cea-toolbar {
            position: sticky;
            top: 0;
            z-index: 200;
            background: #fff;
            border-bottom: 2px solid #e9ecef;
            padding: .85rem 1.5rem;
            display: flex;
            align-items: center;
            gap: .75rem;
            flex-wrap: wrap;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .06);
            margin: 0 -1.5rem 1.75rem;
        }

        .cea-toolbar-back {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            color: #4e73df;
            font-weight: 700;
            font-size: .85rem;
            text-decoration: none;
        }

        .cea-toolbar-back:hover {
            opacity: .75;
            text-decoration: none;
            color: #4e73df;
        }

        .cea-toolbar-title {
            font-weight: 800;
            font-size: .95rem;
            color: #2d3561;
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .cea-btn {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem 1rem;
            border-radius: .5rem;
            font-size: .8rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: opacity .15s, transform .12s;
        }

        .cea-btn:hover {
            opacity: .85;
            transform: translateY(-1px);
            text-decoration: none;
        }

        .cea-btn-primary {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: #fff;
        }

        .cea-btn-primary:hover {
            color: #fff;
        }

        /* ── Tabs estilo Udemy / Coursera / Platzi ── */
        .cea-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
            border-bottom: 2px solid #e9ecef;
            margin-bottom: 1.5rem;
            padding-bottom: .05rem;
        }
        .cea-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .65rem 1.15rem;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: .88rem;
            font-weight: 700;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            cursor: pointer;
            transition: color .15s, border-color .15s;
        }
        .cea-tab-btn:hover { color: #2d3561; }
        .cea-tab-btn.active {
            color: #224abe;
            border-bottom-color: #4e73df;
        }
        .cea-tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 20px;
            padding: 0 .45rem;
            border-radius: 99px;
            font-size: .72rem;
            font-weight: 800;
            background: #e8eefc;
            color: #224abe;
        }
        .cea-tab-pane { display: none; }
        .cea-tab-pane.active { display: block; }
        .cea-hdr-pill {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            padding: .22rem .65rem;
            border-radius: 99px;
            font-size: .74rem;
            font-weight: 700;
            background: rgba(255, 255, 255, .18);
            color: #fff !important;
            white-space: nowrap;
        }
        .cea-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .cea-kpi-card {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: .85rem;
            padding: 1rem 1.2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .05);
        }
        .cea-kpi-val {
            font-size: 1.65rem;
            font-weight: 800;
            color: #2d3561;
            line-height: 1.1;
        }
        .cea-kpi-lbl {
            font-size: .76rem;
            font-weight: 600;
            color: #64748b;
            margin-top: .25rem;
        }

        /* ── Level card ── */
        .cea-nivel {
            border-radius: .9rem;
            overflow: hidden;
            box-shadow: 0 2px 14px rgba(0, 0, 0, .07);
            margin-bottom: 1.5rem;
            border: 1px solid #e9ecef;
        }

        .cea-nivel-hdr {
            display: flex;
            align-items: center;
            gap: .85rem;
            padding: 1rem 1.25rem;
            background: linear-gradient(135deg, #2d3561, #4e73df);
            color: #fff;
        }

        .cea-nivel-num {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .82rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .cea-nivel-name {
            font-weight: 700;
            font-size: .95rem;
            flex: 1;
        }

        .cea-nivel-actions {
            display: flex;
            gap: .4rem;
            flex-shrink: 0;
        }

        .cea-ico-btn {
            width: 30px;
            height: 30px;
            border-radius: .4rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .78rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: opacity .15s;
        }

        .cea-ico-btn:hover {
            opacity: .8;
            text-decoration: none;
        }

        .cea-ico-btn.add {
            background: rgba(28, 200, 138, .8);
            color: #fff;
        }

        .cea-ico-btn.edit {
            background: rgba(246, 194, 62, .9);
            color: #fff;
        }

        .cea-ico-btn.delete {
            background: rgba(231, 74, 59, .85);
            color: #fff;
        }

        /* ── Level body ── */
        .cea-nivel-body {
            padding: 1rem;
            background: #f8f9fc;
        }

        /* ── Unit card ── */
        .cea-unit {
            background: #fff;
            border-radius: .7rem;
            border: 1px solid #e9ecef;
            margin-bottom: .85rem;
            overflow: hidden;
        }

        .cea-unit-hdr {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .75rem 1rem;
            background: #fff;
            border-bottom: 1px solid #f0f0f0;
        }

        .cea-unit-icon {
            color: #36b9cc;
            font-size: .9rem;
            flex-shrink: 0;
        }

        .cea-unit-name {
            font-weight: 700;
            font-size: .88rem;
            color: #2d3561;
            flex: 1;
        }

        .cea-unit-desc {
            font-size: .75rem;
            color: #aaa;
        }

        .cea-unit-actions {
            display: flex;
            gap: .3rem;
            flex-shrink: 0;
        }

        /* ── Content list ── */
        .cea-content-list {
            padding: .5rem .85rem .75rem;
        }

        .cea-content-section-label {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: #aaa;
            margin: .6rem 0 .35rem;
            display: flex;
            align-items: center;
            gap: .4rem;
        }

        .cea-content-section-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #eee;
        }

        .cea-item {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .55rem .75rem;
            border-radius: .5rem;
            margin-bottom: .25rem;
            background: #f8f9fc;
            border: 1px solid #f0f0f0;
            transition: background .15s;
        }

        .cea-item:hover {
            background: #f0f4ff;
        }

        .cea-item-icon {
            width: 28px;
            height: 28px;
            border-radius: .4rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .72rem;
            flex-shrink: 0;
        }

        .cea-item-icon.texto {
            background: #e8f0ff;
            color: #4e73df;
        }

        .cea-item-icon.audio {
            background: #e0fbf4;
            color: #1cc88a;
        }

        .cea-item-icon.video {
            background: #fde8e8;
            color: #e74a3b;
        }

        .cea-item-icon.mixto {
            background: #f0eeff;
            color: #8338ec;
        }

        .cea-item-icon.ejercicio {
            background: #fff3cd;
            color: #f6c23e;
        }

        .cea-item-name {
            font-size: .84rem;
            font-weight: 600;
            color: #2d3561;
            flex: 1;
            min-width: 0;
        }

        .cea-item-name small {
            font-weight: 400;
            color: #aaa;
            display: block;
            font-size: .72rem;
        }

        .cea-item-acts {
            display: flex;
            gap: .25rem;
            flex-shrink: 0;
        }

        .cea-item-act {
            width: 26px;
            height: 26px;
            border-radius: .35rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .72rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: opacity .12s;
        }

        .cea-item-act:hover {
            opacity: .75;
            text-decoration: none;
        }

        .cea-item-act.edit {
            background: #fff3cd;
            color: #dda20a;
        }

        .cea-item-act.delete {
            background: #fde8e8;
            color: #e74a3b;
        }

        .cea-empty-unit {
            text-align: center;
            padding: 1rem;
            color: #ccc;
            font-size: .82rem;
        }

        /* ── Accordion toggle areas ── */
        .cea-acc-toggle {
            display: flex; align-items: center; gap: .85rem;
            flex: 1; cursor: pointer; min-width: 0; padding: 0;
        }
        .cea-unit-hdr .cea-acc-toggle {
            gap: .65rem;
        }
        .cea-acc-chev {
            font-size: .7rem; opacity: .65;
            transition: transform .28s ease;
            flex-shrink: 0;
        }
        .cea-nivel-body { overflow: hidden; }
        .cea-content-list { overflow: hidden; }

        /* ── Inscritos table ── */
        .cea-inscritos-table thead th {
            font-size: .72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #999;
            border-top: none;
            padding: .5rem .75rem;
            background: #f8f9fc;
        }

        /* Group row */
        .cea-group-row {
            cursor: pointer;
            background: #f3f0ff;
            border-left: 3px solid #8338ec;
            transition: background .15s;
        }
        .cea-group-row:hover { background: #ede8ff; }
        .cea-group-row td { border-top: 4px solid #fff; }

        .cea-group-badge-count {
            font-size: .68rem;
            font-weight: 700;
            background: rgba(131,56,236,.12);
            color: #8338ec;
            border-radius: 99px;
            padding: .1rem .5rem;
            margin-left: .15rem;
        }

        /* Student rows */
        .cea-student-row { transition: background .1s; }
        .cea-student-row:hover { background: #fafbff; }
        .cea-student-row td { border-top: 1px solid #f5f5f5; }

        /* Mini progress bar */
        .cea-bar-wrap {
            height: 6px;
            background: #e9ecef;
            border-radius: 99px;
            overflow: hidden;
            min-width: 60px;
        }
        .cea-bar-fill {
            height: 100%;
            border-radius: 99px;
            transition: width .6s ease;
        }
        .cea-bar-pct {
            font-size: .75rem;
            font-weight: 700;
            white-space: nowrap;
            display: inline-block;
            margin-top: .15rem;
        }

        /* ── Chip de respuesta correcta en ejercicios ── */
        .cea-resp-chip {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            margin-top: .25rem;
            padding: .15rem .55rem;
            background: rgba(28, 200, 138, .1);
            color: #0d7a54;
            border: 1px solid rgba(28, 200, 138, .25);
            border-radius: 99px;
            font-size: .7rem;
            font-weight: 600;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* ── Mini reproductor de audio en ejercicios ── */
        .cea-audio-mini-btn {
            width: 26px;
            height: 26px;
            border-radius: .35rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .68rem;
            border: none;
            cursor: pointer;
            background: rgba(28, 200, 138, .15);
            color: #1cc88a;
            transition: background .15s, color .15s;
            flex-shrink: 0;
        }
        .cea-audio-mini-btn:hover { background: rgba(28, 200, 138, .3); }
        .cea-audio-mini-btn.playing { background: #1cc88a; color: #fff; }

        @media (max-width: 576px) {
            .cea-toolbar {
                padding: .75rem 1rem;
            }

            .cea-nivel-hdr {
                flex-wrap: wrap;
            }

            .cea-unit-hdr {
                flex-wrap: wrap;
            }
        }
    </style>
@endpush

@section('contenido')
    {{-- Sticky toolbar --}}
    <div class="cea-toolbar mx-2">
        <a href="{{ route($rp . '.index') }}" class="cea-toolbar-back">
            <i class="fas fa-arrow-left"></i> Mis Cursos
        </a>
        <span style="color:#dee2e6">|</span>
        <span class="cea-toolbar-title"><i class="fas fa-sitemap mr-1" style="color:#4e73df"></i>{{ $curso->nombre }}</span>
        <a href="{{ route($rp . '.niveles.create', $curso) }}" class="cea-btn cea-btn-primary ml-auto">
            <i class="fas fa-plus"></i> Agregar Nivel
        </a>
        <a href="{{ route($rp . '.edit', $curso) }}" class="cea-btn" style="background:#fff3cd;color:#dda20a">
            <i class="fas fa-edit"></i> Editar Curso
        </a>
    </div>

    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: '¡Listo!',
                    text: @json(session('success')),
                    confirmButtonColor: '#28a745',
                    timer: 4000,
                    timerProgressBar: true
                });
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: @json(session('error')),
                    confirmButtonColor: '#dc3545'
                });
            });
        </script>
    @endif

    {{-- Pestañas de gestión (Contenido | Estudiantes | Analítica) --}}
    <div class="cea-tabs" role="tablist" aria-label="Secciones del curso">
        <button type="button" class="cea-tab-btn active" role="tab" aria-selected="true" data-cea-tab="contenido">
            <i class="fas fa-sitemap"></i> Contenido
            <span class="cea-tab-badge">{{ $curso->niveles->count() }}</span>
        </button>
        <button type="button" class="cea-tab-btn" role="tab" aria-selected="false" data-cea-tab="estudiantes">
            <i class="fas fa-users"></i> Estudiantes
            <span class="cea-tab-badge">{{ !empty($alumnos) ? $alumnos->count() : 0 }}</span>
        </button>
        <button type="button" class="cea-tab-btn" role="tab" aria-selected="false" data-cea-tab="analitica">
            <i class="fas fa-chart-bar"></i> Analítica
        </button>
    </div>

    {{-- TAB 3: ANALÍTICA --}}
    <div class="cea-tab-pane" id="cea-pane-analitica" role="tabpanel">
        <div class="cea-kpi-grid">
            <div class="cea-kpi-card">
                <div class="cea-kpi-val">{{ !empty($alumnos) ? $alumnos->count() : 0 }}</div>
                <div class="cea-kpi-lbl"><i class="fas fa-users mr-1 text-primary"></i>Estudiantes inscritos</div>
            </div>
            <div class="cea-kpi-card">
                <div class="cea-kpi-val">{{ $promedioAvance ?? 0 }}%</div>
                <div class="cea-kpi-lbl"><i class="fas fa-chart-line mr-1 text-success"></i>Avance promedio</div>
            </div>
            <div class="cea-kpi-card">
                <div class="cea-kpi-val">{{ $totalCompletaron ?? 0 }}</div>
                <div class="cea-kpi-lbl"><i class="fas fa-award mr-1 text-warning"></i>Finalizados al 100%</div>
            </div>
            <div class="cea-kpi-card">
                <div class="cea-kpi-val">{{ $totalItems ?? 0 }}</div>
                <div class="cea-kpi-lbl"><i class="fas fa-book-open mr-1 text-info"></i>Lecciones y ejercicios</div>
            </div>
        </div>

        @if (! empty($avancePorUnidad) && $avancePorUnidad->isNotEmpty() && ! empty($alumnos) && $alumnos->isNotEmpty())
            <div class="cea-nivel" style="margin-bottom:1.5rem;">
                <div class="cea-nivel-hdr">
                    <div class="cea-acc-toggle" style="cursor:default;">
                        <span class="cea-nivel-num"><i class="fas fa-chart-bar"></i></span>
                        <span class="cea-nivel-name">Avance promedio por unidad</span>
                    </div>
                    <div class="cea-nivel-actions">
                        <span class="cea-hdr-pill">
                            <i class="fas fa-award mr-1"></i>{{ $totalCompletaron ?? 0 }}/{{ $alumnos->count() }} al 100%
                        </span>
                    </div>
                </div>
                <div class="cea-nivel-body" style="display:block;padding:1.1rem 1.25rem;">
                    @foreach ($avancePorUnidad as $statU)
                        @php
                            $barColor = $statU['pct'] >= 75 ? '#1cc88a' : ($statU['pct'] >= 40 ? '#f6c23e' : '#e74a3b');
                        @endphp
                        <div style="margin-bottom:.85rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.3rem;font-size:.85rem;">
                                <span style="font-weight:700;color:#2d3561;">
                                    <span class="text-muted font-weight-normal">{{ $statU['nivel'] }} ·</span>
                                    {{ $statU['unidad'] }}
                                    <small class="text-muted">({{ $statU['items'] }} ítems)</small>
                                </span>
                                <span style="font-weight:800;color:{{ $barColor }};white-space:nowrap;">{{ $statU['pct'] }}%</span>
                            </div>
                            <div style="height:8px;background:#e9ecef;border-radius:99px;overflow:hidden;">
                                <div style="height:100%;width:{{ $statU['pct'] }}%;background:{{ $barColor }};border-radius:99px;transition:width .5s ease;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="text-center py-5 text-muted">
                <i class="fas fa-chart-bar fa-3x mb-3 d-block" style="opacity:.2"></i>
                <p class="mb-0">Aún no hay suficientes inscripciones o contenidos para mostrar analítica por unidad.</p>
            </div>
        @endif
    </div>

    {{-- TAB 2: ESTUDIANTES --}}
    <div class="cea-tab-pane" id="cea-pane-estudiantes" role="tabpanel">

    {{-- Inscripción masiva (solo super-admin) --}}
    @if ($rp === 'ce.cursos' && ! empty($programas))
        <div class="cea-kpi-card" style="margin-bottom:1.25rem;">
            <form action="{{ route('ce.cursos.inscripcion-masiva', $curso) }}" method="POST"
                  style="display:flex;flex-wrap:wrap;align-items:end;gap:.75rem;">
                @csrf
                <div style="flex:0 0 180px;">
                    <label class="small font-weight-bold text-muted mb-1 d-block">Inscripción masiva — Rol</label>
                    <select name="rol" class="form-control form-control-sm" required>
                        <option value="alumno">Alumnos FID</option>
                        <option value="alumnoB">Alumnos PPD</option>
                        <option value="docente">Docentes</option>
                    </select>
                </div>
                <div style="flex:1;min-width:170px;">
                    <label class="small font-weight-bold text-muted mb-1 d-block">Programa (opcional)</label>
                    <select name="programa_id" class="form-control form-control-sm">
                        <option value="">Todos los programas</option>
                        @foreach ($programas as $prog)
                            <option value="{{ $prog->id }}">{{ $prog->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="flex:0 0 160px;">
                    <label class="small font-weight-bold text-muted mb-1 d-block">Ciclo (opcional)</label>
                    <select name="ciclo_id" class="form-control form-control-sm">
                        <option value="">Todos los ciclos</option>
                        @foreach ($ciclos as $cic)
                            <option value="{{ $cic->id }}">{{ $cic->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-primary font-weight-bold" style="height:31px;">
                    <i class="fas fa-user-plus mr-1"></i> Inscribir grupo
                </button>
            </form>
        </div>
    @endif

    @if (! empty($alumnos) && $alumnos->isNotEmpty())
        <div class="cea-nivel cea-inscritos-card" style="margin-bottom:1.5rem;">
            <div class="cea-nivel-hdr">
                <div class="cea-acc-toggle" style="cursor:default;">
                    <span class="cea-nivel-num"><i class="fas fa-users"></i></span>
                    <span class="cea-nivel-name">Estudiantes inscritos</span>
                </div>
                <div class="cea-nivel-actions" onclick="event.stopPropagation()" style="flex-wrap:wrap;align-items:center;">
                    <span class="cea-hdr-pill">
                        {{ $alumnos->count() }} alumno{{ $alumnos->count() !== 1 ? 's' : '' }}
                    </span>
                    <span class="cea-hdr-pill">
                        <i class="fas fa-chart-line"></i> {{ $promedioAvance }}% promedio
                    </span>
                    <span class="cea-hdr-pill">
                        {{ $alumnosPorGrupo->count() }} grupo{{ $alumnosPorGrupo->count() !== 1 ? 's' : '' }}
                    </span>
                    <a href="{{ route($rp . '.exportar', $curso) }}"
                       class="btn btn-sm btn-light font-weight-bold ml-1"
                       style="font-size:.75rem;padding:.25rem .65rem;border-radius:99px;color:#1d6f42;">
                        <i class="fas fa-file-excel mr-1"></i> Exportar Excel
                    </a>
                </div>
            </div>

            <div class="cea-nivel-body" id="nb-inscritos" style="display:block;padding:.75rem 1rem 1rem;">
                <div style="margin-bottom:.75rem;max-width:340px;">
                    <input type="search" id="cea-student-search"
                           class="form-control form-control-sm"
                           placeholder="Buscar por nombre, DNI o ciclo...">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm cea-inscritos-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:30%">Estudiante</th>
                                <th style="width:10%">DNI</th>
                                <th>Ciclo</th>
                                <th style="width:12%">Inscripción</th>
                                <th style="width:28%">Avance</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($alumnosPorGrupo as $grupo => $items)
                            @php
                                $gId      = 'g' . $loop->index;
                                $gAvg     = (int) round($items->avg('porcentaje'));
                                $gCount   = $items->count();
                                [$gProg, $gCiclo] = array_pad(explode(' / ', $grupo, 2), 2, '—');
                            @endphp
                            {{-- Fila de grupo (colapsable) --}}
                            <tr class="cea-group-row" data-group="{{ $gId }}" onclick="toggleGrupo('{{ $gId }}', this)">
                                <td colspan="4" style="padding:.55rem .75rem;">
                                    <div style="display:flex;align-items:center;gap:.55rem;">
                                        <i class="fas fa-chevron-down cea-group-chev" id="chev-{{ $gId }}"
                                           style="font-size:.65rem;color:#8338ec;transition:transform .25s;"></i>
                                        <span style="font-weight:800;font-size:.83rem;color:#2d3561;">{{ $gProg }}</span>
                                        <span style="font-size:.75rem;color:#888;font-weight:600;">/ {{ $gCiclo }}</span>
                                        <span class="cea-group-badge-count">{{ $gCount }} alumno{{ $gCount !== 1 ? 's' : '' }}</span>
                                    </div>
                                </td>
                                <td style="padding:.55rem .75rem;">
                                    <div class="cea-bar-wrap">
                                        <div class="cea-bar-fill" style="width:{{ $gAvg }}%;background:linear-gradient(90deg,#8338ec,#3a86ff);"></div>
                                    </div>
                                    <span class="cea-bar-pct" style="color:#8338ec;">{{ $gAvg }}%</span>
                                </td>
                            </tr>
                            {{-- Filas de alumnos del grupo --}}
                            @foreach ($items as $alumno)
                                <tr class="cea-student-row" data-parent="{{ $gId }}">
                                    <td style="padding:.45rem .75rem .45rem 2rem;">
                                        <span style="font-size:.84rem;font-weight:600;color:#2d3561;">
                                            {{ trim(($alumno['user']->nombre ?? '') . ' ' . ($alumno['user']->apellidos ?? '')) ?: ($alumno['user']->name ?? 'Sin nombre') }}
                                        </span>
                                    </td>
                                    <td style="padding:.45rem .75rem;">
                                        <span style="font-size:.78rem;color:#888;font-family:monospace;letter-spacing:.03em;">
                                            {{ $alumno['user']->dni ?? '—' }}
                                        </span>
                                    </td>
                                    <td style="padding:.45rem .75rem;">
                                        <span style="font-size:.78rem;color:#666;">{{ $alumno['ciclo'] }}</span>
                                    </td>
                                    <td style="padding:.45rem .75rem;">
                                        <span style="font-size:.75rem;color:#888;white-space:nowrap;">
                                            {{ $alumno['inscrito_at'] ? $alumno['inscrito_at']->format('d/m/Y') : '—' }}
                                        </span>
                                    </td>
                                    <td style="padding:.45rem .75rem;">
                                        <div style="display:flex;align-items:center;gap:.5rem;">
                                            <div class="cea-bar-wrap" style="flex:1;">
                                                <div class="cea-bar-fill" style="width:{{ $alumno['porcentaje'] }}%;background:{{ $alumno['porcentaje'] >= 80 ? 'linear-gradient(90deg,#1cc88a,#13a368)' : ($alumno['porcentaje'] >= 40 ? 'linear-gradient(90deg,#f6c23e,#e0a800)' : 'linear-gradient(90deg,#e74a3b,#c0392b)') }};"></div>
                                            </div>
                                            <span style="font-size:.78rem;font-weight:700;width:32px;text-align:right;color:#444;">{{ $alumno['porcentaje'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="text-center py-5 text-muted">
            <i class="fas fa-users fa-3x mb-3 d-block" style="opacity:.2"></i>
            <p class="mb-0">Aún no hay estudiantes inscritos en este curso.</p>
        </div>
    @endif
    </div>{{-- /#cea-pane-estudiantes --}}

    {{-- TAB 1: CONTENIDO (activa por defecto) --}}
    <div class="cea-tab-pane active" id="cea-pane-contenido" role="tabpanel">
    @forelse ($curso->niveles as $nivel)
        <div class="cea-nivel">
            <div class="cea-nivel-hdr">
                <div class="cea-acc-toggle" onclick="toggleNivel({{ $nivel->id }})">
                    <span class="cea-nivel-num">{{ $loop->iteration }}</span>
                    <span class="cea-nivel-name">{{ $nivel->nombre }}</span>
                    <span class="cea-hdr-pill" style="margin-right:.25rem;">
                        {{ $nivel->unidades->count() }} unidad{{ $nivel->unidades->count() !== 1 ? 'es' : '' }}
                    </span>
                    <i class="fas fa-chevron-down cea-acc-chev" id="nc-{{ $nivel->id }}"
                       style="{{ $loop->first ? '' : 'transform:rotate(-90deg)' }}"></i>
                </div>
                <div class="cea-nivel-actions" onclick="event.stopPropagation()">
                    <a href="{{ route($rp . '.unidades.create', [$curso, $nivel]) }}" class="cea-ico-btn add"
                        title="Agregar Unidad">
                        <i class="fas fa-folder-plus"></i>
                    </a>
                    <a href="{{ route($rp . '.niveles.edit', [$curso, $nivel]) }}" class="cea-ico-btn edit"
                        title="Editar Nivel">
                        <i class="fas fa-pen"></i>
                    </a>
                    <form action="{{ route($rp . '.niveles.destroy', [$curso, $nivel]) }}" method="POST"
                        class="d-inline js-confirm-delete"
                        data-mensaje="¿Eliminar el nivel «{{ $nivel->nombre }}» y todo su contenido?">
                        @csrf @method('DELETE')
                        <button class="cea-ico-btn delete" title="Eliminar Nivel">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>

            <div class="cea-nivel-body" id="nb-{{ $nivel->id }}"
                 style="{{ $loop->first ? '' : 'display:none' }}">
                @forelse ($nivel->unidades as $unidad)
                    @php
                        $uTotal = $unidad->lecciones->count() + $unidad->ejercicios->count();
                    @endphp
                    <div class="cea-unit">
                        <div class="cea-unit-hdr">
                            <div class="cea-acc-toggle" onclick="toggleUnidad({{ $unidad->id }})">
                                <i class="fas fa-folder-open cea-unit-icon"></i>
                                <div style="flex:1;min-width:0">
                                    <div class="cea-unit-name">{{ $unidad->nombre }}</div>
                                    @if ($unidad->descripcion)
                                        <div class="cea-unit-desc">{{ Str::limit($unidad->descripcion, 70) }}</div>
                                    @endif
                                </div>
                                <span style="font-size:.72rem;color:#aaa;white-space:nowrap;margin-right:.3rem;">
                                    {{ $uTotal }} ítem{{ $uTotal !== 1 ? 's' : '' }}
                                </span>
                                <i class="fas fa-chevron-down cea-acc-chev" id="uc-{{ $unidad->id }}"
                                   style="{{ $loop->first ? '' : 'transform:rotate(-90deg)' }}"></i>
                            </div>
                            <div class="cea-unit-actions" onclick="event.stopPropagation()">
                                <a href="{{ route($rp . '.lecciones.create', [$curso, $nivel, $unidad]) }}"
                                    class="cea-ico-btn add" title="Agregar Lección"
                                    style="background:rgba(78,115,223,.15);color:#4e73df">
                                    <i class="fas fa-book-open"></i>
                                </a>
                                <a href="{{ route($rp . '.ejercicios.create', [$curso, $nivel, $unidad]) }}"
                                    class="cea-ico-btn add" title="Agregar Ejercicio">
                                    <i class="fas fa-tasks"></i>
                                </a>
                                <a href="{{ route($rp . '.unidades.edit', [$curso, $nivel, $unidad]) }}"
                                    class="cea-ico-btn edit" title="Editar">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <form action="{{ route($rp . '.unidades.destroy', [$curso, $nivel, $unidad]) }}"
                                    method="POST" class="d-inline js-confirm-delete"
                                    data-mensaje="¿Eliminar esta unidad?">
                                    @csrf @method('DELETE')
                                    <button class="cea-ico-btn delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>

                        <div class="cea-content-list" id="ul-{{ $unidad->id }}"
                             style="{{ $loop->first ? '' : 'display:none' }}">
                            @if ($unidad->lecciones->isNotEmpty())
                                <div class="cea-content-section-label">
                                    <i class="fas fa-book-open"></i> Lecciones ({{ $unidad->lecciones->count() }})
                                </div>
                                @foreach ($unidad->lecciones as $leccion)
                                    @php
                                        $td = $leccion->tipo_display;
                                        $tdIcon = match($td) {
                                            'audio'  => 'headphones',
                                            'video'  => 'play-circle',
                                            'mixto'  => 'layer-group',
                                            default  => 'file-alt',
                                        };
                                    @endphp
                                    <div class="cea-item">
                                        <span class="cea-item-icon {{ $td }}">
                                            <i class="fas fa-{{ $tdIcon }}"></i>
                                        </span>
                                        <div class="cea-item-name">
                                            {{ $leccion->nombre }}
                                            <small>
                                                {{ ucfirst($td) }}
                                                @if ($leccion->duracion_min)
                                                    · {{ $leccion->duracion_min }} min
                                                @endif
                                            </small>
                                        </div>
                                        <div class="cea-item-acts">
                                            <a href="{{ route($rp . '.lecciones.edit', [$curso, $nivel, $unidad, $leccion]) }}"
                                                class="cea-item-act edit" title="Editar">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <form
                                                action="{{ route($rp . '.lecciones.destroy', [$curso, $nivel, $unidad, $leccion]) }}"
                                                method="POST" class="d-inline js-confirm-delete"
                                                data-mensaje="¿Eliminar esta lección?">
                                                @csrf @method('DELETE')
                                                <button class="cea-item-act delete"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            @if ($unidad->ejercicios->isNotEmpty())
                                <div class="cea-content-section-label">
                                    <i class="fas fa-tasks"></i> Ejercicios ({{ $unidad->ejercicios->count() }})
                                </div>
                                @foreach ($unidad->ejercicios as $ejercicio)
                                    <div class="cea-item">
                                        <span class="cea-item-icon ejercicio">
                                            <i class="fas fa-question-circle"></i>
                                        </span>
                                        <div class="cea-item-name">
                                            {{ Str::limit($ejercicio->pregunta, 65) }}
                                            <small>{{ ucfirst($ejercicio->tipo) }} · {{ $ejercicio->puntaje_max }}
                                                pt{{ $ejercicio->puntaje_max != 1 ? 's' : '' }}
                                                @if ($ejercicio->audio_url)
                                                    &nbsp;&middot;&nbsp;<i class="fas fa-microphone" style="color:#1cc88a;font-size:.65rem;"></i> audio
                                                @endif
                                            </small>
                                            @if ($ejercicio->respuesta_correcta)
                                                <span class="cea-resp-chip">
                                                    <i class="fas fa-check" style="font-size:.6rem;"></i>
                                                    {{ Str::limit($ejercicio->respuesta_correcta, 40) }}
                                                </span>
                                            @endif
                                        </div>
                                        @if ($ejercicio->audio_url)
                                            @php
                                                $aMime = match(strtolower(pathinfo($ejercicio->audio_url, PATHINFO_EXTENSION))) {
                                                    'm4a', 'mp4', 'aac' => 'audio/mp4',
                                                    'ogg'               => 'audio/ogg',
                                                    'mp3'               => 'audio/mpeg',
                                                    'wav'               => 'audio/wav',
                                                    default             => 'audio/webm',
                                                };
                                            @endphp
                                            <button type="button"
                                                    class="cea-audio-mini-btn"
                                                    id="btn-audio-{{ $ejercicio->id }}"
                                                    data-id="{{ $ejercicio->id }}"
                                                    title="Reproducir pronunciación">
                                                <i class="fas fa-play" id="icon-audio-{{ $ejercicio->id }}"></i>
                                            </button>
                                            <audio id="audio-{{ $ejercicio->id }}"
                                                   class="cea-admin-audio"
                                                   preload="none"
                                                   style="display:none">
                                                <source src="{{ $ejercicio->audio_src }}" type="{{ $aMime }}">
                                            </audio>
                                        @endif
                                        <div class="cea-item-acts">
                                            <a href="{{ route($rp . '.ejercicios.edit', [$curso, $nivel, $unidad, $ejercicio]) }}"
                                                class="cea-item-act edit">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <form
                                                action="{{ route($rp . '.ejercicios.destroy', [$curso, $nivel, $unidad, $ejercicio]) }}"
                                                method="POST" class="d-inline js-confirm-delete"
                                                data-mensaje="¿Eliminar este ejercicio?">
                                                @csrf @method('DELETE')
                                                <button class="cea-item-act delete"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            @if ($unidad->lecciones->isEmpty() && $unidad->ejercicios->isEmpty())
                                <div class="cea-empty-unit">
                                    <i class="fas fa-inbox mr-1"></i> Unidad vacía — agrega lecciones o ejercicios
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="cea-empty-unit" style="padding:1.5rem">
                        <i class="fas fa-folder-open mr-1"></i> Sin unidades —
                        <a href="{{ route($rp . '.unidades.create', [$curso, $nivel]) }}">Agregar la primera</a>
                    </div>
                @endforelse
            </div>
        </div>
    @empty
        <div class="text-center py-5 text-muted">
            <i class="fas fa-layer-group fa-3x mb-3 d-block" style="opacity:.2"></i>
            <p class="mb-3">Este curso no tiene niveles aún.</p>
            <a href="{{ route($rp . '.niveles.create', $curso) }}" class="cea-btn cea-btn-primary"
                style="display:inline-flex">
                <i class="fas fa-plus"></i> Agregar el primer nivel
            </a>
        </div>
    @endforelse
    </div>{{-- /#cea-pane-contenido --}}
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btns = document.querySelectorAll('[data-cea-tab]');
    const panes = {
        contenido: document.getElementById('cea-pane-contenido'),
        estudiantes: document.getElementById('cea-pane-estudiantes'),
        analitica: document.getElementById('cea-pane-analitica'),
    };
    btns.forEach(btn => {
        btn.addEventListener('click', function () {
            const target = this.dataset.ceaTab;
            btns.forEach(b => {
                b.classList.toggle('active', b === this);
                b.setAttribute('aria-selected', b === this ? 'true' : 'false');
            });
            Object.entries(panes).forEach(([k, el]) => {
                if (el) el.classList.toggle('active', k === target);
            });
        });
    });

    const searchInput = document.getElementById('cea-student-search');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            const rows = document.querySelectorAll('.cea-student-row');
            const groupRows = document.querySelectorAll('.cea-group-row');

            rows.forEach(row => {
                const match = !q || row.textContent.toLowerCase().includes(q);
                row.style.display = match ? '' : 'none';
            });

            groupRows.forEach(gRow => {
                const gid = gRow.dataset.group;
                if (!gid) return;
                const hasVisible = Array.from(document.querySelectorAll('.cea-student-row[data-parent="' + gid + '"]'))
                    .some(r => r.style.display !== 'none');
                gRow.style.display = (!q || hasVisible) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script>
        document.addEventListener('submit', function(e) {
            const form = e.target.closest('form.js-confirm-delete');
            if (!form || form.dataset.confirmado === '1') return;
            e.preventDefault();
            Swal.fire({
                title: '¿Estás seguro?',
                text: form.dataset.mensaje,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmado = '1';
                    form.submit();
                }
            });
        });
    </script>
    <script>
        /* ── Inscritos accordion ── */
        function toggleInscritos() {
            const body = document.getElementById('nb-inscritos');
            const chev = document.getElementById('nc-inscritos');
            const isOpen = body.style.display !== 'none';
            if (isOpen) {
                gsap.to(body, {
                    height: 0, opacity: 0, duration: .3, ease: 'power2.in',
                    onStart: () => { body.style.overflow = 'hidden'; },
                    onComplete: () => { body.style.display = 'none'; body.style.height = 'auto'; }
                });
                gsap.to(chev, { rotation: -90, duration: .25, ease: 'power1.out' });
            } else {
                body.style.display = 'block';
                body.style.overflow = 'hidden';
                body.style.height = '0';
                const h = body.scrollHeight;
                gsap.to(body, {
                    height: h, opacity: 1, duration: .38, ease: 'power2.out',
                    onComplete: () => { body.style.height = 'auto'; body.style.overflow = ''; }
                });
                gsap.to(chev, { rotation: 0, duration: .25, ease: 'power1.out' });
            }
        }

        /* ── Nivel accordion ── */
        function toggleNivel(id) {
            const body = document.getElementById('nb-' + id);
            const chev = document.getElementById('nc-' + id);
            const isOpen = body.style.display !== 'none';

            if (isOpen) {
                gsap.to(body, {
                    height: 0, opacity: 0, duration: .3, ease: 'power2.in',
                    onStart: () => { body.style.overflow = 'hidden'; },
                    onComplete: () => { body.style.display = 'none'; body.style.height = 'auto'; }
                });
                gsap.to(chev, { rotation: -90, duration: .25, ease: 'power1.out' });
            } else {
                body.style.display = 'block';
                body.style.overflow = 'hidden';
                body.style.height = '0';
                const h = body.scrollHeight;
                gsap.to(body, {
                    height: h, opacity: 1, duration: .38, ease: 'power2.out',
                    onComplete: () => { body.style.height = 'auto'; body.style.overflow = ''; }
                });
                gsap.to(chev, { rotation: 0, duration: .25, ease: 'power1.out' });
            }
        }

        /* ── Unidad accordion ── */
        function toggleUnidad(id) {
            const body = document.getElementById('ul-' + id);
            const chev = document.getElementById('uc-' + id);
            const isOpen = body.style.display !== 'none';

            if (isOpen) {
                gsap.to(body, {
                    height: 0, opacity: 0, duration: .25, ease: 'power2.in',
                    onStart: () => { body.style.overflow = 'hidden'; },
                    onComplete: () => { body.style.display = 'none'; body.style.height = 'auto'; }
                });
                gsap.to(chev, { rotation: -90, duration: .2, ease: 'power1.out' });
            } else {
                body.style.display = 'block';
                body.style.overflow = 'hidden';
                body.style.height = '0';
                const h = body.scrollHeight;
                gsap.to(body, {
                    height: h, opacity: 1, duration: .3, ease: 'power2.out',
                    onComplete: () => { body.style.height = 'auto'; body.style.overflow = ''; }
                });
                gsap.to(chev, { rotation: 0, duration: .2, ease: 'power1.out' });
            }
        }

        /* ── Grupo toggle ── */
        function toggleGrupo(gId, headerRow) {
            const rows  = document.querySelectorAll('.cea-student-row[data-parent="' + gId + '"]');
            const chev  = document.getElementById('chev-' + gId);
            const open  = headerRow.dataset.open !== '1';
            headerRow.dataset.open = open ? '1' : '0';

            if (typeof gsap !== 'undefined') {
                if (open) {
                    rows.forEach(r => { r.style.display = ''; });
                    gsap.fromTo(rows,
                        { opacity: 0, y: -6 },
                        { opacity: 1, y: 0, duration: .25, stagger: .04, ease: 'power2.out' }
                    );
                    gsap.to(chev, { rotation: 0, duration: .22, ease: 'power1.out' });
                } else {
                    gsap.to(rows, {
                        opacity: 0, y: -4, duration: .18, stagger: .02, ease: 'power1.in',
                        onComplete: () => rows.forEach(r => r.style.display = 'none')
                    });
                    gsap.to(chev, { rotation: -90, duration: .22, ease: 'power1.out' });
                }
            } else {
                rows.forEach(r => r.style.display = open ? '' : 'none');
                if (chev) chev.style.transform = open ? '' : 'rotate(-90deg)';
            }
        }

        /* ── Mini reproductores de audio ── */
        document.querySelectorAll('.cea-audio-mini-btn').forEach(btn => {
            const id    = btn.dataset.id;
            const audio = document.getElementById('audio-' + id);
            const icon  = document.getElementById('icon-audio-' + id);
            if (!audio) return;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (audio.paused) {
                    document.querySelectorAll('.cea-admin-audio').forEach(a => {
                        if (a === audio) return;
                        a.pause();
                        a.currentTime = 0;
                        const oid = a.id.replace('audio-', '');
                        const oi  = document.getElementById('icon-audio-' + oid);
                        const ob  = document.getElementById('btn-audio-'  + oid);
                        if (oi) oi.className = 'fas fa-play';
                        if (ob) ob.classList.remove('playing');
                    });
                    audio.play()
                        .then(() => {
                            if (icon) icon.className = 'fas fa-pause';
                            btn.classList.add('playing');
                        })
                        .catch(err => {
                            console.error('Audio error:', audio.currentSrc, err);
                        });
                } else {
                    audio.pause();
                    if (icon) icon.className = 'fas fa-play';
                    btn.classList.remove('playing');
                }
            });

            audio.addEventListener('ended', () => {
                if (icon) icon.className = 'fas fa-play';
                btn.classList.remove('playing');
                audio.currentTime = 0;
            });
        });

        /* Inicializar: todos los grupos abiertos al cargar */
        document.querySelectorAll('.cea-group-row').forEach(row => {
            row.dataset.open = '1';
        });

        (function() {
            if (typeof gsap === 'undefined' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            gsap.set('.cea-nivel', { opacity: 0, y: 20 });
            gsap.to('.cea-nivel', {
                opacity: 1, y: 0,
                duration: .5, stagger: .1, ease: 'power2.out', delay: .1
            });
        }());
    </script>
@endpush
