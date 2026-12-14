{{--
    Campos de una campaña (crear y editar): nombre, periodo, fechas, propósito y público.
    Va dentro de un <form class="al-form"> (patrón de formularios del sistema, pk-ui.css); estilos propios en .seg-cf.
    Variables: $c (Campana o null al crear), $opciones (CampanaFlujoService::opcionesFiltro), $poblacion (lista compacta
    [modalidades, año, programa_id] para contar en vivo cuántos egresados entran en el público), $bloqueado (bool).
--}}
@php
    $pub = $c?->publicoNormalizado() ?? ['modalidades' => [], 'anios' => [], 'programas' => []];
    $val = fn ($campo, $defecto = null) => old($campo, $c?->$campo ?? $defecto);
    $anioActual = (int) date('Y');
    $anioVal = (int) $val('anio', $anioActual);
    $semVal = $val('semestre', (int) date('n') <= 6 ? 'I' : 'II');
    $oldMods = old('modalidades', $pub['modalidades']);
    $oldAnios = array_map('intval', old('anios', $pub['anios']));
    $oldProgs = array_map('intval', old('programas', $pub['programas']));
    $inicio = substr((string) $val('fecha_inicio', now()->toDateString()), 0, 10);
    $fin = substr((string) $val('fecha_fin', now()->addDay()->toDateString()), 0, 10);
@endphp
<fieldset class="seg-cf" @disabled($bloqueado ?? false) data-cf @if (! $c) data-cf-nueva @endif>

    {{-- Datos: nombre · periodo · fechas · propósito --}}
    <div class="al-form-grid seg-cf-grid">
        <label class="seg-cf-nombre">Nombre de la campaña
            <input name="nombre" class="al-campo" maxlength="100" required autocomplete="off" value="{{ $val('nombre') }}" placeholder="Ej.: Seguimiento de egresados 2026-II">
        </label>
        <label class="seg-cf-anio">Año
            <select name="anio" class="al-campo" required data-cf-anio>
                @foreach (range($anioActual + 1, 2020) as $a)<option value="{{ $a }}" @selected($anioVal === $a)>{{ $a }}</option>@endforeach
            </select>
        </label>
        <div class="seg-cf-sem" role="radiogroup" aria-labelledby="cf-sem-t">
            <span id="cf-sem-t" class="seg-cf-etq">Semestre</span>
            <div class="seg-seg">
                @foreach (['I', 'II'] as $s)
                    <label><input type="radio" name="semestre" value="{{ $s }}" required data-cf-sem @checked($semVal === $s)><span>{{ $s }}</span></label>
                @endforeach
            </div>
        </div>
        <label class="seg-cf-ini">Inicio
            <input type="date" name="fecha_inicio" class="al-campo" required value="{{ $inicio }}" data-cf-inicio>
        </label>
        <label class="seg-cf-fin">Fin
            <input type="date" name="fecha_fin" class="al-campo" required value="{{ $fin }}" min="{{ $inicio }}" data-cf-fin>
        </label>
        <label class="seg-cf-desc"><span>Propósito <span class="seg-cf-opc">· opcional</span></span>
            <textarea name="descripcion" class="al-campo" rows="1" maxlength="2000" data-cf-crece placeholder="Para qué se hace y qué se quiere saber">{{ $val('descripcion') }}</textarea>
        </label>
        <p class="seg-cf-estado al-form-ancho" data-cf-estado aria-live="polite">
            <i class="fas fa-calendar-alt" aria-hidden="true"></i><span>Formulario abierto del {{ \Carbon\Carbon::parse($inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fin)->format('d/m/Y') }}.</span>
        </p>
    </div>

    {{-- Público --}}
    <fieldset class="seg-cf-publico">
        <div class="seg-cf-publico-cab">
            <legend>Público</legend>
            <span class="al-badge is-info" data-publico-total aria-live="polite">—</span>
            <button type="button" class="seg-cf-limpiar" data-publico-limpiar hidden><i class="fas fa-times" aria-hidden="true"></i> Quitar filtros</button>
        </div>
        <p class="seg-cf-ayuda">Ven el formulario en su intranet y salen marcados al asignar docentes. Un grupo sin marcar incluye a todos.</p>

        <div class="seg-cf-fila">
            <span class="seg-cf-etq" id="cf-mod">Modalidad</span>
            <div class="seg-fichas" role="group" aria-labelledby="cf-mod">
                @foreach (['FID' => 'FID · Formación Inicial', 'PPD' => 'PPD · Profesionalización'] as $k => $t)
                    <label class="seg-ficha"><input type="checkbox" name="modalidades[]" value="{{ $k }}" data-pub="modalidad" @checked(in_array($k, $oldMods, true))><span>{{ $t }} <small data-cuenta></small></span></label>
                @endforeach
            </div>
        </div>
        <div class="seg-cf-fila">
            <span class="seg-cf-etq" id="cf-anio">Año de egreso</span>
            <div class="seg-fichas" role="group" aria-labelledby="cf-anio">
                @foreach ($opciones['anios'] as $a)
                    <label class="seg-ficha"><input type="checkbox" name="anios[]" value="{{ $a }}" data-pub="anio" @checked(in_array($a, $oldAnios, true))><span>{{ $a }} <small data-cuenta></small></span></label>
                @endforeach
            </div>
        </div>
        <div class="seg-cf-fila">
            <span class="seg-cf-etq" id="cf-prog">Programa</span>
            <div class="seg-fichas" role="group" aria-labelledby="cf-prog">
                @foreach ($opciones['programas'] as $p)
                    <label class="seg-ficha" data-mod="{{ $p['modalidad'] }}"><input type="checkbox" name="programas[]" value="{{ $p['id'] }}" data-pub="programa" @checked(in_array($p['id'], $oldProgs, true))><span>{{ $p['nombre'] }} <small data-cuenta></small></span></label>
                @endforeach
            </div>
        </div>
    </fieldset>

    <label class="seg-switch">
        <input type="checkbox" name="es_ensayo" value="1" role="switch" @checked(old('es_ensayo', $c?->es_ensayo))>
        <span class="seg-switch-pista" aria-hidden="true"></span>
        <span><strong>Campaña de ensayo</strong> · para probar; sus cifras quedan marcadas como ensayo</span>
    </label>
