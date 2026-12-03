{{-- Accesos del módulo de Seguimiento de Egresados en el hero del panel de egresado (FID y PPD).
     Se muestran solo si el módulo está instalado (sus rutas existen). --}}
@if (Route::has('seguimiento.mi-espacio'))
    <a class="al-btn" href="{{ route('seguimiento.mi-espacio') }}"><i class="fas fa-user-check"></i> Actualizar mis datos</a>
@endif
@if (Route::has('red.inicio') && app(\App\Services\RedPuklla\AccesoRed::class)->entrar($user))
    <a class="al-btn" href="{{ route('red.inicio') }}"><i class="fas fa-users"></i> Red de Egresados</a>
@endif
@if (Route::has('ayllu.inicio'))
    <a class="al-btn" href="{{ route('ayllu.inicio') }}"><i class="fas fa-home"></i> Ayllu Puklla</a>
@endif
