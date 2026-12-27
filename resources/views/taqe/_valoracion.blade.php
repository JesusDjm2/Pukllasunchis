{{--
    Curaduría y valoración interna (1–5) de un grupo de Investigaciones.
    Espera: $grupo (con valoraciones.evaluador y seleccionadoPor);
    Opcionales: $rutaValorar (name de ruta POST), $rutaRepositorio (name de ruta POST).
--}}
@php
    $valoraciones = $grupo->valoraciones;
    $promedio = $grupo->promedioValoracion();
    $miValoracion = $grupo->valoracionDe(auth()->id());
    $criterios = \App\Models\TaqeValoracion::CRITERIOS;
@endphp

<section class="tq-valoracion">
    <div class="tq-val-cab">
        <div class="tq-val-titulo">
            <i class="fas fa-star"></i>
            <span>Valoración institucional</span>
            @if ($promedio !== null)
                <span class="al-badge is-oro">{{ number_format($promedio, 1) }} / 5 · {{ $valoraciones->count() }} {{ $valoraciones->count() === 1 ? 'evaluación' : 'evaluaciones' }}</span>
            @else
                <span class="al-badge is-muted">Sin valorar</span>
            @endif
            @if ($grupo->seleccionado_repositorio)
                <span class="al-badge is-ok" title="Seleccionado para pasar a la plataforma de investigación y tesis">
                    <i class="fas fa-bookmark"></i> Seleccionado para Repositorio
                </span>
            @endif
        </div>

        @if (! empty($rutaRepositorio))
            <form action="{{ route($rutaRepositorio, $grupo->id) }}" method="POST">
                @csrf
                <button type="submit" class="al-btn al-btn-sm {{ $grupo->seleccionado_repositorio ? 'al-btn-oro' : 'al-btn-borde' }}">
                    <i class="fas {{ $grupo->seleccionado_repositorio ? 'fa-bookmark' : 'fa-plus-circle' }}"></i>
                    {{ $grupo->seleccionado_repositorio ? 'En Repositorio (quitar)' : 'Seleccionar para Repositorio / Tesis' }}
                </button>
            </form>
        @endif
    </div>

    @if ($valoraciones->isNotEmpty())
        <div class="tq-val-lista">
            @foreach ($valoraciones as $val)
                <div class="tq-val-item">
                    <div class="tq-val-item-cab">
                        <strong>{{ $val->evaluador?->name ?? 'Evaluador' }}</strong>
                        <span class="tq-val-rol">{{ ucfirst($val->rol_evaluador) }}</span>
                        <span class="tq-val-estrellas" aria-label="{{ $val->puntaje }} de 5">
                            @for ($s = 1; $s <= 5; $s++)
                                <i class="fas fa-star {{ $s <= $val->puntaje ? 'is-on' : 'is-off' }}"></i>
                            @endfor
                            <strong>{{ $val->puntaje }}/5</strong>
                            <small>— {{ $val->etiquetaCriterio() }}</small>
                        </span>
                    </div>
                    @if ($val->comentario)
                        <p class="tq-val-comentario">{{ $val->comentario }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if (! empty($rutaValorar))
        <form action="{{ route($rutaValorar, $grupo->id) }}" method="POST" class="tq-val-form">
            @csrf
            <div class="tq-val-opciones" role="radiogroup" aria-label="Calificación del 1 al 5">
                @foreach ($criterios as $pts => $info)
                    @php $idRadio = 'val-' . $grupo->id . '-' . $pts; @endphp
                    <label class="tq-val-opcion" for="{{ $idRadio }}" title="{{ $info['detalle'] }}">
                        <input type="radio" name="puntaje" id="{{ $idRadio }}" value="{{ $pts }}"
                            @checked((int) ($miValoracion?->puntaje ?? 0) === $pts) required>
                        <span>
                            <strong>{{ $pts }} ★</strong>
                            <small>{{ $info['titulo'] }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
            <div class="tq-val-acciones">
                <input type="text" name="comentario" maxlength="1000" class="form-control form-control-sm"
                    value="{{ $miValoracion?->comentario }}"
                    placeholder="Observación breve opcional (ej. útil para tesis, buena evidencia de campo…)">
                <button type="submit" class="al-btn al-btn-petroleo al-btn-sm">
                    <i class="fas fa-check"></i> {{ $miValoracion ? 'Actualizar valoración' : 'Guardar valoración' }}
                </button>
            </div>
        </form>
    @endif
</section>
