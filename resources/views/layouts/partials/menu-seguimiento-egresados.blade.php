{{--
    Único botón del módulo Seguimiento de Egresados en los menús laterales del sistema.
    El menú de cada layout es el de main; este parcial solo agrega una entrada, con el estilo del menú donde va:
      'collapse' → ítem dentro del submenú «Seguimiento» de gestión (admin, super-admin)
      'pk'       → enlace pk-sb (docente, coordinación sin rol admin)
      'sb'       → nav-item SB Admin (egresado FID y PPD)
    El destino depende de quién entra: Coordinación → panel; docente/tutor asignado → sus entrevistas;
    egresado(a) → su ficha (desde ahí también llega a la Red de Egresados). Si no aplica, no se muestra nada.
--}}
@php
    $usuarioSeg = auth()->user();
    $autSeg = app(\App\Services\SeguimientoEgresado\SeguimientoAutorizacionService::class);
    $destinoSeg = null;
    if ($usuarioSeg && Route::has('seguimiento.panel.coordinacion')) {
        if ($autSeg->esPersonalGestion($usuarioSeg)) {
            [$destinoSeg, $textoSeg, $detalleSeg] = [route('seguimiento.panel.coordinacion'), 'Seguimiento de egresados', 'Coordinación'];
        } elseif ($autSeg->esDocenteOEntrevistador($usuarioSeg)) {
            [$destinoSeg, $textoSeg, $detalleSeg] = [route('seguimiento-egresados.mis-asignaciones'), 'Seguimiento de egresados', 'Mis entrevistas'];
        } elseif ($usuarioSeg->esEgresado()) {
            [$destinoSeg, $textoSeg, $detalleSeg] = [route('seguimiento.mi-espacio'), 'Mi seguimiento', 'Datos, apoyo y Red de Egresados'];
        }
    }
    $activoSeg = request()->routeIs('seguimiento.*', 'seguimiento-egresados.*', 'red.*');
    $estiloSeg = $estilo ?? 'pk';
@endphp
@if ($destinoSeg)
    @if ($estiloSeg === 'collapse')
        <a class="collapse-item {{ $activoSeg ? 'active' : '' }}" href="{{ $destinoSeg }}"
           title="Trayectorias, campañas de contacto, oportunidades y Red de Egresados">{{ $textoSeg }}</a>
    @elseif ($estiloSeg === 'sb')
        <li class="nav-item {{ $activoSeg ? 'active' : '' }}">
            <a class="nav-link collapsed" href="{{ $destinoSeg }}" @if ($activoSeg) aria-current="page" @endif>
                <i class="fas fa-fw fa-user-check"></i>
                <span>{{ $textoSeg }}</span>
            </a>
        </li>
    @else
        <li class="nav-item">
            <a class="nav-link pk-sb-link {{ $activoSeg ? 'is-activo' : '' }}" href="{{ $destinoSeg }}" title="{{ $textoSeg }}" @if ($activoSeg) aria-current="page" @endif>
                <span class="pk-sb-icono"><i class="fas fa-user-check"></i></span>
                <span class="pk-sb-texto">{{ $textoSeg }}<small>{{ $detalleSeg }}</small></span>
            </a>
        </li>
    @endif
@endif
