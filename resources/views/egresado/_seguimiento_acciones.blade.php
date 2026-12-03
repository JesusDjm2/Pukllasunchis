{{-- Acceso del hero del panel de egresado (FID y PPD) a la pestaña «Seguimiento y empleo». --}}
@if (Route::has('seguimiento.mi-espacio'))
    <a class="al-btn al-btn-claro" href="#oportunidades" data-al-ir><i class="fas fa-user-check"></i> Seguimiento y empleo</a>
@endif
