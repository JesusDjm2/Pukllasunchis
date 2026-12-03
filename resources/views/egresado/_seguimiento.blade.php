{{-- Tarjeta «Mi seguimiento» del panel de egresado (FID y PPD): avance de la ficha de seguimiento y accesos
     a actualizarla y a la Red de Egresados. Espera $user y, opcionalmente, $avancePerfil (ver EgresadoIntranetController).
     La ficha es privada: no se publica en el perfil comunitario. --}}
@if (Route::has('seguimiento.mi-espacio'))
    <div class="al-card">
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-user-check"></i></span>
            <div><h2>Mi seguimiento como egresado(a)</h2><p>Tu situación laboral, dónde trabajas y el apoyo que necesitas. Solo la ve el equipo autorizado de la escuela.</p></div>
            <div class="al-card-cab-extra"><a href="{{ route('seguimiento.mi-espacio') }}" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-pen"></i> Actualizar</a></div>
        </div>
        <div class="al-card-cuerpo pt-1">
            @if (! empty($avancePerfil))
                <div class="d-flex justify-content-between small mb-1"><span>Ficha de seguimiento</span><strong>{{ $avancePerfil['porcentaje'] }} %</strong></div>
                <div class="progress mb-2" style="height:8px;" role="progressbar" aria-valuenow="{{ $avancePerfil['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avance de la ficha de seguimiento">
                    <div class="progress-bar" style="width: {{ $avancePerfil['porcentaje'] }}%; background: var(--pk-oro, #c9a227);"></div>
                </div>
                <p class="small text-muted mb-2">Las preguntas voluntarias no reducen tu avance.</p>
            @else
                <p class="small text-muted mb-2">Aún no completas tu ficha. Toma unos minutos y nos ayuda a acompañarte mejor.</p>
            @endif
            @if (Route::has('red.inicio') && app(\App\Services\RedPuklla\AccesoRed::class)->entrar($user))
                <a href="{{ route('red.inicio') }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-users"></i> Red de Egresados: comunidad y oportunidades</a>
            @endif
        </div>
    </div>
@endif
