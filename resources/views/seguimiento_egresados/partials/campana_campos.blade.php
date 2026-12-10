{{--
    Campos de una campaña (crear y editar): nombre, periodo, fechas, propósito y público.
    Variables: $c (Campana o null al crear), $opciones (CampanaFlujoService::opcionesFiltro), $poblacion (lista compacta
    [modalidades, año, programa_id] para contar en vivo cuántos egresados entran en el público), $bloqueado (bool).
--}}
@php
    $pub = $c?->publicoNormalizado() ?? ['modalidades' => [], 'anios' => [], 'programas' => []];
    $val = fn ($campo, $defecto = null) => old($campo, $c?->$campo ?? $defecto);
    $anioActual = (int) date('Y');
    $oldMods = old('modalidades', $pub['modalidades']);
    $oldAnios = array_map('intval', old('anios', $pub['anios']));
    $oldProgs = array_map('intval', old('programas', $pub['programas']));
@endphp
<fieldset class="m-0 p-0 border-0" style="min-width:0;" @disabled($bloqueado ?? false)>
<div class="seg-campo">
    <label for="c-nombre">Nombre de la campaña</label>
    <input id="c-nombre" name="nombre" class="form-control" maxlength="100" required value="{{ $val('nombre') }}" placeholder="Ej.: Seguimiento de egresados 2026-II">
</div>
<div class="seg-dos">
    <div class="seg-campo">
        <span class="seg-campo-titulo">Periodo</span>
        <div class="d-flex" style="gap:.5rem;">
            <label class="sr-only" for="c-anio">Año</label>
            <select id="c-anio" name="anio" class="form-control" required>
                @foreach (range($anioActual + 1, 2020) as $a)<option value="{{ $a }}" @selected((int) $val('anio', $anioActual) === $a)>{{ $a }}</option>@endforeach
            </select>
            <label class="sr-only" for="c-semestre">Semestre</label>
            <select id="c-semestre" name="semestre" class="form-control" required>
                @foreach (['I', 'II'] as $s)<option value="{{ $s }}" @selected($val('semestre', (int) date('n') <= 6 ? 'I' : 'II') === $s)>Semestre {{ $s }}</option>@endforeach
            </select>
        </div>
        <p class="seg-ayuda">El formulario y las respuestas quedan guardados en este periodo.</p>
    </div>
    <div class="seg-campo">
        <span class="seg-campo-titulo">Fechas</span>
        <div class="d-flex" style="gap:.5rem;">
            <div class="flex-fill"><label class="small mb-1" for="c-inicio">Inicio</label>
                <input id="c-inicio" type="date" name="fecha_inicio" class="form-control" required value="{{ substr((string) $val('fecha_inicio', now()->toDateString()), 0, 10) }}"></div>
            <div class="flex-fill"><label class="small mb-1" for="c-fin">Fin</label>
                <input id="c-fin" type="date" name="fecha_fin" class="form-control" required value="{{ substr((string) $val('fecha_fin', now()->addMonth()->toDateString()), 0, 10) }}"></div>
        </div>
        <p class="seg-ayuda">Solo entre estas fechas los egresados ven el formulario y los docentes pueden llenarlo.</p>
    </div>
</div>
<div class="seg-campo">
    <label for="c-desc">Propósito (opcional)</label>
    <textarea id="c-desc" name="descripcion" class="form-control" rows="2" maxlength="2000" placeholder="Para qué se hace y qué se quiere saber">{{ $val('descripcion') }}</textarea>
</div>

<div class="al-aviso is-info mb-3" role="note"><i class="fas fa-users"></i><div>
    <strong>Público de la campaña.</strong> A quiénes va dirigida: ellos ven el formulario en su intranet y aparecen marcados al asignar docentes.
    Si no marcas nada en un grupo, entran todos. <strong data-publico-total>—</strong>
</div></div>
<div class="seg-campo">
    <span class="seg-campo-titulo">Modalidad</span>
    <div class="seg-fichas">
        @foreach (['FID' => 'FID · Formación Inicial', 'PPD' => 'PPD · Profesionalización'] as $k => $t)
            <label class="seg-ficha"><input type="checkbox" name="modalidades[]" value="{{ $k }}" data-pub="modalidad" @checked(in_array($k, $oldMods, true))><span>{{ $t }}</span></label>
        @endforeach
    </div>
</div>
<div class="seg-campo">
    <span class="seg-campo-titulo">Año de egreso</span>
    <div class="seg-fichas">
        @foreach ($opciones['anios'] as $a)
            <label class="seg-ficha"><input type="checkbox" name="anios[]" value="{{ $a }}" data-pub="anio" @checked(in_array($a, $oldAnios, true))><span>{{ $a }} <small data-cuenta-anio="{{ $a }}"></small></span></label>
        @endforeach
    </div>
</div>
<div class="seg-campo">
    <span class="seg-campo-titulo">Programa (opcional)</span>
    <div class="seg-fichas">
        @foreach ($opciones['programas'] as $p)
            <label class="seg-ficha" data-mod="{{ $p['modalidad'] }}"><input type="checkbox" name="programas[]" value="{{ $p['id'] }}" data-pub="programa" @checked(in_array($p['id'], $oldProgs, true))><span>{{ $p['nombre'] }} <small>{{ $p['modalidad'] }}</small></span></label>
        @endforeach
    </div>
</div>
<label class="d-inline-flex align-items-center mb-0" style="gap:.5rem;min-height:44px;cursor:pointer;">
    <input type="checkbox" name="es_ensayo" value="1" style="width:1.15rem;height:1.15rem;" @checked(old('es_ensayo', $c?->es_ensayo))> Campaña de ensayo (para probar; sus cifras se identifican como ensayo)
</label>
</fieldset>

@push('scripts')
<script>
/* Cuenta en vivo cuántos egresados entran en el público marcado (mismos criterios que CampanaFlujoService::enPublico). */
(() => {
    const pob = @json($poblacion);
    const raiz = document.querySelector('[data-publico-total]')?.closest('form');
    if (!raiz) return;
    const marcados = tipo => [...raiz.querySelectorAll(`[data-pub="${tipo}"]:checked`)].map(i => i.value);
    const contar = () => {
        const mods = marcados('modalidad');
        // Con una sola modalidad marcada, solo se ofrecen sus programas.
        raiz.querySelectorAll('.seg-ficha[data-mod]').forEach(l => {
            const oculto = mods.length === 1 && l.dataset.mod !== mods[0];
            l.hidden = oculto;
            if (oculto) l.querySelector('input').checked = false;
        });
        const anios = marcados('anio').map(Number), progs = marcados('programa').map(Number);
        const entra = (p, sinAnio = false) => (!mods.length || p[0].some(m => mods.includes(m)))
            && (sinAnio || !anios.length || anios.includes(p[1])) && (!progs.length || progs.includes(p[2]));
        const n = pob.filter(p => entra(p)).length;
        raiz.querySelector('[data-publico-total]').textContent = `${n} ${n === 1 ? 'egresado' : 'egresados'} en este público.`;
        raiz.querySelectorAll('[data-cuenta-anio]').forEach(el => {
            const a = Number(el.dataset.cuentaAnio);
            el.textContent = `· ${pob.filter(p => p[1] === a && entra(p, true)).length}`;
        });
    };
    raiz.addEventListener('change', e => { if (e.target.matches('[data-pub]')) contar(); });
    contar();
})();
</script>
@endpush