</fieldset>

@push('scripts')
<script>
/* Campos de campaña: público con conteos en vivo (mismos criterios que CampanaFlujoService::enPublico),
   fechas coherentes, periodo sugerido desde el inicio (al crear) y propósito que crece con el texto. */
(() => {
    const raiz = document.querySelector('[data-cf]');
    if (!raiz) return;
    const pob = @json($poblacion);
    const $ = s => raiz.querySelector(s), $$ = s => [...raiz.querySelectorAll(s)];

    // ── Público ──
    const marcados = tipo => $$(`[data-pub="${tipo}"]:checked`).map(i => i.value);
    const contar = () => {
        const mods = marcados('modalidad');
        // Con una sola modalidad marcada, solo se ofrecen sus programas.
        $$('.seg-ficha[data-mod]').forEach(l => {
            const oculto = mods.length === 1 && l.dataset.mod !== mods[0];
            l.hidden = oculto;
            if (oculto) l.querySelector('input').checked = false;
        });
        const f = { modalidad: mods, anio: marcados('anio').map(Number), programa: marcados('programa').map(Number) };
        // ¿Entra p en el público? «omitir» ignora un grupo: así cada ficha muestra cuántos sumaría.
        const entra = (p, omitir) => (omitir === 'modalidad' || !f.modalidad.length || p[0].some(m => f.modalidad.includes(m)))
            && (omitir === 'anio' || !f.anio.length || f.anio.includes(p[1]))
            && (omitir === 'programa' || !f.programa.length || f.programa.includes(p[2]));
        const n = pob.filter(p => entra(p)).length;
        $('[data-publico-total]').textContent = `${n} ${n === 1 ? 'egresado' : 'egresados'}`;
        $('[data-publico-total]').className = 'al-badge ' + (n ? 'is-info' : 'is-mal');
        $$('[data-pub]').forEach(i => {
            const tipo = i.dataset.pub, v = tipo === 'modalidad' ? i.value : Number(i.value);
            const k = pob.filter(p => entra(p, tipo) && (tipo === 'modalidad' ? p[0].includes(v) : p[tipo === 'anio' ? 1 : 2] === v)).length;
            i.closest('.seg-ficha').querySelector('[data-cuenta]').textContent = k;
            i.closest('.seg-ficha').classList.toggle('is-cero', k === 0 && !i.checked);
        });
        $('[data-publico-limpiar]').hidden = !$$('[data-pub]:checked').length;
    };
    raiz.addEventListener('change', e => { if (e.target.matches('[data-pub]')) contar(); });
    $('[data-publico-limpiar]').addEventListener('click', () => { $$('[data-pub]:checked').forEach(i => { i.checked = false; }); contar(); raiz.dispatchEvent(new Event('input', { bubbles: true })); });
    contar();

    // ── Fechas: fin nunca antes del inicio; renglón con duración y estado ──
    const ini = $('[data-cf-inicio]'), fin = $('[data-cf-fin]'), estado = $('[data-cf-estado]');
    const dia = s => s ? new Date(s + 'T00:00:00') : null;
    const diaSiguiente = s => { const d = dia(s); d.setDate(d.getDate() + 1); return [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-'); };
    const fmt = d => d.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' });
    const pintarFechas = () => {
        fin.min = ini.value;
        const a = dia(ini.value), b = dia(fin.value), hoy = new Date(); hoy.setHours(0, 0, 0, 0);
        let texto, clase = '';
        if (!a || !b) { texto = 'Indica las dos fechas.'; clase = 'is-warn'; }
        else if (b < a) { texto = 'La fecha de fin es anterior al inicio.'; clase = 'is-mal'; }
        else {
            const dias = Math.round((b - a) / 864e5) + 1, faltan = Math.round((a - hoy) / 864e5), quedan = Math.round((b - hoy) / 864e5);
            const fase = faltan > 0 ? `empieza en ${faltan} ${faltan === 1 ? 'día' : 'días'}`
                : quedan >= 0 ? `en curso, ${quedan === 0 ? 'último día hoy' : `quedan ${quedan} ${quedan === 1 ? 'día' : 'días'}`}` : 'el plazo ya pasó';
            texto = `Formulario abierto del ${fmt(a)} al ${fmt(b)} · ${dias} ${dias === 1 ? 'día' : 'días'} · ${fase}.`;
            clase = quedan < 0 ? 'is-warn' : '';
        }
        fin.setCustomValidity(clase === 'is-mal' ? 'La fecha de fin no puede ser anterior al inicio.' : '');
        estado.className = 'seg-cf-estado al-form-ancho ' + clase;
        estado.querySelector('span').textContent = texto;
    };
    ini.addEventListener('change', () => {
        // El fin sigue al inicio (día siguiente) mientras no se elija a mano; si queda antes del inicio, se corrige.
        if (ini.value && ((raiz.hasAttribute('data-cf-nueva') && !raiz.dataset.finManual) || (fin.value && fin.value < ini.value))) fin.value = diaSiguiente(ini.value);
        // Al crear, el periodo sigue al inicio mientras no se haya elegido a mano.
        if (raiz.hasAttribute('data-cf-nueva') && !raiz.dataset.periodoManual && ini.value) {
            const d = dia(ini.value);
            $('[data-cf-anio]').value = String(d.getFullYear());
            const s = raiz.querySelector(`[data-cf-sem][value="${d.getMonth() < 6 ? 'I' : 'II'}"]`); if (s) s.checked = true;
        }
        pintarFechas();
    });
    fin.addEventListener('change', e => { if (e.isTrusted) raiz.dataset.finManual = '1'; pintarFechas(); });
    raiz.addEventListener('change', e => { if (e.isTrusted && e.target.matches('[data-cf-anio], [data-cf-sem]')) raiz.dataset.periodoManual = '1'; });
    pintarFechas();

    // ── Propósito: crece con el texto ──
    const crece = $('[data-cf-crece]');
    const ajustar = () => { crece.style.height = 'auto'; crece.style.height = crece.scrollHeight + 2 + 'px'; };
    crece.addEventListener('input', ajustar); ajustar();

    // ── Cambios sin guardar (solo donde el formulario tiene el aviso) ──
    const form = raiz.closest('form'), aviso = form?.querySelector('[data-sucio]');
    if (form && aviso) {
        const foto = () => new URLSearchParams(new FormData(form)).toString();
        const inicial = foto();
        let enviando = false;
        const revisar = () => { aviso.hidden = foto() === inicial; };
        form.addEventListener('input', revisar); form.addEventListener('change', revisar);
        form.addEventListener('submit', () => { enviando = true; });
        window.addEventListener('beforeunload', e => { if (!enviando && foto() !== inicial) { e.preventDefault(); e.returnValue = ''; } });
    }
})();
</script>
@endpush
