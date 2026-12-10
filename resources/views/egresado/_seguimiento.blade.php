{{-- Tarjeta «Mi seguimiento» de la pestaña «Seguimiento y empleo» del panel de egresado (FID y PPD).
     Espera $seguimientoEgresado (EgresadoIntranetController): avance de la ficha, última confirmación y campaña vigente.
     La ficha es privada: solo la ve el equipo autorizado de la escuela. --}}
@if (Route::has('seguimiento.mi-espacio') && ! empty($seguimientoEgresado))
    @php
        $avanceSeg = $seguimientoEgresado['avance'];
        $completaSeg = $avanceSeg['porcentaje'] >= 100;
    @endphp
    <div class="al-card">
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-user-check"></i></span>
            <div><h2>Mi seguimiento como egresado(a)</h2><p>Tu situación laboral, dónde vives y el apoyo que necesitas. Solo lo ve el equipo autorizado de la escuela.</p></div>
            <div class="al-card-cab-extra"><a href="{{ route('seguimiento.mi-espacio') }}" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-pen"></i> {{ $completaSeg ? 'Revisar mis datos' : 'Completar mis datos' }}</a></div>
        </div>
        <div class="al-card-cuerpo">
            @if (! empty($seguimientoEgresado['pendiente_id']))
                <div class="al-aviso is-warn"><i class="fas fa-inbox"></i><div>
                    Enviaste respuestas sin iniciar sesión. <a href="{{ route('seguimiento.mi-espacio', ['usar_respuesta' => $seguimientoEgresado['pendiente_id']]) }}">Revísalas y confírmalas</a> para que pasen a tu ficha.
                </div></div>
            @endif
            @if ($seguimientoEgresado['campana'])
                @if (! empty($seguimientoEgresado['campana_respondida']))
                    <div class="al-aviso is-ok"><i class="fas fa-check-circle"></i><div>
                        Ya respondiste <strong>{{ $seguimientoEgresado['campana']->nombre }}</strong>. ¡Gracias! Puedes corregir tus respuestas hasta el
                        {{ \Carbon\Carbon::parse($seguimientoEgresado['campana']->fecha_fin)->format('d/m/Y') }}.
                    </div></div>
                @else
                    <div class="al-aviso is-warn"><i class="fas fa-bullhorn"></i><div>
                        <strong>{{ $seguimientoEgresado['campana']->nombre }}</strong>: responde el formulario hasta el
                        {{ \Carbon\Carbon::parse($seguimientoEgresado['campana']->fecha_fin)->format('d/m/Y') }}. Toma unos minutos; si no puedes, un docente podría llamarte para llenarlo contigo.
                        <div class="mt-2"><a href="{{ route('seguimiento.mi-espacio') }}" class="al-btn al-btn-oro al-btn-sm" style="min-height:44px;"><i class="fas fa-clipboard-list"></i> Responder el formulario</a></div>
                    </div></div>
                @endif
            @endif

            <div class="d-flex justify-content-between small mb-1"><span>Ficha de seguimiento</span><strong>{{ $avanceSeg['porcentaje'] }} %</strong></div>
            <div class="progress mb-2" style="height:8px;" role="progressbar" aria-valuenow="{{ $avanceSeg['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avance de la ficha de seguimiento">
                <div class="progress-bar" style="width: {{ $avanceSeg['porcentaje'] }}%; background: var(--al-oro);"></div>
            </div>
            <p class="small text-muted mb-3">
                @if ($seguimientoEgresado['ultima_confirmacion'])
                    Última confirmación: {{ $seguimientoEgresado['ultima_confirmacion']->format('d/m/Y') }}.
                @else
                    Aún no confirmas tus datos. Toma unos minutos y nos ayuda a acompañarte mejor.
                @endif
                Las preguntas voluntarias no reducen tu avance.
            </p>

            <div class="d-flex flex-wrap" style="gap:.5rem;">
                <a href="{{ route('seguimiento.mi-espacio') }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-briefcase"></i> Mi situación laboral</a>
                <a href="{{ route('seguimiento.mi-espacio') }}#apoyo" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-hands-helping"></i> Solicitar apoyo</a>
            </div>
        </div>
    </div>
@endif
