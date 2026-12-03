<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="author" content="David Jesús Miranda">
    <title>@yield('titulo', 'Intranet PPD') — EESPP Pukllasunchis</title>
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('img/logoiesp.ico') }}">
    <link href="{{ asset('admin/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">
    <link href="{{ asset('admin/css/sb-admin-2.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin/css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/darkmode.css') }}?v={{ filemtime(public_path('admin/css/darkmode.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/alumno-area.css') }}?v={{ filemtime(public_path('css/alumno-area.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pk-ppd.css') }}?v={{ filemtime(public_path('css/pk-ppd.css')) }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="{{ asset('css/puklla-alert.css') }}">
    @stack('styles')
</head>

{{-- Mismo armazón que la intranet FID (layouts/alumno): body.alumno-app da el menú, la barra y los temas;
     .alumno-ppd solo adapta las clases antiguas de las vistas PPD (pk-ppd.css). --}}
<body id="page-top" class="alumno-app alumno-ppd">
<script>
    var _pt = localStorage.getItem('puklla-theme');
    if (_pt === 'dark') document.body.classList.add('dark-mode');
    else if (_pt === 'dim') document.body.classList.add('dim-mode');
</script>
    <div id="wrapper">
        <ul class="navbar-nav bg-gradient-info sidebar sidebar-dark accordion" id="accordionSidebar">
            <a class="sidebar-brand d-flex align-items-center justify-content-center mb-3" href="{{ route('index') }}">
                <div class="sidebar-brand-icon">
                    <img class="pt-3" src="{{ asset('admin/img/Logo-Pukllasunchis-blanco.png') }}"
                        alt="Logo Pukllasunchis" width="100%">
                </div>
                <div class="sidebar-brand-text mx-3"></div>
            </a>
            @php $esEgresado = auth()->user()?->condicion === 'Egresado'; @endphp
            <hr class="sidebar-divider">
            @include('layouts.partials.menu-red-puklla')
            @if (Route::has('ayllu.inicio'))
                <div class="sidebar-heading">
                    Ayllu Puklla · Comunidad
                </div>
                <li class="nav-item {{ request()->routeIs('ayllu.*') ? 'active' : '' }}">
                    <a class="nav-link collapsed" href="{{ route('ayllu.inicio') }}" style="background: rgba(205, 146, 68, 0.18); border-left: 3px solid #cd9244;">
                        <i class="fas fa-fw fa-home" style="color: #f6d39c;"></i>
                        <span class="font-weight-bold">Inicio <small class="d-block" style="font-size:0.68rem; opacity:0.88;">Ayllu Puklla</small></span>
                    </a>
                </li>
                <hr class="sidebar-divider my-2">
            @endif
            <div class="sidebar-heading">
                {{ $esEgresado ? 'Egresado(a) · PPD' : 'Profesionalización Docente' }}
            </div>
            @if ($esEgresado)
                {{-- Egresado: su intranet (/egresado) reúne historial de estudios y titulación; no hay matrícula ni notas del año en curso. --}}
                <li class="nav-item {{ request()->routeIs('egresado.intranet') ? 'active' : '' }}">
                    <a class="nav-link collapsed" href="{{ route('egresado.intranet') }}">
                        <i class="fas fa-fw fa-user-graduate"></i>
                        <span>Mi trayectoria y titulación</span>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('postulante.index') ? 'active' : '' }}">
                    <a class="nav-link collapsed" href="{{ route('postulante.index') }}">
                        <i class="fas fa-fw fa-briefcase"></i>
                        <span>Bolsa de trabajo</span>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('alumno.comunicados') ? 'active' : '' }}">
                    <a class="nav-link collapsed" href="{{ route('alumno.comunicados') }}">
                        <i class="fas fa-fw fa-bullhorn"></i>
                        <span>Comunicados</span>
                    </a>
                </li>
                @if (Route::has('seguimiento.mi-espacio'))
                    <li class="nav-item {{ request()->routeIs('seguimiento.mi-espacio') ? 'active' : '' }}">
                        <a class="nav-link collapsed" href="{{ route('seguimiento.mi-espacio') }}">
                            <i class="fas fa-fw fa-user-check"></i>
                            <span>Actualizar mis datos y solicitar apoyo</span>
                        </a>
                    </li>
                @endif
            @else
            <li class="nav-item {{ request()->routeIs('ppd.index', 'ppd.edit') ? 'active' : '' }}">
                <a class="nav-link collapsed" href="{{ route('ppd.index') }}">
                    <i class="fas fa-fw fa-id-card"></i>
                    <span>Ficha técnica</span>
                </a>
            </li>
            @endif
            @if (! $esEgresado && isset($alumno) && $alumno && $alumno->calificaciones()->exists())
                <li class="nav-item {{ request()->routeIs('calificacionesppd') ? 'active' : '' }}">
                    <a class="nav-link collapsed" href="{{ route('calificacionesppd', $alumno->id) }}">
                        <i class="fas fa-fw fa-clipboard-list"></i>
                        <span>Calificaciones</span>
                    </a>
                </li>
            @endif
            <hr class="sidebar-divider d-none d-md-block">
            <li class="nav-item {{ request()->routeIs('ppd.formatos') ? 'active' : '' }}">
                <a class="nav-link collapsed" href="{{ route('ppd.formatos') }}">
                    <i class="fas fa-book-open"></i>
                    <span>Guías de TI y Tesis</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link collapsed" target="_blank" rel="noopener noreferrer"
                    href="https://pukllavirtual.eesppukllasunchis.edu.pe/" title="Biblioteca virtual (abre en otra pestaña)">
                    <i class="fas fa-fw fa-book-reader"></i>
                    <span>Biblioteca virtual</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link collapsed" target="_blank" rel="noopener noreferrer"
                    href="https://sites.google.com/pukllavirtual.edu.pe/bibliotecaeesppuklla/inicio" title="Biblioteca anterior en Google Sites (abre en otra pestaña)">
                    <i class="fas fa-fw fa-university"></i>
                    <span>Biblioteca anterior</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link collapsed" href="{{ route('index') }}">
                    <i class="fas fa-fw fa-graduation-cap"></i>
                    <span>Regresar a la página</span>
                </a>
            </li>
            <hr class="sidebar-divider d-none d-md-block">
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>
        </ul>
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>
                    <span class="font-weight-bold text-gray-700 d-none d-lg-inline ml-md-3 mr-3">
                        {{ $esEgresado ? 'Egresados · Profesionalización Docente' : 'PPD Presencial y Semipresencial ' . date('Y') }}
                    </span>
                    @if (isset($periodoActualPpd) && $periodoActualPpd && $periodoActualPpd->calendario)
                        <div class="d-flex align-items-center flex-grow-1 flex-wrap">
                            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalCalendarioPpd">
                                <i class="fas fa-calendar-alt mr-1"></i> Calendario {{ $periodoActualPpd->nombre }}
                            </button>
                        </div>
                    @endif
                    <ul class="navbar-nav ml-auto align-items-center">
                        <li class="nav-item d-flex align-items-center">
                            <button id="darkModeToggle" type="button" title="Cambiar a modo tenue"
                                aria-label="Cambiar tema claro/tenue/oscuro">
                                <i class="fas fa-moon" id="darkModeIcon"></i>
                            </button>
                        </li>
                        @include('docentes.partials.notificaciones-dropdown')
                        <div class="topbar-divider d-none d-sm-block"></div>
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle d-flex align-items-center py-2" href="#" id="userDropdown"
                                role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                @if (Auth::check() && Auth::user())
                                    @php
                                        $u = Auth::user();
                                        $ni = strtoupper(mb_substr($u->name ?? '?', 0, 1) . mb_substr($u->apellidos ?? '', 0, 1));
                                    @endphp
                                    <span class="alumno-user-chip">
                                        <span class="alumno-user-avatar" aria-hidden="true">{{ $ni ?: '?' }}</span>
                                        <span class="d-none d-sm-inline font-weight-bold text-gray-700">{{ $u->name }} {{ $u->apellidos }}</span>
                                    </span>
                                @endif
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    {{ __('Logout') }}
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </div>
                        </li>
                    </ul>
                </nav>

                {{-- Fuera del <nav>: la barra es sticky y atraparía el modal detrás del fondo. --}}
                @if (isset($periodoActualPpd) && $periodoActualPpd && $periodoActualPpd->calendario)
                    <div class="modal fade" id="modalCalendarioPpd" tabindex="-1" role="dialog"
                        aria-labelledby="modalCalendarioPpdLabel" aria-hidden="true">
                        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                            <div class="modal-content">
                                <div class="modal-body text-center bg-light position-relative pt-5">
                                    <button type="button" class="btn btn-danger position-absolute"
                                        style="top: 0.5rem; right: 0.5rem; z-index: 2;" data-dismiss="modal" aria-label="Cerrar">✕</button>
                                    <img src="{{ asset($periodoActualPpd->calendario) }}" id="modalCalendarioPpdLabel"
                                        alt="Calendario {{ $periodoActualPpd->nombre }}" class="img-fluid rounded shadow">
                                </div>
                                <div class="modal-footer justify-content-center">
                                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
                                    <a href="{{ asset($periodoActualPpd->calendario) }}" target="_blank" class="btn btn-primary btn-sm">Ver en nueva pestaña</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <main class="alumno-main container-fluid px-3 px-lg-4">
                    @yield('contenido')
                </main>
            </div>
            @include('layouts.partials.pie-intranet', ['area' => 'Intranet PPD'])
        </div>
    </div>
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <script src="{{ asset('admin/vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('admin/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('admin/vendor/jquery-easing/jquery.easing.min.js') }}"></script>
    <script src="{{ asset('admin/js/sb-admin-2.min.js') }}"></script>
    <script src="{{ asset('admin/js/djm.js') }}?v={{ filemtime(public_path('admin/js/djm.js')) }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>window.PK_BRAND_COLOR = '#33445a';</script>
    <script src="{{ asset('js/puklla-alert.js') }}"></script>
    @stack('scripts')
    @include('layouts.partials.tema-toggle')
</body>

</html>
