{{--
    Aviso informativo de la ventana de calificación FID (no bloquea: el docente califica y
    corrige en cualquier momento). Las notas se publican al alumno el día siguiente al cierre.
    Recibe: $periodoActual, $parcial (1|2), $etiqueta.
--}}
@php
    [$vInicio, $vCierre] = $periodoActual?->ventana($parcial) ?? [null, null];
    $vPublica = $periodoActual?->fechaNotasVisibles($parcial);
@endphp
@if ($vInicio || $vCierre)
    @if ($periodoActual->notasPublicadas($parcial))
        <div class="alert alert-info shadow-sm">
            <i class="fas fa-eye mr-1"></i>
            Las notas del <strong>{{ $etiqueta }}</strong> están publicadas para los alumnos desde el
            <strong>{{ $vPublica->format('d/m/Y') }}</strong>. Puedes seguir corrigiéndolas; los cambios se verán al instante.
        </div>
    @else
        <div class="alert alert-light border shadow-sm">
            <i class="far fa-calendar-alt mr-1"></i>
            Fechas de calificación del <strong>{{ $etiqueta }}</strong>:
            @if ($vInicio && $vCierre)
                del <strong>{{ $vInicio->format('d/m/Y') }}</strong> al <strong>{{ $vCierre->format('d/m/Y') }}</strong>.
            @elseif ($vInicio)
                desde el <strong>{{ $vInicio->format('d/m/Y') }}</strong>.
            @else
                hasta el <strong>{{ $vCierre->format('d/m/Y') }}</strong>.
            @endif
            Los alumnos verán estas notas desde el <strong>{{ $vPublica->format('d/m/Y') }}</strong>;
            puedes registrarlas y corregirlas en cualquier momento.
        </div>
    @endif
@endif
