@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('contenido')
<link rel="stylesheet" href="{{ asset('css/pk-titulacion.css') }}?v={{ filemtime(public_path('css/pk-titulacion.css')) }}">
<div class="container-fluid tl">
    <header class="tl-hero">
        <div class="tl-hero__texto">
            <div class="tl-hero__kicker"><i class="fas fa-file-excel"></i> Oficio Múltiple N.º 00083-2026-MINEDU/VMGP-DIGEDD-DIFOID</div>
            <h1 class="tl-hero__titulo">Reportes MINEDU</h1>
            <p class="tl-hero__sub">Generación automática de las 3 plantillas oficiales con datos del módulo de Titulación.</p>
        </div>
        <div class="tl-hero__acciones">
            <a href="{{ route('titulacion.index') }}" class="tl-hero__btn">
                <i class="fas fa-arrow-left"></i>Volver a Titulación
            </a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filtro de año + tarjetas resumen con descarga directa --}}
    <div class="card shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <form method="GET" action="{{ route('titulacion.reportes-minedu.index') }}" class="form-inline">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label class="mr-2 font-weight-bold">Periodo de corte:</label>
                <select name="anio" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="2026" {{ $anioParam === '2026' ? 'selected' : '' }}>Año 2026 (Plazo 15/12/2026)</option>
                    <option value="2025" {{ $anioParam === '2025' ? 'selected' : '' }}>Año 2025</option>
                    <option value="todos" {{ $anioParam === 'todos' ? 'selected' : '' }}>Todos los registros</option>
                </select>
            </form>
            <div class="text-muted small">
                <i class="fas fa-info-circle"></i> Las plantillas conservan las hojas <code>02_AYUDA</code> y <code>03_MAESTRO GENERAL</code> oficiales.
            </div>
        </div>
    </div>

    <div class="row mb-3">
        {{-- Card 1 --}}
        <div class="col-md-4 mb-2">
            <div class="card h-100 {{ $tab === '1' ? 'border-primary' : '' }}">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h6 class="font-weight-bold mb-1">1. Proyectos de Investigación (VII–X)</h6>
                        <p class="small text-muted mb-2">Estudiantes activos en ciclos VII, VIII, IX y X con proyecto o PTI.</p>
                        <div class="h4 mb-2">{{ count($filas1) }} <small class="text-muted">registros</small></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('titulacion.reportes-minedu.index', ['tab' => '1', 'anio' => $anioParam]) }}" class="btn btn-sm btn-outline-secondary">Ver vista previa</a>
                        <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 1, 'anio' => $anioParam]) }}" class="btn btn-sm btn-success">
                            <i class="fas fa-download"></i> Descargar Excel 1
                        </a>
                    </div>
                </div>
            </div>
        </div>
        {{-- Card 2 --}}
        <div class="col-md-4 mb-2">
            <div class="card h-100 {{ $tab === '2' ? 'border-primary' : '' }}">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h6 class="font-weight-bold mb-1">2. Grado de Bachiller y Título</h6>
                        <p class="small text-muted mb-2">Egresados, bachilleres y licenciados del módulo de Titulación.</p>
                        <div class="h4 mb-2">{{ count($filas2) }} <small class="text-muted">registros</small></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('titulacion.reportes-minedu.index', ['tab' => '2', 'anio' => $anioParam]) }}" class="btn btn-sm btn-outline-secondary">Ver vista previa</a>
                        <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 2, 'anio' => $anioParam]) }}" class="btn btn-sm btn-success">
                            <i class="fas fa-download"></i> Descargar Excel 2
                        </a>
                    </div>
                </div>
            </div>
        </div>
        {{-- Card 3 --}}
        <div class="col-md-4 mb-2">
            <div class="card h-100 {{ $tab === '3' ? 'border-primary' : '' }}">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h6 class="font-weight-bold mb-1">3. Investigaciones Publicadas</h6>
                        <p class="small text-muted mb-2">Publicaciones de egresados, bachilleres o titulados.</p>
                        <div class="h4 mb-2">{{ count($filas3) }} <small class="text-muted">registros</small></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('titulacion.reportes-minedu.index', ['tab' => '3', 'anio' => $anioParam]) }}" class="btn btn-sm btn-outline-secondary">Ver / Registrar</a>
                        <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 3, 'anio' => $anioParam]) }}" class="btn btn-sm btn-success">
                            <i class="fas fa-download"></i> Descargar Excel 3
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 1: Proyectos VII-X --}}
    @if ($tab === '1')
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Vista previa — Plantilla 1: Proyectos de Investigación (Ciclos VII–X)</strong>
                <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 1, 'anio' => $anioParam]) }}" class="btn btn-sm btn-success">
                    <i class="fas fa-file-excel"></i> Descargar Excel 1
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Estudiante</th>
                            <th>DNI</th>
                            <th>Programa</th>
                            <th>Ciclo</th>
                            <th>Tipo Trabajo</th>
                            <th>Título del Proyecto</th>
                            <th>RD PTI</th>
                            <th>Estado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas1 as $i => $f)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <a href="{{ route('titulacion.show', $f['seguimiento_id']) }}" target="_blank">{{ $f['nombre_completo'] }}</a>
                                </td>
                                <td><code>{{ $f['celdas']['C'] }}</code></td>
                                <td class="small">{{ $f['celdas']['A'] }}</td>
                                <td><span class="badge badge-info">{{ $f['celdas']['G'] }}</span></td>
                                <td>
                                    @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.tipo-trabajo.actualizar'))
                                        <form method="POST" action="{{ route('titulacion.reportes-minedu.tipo-trabajo.actualizar', $f['seguimiento_id']) }}">
                                            @csrf
                                            <select name="tipo_trabajo" class="form-control form-control-sm" onchange="this.form.submit()">
                                                @foreach ($tiposTrabajo as $tt)
                                                    <option value="{{ $tt }}" {{ $f['celdas']['I'] === $tt ? 'selected' : '' }}>{{ $tt }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="small">{{ $f['celdas']['I'] }}</span>
                                    @endif
                                </td>
                                <td class="small">{{ \Illuminate\Support\Str::limit($f['celdas']['J'], 70) }}</td>
                                <td class="small">{{ $f['celdas']['O'] ?: '—' }}</td>
                                <td class="small">{{ $f['celdas']['S'] ?? $f['celdas']['N'] }}</td>
                                <td>
                                    @if (!empty($f['alertas']))
                                        @foreach ($f['alertas'] as $alerta)
                                            <span class="badge badge-warning">{{ $alerta }}</span>
                                        @endforeach
                                    @else
                                        <span class="badge badge-success">Completo</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">No hay estudiantes en ciclos VII–X con seguimiento en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 2: Grados y Títulos --}}
    @if ($tab === '2')
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Vista previa — Plantilla 2: Grado de Bachiller y Título Profesional</strong>
                <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 2, 'anio' => $anioParam]) }}" class="btn btn-sm btn-success">
                    <i class="fas fa-file-excel"></i> Descargar Excel 2
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Egresado / Titulado</th>
                            <th>DNI</th>
                            <th>Programa</th>
                            <th>Egreso</th>
                            <th>Tipo Trabajo</th>
                            <th>Grado / Título</th>
                            <th>Fecha Diploma</th>
                            <th>Registro</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas2 as $i => $f)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <a href="{{ route('titulacion.show', $f['seguimiento_id']) }}" target="_blank">{{ $f['nombre_completo'] }}</a>
                                </td>
                                <td><code>{{ $f['celdas']['D'] }}</code></td>
                                <td class="small">{{ $f['celdas']['A'] }}</td>
                                <td class="small">{{ $f['celdas']['H'] === 'OTRO' ? $f['celdas']['I'] : ($f['celdas']['H'] ?: '—') }}</td>
                                <td>
                                    @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.tipo-trabajo.actualizar'))
                                        <form method="POST" action="{{ route('titulacion.reportes-minedu.tipo-trabajo.actualizar', $f['seguimiento_id']) }}">
                                            @csrf
                                            <select name="tipo_trabajo" class="form-control form-control-sm" onchange="this.form.submit()">
                                                @foreach ($tiposTrabajo as $tt)
                                                    <option value="{{ $tt }}" {{ $f['celdas']['L'] === $tt ? 'selected' : '' }}>{{ $tt }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="small">{{ $f['celdas']['L'] }}</span>
                                    @endif
                                </td>
                                <td class="small">{{ $f['celdas']['O'] ?: 'Sin grado/título aún' }}</td>
                                <td class="small">{{ $f['celdas']['P'] ?: '—' }}</td>
                                <td class="small">{{ $f['celdas']['Q'] ?: '—' }}</td>
                                <td>
                                    @if (!empty($f['alertas']))
                                        @foreach ($f['alertas'] as $alerta)
                                            <span class="badge badge-warning">{{ $alerta }}</span>
                                        @endforeach
                                    @else
                                        <span class="badge badge-success">Completo</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">No hay registros de egresados/titulados para el filtro seleccionado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 3: Publicaciones --}}
    @if ($tab === '3')
        @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.publicaciones.store'))
            <div class="card shadow-sm mb-3">
                <div class="card-header"><strong>Registrar publicación de egresado / bachiller / titulado</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('titulacion.reportes-minedu.publicaciones.store') }}">
                        @csrf
                        <input type="hidden" name="anio" value="{{ $anioParam }}">
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold">Egresado / Bachiller / Titulado *</label>
                                <select name="seguimiento_id" class="form-control form-control-sm" required>
                                    <option value="">-- Seleccionar --</option>
                                    @foreach ($egresadosSelect as $eg)
                                        <option value="{{ $eg['id'] }}">{{ $eg['nombre'] }} ({{ $eg['dni'] }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold">Título de la investigación publicada *</label>
                                <input type="text" name="titulo" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small font-weight-bold">Tipo de publicación *</label>
                                <select name="tipo_publicacion" class="form-control form-control-sm" required>
                                    @foreach ($tiposPublicacion as $tp)
                                        <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-3">
                                <label class="small font-weight-bold">Número de autores *</label>
                                <select name="numero_autores" class="form-control form-control-sm" required>
                                    @foreach ($numerosAutores as $na)
                                        <option value="{{ $na }}">{{ $na }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="small font-weight-bold">Revista o medio *</label>
                                <input type="text" name="nombre_revista" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small font-weight-bold">ISSN / ISBN *</label>
                                <input type="text" name="issn_isbn" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small font-weight-bold">Fecha publicación *</label>
                                <input type="text" name="fecha_publicacion" placeholder="dd/mm/aaaa o año" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small font-weight-bold">Año egreso / diploma</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="anio_egreso" placeholder="Egreso" class="form-control">
                                    <input type="text" name="anio_diploma" placeholder="Título" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-9 mb-0">
                                <label class="small font-weight-bold">DOI / URL de la publicación</label>
                                <input type="text" name="doi_url" class="form-control form-control-sm" placeholder="https://...">
                            </div>
                            <div class="form-group col-md-3 mb-0 text-right">
                                <button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-plus"></i> Agregar publicación</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Vista previa — Plantilla 3: Investigaciones Publicadas</strong>
                <a href="{{ route('titulacion.reportes-minedu.descargar', ['plantilla' => 3, 'anio' => $anioParam]) }}" class="btn btn-sm btn-success">
                    <i class="fas fa-file-excel"></i> Descargar Excel 3
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Autor</th>
                            <th>DNI</th>
                            <th>Título Publicado</th>
                            <th>Tipo</th>
                            <th>Revista / Medio</th>
                            <th>ISSN/ISBN</th>
                            <th>Fecha</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas3 as $i => $f)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $f['nombre_completo'] }}</td>
                                <td><code>{{ $f['celdas']['D'] }}</code></td>
                                <td class="small">{{ $f['celdas']['J'] }}</td>
                                <td class="small">{{ $f['celdas']['K'] }}</td>
                                <td class="small">{{ $f['celdas']['M'] }}</td>
                                <td class="small">{{ $f['celdas']['N'] }}</td>
                                <td class="small">{{ $f['celdas']['O'] }}</td>
                                <td>
                                    @if (\App\Services\Titulacion\AreasTitulacion::puedeRuta('reportes-minedu.publicaciones.destroy'))
                                        <form method="POST" action="{{ route('titulacion.reportes-minedu.publicaciones.destroy', $f['id']) }}" onsubmit="return confirm('¿Eliminar publicación?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No hay publicaciones registradas para este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
