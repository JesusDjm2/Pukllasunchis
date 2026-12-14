@extends('layouts.seguimiento')
@section('titulo', 'Servicio al Perú · Seguimiento')
@section('contenido')
@php
    $regs = $filas->pluck('r');
    $cuenta = fn ($f) => $regs->filter($f)->count();
@endphp
<x-seguimiento.encabezado seccion="servicio" titulo="Servicio al Perú"
    subtitulo="Compromiso de Servicio al Perú de los egresados con beca PRONABEC: extensiones, estado del servicio y resolución de cumplimiento." />

@if (session('success'))
    <div class="al-aviso is-ok" role="status"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
@endif
@if ($errors->any())
    <div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif

@if ($filas->isEmpty())
    <div class="al-vacio"><i class="fas fa-flag"></i><p>Aún no hay registros. <a href="{{ route('seguimiento.historicos') }}">Importa el Excel de Servicio al Perú</a>.</p></div>
@else
    <div class="al-stats">
        @foreach ([
            ['', $filas->count(), 'Egresados en el registro', 'fa-users', ''],
            ['logrado', $cuenta(fn ($r) => $r->estado_servicio === 'logrado'), 'Servicio logrado', 'fa-check-circle', 'is-ok'],
            ['proceso', $cuenta(fn ($r) => $r->estado_servicio === 'proceso'), 'En proceso', 'fa-spinner', 'is-info'],
            ['res', $cuenta(fn ($r) => $r->tiene_resolucion), 'Con resolución', 'fa-file-signature', 'is-ok'],
            ['ext', $cuenta(fn ($r) => $r->extension_aceptada), 'Con extensión aceptada', 'fa-hourglass-half', 'is-oro'],
            ['ubicar', $cuenta(fn ($r) => $r->no_ubicable), 'No se los ubica', 'fa-phone-slash', 'is-mal'],
        ] as [$filtro, $n, $t, $i, $c])
            <a href="#lista" class="al-stat" data-sp-atajo="{{ $filtro }}">
                <span class="al-stat-icono {{ $c }}"><i class="fas {{ $i }}"></i></span>
                <span><span class="al-stat-valor">{{ $n }}</span><span class="al-stat-etiqueta">{{ $t }}</span></span>
            </a>
        @endforeach
    </div>

    <div class="al-card" id="lista">
        <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-list"></i></span>
            <div><h2>Egresados</h2><p id="sp-contador"></p></div></div>
        <div class="al-card-cuerpo">
            <div class="seg-filtros">
                <div><label class="sr-only" for="sp-buscar">Buscar</label>
                    <input id="sp-buscar" type="search" class="form-control" placeholder="Buscar por nombre, DNI u observación" autocomplete="off"></div>
                <div><label class="sr-only" for="sp-estado">Estado del servicio</label>
                    <select id="sp-estado" class="form-control"><option value="">Todos los estados</option>
                        @foreach ($estados as $k => [$t])<option value="{{ $k }}">{{ $t }}</option>@endforeach
                        <option value="sin">Sin dato</option></select></div>
                <div><label class="sr-only" for="sp-marca">Situación</label>
                    <select id="sp-marca" class="form-control"><option value="">Cualquier situación</option>
                        <option value="ext">Con extensión aceptada</option><option value="res">Con resolución</option><option value="sinres">Sin resolución</option>
                        <option value="ubicar">No se los ubica</option></select></div>
            </div>
        </div>
        <ul class="seg-filas" id="sp-lista">
            @foreach ($filas as $f)
                @php $r = $f['r']; $p = $f['padron']; [$eTxt, $eCls] = $estados[$r->estado_servicio] ?? ['Sin dato', 'is-muted']; @endphp
                <li class="seg-fila seg-sp" id="s{{ $r->id }}"
                    data-texto="{{ mb_strtolower($f['nombre'] . ' ' . $f['dni'] . ' ' . $r->trabajo . ' ' . $r->observaciones_2025 . ' ' . $r->observaciones_2026, 'UTF-8') }}"
                    data-estado="{{ $r->estado_servicio ?? 'sin' }}" data-ext="{{ $r->extension_aceptada ? 1 : 0 }}" data-res="{{ $r->tiene_resolucion ? 1 : 0 }}" data-ubicar="{{ $r->no_ubicable ? 1 : 0 }}">
                    <div class="seg-fila-cuerpo">
                        <div class="seg-fila-nombre">{{ $f['nombre'] }}</div>
                        <div class="seg-fila-meta">
                            @if ($p)<span>{{ $p['modalidad'] }} · {{ $p['programa'] }} · Egreso {{ $p['anio'] ?? '—' }}</span>@endif
                            @if ($r->trabajo)<span><i class="fas fa-briefcase"></i> {{ \Illuminate\Support\Str::limit($r->trabajo, 80) }}</span>@endif
                        </div>
                        <div class="seg-fila-lado">
                            <span class="al-badge {{ $eCls }}">{{ $eTxt }}</span>
                            @if ($r->tiene_resolucion)<span class="al-badge is-ok"><i class="fas fa-file-signature"></i> Resolución</span>@endif
                            @if ($r->extension_aceptada)<span class="al-badge is-warn">Extensión aceptada</span>@elseif ($r->extension_solicitada)<span class="al-badge is-muted">Extensión solicitada</span>@endif
                            @if ($r->segunda_extension === 'X')<span class="al-badge is-warn">Pidió 2.ª extensión</span>@endif
                            @if ($r->no_ubicable)<span class="al-badge is-mal">No se lo ubica</span>@endif
                        </div>
                        @if ($r->observaciones_2026 || $r->observaciones_2025)
                            <p class="seg-sp-obs">{{ $r->observaciones_2026 ?: $r->observaciones_2025 }}</p>
                        @endif

                        <details class="seg-sp-editar">
                            <summary><i class="fas fa-pen"></i> Ver y editar</summary>
                            <form method="POST" action="{{ route('seguimiento.servicio-peru.guardar', $r) }}" class="al-form">
                                @csrf @method('PUT')
                                <div class="al-form-grid seg-sp-grid">
                                    <label>Estado del servicio
                                        <select name="estado_servicio" class="al-campo"><option value="">Sin dato</option>
                                            @foreach ($estados as $k => [$t])<option value="{{ $k }}" @selected($r->estado_servicio === $k)>{{ $t }}</option>@endforeach</select></label>
                                    <label>Resolución de cumplimiento
                                        <input name="resolucion" class="al-campo" maxlength="200" value="{{ $r->resolucion }}" placeholder="N.º de resolución jefatural"></label>
                                    <label>Documentos a PRONABEC
                                        <input name="documentos_pronabec" class="al-campo" maxlength="80" value="{{ $r->documentos_pronabec }}" placeholder="Ej.: X (feb)"></label>
                                    <label>Ayuda con el trámite
                                        <input name="ayuda_tramite" class="al-campo" maxlength="80" value="{{ $r->ayuda_tramite }}"></label>
                                    <label class="seg-sp-ancho">¿Está trabajando? ¿Dónde? ¿Qué rol?
                                        <textarea name="trabajo" class="al-campo" rows="2" maxlength="2000">{{ $r->trabajo }}</textarea></label>
                                    <label class="seg-sp-ancho">Observaciones 2025
                                        <textarea name="observaciones_2025" class="al-campo" rows="2" maxlength="2000">{{ $r->observaciones_2025 }}</textarea></label>
                                    <label class="seg-sp-ancho">Observaciones 2026
                                        <textarea name="observaciones_2026" class="al-campo" rows="2" maxlength="2000">{{ $r->observaciones_2026 }}</textarea></label>
                                </div>
                                <div class="seg-sp-marcas">
                                    @foreach (['extension_solicitada' => 'Solicitó extensión', 'extension_aceptada' => 'Extensión aceptada', 'tiene_resolucion' => 'Cuenta con resolución', 'no_ubicable' => 'No es posible ubicarlo'] as $campo => $etq)
                                        <label class="seg-switch">
                                            <input type="checkbox" name="{{ $campo }}" value="1" role="switch" @checked($r->$campo)>
                                            <span class="seg-switch-pista" aria-hidden="true"></span><span>{{ $etq }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="seg-sp-pie">
                                    <small class="text-muted">@if ($r->fuente)Fuente: {{ $r->fuente }}@endif @if ($r->updated_at) · actualizado {{ $r->updated_at->format('d/m/Y') }}@endif</small>
                                    <button type="submit" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-save"></i> Guardar</button>
                                </div>
                            </form>
                        </details>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="al-vacio m-3" id="sp-vacia" hidden>Nadie coincide con los filtros.</p>
    </div>
@endif
@endsection
@push('scripts')
<script>
(() => {
    const filas = [...document.querySelectorAll('#sp-lista .seg-sp')];
    if (!filas.length) return;
    const [buscar, estado, marca] = ['sp-buscar', 'sp-estado', 'sp-marca'].map(id => document.getElementById(id));
    const pag = SegPaginar(filas, { clave: 'servicio-peru', inicio: document.getElementById('lista') });
    const aplicar = () => {
        const q = buscar.value.trim().toLocaleLowerCase('es');
        let n = 0;
        filas.forEach(li => {
            const d = li.dataset;
            const okMarca = !marca.value || (marca.value === 'ext' && d.ext === '1') || (marca.value === 'res' && d.res === '1')
                || (marca.value === 'sinres' && d.res === '0') || (marca.value === 'ubicar' && d.ubicar === '1');
            const ok = (!q || d.texto.includes(q)) && (!estado.value || d.estado === estado.value) && okMarca;
            li.dataset.coincide = ok ? '1' : '0';
            if (ok) n++;
        });
        document.getElementById('sp-contador').textContent = n === filas.length ? `${n} egresados` : `${n} de ${filas.length} coinciden con los filtros`;
        document.getElementById('sp-vacia').hidden = n > 0;
        pag.refrescar();
    };
    buscar.addEventListener('input', aplicar);
    [estado, marca].forEach(el => el.addEventListener('change', aplicar));
    // Los indicadores filtran la lista.
    document.querySelectorAll('[data-sp-atajo]').forEach(a => a.addEventListener('click', () => {
        const k = a.dataset.spAtajo;
        estado.value = ['logrado', 'proceso'].includes(k) ? k : '';
        marca.value = ['ext', 'res', 'ubicar'].includes(k) ? k : '';
        buscar.value = '';
        aplicar();
    }));
    aplicar();
    // Tras guardar, abrir y mostrar a la persona editada (aunque esté en otra página).
    const destino = location.hash && document.querySelector(location.hash + '.seg-sp');
    if (destino) {
        buscar.value = destino.querySelector('.seg-fila-nombre').textContent.trim().toLocaleLowerCase('es');
        aplicar();
        destino.scrollIntoView({ block: 'center' });
    }
})();
</script>
@endpush
