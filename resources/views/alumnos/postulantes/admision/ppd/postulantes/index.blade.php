@php $layout = auth()->user()?->hasRole('super-admin') ? 'layouts.superadmin' : 'layouts.admin'; @endphp
@extends($layout)
@section('contenido')
    <!-- En la sección <head> de layouts/admin.blade.php o donde cargas tus CSS -->

    <style>
        table:first-of-type thead tr {
            pointer-events: none;
        }

        .checkbox-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .checkbox-label {
            font-size: 12px;
            margin-top: 2px;
        }
    </style>
    <div class="container-fluid py-3 al-ui">
        @php
            $totalAptosPpd = $postulantes->filter(fn($p) => $p->apto && $p->apto2)->count();
            $totalEnviadosPpd = $postulantes->filter(fn($p) => $p->enviado)->count();
            $totalConvertidosPpd = $postulantes->filter(fn($p) => $p->convertido)->count();
        @endphp

        @include('alumnos.postulantes.partials.admision-hero', [
            'seccion' => 'ppd',
            'kicker' => 'Módulo de Admisión · PPD',
            'titulo' => $admision->nombre ?? ($periodoSeleccionado === 'sin_periodo' ? 'Postulantes PPD sin periodo asignado' : 'Admisión PPD'),
            'subtitulo' => 'Gestión integral de postulantes de Profesionalización Docente, verificación de requisitos y conversión masiva.',
            'chips' => array_filter([
                $admision ? [
                    'icono' => $admision->estado ? 'fa-check-circle' : 'fa-pause-circle',
                    'texto' => $admision->estado ? 'Convocatoria activa' : 'Convocatoria cerrada',
                    'clase' => $admision->estado ? 'is-ok' : 'is-warn',
                ] : null,
                [
                    'icono' => 'fa-users',
                    'texto' => $totalPostulantes . ' postulantes',
                ],
            ]),
        ])

        {{-- KPIs compactos --}}
        <div class="al-stats mb-2">
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-oro"><i class="fas fa-users"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $totalPostulantes }}</div>
                    <div class="al-stat-etiqueta">Total Postulantes</div>
                </div>
            </div>
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-ok"><i class="fas fa-check-double"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $totalAptosPpd }}</div>
                    <div class="al-stat-etiqueta">Verificados (Aptos)</div>
                </div>
            </div>
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-info"><i class="fas fa-envelope-open-text"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $totalEnviadosPpd }}</div>
                    <div class="al-stat-etiqueta">Constancia Enviada</div>
                </div>
            </div>
            <div class="al-stat py-2 px-3">
                <div class="al-stat-icono is-ok"><i class="fas fa-user-check"></i></div>
                <div>
                    <div class="al-stat-valor">{{ $totalConvertidosPpd }}</div>
                    <div class="al-stat-etiqueta">Convertidos a Alumnos</div>
                </div>
            </div>
        </div>

        {{-- Barra unificada: Periodo + Programas (pills) + Acciones + Buscador --}}
        <div class="al-card mb-3">
            <div class="al-card-cuerpo py-2 px-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:.6rem;">
                    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem;">
                        <form action="{{ route('postulantes.ppd.index') }}" method="GET" class="d-flex align-items-center" style="gap:.4rem;">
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
                            @foreach ($postulantesPorPrograma as $item)
                                <span class="badge badge-light border px-2 py-1" style="font-size:.76rem;">
                                    <i class="fas fa-graduation-cap text-info mr-1"></i>{{ $item->programa }}:
                                    <strong class="text-primary ml-1">{{ $item->total }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center" style="gap:.4rem;">
                        @if ($admision)
                            @if ($sinPeriodoCount > 0)
                                <form action="{{ route('admin.ppd.asociar-sin-relacion', $admision) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="al-btn al-btn-azul al-btn-sm"
                                        onclick="return confirm('¿Deseas asociar los {{ $sinPeriodoCount }} postulantes PPD sin periodo a {{ $admision->nombre }}?')">
                                        <i class="fas fa-link"></i> Asociar sin periodo ({{ $sinPeriodoCount }})
                                    </button>
                                </form>
                            @else
                                <button type="button" class="al-btn al-btn-borde al-btn-sm" disabled
                                    title="No hay postulantes PPD sin periodo por asociar">
                                    <i class="fas fa-link"></i> Asociar sin periodo (0)
                                </button>
                            @endif
                        @endif
                        <a href="{{ route('postulantes.ppd.seleccion-masiva', $admision ? ['periodo_id' => $admision->id] : []) }}" class="al-btn al-btn-verde al-btn-sm">
                            <i class="fas fa-users-cog"></i> Conversión Masiva
                        </a>
                        <a href="{{ route('admin.ppd.create') }}" class="al-btn al-btn-borde al-btn-sm">
                            <i class="fas fa-plus"></i> Nuevo periodo PPD
                        </a>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show mt-2 mb-0 py-2">
                        {{ session('success') }}
                        <button class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif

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
                    <span id="contadorResultados" class="badge bg-info text-white px-3 py-2"></span>
                </div>
            </div>
        </div>

        @include('alumnos.postulantes.partials.admision-table-styles')

        <div class="al-card">
        <div class="pk-adm-table-wrap">
            <table class="pk-adm-table" id="tablaPostulantesPpd">
                <thead>
                    <tr>
                        <th style="width:42px;">#</th>
                        <th>Postulante</th>
                        <th>Adjuntos</th>
                        <th style="width:155px;">Verificaciones</th>
                        <th style="width:140px;" class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($postulantes as $p)
                        @php
                            $inicialesPpd = collect(preg_split('/\s+/', trim($p->apellidos . ' ' . $p->nombres)))
                                ->filter()->take(2)
                                ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                ->implode('') ?: 'P';
                        @endphp
                        <tr>
                            <td class="text-muted font-weight-bold">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-start" style="gap:.75rem;">
                                    <div class="pk-av">{{ $inicialesPpd }}</div>
                                    <div style="min-width:0; flex:1;">
                                        <div class="d-flex flex-wrap align-items-center" style="gap:.4rem;">
                                            <span class="pk-post-nombre text-uppercase nombre-postulante">
                                                {{ $p->apellidos }}, {{ $p->nombres }}
                                            </span>
                                            @if ($p->convertido)
                                                <span class="pk-pill-tag is-ok"><i class="fas fa-user-check"></i> Alumno</span>
                                            @endif
                                            @if ($p->motivo_observacion)
                                                <span class="pk-pill-tag is-mal" title="{{ $p->motivo_observacion }}"><i class="fas fa-exclamation-triangle"></i> Observado</span>
                                            @endif
                                        </div>
                                        <div class="pk-meta-grid">
                                            <span><i class="fas fa-id-card"></i> {{ $p->dni }}</span>
                                            <span><i class="fas fa-phone"></i> {{ $p->telefono }}</span>
                                            <span><i class="fas fa-envelope"></i> {{ $p->email }}</span>
                                            <span><i class="fas fa-graduation-cap"></i> {{ $p->programa }}</span>
                                            @if ($p->medio_conocimiento)
                                                <span><i class="fas fa-tag"></i> {{ $p->medio_conocimiento }}</span>
                                            @endif
                                            <span><i class="fas fa-calendar-alt"></i> {{ \Carbon\Carbon::parse($p->created_at)->locale('es')->translatedFormat('d M Y') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="pk-doc-grid">
                                    @if ($p->dni_adjunto)
                                        <a class="pk-doc-chip is-ok" href="{{ $p->urlArchivo('dni_adjunto') }}"
                                            onclick="abrirVisorArchivo(this.href, {{ json_encode('DNI — ' . $p->apellidos . ', ' . $p->nombres) }}, {{ json_encode($p->dni_adjunto) }}); return false;"
                                            title="Ver DNI">
                                            <i class="fas fa-id-card"></i> DNI
                                        </a>
                                    @else
                                        <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> DNI</span>
                                    @endif

                                    @if ($p->certificado)
                                        <a class="pk-doc-chip is-ok" href="{{ $p->urlArchivo('certificado') }}"
                                            onclick="abrirVisorArchivo(this.href, {{ json_encode('Certificado — ' . $p->apellidos . ', ' . $p->nombres) }}, {{ json_encode($p->certificado) }}); return false;"
                                            title="Ver Certificado">
                                            <i class="fas fa-file-alt"></i> Cert.
                                        </a>
                                    @else
                                        <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Cert.</span>
                                    @endif

                                    @if ($p->foto)
                                        <a class="pk-doc-chip is-ok" href="{{ $p->urlArchivo('foto') }}"
                                            onclick="abrirVisorArchivo(this.href, {{ json_encode('Foto — ' . $p->apellidos . ', ' . $p->nombres) }}, {{ json_encode($p->foto) }}); return false;"
                                            title="Ver Foto">
                                            <i class="fas fa-image"></i> Foto
                                        </a>
                                    @else
                                        <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Foto</span>
                                    @endif

                                    @if ($p->titulo)
                                        <a class="pk-doc-chip is-ok" href="{{ $p->urlArchivo('titulo') }}"
                                            onclick="abrirVisorArchivo(this.href, {{ json_encode('Título — ' . $p->apellidos . ', ' . $p->nombres) }}, {{ json_encode($p->titulo) }}); return false;"
                                            title="Ver Título">
                                            <i class="fas fa-award"></i> Título
                                        </a>
                                    @else
                                        <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Título</span>
                                    @endif

                                    @if ($p->voucher)
                                        <a class="pk-doc-chip is-ok" href="{{ $p->urlArchivo('voucher') }}"
                                            onclick="abrirVisorArchivo(this.href, {{ json_encode('Voucher — ' . $p->apellidos . ', ' . $p->nombres) }}, {{ json_encode($p->voucher) }}); return false;"
                                            title="Ver Voucher">
                                            <i class="fas fa-receipt"></i> Voucher
                                        </a>
                                    @else
                                        <span class="pk-doc-chip is-miss"><i class="fas fa-times"></i> Voucher</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="pk-verif-box">
                                    <label class="pk-verif-item" for="apto-{{ $p->id }}">
                                        <input type="checkbox" class="toggle-apto"
                                            id="apto-{{ $p->id }}" data-id="{{ $p->id }}"
                                            data-type="apto" {{ $p->apto ? 'checked' : '' }}>
                                        <span>Pago verificado</span>
                                    </label>
                                    <label class="pk-verif-item" for="apto2-{{ $p->id }}">
                                        <input type="checkbox" class="toggle-apto"
                                            id="apto2-{{ $p->id }}" data-id="{{ $p->id }}"
                                            data-type="apto2" {{ $p->apto2 ? 'checked' : '' }}>
                                        <span>Documentos</span>
                                    </label>
                                    <div>
                                        @if ($p->apto && $p->apto2)
                                            <span class="badge badge-success">
                                                <i class="fas fa-check-circle"></i> APTO
                                            </span>
                                        @else
                                            <span class="badge badge-warning">
                                                <i class="fas fa-clock"></i> PENDIENTE
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="pk-act-wrap">
                                    <div class="pk-act-icons">
                                        <a href="{{ route('postulantes.ppd.show', $p) }}" class="pk-act-btn" title="Ver registro completo">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('postulantes.ppd.edit', $p) }}" class="pk-act-btn" title="Editar postulante">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <button type="button"
                                            class="pk-act-btn {{ $p->motivo_observacion ? 'is-obs-activa' : '' }}"
                                            onclick="abrirModalObservar('{{ route('postulantes.ppd.observar', $p->id) }}', '{{ addslashes($p->apellidos . ', ' . $p->nombres) }}', {{ json_encode($p->motivo_observacion) }})"
                                            title="{{ $p->motivo_observacion ? 'Observación: ' . $p->motivo_observacion : 'Registrar observación' }}">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </button>
                                    </div>
                                    <form action="{{ route('enviarcorreo.ppd', $p->id) }}" method="POST"
                                        class="form-envio-correo w-100" data-postulante-id="{{ $p->id }}">
                                        @csrf
                                        <button type="submit"
                                            class="btn btn-sm w-100 btn-enviar-correo {{ $p->enviado ? 'btn-secondary' : 'btn-primary' }} {{ $p->apto && $p->apto2 ? '' : 'disabled' }}"
                                            style="font-size:.74rem; border-radius:8px; padding:.28rem .5rem;"
                                            {{ $p->apto && $p->apto2 ? '' : 'disabled' }}
                                            data-postulante-id="{{ $p->id }}"
                                            data-initial-apto="{{ $p->apto }}"
                                            data-initial-apto2="{{ $p->apto2 }}"
                                            title="{{ $p->apto && $p->apto2 ? 'Enviar constancia de inscripción' : 'Debe estar APTO en ambas verificaciones' }}">
                                            <i class="fas fa-envelope mr-1"></i>
                                            <span class="btn-text">{{ $p->enviado ? 'Reenviar' : 'Enviar correo' }}</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">No hay postulantes registrados</td>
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

            // Seleccionar SOLO la tabla de postulantes
            const tablaPostulantes = document.getElementById('tablaPostulantesPpd');
            if (!tablaPostulantes) return;

            const tbody = tablaPostulantes.querySelector('tbody');
            const filas = Array.from(tbody.querySelectorAll('tr'));

            // Crear contador de resultados
            let contadorResultados = document.getElementById('contadorResultados');
            if (!contadorResultados) {
                contadorResultados = document.createElement('span');
                contadorResultados.id = 'contadorResultados';
                contadorResultados.className = 'badge bg-info ms-2';
                buscador.closest('.col-md-12').appendChild(contadorResultados);
            }

            function normalizarTexto(texto) {
                if (!texto) return '';
                return texto.toString()
                    .toLowerCase()
                    .normalize("NFD")
                    .replace(/[\u0300-\u036f]/g, "")
                    .trim();
            }

            function obtenerTextoPostulante(fila) {
                const celdaPostulante = fila.cells[1];
                if (!celdaPostulante) return '';
                return celdaPostulante.innerText || celdaPostulante.textContent;
            }

            function obtenerTelefonoPostulante(fila) {
                // Asumiendo que el teléfono está en la celda con índice 2 (tercera columna)
                // Ajusta el índice según la estructura real de tu tabla
                const celdaTelefono = fila.cells[2];
                if (!celdaTelefono) return '';
                return celdaTelefono.innerText || celdaTelefono.textContent;
            }

            function filtrarPostulantes() {
                const termino = normalizarTexto(buscador.value);
                let contador = 0;

                if (termino.length < 2) {
                    filas.forEach(fila => {
                        fila.style.display = '';
                        contador++;
                    });
                } else {
                    filas.forEach(fila => {
                        // Ignorar filas con colspan (como encabezados o mensajes)
                        if (fila.cells.length === 1 && fila.cells[0].colSpan > 1) {
                            fila.style.display = '';
                            contador++;
                            return;
                        }

                        const textoPostulante = normalizarTexto(obtenerTextoPostulante(fila));
                        const telefonoPostulante = normalizarTexto(obtenerTelefonoPostulante(fila));

                        // Buscar en NOMBRE y TELÉFONO
                        if (textoPostulante.includes(termino) || telefonoPostulante.includes(termino)) {
                            fila.style.display = '';
                            contador++;
                        } else {
                            fila.style.display = 'none';
                        }
                    });
                }

                // Manejar mensaje de no resultados
                const filaNoResultados = tbody.querySelector('tr.no-resultados');

                if (contador === 0 && termino.length >= 2) {
                    if (!filaNoResultados) {
                        const nuevaFila = document.createElement('tr');
                        nuevaFila.className = 'no-resultados';
                        nuevaFila.innerHTML = `
                        <td colspan="6" class="text-center py-4">
                            <i class="fas fa-search fa-2x text-muted mb-2"></i><br>
                            No se encontraron postulantes
                        </td>
                    `;
                        tbody.appendChild(nuevaFila);
                    }
                } else {
                    if (filaNoResultados) {
                        filaNoResultados.remove();
                    }
                }

                contadorResultados.textContent = `Mostrando ${contador} postulante${contador !== 1 ? 's' : ''}`;
            }

            function limpiarBusqueda() {
                buscador.value = '';

                filas.forEach(fila => {
                    fila.style.display = '';
                });

                const filaNoResultados = tbody.querySelector('tr.no-resultados');
                if (filaNoResultados) {
                    filaNoResultados.remove();
                }

                contadorResultados.textContent = `Mostrando ${filas.length} postulantes`;
            }

            let timeoutId;
            buscador.addEventListener('input', function() {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(filtrarPostulantes, 300);
            });

            limpiarBtn.addEventListener('click', limpiarBusqueda);

            buscador.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    filtrarPostulantes();
                }
            });

            // Inicializar contador
            contadorResultados.textContent = `Mostrando ${filas.length} postulantes`;
        });
    </script>
    {{-- <script>
        document.addEventListener('DOMContentLoaded', function() {
            const buscador = document.getElementById('buscadorPostulantes');
            const limpiarBtn = document.getElementById('limpiarBusqueda');

            // Seleccionar SOLO la tabla de postulantes
            const tablaPostulantes = document.getElementById('tablaPostulantesPpd');
            if (!tablaPostulantes) return;

            const tbody = tablaPostulantes.querySelector('tbody');
            const filas = Array.from(tbody.querySelectorAll('tr'));

            // Crear contador de resultados
            let contadorResultados = document.getElementById('contadorResultados');
            if (!contadorResultados) {
                contadorResultados = document.createElement('span');
                contadorResultados.id = 'contadorResultados';
                contadorResultados.className = 'badge bg-info ms-2';
                buscador.closest('.col-md-12').appendChild(contadorResultados);
            }

            function normalizarTexto(texto) {
                if (!texto) return '';
                return texto.toString()
                    .toLowerCase()
                    .normalize("NFD")
                    .replace(/[\u0300-\u036f]/g, "")
                    .trim();
            }

            function obtenerTextoPostulante(fila) {
                const celdaPostulante = fila.cells[1];
                if (!celdaPostulante) return '';
                return celdaPostulante.innerText || celdaPostulante.textContent;
            }

            function filtrarPostulantes() {
                const termino = normalizarTexto(buscador.value);
                let contador = 0;

                if (termino.length < 2) {
                    filas.forEach(fila => {
                        fila.style.display = '';
                        contador++;
                    });
                } else {
                    filas.forEach(fila => {
                        if (fila.cells.length === 1 && fila.cells[0].colSpan > 1) {
                            fila.style.display = '';
                            contador++;
                            return;
                        }

                        const textoPostulante = normalizarTexto(obtenerTextoPostulante(fila));

                        if (textoPostulante.includes(termino)) {
                            fila.style.display = '';
                            contador++;
                        } else {
                            fila.style.display = 'none';
                        }
                    });
                }

                // Manejar mensaje de no resultados
                const filaNoResultados = tbody.querySelector('tr.no-resultados');

                if (contador === 0 && termino.length >= 2) {
                    if (!filaNoResultados) {
                        const nuevaFila = document.createElement('tr');
                        nuevaFila.className = 'no-resultados';
                        nuevaFila.innerHTML = `
                    <td colspan="6" class="text-center py-4">
                        <i class="fas fa-search fa-2x text-muted mb-2"></i><br>
                        No se encontraron postulantes
                    </td>
                `;
                        tbody.appendChild(nuevaFila);
                    }
                } else {
                    if (filaNoResultados) {
                        filaNoResultados.remove();
                    }
                }

                contadorResultados.textContent = `Mostrando ${contador} postulante${contador !== 1 ? 's' : ''}`;
            }

            function limpiarBusqueda() {
                buscador.value = '';

                filas.forEach(fila => {
                    fila.style.display = '';
                });

                const filaNoResultados = tbody.querySelector('tr.no-resultados');
                if (filaNoResultados) {
                    filaNoResultados.remove();
                }

                contadorResultados.textContent = `Mostrando ${filas.length} postulantes`;
            }

            let timeoutId;
            buscador.addEventListener('input', function() {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(filtrarPostulantes, 300);
            });

            limpiarBtn.addEventListener('click', limpiarBusqueda);

            buscador.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    filtrarPostulantes();
                }
            });

            // Inicializar contador
            contadorResultados.textContent = `Mostrando ${filas.length} postulantes`;
        });
    </script> --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Función para mostrar notificación elegante
            function mostrarNotificacion(titulo, mensaje, tipo = 'success') {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer)
                        toast.addEventListener('mouseleave', Swal.resumeTimer)
                    }
                });

                Toast.fire({
                    icon: tipo,
                    title: mensaje
                });
            }

            // Función para mostrar confirmación elegante
            function mostrarConfirmacion(mensaje) {
                return Swal.fire({
                    title: '¿Está seguro?',
                    text: mensaje,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, enviar',
                    cancelButtonText: 'Cancelar'
                });
            }

            // Función para actualizar estado del botón de correo
            function actualizarBotonCorreo(fila, apto, apto2) {
                const btnCorreo = fila.querySelector('.btn-enviar-correo');
                const badgeEstado = fila.querySelector('.badge');

                if (!btnCorreo) return;

                if (apto && apto2) {
                    btnCorreo.disabled = false;
                    btnCorreo.classList.remove('disabled');
                    btnCorreo.title = '';

                    if (badgeEstado) {
                        badgeEstado.className = 'badge badge-success';
                        badgeEstado.innerHTML = '<i class="fas fa-check-circle"></i> APTO';
                    }
                } else {
                    btnCorreo.disabled = true;
                    btnCorreo.classList.add('disabled');
                    btnCorreo.title = 'Debe estar APTO en ambas verificaciones';

                    if (badgeEstado) {
                        badgeEstado.className = 'badge badge-warning';
                        badgeEstado.innerHTML = '<i class="fas fa-clock"></i> PENDIENTE';
                    }
                }
            }

            // Event listener para los checkboxes
            document.addEventListener('change', function(e) {
                if (!e.target.classList.contains('toggle-apto')) return;

                const checkbox = e.target;
                const fila = checkbox.closest('tr');
                const postulanteId = checkbox.dataset.id;
                const tipo = checkbox.dataset.type;
                const valor = checkbox.checked ? 1 : 0;

                const checkboxApto = fila.querySelector('[data-type="apto"]');
                const checkboxApto2 = fila.querySelector('[data-type="apto2"]');

                const aptoActual = checkboxApto ? checkboxApto.checked : false;
                const apto2Actual = checkboxApto2 ? checkboxApto2.checked : false;
                actualizarBotonCorreo(fila, aptoActual, apto2Actual);

                fetch(`/postulantes/${postulanteId}/apto`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            [tipo]: valor
                        })
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error en la respuesta del servidor');
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Actualizado:', data);
                        const btnCorreo = fila.querySelector('.btn-enviar-correo');
                        if (btnCorreo) {
                            if (tipo === 'apto') {
                                btnCorreo.setAttribute('data-initial-apto', valor ? '1' : '0');
                            } else if (tipo === 'apto2') {
                                btnCorreo.setAttribute('data-initial-apto2', valor ? '1' : '0');
                            }
                        }

                        // Notificación de éxito
                        mostrarNotificacion('Éxito', 'Estado actualizado correctamente', 'success');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        checkbox.checked = !checkbox.checked;
                        const aptoRevertido = checkboxApto ? checkboxApto.checked : false;
                        const apto2Revertido = checkboxApto2 ? checkboxApto2.checked : false;
                        actualizarBotonCorreo(fila, aptoRevertido, apto2Revertido);
                        mostrarNotificacion('Error', 'Error al actualizar el estado', 'error');
                    });
            });

            document.addEventListener('submit', async function(e) {
                if (!e.target.classList.contains('form-envio-correo')) return;

                e.preventDefault();

                const form = e.target;
                const btn = form.querySelector('button[type="submit"]');

                const fila = form.closest('tr');
                const checkboxApto = fila.querySelector('[data-type="apto"]');
                const checkboxApto2 = fila.querySelector('[data-type="apto2"]');

                if (!checkboxApto || !checkboxApto2) {
                    mostrarNotificacion('Error', 'No se encontraron los campos de verificación',
                        'error');
                    return false;
                }

                if (!checkboxApto.checked || !checkboxApto2.checked) {
                    mostrarNotificacion('Advertencia',
                        'El postulante debe estar verificado en ambos campos', 'warning');
                    return false;
                }

                const nombreElement = fila.querySelector('strong');
                const nombrePostulante = nombreElement ? nombreElement.textContent : 'este postulante';

                const confirmacion = await mostrarConfirmacion(`¿Enviar correo a ${nombrePostulante}?`);

                if (!confirmacion.isConfirmed) {
                    return false;
                }

                const originalHTML = btn.innerHTML;
                const originalText = btn.querySelector('.btn-text') ? btn.querySelector('.btn-text')
                    .textContent : '';
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Enviando...';
                btn.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new FormData(form)
                    });

                    const contentType = response.headers.get('content-type');
                    let data;

                    if (contentType && contentType.includes('application/json')) {
                        data = await response.json();
                    } else {
                        const text = await response.text();
                        throw new Error('El servidor devolvió HTML en lugar de JSON');
                    }

                    if (data.success) {
                        mostrarNotificacion('Éxito', data.success, 'success');

                        const btnText = btn.querySelector('.btn-text');
                        if (btnText) {
                            btnText.textContent = 'Reenviar';
                        }
                        btn.className = 'btn btn-sm mt-1 btn-secondary';
                        btn.title = '';
                        btn.setAttribute('data-initial-enviado', '1');

                    } else if (data.error) {
                        mostrarNotificacion('Error', data.error, 'error');
                    }

                } catch (error) {
                    console.error('Error:', error);

                    if (error.message.includes('HTML') || error.message.includes('JSON')) {
                        window.location.href = form.action + '?ajax=true';
                    } else {
                        mostrarNotificacion('Error', 'Error al enviar el correo: ' + error.message,
                            'error');
                    }
                } finally {
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;

                    if (originalText && btn.querySelector('.btn-text')) {
                        btn.querySelector('.btn-text').textContent = originalText;
                    }
                }
            });

            // Inicializar estado de los botones
            document.querySelectorAll('tr').forEach(fila => {
                const checkboxApto = fila.querySelector('[data-type="apto"]');
                const checkboxApto2 = fila.querySelector('[data-type="apto2"]');

                if (checkboxApto && checkboxApto2) {
                    const apto = checkboxApto.checked;
                    const apto2 = checkboxApto2.checked;
                    actualizarBotonCorreo(fila, apto, apto2);
                }
            });

            // Mostrar notificación de sesión de Laravel si existe
            @if (session('success'))
                mostrarNotificacion('Éxito', '{{ session('success') }}', 'success');
            @endif

            @if (session('error'))
                mostrarNotificacion('Error', '{{ session('error') }}', 'error');
            @endif

            @if (session('warning'))
                mostrarNotificacion('Advertencia', '{{ session('warning') }}', 'warning');
            @endif

            @if (session('info'))
                mostrarNotificacion('Información', '{{ session('info') }}', 'info');
            @endif
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endsection
