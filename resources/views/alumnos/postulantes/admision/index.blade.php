@php $layout = auth()->user()?->hasRole('super-admin') ? 'layouts.superadmin' : 'layouts.admin'; @endphp
@extends($layout)
@section('titulo', 'Convocatorias de Admisión')

@section('contenido')
<div class="container-fluid py-3 al-ui">
    @php
        $fidActivo = $adminFids->firstWhere('estado', true);
        $ppdActivo = $adminsppd->firstWhere('estado', true);
        $hoy = \Carbon\Carbon::today();
        $estadoPeriodoBadge = function ($periodo, string $campoFin) use ($hoy): array {
            if (! $periodo->estado) {
                return ['texto' => 'Inactivo', 'clase' => 'is-muted', 'icono' => 'fa-pause-circle'];
            }
            if ($periodo->fecha_inicio && $hoy->lt(\Carbon\Carbon::parse($periodo->fecha_inicio)->startOfDay())) {
                return ['texto' => 'Programado', 'clase' => 'is-info', 'icono' => 'fa-clock'];
            }
            if ($periodo->{$campoFin} && $hoy->gt(\Carbon\Carbon::parse($periodo->{$campoFin})->startOfDay())) {
                return ['texto' => 'Fuera de fecha', 'clase' => 'is-warn', 'icono' => 'fa-calendar-times'];
            }
            return ['texto' => 'En curso', 'clase' => 'is-ok', 'icono' => 'fa-door-open'];
        };
    @endphp

    @include('alumnos.postulantes.partials.admision-hero', [
        'seccion' => 'convocatorias',
        'kicker' => 'Módulo de Admisión · Gestión de Periodos',
        'titulo' => 'Convocatorias de Admisión',
        'subtitulo' => 'Administra los procesos anuales de admisión para Formación Inicial Docente (FID) y Profesionalización Docente (PPD).',
        'chips' => [
            [
                'icono' => 'fa-user-graduate',
                'texto' => 'FID activo: ' . ($fidActivo?->nombre ?? 'Ninguno'),
                'clase' => $fidActivo ? 'is-ok' : 'is-warn',
            ],
            [
                'icono' => 'fa-chalkboard-teacher',
                'texto' => 'PPD activo: ' . ($ppdActivo?->nombre ?? 'Ninguno'),
                'clase' => $ppdActivo ? 'is-ok' : 'is-warn',
            ],
        ],
    ])

    {{-- Alertas --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error:</strong> {{ $errors->first() }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error:</strong> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if (session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            {{ session('info') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Éxito:</strong> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    {{-- KPIs --}}
    <div class="al-stats">
        <a href="#panelFID" class="al-stat is-activa" id="kpiFid" onclick="mostrarTabla('tablaFID', this); return false;">
            <div class="al-stat-icono is-oro"><i class="fas fa-user-graduate"></i></div>
            <div>
                <div class="al-stat-valor">{{ $adminFids->count() }}</div>
                <div class="al-stat-etiqueta">Convocatorias FID</div>
            </div>
        </a>
        <a href="#panelPPD" class="al-stat" id="kpiPpd" onclick="mostrarTabla('tablaPPD', this); return false;">
            <div class="al-stat-icono is-info"><i class="fas fa-chalkboard-teacher"></i></div>
            <div>
                <div class="al-stat-valor">{{ $adminsppd->count() }}</div>
                <div class="al-stat-etiqueta">Convocatorias PPD</div>
            </div>
        </a>
        <div class="al-stat">
            <div class="al-stat-icono is-ok"><i class="fas fa-users"></i></div>
            <div>
                <div class="al-stat-valor">{{ $adminFids->sum('postulantes_count') }}</div>
                <div class="al-stat-etiqueta">Postulantes FID en periodos</div>
            </div>
        </div>
        <div class="al-stat">
            <div class="al-stat-icono is-ok"><i class="fas fa-user-check"></i></div>
            <div>
                <div class="al-stat-valor">{{ $adminsppd->sum('postulantes_count') }}</div>
                <div class="al-stat-etiqueta">Postulantes PPD en periodos</div>
            </div>
        </div>
    </div>

    {{-- Selector de pestaña FID / PPD --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap:.5rem;">
        <div class="btn-group" role="group" aria-label="Programa de admisión">
            <button type="button" class="al-btn al-btn-petroleo al-btn-sm" id="btnTabFID" onclick="mostrarTabla('tablaFID')">
                <i class="fas fa-user-graduate"></i> Periodos FID
            </button>
            <button type="button" class="al-btn al-btn-borde al-btn-sm" id="btnTabPPD" onclick="mostrarTabla('tablaPPD')">
                <i class="fas fa-chalkboard-teacher"></i> Periodos PPD
            </button>
        </div>
    </div>

    {{-- Tabla FID --}}
    <div id="tablaFID" class="al-card">
        <div class="al-card-cab">
            <div class="al-card-cab-icono"><i class="fas fa-user-graduate"></i></div>
            <div>
                <h2>Periodos de Admisión FID</h2>
                <p>Formación Inicial Docente — solo puede haber un periodo activo a la vez.</p>
            </div>
            <div class="al-card-cab-extra">
                <a href="{{ route('admin-fids.create') }}" class="al-btn al-btn-verde al-btn-sm">
                    <i class="fas fa-plus"></i> Nuevo periodo FID
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Año</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Postulantes</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($adminFids as $fid)
                        <tr>
                            <td>{{ $fid->id }}</td>
                            <td class="font-weight-bold">{{ $fid->nombre }}</td>
                            <td>{{ $fid->anio }}</td>
                            <td>{{ $fid->fecha_inicio ? \Carbon\Carbon::parse($fid->fecha_inicio)->translatedFormat('d M Y') : '—' }}</td>
                            <td>{{ $fid->fecha_fin ? \Carbon\Carbon::parse($fid->fecha_fin)->translatedFormat('d M Y') : '—' }}</td>
                            <td>
                                <span class="badge badge-light border px-2 py-1">{{ $fid->postulantes_count }}</span>
                            </td>
                            <td>
                                @php $badgeFid = $estadoPeriodoBadge($fid, 'fecha_fin'); @endphp
                                <span class="al-badge {{ $badgeFid['clase'] }}">
                                    <i class="fas {{ $badgeFid['icono'] }}"></i> {{ $badgeFid['texto'] }}
                                </span>
                                @if ($fid->beca_habilitada)
                                    <span class="al-badge is-info ml-1" title="Postulación BECA 18 habilitada">BECA 18</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                @if ($fid->postulantes_count > 0)
                                    <a href="{{ route('regulares.index', ['periodo_id' => $fid->id]) }}"
                                        class="btn btn-primary btn-sm" title="Gestionar postulantes FID">
                                        <i class="fa fa-users fa-sm"></i> Postulantes ({{ $fid->postulantes_count }})
                                    </a>
                                    <a href="{{ route('admin-fids.ver-postulantes', $fid) }}"
                                        class="btn btn-outline-primary btn-sm" title="Estadísticas del periodo">
                                        <i class="fa fa-chart-bar fa-sm"></i> Estadísticas
                                    </a>
                                @endif
                                @if (($sinPeriodoFidCount ?? 0) > 0)
                                    <form action="{{ route('admin-fids.asociar-sin-relacion', $fid) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-info btn-sm"
                                            onclick="return confirm('¿Deseas asociar los {{ $sinPeriodoFidCount }} postulantes FID sin periodo a {{ $fid->nombre }}?')">
                                            <i class="fa fa-link fa-sm"></i> Asociar sin periodo ({{ $sinPeriodoFidCount }})
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled
                                        title="No hay postulantes FID sin periodo por asociar">
                                        <i class="fa fa-link fa-sm"></i> Asociar sin periodo (0)
                                    </button>
                                @endif
                                <a href="{{ route('admin-fids.edit', $fid) }}" class="btn btn-warning btn-sm">
                                    <i class="fa fa-pen fa-sm"></i> Editar
                                </a>
                                <form action="{{ route('admin-fids.destroy', $fid) }}" method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"
                                        onclick="return confirm('¿Eliminar este periodo?')">
                                        <i class="fa fa-trash fa-sm"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No hay periodos FID registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabla PPD --}}
    <div id="tablaPPD" class="al-card" style="display: none;">
        <div class="al-card-cab">
            <div class="al-card-cab-icono"><i class="fas fa-chalkboard-teacher"></i></div>
            <div>
                <h2>Periodos de Admisión PPD</h2>
                <p>Profesionalización Docente — solo puede haber un periodo activo a la vez.</p>
            </div>
            <div class="al-card-cab-extra">
                <a href="{{ route('admin.ppd.create') }}" class="al-btn al-btn-verde al-btn-sm">
                    <i class="fas fa-plus"></i> Nuevo periodo PPD
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Año</th>
                        <th>Fecha de Inicio</th>
                        <th>Fecha de Cierre</th>
                        <th>Postulantes</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adminsppd as $p)
                        <tr>
                            <td>{{ $p->id }}</td>
                            <td class="font-weight-bold">{{ $p->nombre }}</td>
                            <td>{{ $p->anio }}</td>
                            <td>{{ $p->fecha_inicio ? \Carbon\Carbon::parse($p->fecha_inicio)->format('d/m/Y') : '—' }}</td>
                            <td>{{ $p->fecha_cierre ? \Carbon\Carbon::parse($p->fecha_cierre)->format('d/m/Y') : '—' }}</td>
                            <td>
                                <span class="badge badge-light border px-2 py-1">{{ $p->postulantes_count ?? 0 }}</span>
                            </td>
                            <td>
                                @php $badgePpd = $estadoPeriodoBadge($p, 'fecha_cierre'); @endphp
                                <span class="al-badge {{ $badgePpd['clase'] }}">
                                    <i class="fas {{ $badgePpd['icono'] }}"></i> {{ $badgePpd['texto'] }}
                                </span>
                            </td>
                            <td class="text-right text-nowrap">
                                @if (($p->postulantes_count ?? 0) > 0)
                                    <a href="{{ route('postulantes.ppd.index', ['periodo_id' => $p->id]) }}"
                                        class="btn btn-primary btn-sm">
                                        <i class="fa fa-users fa-sm"></i> Postulantes ({{ $p->postulantes_count }})
                                    </a>
                                @endif
                                @if (($sinPeriodoPpdCount ?? 0) > 0)
                                    <form action="{{ route('admin.ppd.asociar-sin-relacion', $p) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-info btn-sm"
                                            onclick="return confirm('¿Deseas asociar los {{ $sinPeriodoPpdCount }} postulantes PPD sin periodo a {{ $p->nombre }}?')">
                                            <i class="fa fa-link fa-sm"></i> Asociar sin periodo ({{ $sinPeriodoPpdCount }})
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled
                                        title="No hay postulantes PPD sin periodo por asociar">
                                        <i class="fa fa-link fa-sm"></i> Asociar sin periodo (0)
                                    </button>
                                @endif
                                <a href="{{ route('admin.ppd.edit', $p) }}" class="btn btn-sm btn-warning">
                                    <i class="fa fa-pen fa-sm"></i> Editar
                                </a>
                                <form action="{{ route('admin.ppd.destroy', $p) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"
                                        onclick="return confirm('¿Seguro que deseas eliminar este período?')">
                                        <i class="fa fa-trash fa-sm"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No hay períodos PPD registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function mostrarTabla(id) {
        const esFid = id === 'tablaFID';
        document.getElementById('tablaFID').style.display = esFid ? 'block' : 'none';
        document.getElementById('tablaPPD').style.display = esFid ? 'none' : 'block';

        document.getElementById('btnTabFID').className = 'al-btn al-btn-sm ' + (esFid ? 'al-btn-petroleo' : 'al-btn-borde');
        document.getElementById('btnTabPPD').className = 'al-btn al-btn-sm ' + (!esFid ? 'al-btn-petroleo' : 'al-btn-borde');

        document.getElementById('kpiFid').classList.toggle('is-activa', esFid);
        document.getElementById('kpiPpd').classList.toggle('is-activa', !esFid);
    }
</script>
@endsection
