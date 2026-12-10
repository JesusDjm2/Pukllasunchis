{{-- Fechas de publicación de notas PPD (crear y editar período). Una por semestre: desde ese día el alumno
     ve sus notas del ciclo; el docente califica y edita siempre. Vacía = aún sin publicar.
     Espera $periodo (PeriodoActualPpd o null al crear). --}}
@php
    $valorFecha = fn (string $campo) => old($campo, $periodo?->{$campo}?->format('Y-m-d') ?? '');
@endphp
<fieldset class="border rounded px-3 pt-2 pb-1 mb-3">
    <legend class="w-auto px-2 mb-0" style="font-size:.95rem; font-weight:600;">
        <i class="fas fa-bullhorn fa-sm mr-1"></i>Publicación de notas a los alumnos
    </legend>
    <div class="row">
        @foreach ([1 => '1.er semestre (Ciclo I)', 2 => '2.º semestre (Ciclo II)'] as $sem => $etiqueta)
            @php $campo = 'publicacion_notas_'.$sem; @endphp
            <div class="col-md-6 mb-2">
                <label for="{{ $campo }}" class="mb-1">{{ $etiqueta }}:</label>
                <input type="date" name="{{ $campo }}" id="{{ $campo }}" value="{{ $valorFecha($campo) }}"
                    class="form-control form-control-sm @error($campo) is-invalid @enderror">
                @if ($periodo)
                    @php $publicada = $periodo->notasPublicadas($sem); @endphp
                    <small class="{{ $publicada ? 'text-success' : 'text-muted' }}">
                        <i class="fas {{ $publicada ? 'fa-eye' : 'fa-eye-slash' }} mr-1"></i>{{ $publicada ? 'Hoy los alumnos ya ven estas notas.' : 'Hoy los alumnos aún no ven estas notas.' }}
                    </small>
                @endif
                @error($campo)
                    <span class="invalid-feedback d-block">{{ $message }}</span>
                @enderror
            </div>
        @endforeach
    </div>
    <small class="text-muted d-block mb-2">
        Desde esa fecha (inclusive) cada alumno ve en su intranet las notas de los cursos de ese ciclo. Déjela vacía
        para no publicarlas todavía. Los docentes pueden calificar y editar en cualquier momento, antes y después de la publicación.
    </small>
</fieldset>
