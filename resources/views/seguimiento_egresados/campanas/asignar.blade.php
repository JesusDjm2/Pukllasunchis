@extends('layouts.seguimiento')
@section('titulo', 'Asignar docentes · ' . $campana->nombre)
@section('contenido')
@php
    $abierta = $campana->abierta();
    $estados = \App\Services\SeguimientoEgresado\CampanaFlujoService::ESTADOS;
@endphp
<x-seguimiento.encabezado seccion="campanas" titulo="Campañas de seguimiento" />
@include('seguimiento_egresados.partials.campana_pasos', ['paso' => 'asignar'])

@unless ($abierta)
    <div class="al-aviso is-warn" role="note"><i class="fas fa-lock"></i><div>La campaña está cerrada: las asignaciones se muestran solo para consulta.</div></div>
@endunless

<form method="POST" action="{{ route('seguimiento.campanas.asignar.guardar', $campana) }}" id="form-asignar" class="seg-asignar">
    @csrf
    <div class="seg-asignar-principal">
        {{-- Filtros (en el navegador: la lista completa ya está en la página) --}}
        <div class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas fa-filter"></i></span>
                <div><h2>Egresados</h2><p>Por defecto se muestra el público de la campaña ({{ $publicoTexto }}).</p></div>
            </div>
            <div class="al-card-cuerpo">
                <div class="seg-filtros">
                    <div><label class="sr-only" for="f-buscar">Buscar</label>
                        <input id="f-buscar" type="search" class="form-control" placeholder="Buscar por nombre o DNI" data-f="texto" autocomplete="off"></div>
                    <div><label class="sr-only" for="f-mod">Modalidad</label>
                        <select id="f-mod" class="form-control" data-f="mod"><option value="">FID y PPD</option><option value="FID">Solo FID</option><option value="PPD">Solo PPD</option></select></div>
                    <div><label class="sr-only" for="f-anio">Año de egreso</label>
                        <select id="f-anio" class="form-control" data-f="anio"><option value="">Todos los años</option>@foreach ($opciones['anios'] as $a)<option value="{{ $a }}">Egreso {{ $a }}</option>@endforeach</select></div>
                    <div><label class="sr-only" for="f-prog">Programa</label>
                        <select id="f-prog" class="form-control" data-f="prog"><option value="">Todos los programas</option>@foreach ($opciones['programas'] as $p)<option value="{{ $p['id'] }}">{{ $p['nombre'] }} ({{ $p['modalidad'] }})</option>@endforeach</select></div>
                    <div><label class="sr-only" for="f-doc">Docente</label>
                        <select id="f-doc" class="form-control" data-f="doc">
                            <option value="">Con y sin docente</option><option value="sin">Sin docente</option><option value="con">Con docente</option>
                            @foreach ($docentes->where('en_campana', '>', 0) as $d)<option value="{{ $d['user_id'] }}">Con {{ $d['nombre_completo'] }}</option>@endforeach
                        </select></div>
                    <div><label class="sr-only" for="f-pub">Padrón</label>
                        <select id="f-pub" class="form-control" data-f="pub"><option value="1">Público de la campaña</option><option value="">Todo el padrón</option></select></div>
                </div>
            </div>
        </div>

        <div class="al-card">
            <div class="al-card-cab">
                <label class="d-flex align-items-center mb-0" style="gap:.6rem;cursor:pointer;min-height:44px;">
                    <input type="checkbox" id="marcar-visibles" style="width:1.3rem;height:1.3rem;accent-color:var(--al-oro);" @disabled(! $abierta)>
                    <span><strong>Marcar todos los que coinciden</strong><br><small class="text-muted" id="contador-visibles"></small></span>
                </label>
            </div>
            <ul class="seg-filas" id="lista-egresados">
                @foreach ($filas as $f)
                    <li class="seg-fila" data-texto="{{ mb_strtolower($f['nombre'] . ' ' . $f['dni'], 'UTF-8') }}" data-mod="{{ implode(' ', $f['modalidades']) }}"
                        data-anio="{{ $f['anio'] }}" data-prog="{{ $f['programa_id'] }}" data-pub="{{ $f['en_publico'] ? 1 : 0 }}" data-doc="{{ $f['docente_id'] }}">
                        <input type="checkbox" name="egresados[]" value="{{ $f['user_id'] }}" id="e{{ $f['user_id'] }}" @disabled(! $abierta) aria-label="Marcar a {{ $f['nombre'] }}">
                        <label class="seg-fila-cuerpo mb-0" for="e{{ $f['user_id'] }}" style="cursor:pointer;">
                            <div>
                                <div class="seg-fila-nombre">{{ $f['nombre'] }}</div>
                                <div class="seg-fila-meta"><span>{{ $f['modalidad'] }} · {{ $f['programa'] }}</span><span>Egreso {{ $f['anio'] ?? '—' }}</span></div>
                            </div>
                            <div class="seg-fila-lado">
                                @unless ($f['en_publico'])<span class="al-badge is-muted">Fuera del público</span>@endunless
                                @if ($f['estado'] && $f['estado'] !== 'pendiente')<span class="al-badge {{ $estados[$f['estado']][1] }}">{{ $estados[$f['estado']][0] }}</span>@endif
                                @if ($f['docente'])
                                    <span class="al-badge is-info"><i class="fas fa-user-tie"></i> {{ $f['docente'] }}</span>
                                @else
                                    <span class="al-badge is-warn">Sin docente</span>
                                @endif
                            </div>
                        </label>
                    </li>
                @endforeach
            </ul>
            <p class="al-vacio m-3" id="lista-vacia" hidden>Ningún egresado coincide con los filtros.</p>
        </div>
    </div>

    {{-- Docentes que reciben a los egresados marcados --}}
    <aside class="seg-asignar-lado">
        <div class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas fa-user-tie"></i></span>
                <div><h2>Docente que los recibe</h2><p>Con varios docentes, los marcados se reparten en partes iguales.</p></div>
            </div>
            <div class="al-card-cuerpo">
                <label class="sr-only" for="buscar-docente">Buscar docente</label>
                <input id="buscar-docente" type="search" class="form-control mb-2" placeholder="Buscar docente" autocomplete="off">
                <div class="seg-docentes">
                    @foreach ($docentes as $d)
                        <label class="seg-docente" data-texto="{{ mb_strtolower($d['nombre_completo'], 'UTF-8') }}">
                            <input type="checkbox" name="docentes[]" value="{{ $d['user_id'] }}" @checked(in_array($d['user_id'], old('docentes', []))) @disabled(! $abierta)>
                            <span>{{ $d['nombre_completo'] }}<br><small>{{ $d['en_campana'] ? $d['en_campana'] . ' en esta campaña' : 'Sin egresados en esta campaña' }}</small></span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </aside>

    @if ($abierta)
        <div class="seg-accion-fija">
            <strong id="resumen-accion" aria-live="polite">Marca egresados y un docente</strong>
            <button type="submit" name="accion" value="quitar" class="al-btn al-btn-borde" id="btn-quitar" disabled
                    onclick="return confirm('¿Quitar el docente a los egresados marcados? Quedarán sin asignar en esta campaña.');"><i class="fas fa-user-minus"></i> Quitar docente</button>
            <button type="submit" name="accion" value="asignar" class="al-btn al-btn-oro" id="btn-asignar" disabled><i class="fas fa-user-check"></i> Asignar</button>
        </div>
    @endif
