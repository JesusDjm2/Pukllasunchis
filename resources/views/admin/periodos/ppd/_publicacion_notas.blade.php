{{-- Publicación de notas PPD (dentro de admin.periodos.ppd._form). Una fecha por semestre: desde ese día
     (inclusive) el alumno ve sus notas del ciclo; vacía = aún no las ve. El docente califica siempre.
     El estado de cada semestre se actualiza al cambiar la fecha. Espera $periodo (o null al crear). --}}
@php
    $hoy = today();
    $semestres = [1 => ['1.er semestre', 'Ciclo I'], 2 => ['2.º semestre', 'Ciclo II']];
@endphp
<section class="pf-card">
    <div class="pf-card__cab">
        <span class="pf-card__icono"><i class="fas fa-bullhorn"></i></span>
        <div>
            <h2 class="pf-card__titulo">Publicación de notas a los alumnos</h2>
            <p class="pf-card__ayuda">Desde la fecha indicada (inclusive) cada alumno ve en su intranet las notas de los cursos de ese ciclo.</p>
        </div>
    </div>

    <div class="pf-sems">
        @foreach ($semestres as $n => [$semestre, $ciclo])
            @php
                $campo = 'publicacion_notas_'.$n;
                $valor = old($campo, $periodo?->{$campo}?->format('Y-m-d') ?? '');
                $f = $valor !== '' ? \Carbon\Carbon::parse($valor) : null;
                [$clase, $icono, $texto] = match (true) {
                    $f === null => ['', 'fa-eye-slash', 'Sin publicar'],
                    $f->lte($hoy) => ['is-ok', 'fa-eye', 'Publicadas desde el '.$f->format('d/m/Y')],
                    default => ['is-prog', 'fa-clock', 'Se publican el '.$f->format('d/m/Y')],
                };
            @endphp
            <div class="pf-sem {{ $clase }} js-pf-sem">
                <div class="pf-sem__cab">
                    <h3 class="pf-sem__titulo">{{ $semestre }} <small>· {{ $ciclo }}</small></h3>
                    <span class="pf-estado" aria-live="polite"><i class="fas {{ $icono }} fa-xs js-pf-icono"></i><span class="js-pf-texto">{{ $texto }}</span></span>
                </div>
                <div class="pf-campo">
                    <label for="pf-{{ $campo }}" class="pf-etiqueta">Fecha de publicación</label>
                    <div class="pf-sem__fila">
                        <input type="date" name="{{ $campo }}" id="pf-{{ $campo }}" value="{{ $valor }}"
                            class="form-control js-pf-fecha @error($campo) is-invalid @enderror">
                        <div class="pf-sem__atajos">
                            <button type="button" class="pf-atajo js-pf-hoy" title="Publicar desde hoy">Hoy</button>
                            <button type="button" class="pf-atajo js-pf-quitar" title="Dejar sin publicar">Quitar</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="pf-recuerda">
        <i class="fas fa-info-circle"></i>
        <span>Los docentes pueden calificar y editar en cualquier momento, antes y después de la publicación. Deje la fecha vacía para no publicar todavía.</span>
    </div>
</section>

<script>
    (function () {
        var hoy = @json($hoy->format('Y-m-d'));
        var dmy = function (v) { var p = v.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; };
        function pintar(sem) {
            var v = sem.querySelector('.js-pf-fecha').value;
            var estado = !v ? ['', 'fa-eye-slash', 'Sin publicar']
                : (v <= hoy ? ['is-ok', 'fa-eye', 'Publicadas desde el ' + dmy(v)] : ['is-prog', 'fa-clock', 'Se publican el ' + dmy(v)]);
            sem.classList.remove('is-ok', 'is-prog');
            if (estado[0]) sem.classList.add(estado[0]);
            sem.querySelector('.js-pf-icono').className = 'fas ' + estado[1] + ' fa-xs js-pf-icono';
            sem.querySelector('.js-pf-texto').textContent = estado[2];
        }
        document.querySelectorAll('.js-pf-sem').forEach(function (sem) {
            var input = sem.querySelector('.js-pf-fecha');
            input.addEventListener('input', function () { pintar(sem); });
            input.addEventListener('change', function () { pintar(sem); });
            sem.querySelector('.js-pf-hoy').addEventListener('click', function () { input.value = hoy; pintar(sem); });
            sem.querySelector('.js-pf-quitar').addEventListener('click', function () { input.value = ''; pintar(sem); });
        });
    })();
</script>
