@extends('layouts.seguimiento')
@section('titulo', 'Mis egresados · Seguimiento')
@section('contenido')
@php $estados = \App\Services\SeguimientoEgresado\CampanaFlujoService::ESTADOS; @endphp
<x-seguimiento.encabezado seccion="entrevistas" titulo="Mis egresados"
    subtitulo="Comunícate con cada egresado y llena su formulario con él. Si no logras contactarlo, registra el motivo." />

@if (session('success'))
    <div class="al-aviso is-ok" role="status"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
@endif
@if ($errors->any())
    <div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif

@forelse ($campanas as $c)
    @php
        $filas = $porCampana[$c->id];
        $cuenta = $filas->countBy('estado');
        $hechos = ($cuenta['egresado'] ?? 0) + ($cuenta['docente'] ?? 0);
        $enCurso = $c->enCurso();
        [$faseTexto, $faseClase] = \App\Models\SeguimientoEgresado\Campana::FASES[$c->fase()];
    @endphp
    <section class="al-card">
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-bullhorn"></i></span>
            <div><h2>{{ $c->nombre }} <span class="al-badge {{ $faseClase }}">{{ $faseTexto }}</span></h2>
                <p>Del {{ \Carbon\Carbon::parse($c->fecha_inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($c->fecha_fin)->format('d/m/Y') }} ·
                    {{ $hechos }} de {{ $filas->count() }} con formulario · {{ $cuenta['no_contactado'] ?? 0 }} sin contacto</p></div>
        </div>
        <div class="al-card-cuerpo pb-0">
            <div class="seg-barra mb-2" role="img" aria-label="{{ $hechos }} de {{ $filas->count() }} con formulario">
                @foreach (['egresado', 'docente', 'por_verificar', 'no_contactado'] as $e)
                    @if ($cuenta[$e] ?? 0)<span class="is-{{ $e }}" style="width: {{ ($cuenta[$e] ?? 0) * 100 / max(1, $filas->count()) }}%"></span>@endif
                @endforeach
            </div>
            @unless ($enCurso)
                <div class="al-aviso is-info mb-2"><i class="fas fa-clock"></i><div>{{ $c->fase() === 'programada' ? 'La campaña aún no empieza: podrás llenar formularios desde el ' . \Carbon\Carbon::parse($c->fecha_inicio)->format('d/m/Y') . '.' : 'El plazo de la campaña terminó: ya no se llenan formularios.' }}</div></div>
            @endunless
            @if ($filas->count() > 10)
                {{-- Muchos egresados: buscar y filtrar (en el navegador) y ver de a 10 por página. --}}
                <div class="seg-filtros seg-mis-filtros" data-mis-filtros>
                    <div><label class="sr-only" for="m-buscar-{{ $c->id }}">Buscar</label>
                        <input id="m-buscar-{{ $c->id }}" type="search" class="form-control" placeholder="Buscar por nombre o DNI" autocomplete="off" data-m="q"></div>
                    <div><label class="sr-only" for="m-estado-{{ $c->id }}">Estado</label>
                        <select id="m-estado-{{ $c->id }}" class="form-control" data-m="estado">
                            <option value="">Todos ({{ $filas->count() }})</option>
                            <option value="pendiente">Por llenar ({{ ($cuenta['pendiente'] ?? 0) + ($cuenta['por_verificar'] ?? 0) }})</option>
                            <option value="hecho">Con formulario ({{ $hechos }})</option>
                            <option value="no_contactado">Sin contacto ({{ $cuenta['no_contactado'] ?? 0 }})</option>
                        </select></div>
                    <p class="small text-muted mb-0" data-m="contador" aria-live="polite"></p>
                </div>
            @endif
        </div>

        @foreach ($filas as $f)
            @php
                [$eTxt, $eCls, $eIco] = $estados[$f['estado']];
                $tel = preg_replace('/[^0-9]/', '', (string) $f['telefono']);
                $telWa = strlen($tel) === 9 ? '51' . $tel : $tel;
                $a = $f['asignacion'];
            @endphp
            <article class="seg-egresado" data-texto="{{ mb_strtolower($f['nombre'] . ' ' . ($f['dni'] ?? ''), 'UTF-8') }}" data-estado="{{ $f['estado'] }}">
                <div class="seg-egresado-cab">
                    <h3>{{ $f['nombre'] }}</h3>
                    <span class="al-badge {{ $eCls }}"><i class="fas {{ $eIco }}"></i> {{ $eTxt }}</span>
                </div>
                <div class="seg-fila-meta">{{ $f['modalidad'] }} · {{ $f['programa'] }} · Egreso {{ $f['anio'] ?? '—' }}</div>

                <div class="seg-egresado-contacto">
                    @if (strlen($tel) >= 6)
                        <a class="al-btn al-btn-borde al-btn-sm" href="tel:{{ $tel }}"><i class="fas fa-phone"></i> {{ $f['telefono'] }}</a>
                        <a class="al-btn al-btn-borde al-btn-sm" href="https://wa.me/{{ $telWa }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                    @else
                        <span class="al-badge is-warn">Sin celular registrado</span>
                    @endif
                    @if ($f['email'])<a class="al-btn al-btn-borde al-btn-sm" href="mailto:{{ $f['email'] }}"><i class="far fa-envelope"></i> Correo</a>@endif
                    @if ($f['telefono_ref'])<span class="small text-muted align-self-center">Referencia: <a href="tel:{{ preg_replace('/[^0-9]/', '', $f['telefono_ref']) }}">{{ $f['telefono_ref'] }}</a></span>@endif
                    @if ($f['alterno'])<span class="small text-muted align-self-center">Contacto alterno autorizado: {{ $f['alterno']['nombre'] ?? '' }} {{ $f['alterno']['telefono'] ?? '' }}</span>@endif
                </div>

                @if ($f['estado'] === 'no_contactado')
                    <p class="small mb-2"><strong>{{ $motivos[$a->no_contacto_motivo] ?? $a->no_contacto_motivo }}</strong>@if ($a->no_contacto_detalle) — {{ $a->no_contacto_detalle }}@endif
                        <span class="text-muted">· {{ $a->no_contacto_at?->format('d/m/Y') }}</span></p>
                @endif

                @if ($enCurso)
                    <div class="seg-egresado-acciones">
                        <a class="al-btn {{ in_array($f['estado'], ['egresado', 'docente'], true) ? 'al-btn-borde' : 'al-btn-oro' }}"
                           href="{{ route('seguimiento.panel.entrevista', ['egresado' => $f['user_id'], 'campana_id' => $c->id]) }}">
                            <i class="fas fa-clipboard-list"></i> {{ in_array($f['estado'], ['egresado', 'docente'], true) ? 'Ver o corregir su formulario' : 'Llenar formulario' }}
                        </a>
                        @if ($f['estado'] === 'no_contactado')
                            <form method="POST" action="{{ route('seguimiento.asignaciones.no-contacto', $a) }}">@csrf
                                <button class="al-btn al-btn-borde"><i class="fas fa-undo"></i> Quitar «no se pudo contactar»</button></form>
                        @elseif (! in_array($f['estado'], ['egresado', 'docente'], true))
                            <details>
                                <summary class="al-btn al-btn-borde"><i class="fas fa-phone-slash"></i> No se pudo contactar</summary>
                                <form method="POST" action="{{ route('seguimiento.asignaciones.no-contacto', $a) }}" class="mt-2">
                                    @csrf
                                    <fieldset class="m-0 p-0 border-0">
                                        <legend class="small font-weight-bold mb-1">No se pudo contactar con {{ \Illuminate\Support\Str::before($f['nombre'], ',') ?: $f['nombre'] }} porque…</legend>
                                        <div class="seg-motivos">
                                            @foreach ($motivos as $k => $t)
                                                <label><input type="radio" name="motivo" value="{{ $k }}" required> {{ $t }}</label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <label class="small font-weight-bold mb-1" for="detalle-{{ $a->id }}">Detalle (obligatorio si es «Otro motivo»)</label>
                                    <textarea id="detalle-{{ $a->id }}" name="detalle" class="form-control mb-2" rows="2" maxlength="1000" placeholder="Ej.: llamé 3 veces (lunes, miércoles y viernes) y le escribí por WhatsApp"></textarea>
                                    <button class="al-btn al-btn-rojo" style="min-height:44px;"><i class="fas fa-save"></i> Registrar</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endif

                @if ($f['historial']->isNotEmpty())
                    <details class="mt-2">
                        <summary class="small"><i class="fas fa-history"></i> Mis registros ({{ $f['historial']->count() }})</summary>
                        <ul class="small mb-0 mt-1 pl-3">
                            @foreach ($f['historial'] as $l)<li>{{ $l->fecha_hora?->format('d/m/Y H:i') }} · {{ $l->resultado }}@if ($l->observaciones) — {{ $l->observaciones }}@endif</li>@endforeach
                        </ul>
                    </details>
                @endif
            </article>
        @endforeach
    </section>
@empty
    <div class="al-vacio"><i class="fas fa-user-graduate"></i><p>No tienes egresados asignados en campañas abiertas.</p></div>
@endforelse
@endsection
@push('scripts')
<script>
// Cada campaña: buscar, filtrar por estado y ver de a 10 tarjetas por página.
document.querySelectorAll('section.al-card').forEach((sec, i) => {
    const tarjetas = sec.querySelectorAll('article.seg-egresado');
    if (tarjetas.length <= 10) return;
    const filtros = sec.querySelector('[data-mis-filtros]');
    const q = filtros.querySelector('[data-m="q"]'), est = filtros.querySelector('[data-m="estado"]'), cont = filtros.querySelector('[data-m="contador"]');
    const pag = SegPaginar(tarjetas, { clave: 'mis-egresados', tamanos: [10, 25, 50, 0], inicio: sec });
    const aplicar = () => {
        const texto = q.value.trim().toLocaleLowerCase('es');
        let n = 0;
        tarjetas.forEach(a => {
            const e = a.dataset.estado;
            const okEstado = !est.value
                || (est.value === 'pendiente' && ['pendiente', 'por_verificar'].includes(e))
                || (est.value === 'hecho' && ['egresado', 'docente'].includes(e))
                || est.value === e;
            const ok = okEstado && (!texto || a.dataset.texto.includes(texto));
            a.dataset.coincide = ok ? '1' : '0';
            if (ok) n++;
        });
        cont.textContent = n ? '' : 'Nadie coincide con la búsqueda.';
        pag.refrescar();
    };
    q.addEventListener('input', aplicar);
    est.addEventListener('change', aplicar);
});
</script>
@endpush