</form>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.getElementById('form-asignar');
    const filas = [...document.querySelectorAll('#lista-egresados .seg-fila')];
    const f = Object.fromEntries([...form.querySelectorAll('[data-f]')].map(el => [el.dataset.f, el]));
    const marcarVisibles = document.getElementById('marcar-visibles');
    const resumen = document.getElementById('resumen-accion');
    const plural = (n, s, p) => `${n} ${n === 1 ? s : p}`;
    const pag = SegPaginar(filas, { clave: 'asignar', inicio: document.getElementById('lista-egresados').closest('.al-card') });

    const aplicar = () => {
        const texto = f.texto.value.trim().toLocaleLowerCase('es');
        let visibles = 0;
        filas.forEach(li => {
            const d = li.dataset;
            const ok = (!texto || d.texto.includes(texto))
                && (!f.mod.value || d.mod.split(' ').includes(f.mod.value))
                && (!f.anio.value || d.anio === f.anio.value)
                && (!f.prog.value || d.prog === f.prog.value)
                && (!f.pub.value || d.pub === '1')
                && (!f.doc.value || (f.doc.value === 'sin' ? !d.doc : f.doc.value === 'con' ? !!d.doc : d.doc === f.doc.value));
            li.dataset.coincide = ok ? '1' : '0';
            // Lo que deja de coincidir se desmarca: así solo se asigna lo filtrado (esté en la página que esté).
            if (!ok) li.querySelector('input').checked = false;
            if (ok) visibles++;
        });
        document.getElementById('contador-visibles').textContent = plural(visibles, 'egresado coincide con los filtros', 'egresados coinciden con los filtros');
        pag.refrescar();
        document.getElementById('lista-vacia').hidden = visibles > 0;
        actualizar();
    };

    const actualizar = () => {
        const marcados = filas.filter(li => li.querySelector('input').checked);
        filas.forEach(li => li.classList.toggle('is-marcada', li.querySelector('input').checked));
        const visibles = filas.filter(li => li.dataset.coincide !== '0');
        marcarVisibles.checked = visibles.length > 0 && visibles.every(li => li.querySelector('input').checked);
        const docentes = form.querySelectorAll('input[name="docentes[]"]:checked').length;
        if (!resumen) return;
        resumen.textContent = marcados.length
            ? `${plural(marcados.length, 'egresado marcado', 'egresados marcados')}${docentes ? ' → ' + plural(docentes, 'docente', 'docentes') : ' · elige un docente'}`
            : 'Marca egresados y un docente';
        document.getElementById('btn-asignar').disabled = !(marcados.length && docentes);
        document.getElementById('btn-quitar').disabled = !marcados.some(li => li.dataset.doc);
    };

    form.querySelectorAll('[data-f]').forEach(el => el.addEventListener(el.type === 'search' ? 'input' : 'change', aplicar));
    marcarVisibles.addEventListener('change', () => { filas.forEach(li => { if (li.dataset.coincide !== '0') li.querySelector('input').checked = marcarVisibles.checked; }); actualizar(); });
    form.addEventListener('change', e => { if (e.target.matches('input[name="egresados[]"], input[name="docentes[]"]')) actualizar(); });
    document.getElementById('buscar-docente').addEventListener('input', e => {
        const q = e.target.value.trim().toLocaleLowerCase('es');
        form.querySelectorAll('.seg-docente').forEach(l => { l.hidden = q && !l.dataset.texto.includes(q); });
    });
    aplicar();
})();
</script>
@endpush
