@php $layout = auth()->user()?->hasRole('super-admin') ? 'layouts.superadmin' : 'layouts.admin'; @endphp
@extends($layout)
@section('contenido')
    <style>
        .table-responsive {
            max-height: 92vh;
            overflow-y: auto;
        }

        .table thead th {
            position: sticky;
            top: 0;
            background-color: #212529;
            color: #fff;
            z-index: 2;
            pointer-events: none;
        }

        /* Estilos adicionales para el buscador */
        .input-group-text.bg-primary {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        #limpiarBusqueda {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        .card-filter {
            background: linear-gradient(to right, #f8f9fa, #ffffff);
            border-left: 4px solid #007bff;
        }

        /* Estilos mejorados para checkbox */
        .checkbox-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 90px;
            padding: 8px 0;
        }

        .checkbox-container input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin: 0 0 4px 0;
            cursor: pointer;
            position: relative;
            opacity: 1;
            transform: scale(1.1);
        }

        .checkbox-label {
            font-size: 11px;
            line-height: 1.2;
            color: #495057;
            font-weight: 500;
            text-align: center;
            white-space: nowrap;
            display: block;
            width: 100%;
        }

        /* Estilo para el segundo checkbox */
        .checkbox-container-apto2 {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 90px;
            padding: 8px 0;
            border-top: 1px dashed #dee2e6;
            margin-top: 5px;
        }

        .checkbox-container-apto2 input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin: 0 0 4px 0;
            cursor: pointer;
            position: relative;
            opacity: 1;
            transform: scale(1.1);
        }

        .checkbox-label-apto2 {
            font-size: 11px;
            line-height: 1.2;
            color: #28a745;
            font-weight: 600;
            text-align: center;
            white-space: nowrap;
            display: block;
            width: 100%;
        }

        /* Indicador visual de estado combinado */
        .apto-combinado-indicator {
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 10px;
            background-color: #f8f9fa;
            margin-top: 5px;
            text-align: center;
        }

        /* Asegurar alineación vertical */
        td.align-middle {
            vertical-align: middle !important;
        }

        /* Estilo mejorado para filas de beca */
        .fila-beca {
            background-color: #d1e7dd !important;
            /* Verde más suave */
            border-left: 4px solid #198754 !important;
            /* Borde izquierdo verde */
        }

        .fila-beca:hover {
            background-color: #c1dfd3 !important;
            /* Más oscuro al hover */
        }

        /* Badge de Beca más visible */
        .badge-beca {
            background-color: #198754;
            color: white;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-left: 5px;
        }

        /* Mejorar contraste en badges */
        .badge.bg-success {
            background-color: #198754 !important;
        }

        .badge.bg-secondary {
            background-color: #6c757d !important;
        }

        /* Estilo para botón deshabilitado */
        .btn-apto-action.disabled {
            opacity: 0.5;
            pointer-events: none;
            cursor: not-allowed;
        }

        /* Tooltip personalizado para estado de aptos */
        .apto-status-tooltip {
            cursor: help;
            border-bottom: 1px dotted #6c757d;
        }
    </style>

    <div class="container-fluid py-3 al-ui">
        @php
            $conteoProgramas = $postulantes->groupBy('programa')->map->count();
            $totalSinBeca = $postulantes->reject(fn($postulante) => $postulante->estudio_beca)->count();
            $conteoBecas = $postulantes->filter(fn($postulante) => $postulante->estudio_beca)->count();
            $postulantesSinBeca = $postulantes->reject(fn($postulante) => $postulante->estudio_beca);
            $conteoFiltrado = $postulantesSinBeca->groupBy('programa')->map->count();
            $totalAptos = $postulantes->filter(fn($p) => $p->apto && $p->apto2)->count();
            $totalEnviados = $postulantes->filter(fn($p) => $p->observaciones)->count();
        @endphp

        @include('alumnos.postulantes.partials.admision-hero', [
            'seccion' => 'fid',
            'kicker' => 'Módulo de Admisión · FID',
            'titulo' => $admision->nombre ?? ($periodoSeleccionado === 'sin_periodo' ? 'Postulantes FID sin periodo asignado' : 'Admisión FID'),
            'subtitulo' => 'Gestión integral de postulantes, verificación de documentos, envío de constancias y conversión a ingresantes.',
            'chips' => array_filter([
                $admision ? [
                    'icono' => $admision->estado ? 'fa-check-circle' : 'fa-pause-circle',
                    'texto' => $admision->estado ? 'Convocatoria activa' : 'Convocatoria cerrada',
                    'clase' => $admision->estado ? 'is-ok' : 'is-warn',
                ] : null,
                [
                    'icono' => 'fa-users',
                    'texto' => $postulantes->count() . ' postulantes',
                ],
            ]),
        ])

        {{-- Alertas --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 mb-2" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show py-2 mb-2" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        {{-- KPIs compactos --}}
        <div class="al-stats mb-2">
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-oro"><i class="fas fa-users"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $postulantes->count() }}</div>
                    <div class="al-stat-etiqueta">Total Postulantes</div>
                </div>
            </div>
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-info"><i class="fas fa-file-alt"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $totalSinBeca }}</div>
                    <div class="al-stat-etiqueta">Regulares (Sin Beca)</div>
                </div>
            </div>
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-ok"><i class="fas fa-award"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $conteoBecas }}</div>
                    <div class="al-stat-etiqueta">Con Beca</div>
                </div>
            </div>
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-ok"><i class="fas fa-check-double"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $totalAptos }}</div>
                    <div class="al-stat-etiqueta">Verificados (Aptos)</div>
                </div>
            </div>
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono"><i class="fas fa-envelope-open-text"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $totalEnviados }}</div>
                    <div class="al-stat-etiqueta">Constancia Enviada</div>
                </div>
            </div>
        </div>

        {{-- Barra unificada: Periodo + Programas (pills) + Acciones + Buscador --}}
        <div class="al-card mb-3 card-filter">
            <div class="al-card-cuerpo py-2 px-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:.6rem;">
                    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem;">
                        <form action="{{ route('regulares.index') }}" method="GET" class="d-flex align-items-center" style="gap:.4rem;">
                            <label class="mb-0 font-weight-bold small text-muted"><i class="fas fa-calendar-alt mr-1"></i>Periodo:</label>
                            <select name="periodo_id" class="form-control form-control-sm" style="min-width:210px;" onchange="this.form.submit()">
                                @foreach ($periodos as $per)
                                    <option value="{{ $per->id }}" {{ (string) $periodoSeleccionado === (string) $per->id ? 'selected' : '' }}>
                                        {{ $per->nombre }} ({{ $per->postulantes_count }}){{ $per->estado ? ' ★ Activo' : '' }}
                                    </option>
                                @endforeach
                                @if ($sinPeriodoCount > 0)
                                    <option value="sin_periodo" {{ $periodoSeleccionado === 'sin_periodo' ? 'selected' : '' }}>
                                        Sin periodo asignado ({{ $sinPeriodoCount }})
                                    </option>
                                @endif
                            </select>
                        </form>

                        {{-- Resumen por programa en pills compactos --}}
                        <div class="d-flex flex-wrap align-items-center" style="gap:.35rem;">
                            @foreach ($conteoProgramas as $programa => $cantidad)
                                @php $becas = $cantidad - ($conteoFiltrado[$programa] ?? 0); @endphp
                                <span class="badge badge-light border px-2 py-1" style="font-size:.76rem;" title="Sin beca: {{ $conteoFiltrado[$programa] ?? 0 }} | Becas: {{ $becas }}">
                                    <i class="fas fa-graduation-cap text-primary mr-1"></i>{{ $programa }}:
                                    <strong class="text-primary ml-1">{{ $cantidad }}</strong>
                                    <span class="text-muted">({{ $conteoFiltrado[$programa] ?? 0 }} reg / {{ $becas }} beca)</span>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center" style="gap:.4rem;">
                        @if ($admision)
                            @if ($sinPeriodoCount > 0)
                                <form action="{{ route('admin-fids.asociar-sin-relacion', $admision) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="al-btn al-btn-azul al-btn-sm"
                                        onclick="return confirm('¿Deseas asociar los {{ $sinPeriodoCount }} postulantes FID sin periodo a {{ $admision->nombre }}?')">
                                        <i class="fas fa-link"></i> Asociar sin periodo ({{ $sinPeriodoCount }})
                                    </button>
                                </form>
                            @else
                                <button type="button" class="al-btn al-btn-borde al-btn-sm" disabled
                                    title="No hay postulantes FID sin periodo por asociar">
                                    <i class="fas fa-link"></i> Asociar sin periodo (0)
                                </button>
                            @endif
                        @endif
                        @if ($postulantes->isNotEmpty())
                            <a href="{{ route('postulantes.ingresantes', $admision ? ['periodo_id' => $admision->id] : []) }}" class="al-btn al-btn-petroleo al-btn-sm">
                                <i class="fas fa-user-plus"></i> Crear ingresantes
                            </a>
                            <form action="{{ route('postulantes.exportar') }}" method="GET" class="d-inline">
                                <button type="submit" class="al-btn al-btn-verde al-btn-sm">
                                    <i class="fas fa-file-csv"></i> Exportar CSV
                                </button>
                            </form>
                        @endif
                        @if ($admision)
                            <a href="{{ route('admin-fids.ver-postulantes', $admision) }}" class="al-btn al-btn-azul al-btn-sm">
                                <i class="fas fa-chart-bar"></i> Estadísticas
                            </a>
                        @endif
                        <a href="{{ route('admin-fids.create') }}" class="al-btn al-btn-borde al-btn-sm">
                            <i class="fas fa-plus"></i> Nuevo periodo FID
                        </a>
                    </div>
                </div>

                @if ($postulantes->isNotEmpty())
                    <div class="d-flex flex-wrap align-items-center justify-content-between border-top pt-2 mt-2" style="gap:.5rem;">
                        <div class="input-group input-group-sm flex-grow-1" style="max-width:520px;">
                            <span class="input-group-text bg-primary text-white border-0">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="buscadorPostulantes"
                                class="form-control border-0 bg-light"
                                placeholder="Buscar por Nombre, Apellidos, DNI, Email o Teléfono..." autocomplete="off">
                            <button class="btn btn-outline-secondary btn-sm" type="button" id="limpiarBusqueda">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <div class="d-flex align-items-center" style="gap:.5rem;">
                            <select id="filtroBecas" class="form-control form-control-sm" style="width: auto; min-width: 155px;">
                                <option value="todos">Todos los postulantes</option>
                                <option value="con_beca">Con beca</option>
                                <option value="sin_beca">Sin beca</option>
                            </select>
                            <span id="contadorResultados" class="badge bg-info text-white px-3 py-2">
                                {{ $postulantes->count() }} de {{ $postulantes->count() }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @include('alumnos.postulantes.partials.admision-table-styles')

        <!-- Tabla principal de postulantes -->
        <div class="al-card">
            <div class="pk-adm-table-wrap">
                <table class="pk-adm-table" id="tablaPostulantes">
                    <thead>
                        <tr>
                            <th style="width:42px;">#</th>
                            <th>Postulante</th>
                            <th>Adjuntos</th>
                            <th style="width:120px;">Ficha</th>
                            <th style="width:155px;">Verificaciones</th>
                            <th style="width:135px;" class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpoTabla">
                        @forelse ($postulantes->sortByDesc('created_at') as $key => $postulante)
                            @php
                                $ambosAptos = $postulante->apto && $postulante->apto2;
                                $inicialesFid = collect(preg_split('/\s+/', trim($postulante->apellidos . ' ' . $postulante->nombres)))
                                    ->filter()->take(2)
                                    ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                    ->implode('') ?: 'F';
                            @endphp
                            <tr data-search="{{ strtolower($postulante->nombres . ' ' . $postulante->apellidos . ' ' . $postulante->dni . ' ' . $postulante->email . ' ' . $postulante->numero) }}"
                                class="{{ $postulante->estudio_beca ? 'fila-beca' : '' }}">
                                <td class="contador text-muted font-weight-bold">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-start" style="gap:.75rem;">
                                        <div class="pk-av">{{ $inicialesFid }}</div>
                                        <div style="min-width:0; flex:1;">
                                            <div class="d-flex flex-wrap align-items-center" style="gap:.35rem;">
                                                <span class="pk-post-nombre text-uppercase nombre-postulante">
                                                    {{ $postulante->apellidos }}, {{ $postulante->nombres }}
                                                </span>
                                                @if ($postulante->estudio_beca)
                                                    <span class="pk-pill-tag is-ok"><i class="fas fa-award"></i> BECA</span>
                                                @endif
                                                @if ($postulante->convertido)
                                                    <span class="pk-pill-tag is-info"><i class="fas fa-user-check"></i> Ingresante</span>
                                                @endif
                                                @if ($postulante->motivo_observacion)
                                                    <span class="pk-pill-tag is-mal" title="{{ $postulante->motivo_observacion }}"><i class="fas fa-exclamation-triangle"></i> Observado</span>
                                                @endif
                                            </div>
                                            <div class="pk-meta-grid">
                                                <span><i class="fas fa-id-card"></i> {{ $postulante->dni }}@if($postulante->edad) ({{ $postulante->edad }} años)@endif</span>
                                                <span><i class="fas fa-phone"></i> {{ $postulante->numero }}</span>
                                                <span><i class="fas fa-envelope"></i> {{ $postulante->email }}</span>
                                                <span><i class="fas fa-graduation-cap"></i> {{ $postulante->programa }}</span>
                                                @if (!empty($postulante->contacto))
                                                    <span><i class="fas fa-tag"></i> {{ $postulante->contacto }}</span>
                                                @endif
                                                <span><i class="fas fa-calendar-alt"></i> {{ $postulante->created_at->timezone('America/Lima')->translatedFormat('d M Y') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="pk-doc-grid">
                                        @if ($postulante->voucher_pago)
                                            <a href="{{ $postulante->urlArchivo('voucher_pago') }}"
                                                onclick="abrirVisorArchivo(this.href, {{ json_encode('Voucher — ' . $postulante->apellidos . ', ' . $postulante->nombres) }}, {{ json_encode($postulante->voucher_pago) }}); return false;"
                                                class="pk-doc-chip is-ok"><i class="fas fa-receipt"></i> Voucher</a>
                                        @else
                                            <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Voucher</span>
                                        @endif
                                        @if ($postulante->foto)
                                            <a href="{{ $postulante->urlArchivo('foto') }}"
                                                onclick="abrirVisorArchivo(this.href, {{ json_encode('Foto — ' . $postulante->apellidos . ', ' . $postulante->nombres) }}, {{ json_encode($postulante->foto) }}); return false;"
                                                class="pk-doc-chip is-ok"><i class="fas fa-image"></i> Foto</a>
                                        @else
                                            <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Foto</span>
                                        @endif
                                        @if ($postulante->dni_pdf)
                                            <a href="{{ $postulante->urlArchivo('dni_pdf') }}"
                                                onclick="abrirVisorArchivo(this.href, {{ json_encode('DNI — ' . $postulante->apellidos . ', ' . $postulante->nombres) }}, {{ json_encode($postulante->dni_pdf) }}); return false;"
                                                class="pk-doc-chip is-ok"><i class="fas fa-id-card"></i> DNI</a>
                                        @else
                                            <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> DNI</span>
                                        @endif
                                        @if ($postulante->partida_nacimiento_pdf)
                                            <a href="{{ $postulante->urlArchivo('partida_nacimiento_pdf') }}"
                                                onclick="abrirVisorArchivo(this.href, {{ json_encode('Partida — ' . $postulante->apellidos . ', ' . $postulante->nombres) }}, {{ json_encode($postulante->partida_nacimiento_pdf) }}); return false;"
                                                class="pk-doc-chip is-ok"><i class="fas fa-file-alt"></i> Partida</a>
                                        @else
                                            <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Partida</span>
                                        @endif
                                        @if ($postulante->certificado_secundaria_pdf)
                                            <a href="{{ $postulante->urlArchivo('certificado_secundaria_pdf') }}"
                                                onclick="abrirVisorArchivo(this.href, {{ json_encode('Certificado — ' . $postulante->apellidos . ', ' . $postulante->nombres) }}, {{ json_encode($postulante->certificado_secundaria_pdf) }}); return false;"
                                                class="pk-doc-chip is-ok"><i class="fas fa-graduation-cap"></i> Cert.</a>
                                        @else
                                            <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Cert.</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if (count($postulante->faltantes ?? []) > 0)
                                        <span class="pk-pill-tag is-mal" title="{{ implode(', ', $postulante->faltantes) }}">
                                            <i class="fas fa-exclamation-circle"></i> Faltan {{ count($postulante->faltantes) }}
                                        </span>
                                    @else
                                        <span class="pk-pill-tag is-ok"><i class="fas fa-check"></i> Completa</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="pk-verif-box">
                                        <label class="pk-verif-item">
                                            <input type="checkbox" class="toggle-apto"
                                                data-id="{{ $postulante->id }}" data-type="apto1"
                                                {{ $postulante->apto ? 'checked' : '' }}>
                                            <span>Pago verificado</span>
                                        </label>
                                        <label class="pk-verif-item">
                                            <input type="checkbox" class="toggle-apto2"
                                                data-id="{{ $postulante->id }}" data-type="apto2"
                                                {{ $postulante->apto2 ? 'checked' : '' }}>
                                            <span>Documentos</span>
                                        </label>
                                        <div class="apto-combinado-indicator">
                                            @if ($ambosAptos)
                                                <span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Listo para enviar</span>
                                            @else
                                                <span class="text-muted">Falta {{ !$postulante->apto ? 'pago' : '' }}{{ !$postulante->apto && !$postulante->apto2 ? ' y ' : '' }}{{ !$postulante->apto2 ? 'docs' : '' }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="pk-act-wrap">
                                        <div class="pk-act-icons">
                                            <a href="{{ route('regulares.show', $postulante->id) }}" class="pk-act-btn" title="Ver ficha completa">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('regulares.edit', $postulante->id) }}" class="pk-act-btn" title="Editar postulante">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <button type="button"
                                                class="pk-act-btn {{ $postulante->motivo_observacion ? 'is-obs-activa' : '' }}"
                                                onclick="abrirModalObservar('{{ route('regulares.observar', $postulante->id) }}', '{{ addslashes($postulante->apellidos . ', ' . $postulante->nombres) }}', {{ json_encode($postulante->motivo_observacion) }})"
                                                title="{{ $postulante->motivo_observacion ? 'Observación: ' . $postulante->motivo_observacion : 'Registrar observación' }}">
                                                <i class="fas fa-exclamation-triangle"></i>
                                            </button>
                                        </div>
                                        <a href="{{ route('regulares.enviarCorreo', $postulante->id) }}"
                                            class="btn btn-sm w-100 btn-apto-action {{ $postulante->observaciones ? 'btn-secondary' : 'btn-primary' }} {{ $ambosAptos ? '' : 'disabled' }}"
                                            style="font-size:.74rem; border-radius:8px; padding:.28rem .5rem;">
                                            <i class="fas fa-envelope mr-1"></i>
                                            {{ $postulante->observaciones ? 'Reenviar' : 'Enviar correo' }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox d-block mb-2" style="font-size: 2rem;"></i>
                                    No hay postulantes registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('alumnos.postulantes.partials.modal-observar')
    @include('alumnos.postulantes.partials.modal-archivo')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const buscador = document.getElementById('buscadorPostulantes');
            const limpiarBtn = document.getElementById('limpiarBusqueda');
            const tabla = document.getElementById('cuerpoTabla');
            const contadorSpan = document.getElementById('contadorResultados');
            const filtroBecas = document.getElementById('filtroBecas');

            if (!buscador || !tabla) return;

            const filas = Array.from(tabla.querySelectorAll('tr[data-search]'));
            const totalFilas = filas.length;

            // Función mejorada para obtener CSRF token
            function getCsrfToken() {
                // Intentar obtener del meta tag
                const metaToken = document.querySelector('meta[name="csrf-token"]');
                if (metaToken) {
                    return metaToken.getAttribute('content');
                }

                // Intentar obtener de un input oculto
                const inputToken = document.querySelector('input[name="_token"]');
                if (inputToken) {
                    return inputToken.value;
                }

                console.error('No se pudo encontrar el token CSRF');
                return null;
            }

            const csrfToken = getCsrfToken();

            function actualizarContador(filasVisibles) {
                if (contadorSpan) {
                    contadorSpan.textContent = `${filasVisibles} de ${totalFilas}`;

                    if (filasVisibles === 0) {
                        contadorSpan.className = 'badge bg-danger text-white px-3 py-2';
                    } else if (filasVisibles < totalFilas) {
                        contadorSpan.className = 'badge bg-warning text-dark px-3 py-2';
                    } else {
                        contadorSpan.className = 'badge bg-info text-white px-3 py-2';
                    }
                }
            }

            function filtrarTabla() {
                const texto = buscador.value.toLowerCase().trim();
                const filtroBeca = filtroBecas ? filtroBecas.value : 'todos';

                let filasVisibles = 0;

                filas.forEach(fila => {
                    const tieneBeca = fila.classList.contains('fila-beca');
                    let pasaFiltroBeca = true;

                    if (filtroBeca === 'con_beca') {
                        pasaFiltroBeca = tieneBeca;
                    } else if (filtroBeca === 'sin_beca') {
                        pasaFiltroBeca = !tieneBeca;
                    }

                    if (!pasaFiltroBeca) {
                        fila.style.display = 'none';
                        return;
                    }

                    if (texto.length >= 2) {
                        const datos = fila.getAttribute('data-search') || '';
                        const terminos = texto.split(/\s+/);
                        const coincide = terminos.every(termino => datos.includes(termino));

                        if (coincide) {
                            fila.style.display = '';
                            filasVisibles++;
                        } else {
                            fila.style.display = 'none';
                        }
                    } else {
                        fila.style.display = '';
                        filasVisibles++;
                    }
                });

                actualizarContador(filasVisibles);
            }

            function limpiarBusqueda() {
                buscador.value = '';
                if (filtroBecas) filtroBecas.value = 'todos';
                filtrarTabla();
                buscador.focus();
            }

            buscador.addEventListener('input', filtrarTabla);
            if (filtroBecas) filtroBecas.addEventListener('change', filtrarTabla);
            if (limpiarBtn) limpiarBtn.addEventListener('click', limpiarBusqueda);

            actualizarContador(totalFilas);

            buscador.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') limpiarBusqueda();
            });

            function actualizarBotonEnviar(fila) {
                const apto1 = fila.querySelector('.toggle-apto')?.checked || false;
                const apto2 = fila.querySelector('.toggle-apto2')?.checked || false;
                const ambosAptos = apto1 && apto2;

                const btnEnviar = fila.querySelector('.btn-apto-action');
                if (btnEnviar) {
                    if (ambosAptos) {
                        btnEnviar.classList.remove('disabled');
                        btnEnviar.removeAttribute('disabled');
                    } else {
                        btnEnviar.classList.add('disabled');
                        btnEnviar.setAttribute('disabled', 'disabled');
                    }
                }

                const indicador = fila.querySelector('.apto-combinado-indicator');
                if (indicador) {
                    if (ambosAptos) {
                        indicador.innerHTML =
                            '<span class="text-success"><i class="fas fa-check-circle"></i> Listo para enviar</span>';
                    } else {
                        const faltaPago = !apto1;
                        const faltaDocs = !apto2;
                        let texto = 'Falta ';
                        if (faltaPago && faltaDocs) {
                            texto += 'pago y documentos';
                        } else if (faltaPago) {
                            texto += 'pago';
                        } else if (faltaDocs) {
                            texto += 'documentos';
                        }
                        indicador.innerHTML = `<span class="text-muted">${texto}</span>`;
                    }
                }
            }

            // Función genérica para hacer fetch con CSRF
            async function fetchWithCSRF(url, data) {
                if (!csrfToken) {
                    throw new Error('No hay token CSRF disponible');
                }

                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data)
                });

                if (response.status === 419) {
                    throw new Error('La sesión ha expirado. Por favor recarga la página.');
                }

                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }

                return response.json();
            }

            // Función para actualizar apto1
            async function actualizarApto1(checkbox) {
                const fila = checkbox.closest('tr');
                const habilitar = checkbox.checked;
                const id = checkbox.dataset.id;
                const valor = habilitar ? 1 : 0;

                checkbox.disabled = true;

                try {
                    const data = await fetchWithCSRF(`/postulantes-regular/${id}/apto`, {
                        apto: valor
                    });

                    if (data.success) {
                        actualizarBotonEnviar(fila);
                        mostrarNotificacion('Pago verificado correctamente', 'success');
                    } else {
                        throw new Error(data.message || 'Error al actualizar');
                    }
                } catch (error) {
                    console.error('Error apto1:', error);
                    checkbox.checked = !habilitar;
                    actualizarBotonEnviar(fila);
                    mostrarNotificacion(error.message, 'danger');
                } finally {
                    checkbox.disabled = false;
                }
            }

            // Función para actualizar apto2 - CORREGIDA con mejor manejo de CSRF
            async function actualizarApto2(checkbox) {
                const fila = checkbox.closest('tr');
                const habilitar = checkbox.checked;
                const id = checkbox.dataset.id;
                const valor = habilitar ? 1 : 0;

                checkbox.disabled = true;

                try {
                    const data = await fetchWithCSRF(`/postulantes-regular/${id}/apto2`, {
                        apto2: valor
                    });

                    if (data.success) {
                        // Mantener el estado del checkbox según la respuesta del servidor
                        checkbox.checked = data.apto2 === 1 || data.apto2 === true;

                        if (checkbox.checked) {
                            checkbox.setAttribute('checked', 'checked');
                        } else {
                            checkbox.removeAttribute('checked');
                        }

                        actualizarBotonEnviar(fila);
                        mostrarNotificacion('Documentos verificados correctamente', 'success');
                    } else {
                        checkbox.checked = !habilitar;
                        if (!habilitar) {
                            checkbox.removeAttribute('checked');
                        } else {
                            checkbox.setAttribute('checked', 'checked');
                        }
                        throw new Error(data.message || 'Error al actualizar');
                    }
                } catch (error) {
                    console.error('Error apto2:', error);
                    checkbox.checked = !habilitar;
                    if (!habilitar) {
                        checkbox.removeAttribute('checked');
                    } else {
                        checkbox.setAttribute('checked', 'checked');
                    }
                    actualizarBotonEnviar(fila);
                    mostrarNotificacion(error.message, 'danger');
                } finally {
                    checkbox.disabled = false;
                }
            }

            function mostrarNotificacion(mensaje, tipo) {
                const toast = document.createElement('div');
                toast.className =
                    `alert alert-${tipo} alert-dismissible fade show position-fixed top-0 end-0 m-3 shadow`;
                toast.style.zIndex = '9999';
                toast.style.minWidth = '300px';
                toast.innerHTML = `
                <i class="fas fa-${tipo === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${mensaje}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 5000);
            }

            // Event listeners para checkboxes
            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('toggle-apto')) {
                    e.preventDefault();
                    actualizarApto1(e.target);
                }

                if (e.target.classList.contains('toggle-apto2')) {
                    e.preventDefault();
                    actualizarApto2(e.target);
                }
            });

            // Inicializar todos los botones al cargar
            filas.forEach(fila => {
                actualizarBotonEnviar(fila);
            });
        });
    </script>
@endsection
