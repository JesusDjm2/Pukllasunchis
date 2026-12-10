{{-- Bolsa de trabajo · gestión de ofertas (admin, super-admin, adminB, Coordinación de seguimiento y docentes).
     layouts.seguimiento elige el layout de cada rol y aplica el sistema de diseño .al-ui. Mobile first. --}}
@extends('layouts.seguimiento')
@section('titulo', 'Bolsa de trabajo · Ofertas')
@push('styles')
<style>
    .bt-grid { display: grid; gap: 1rem; grid-template-columns: 1fr; }
    @media (min-width: 640px) { .bt-grid { grid-template-columns: repeat(auto-fill, minmax(19rem, 1fr)); } }
    .bt-oferta { display: flex; flex-direction: column; overflow: hidden; margin: 0; height: 100%; }
    .bt-media { position: relative; aspect-ratio: 16 / 9; background: var(--al-fondo-2, #eef1f5); border: 0; padding: 0; width: 100%; display: block; }
    .bt-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
    button.bt-media { cursor: zoom-in; }
    .bt-media-vacia { display: flex; align-items: center; justify-content: center; color: var(--al-suave, #6b7280); font-size: 2rem; }
    .bt-estado { position: absolute; top: .6rem; left: .6rem; box-shadow: 0 2px 8px rgba(0, 0, 0, .15); }
    .bt-cuerpo { padding: 1rem; display: flex; flex-direction: column; gap: .5rem; flex: 1; }
    .bt-cuerpo h3 { font-size: 1.05rem; font-weight: 800; margin: 0; line-height: 1.3; overflow-wrap: anywhere; }
    .bt-meta { display: flex; flex-wrap: wrap; gap: .25rem .75rem; font-size: .85rem; color: var(--al-suave, #6b7280); margin: 0; }
    .bt-meta i { width: 1rem; text-align: center; }
    .bt-extracto { font-size: .92rem; margin: 0; color: var(--al-texto, #1f2937); overflow-wrap: anywhere; }
    .bt-detalle summary { cursor: pointer; font-weight: 700; font-size: .9rem; min-height: 44px; display: flex; align-items: center; color: var(--al-petroleo, #1e3a5f); }
    .bt-detalle .bt-rico { font-size: .9rem; line-height: 1.5; max-height: 22rem; overflow: auto; padding: .75rem; border-radius: .5rem; background: var(--al-fondo-2, #f6f7f9); overflow-wrap: anywhere; }
    .bt-rico img { max-width: 100%; height: auto; }
    .bt-rico p:last-child { margin-bottom: 0; }
    .bt-acciones { display: flex; gap: .5rem; padding: .75rem 1rem; border-top: 1px solid var(--al-borde, #e5e7eb); margin-top: auto; }
    .bt-acciones > * { flex: 1; }
    .bt-acciones .al-btn { width: 100%; justify-content: center; min-height: 44px; }
    .bt-filtros { display: grid; gap: .5rem; grid-template-columns: 1fr 1fr; padding: 1rem; }
    .bt-filtros .bt-buscar { grid-column: 1 / -1; }
    .bt-filtros .form-control { font-size: 1rem; min-height: 44px; }
    .bt-filtros .bt-botones { grid-column: 1 / -1; display: flex; gap: .5rem; }
    .bt-filtros .bt-botones .al-btn { min-height: 44px; }
    @media (min-width: 992px) {
        .bt-filtros { grid-template-columns: 2fr 1fr 1fr 1fr auto; align-items: end; }
        .bt-filtros .bt-buscar, .bt-filtros .bt-botones { grid-column: auto; }
    }
    .bt-stat-boton { text-decoration: none !important; color: inherit; border: 2px solid transparent; }
    .bt-stat-boton.is-activo { border-color: var(--al-oro, #cd9244); }
    #bt-visor { border: 0; padding: 0; background: transparent; max-width: min(92vw, 1100px); }
    #bt-visor::backdrop { background: rgba(0, 0, 0, .85); }
    #bt-visor img { max-width: 100%; max-height: 85dvh; display: block; border-radius: .5rem; }
    #bt-visor form { position: fixed; top: max(.75rem, env(safe-area-inset-top)); right: 1rem; }
    #bt-visor button { width: 44px; height: 44px; border-radius: 50%; border: 0; font-size: 1.5rem; background: rgba(255, 255, 255, .9); }
</style>
@endpush
@section('contenido')
@php
    $estadoActual = $f['estado'] ?? null;
    $filtrosActivos = array_filter(\Illuminate\Support\Arr::only($f, ['buscar', 'anio', 'mes', 'estado']), fn ($v) => $v !== null && $v !== '');
    $hoy = now()->startOfDay();
    $estadoDe = function ($o) use ($hoy) {
        if (! $o->fecha_publicacion) return ['Sin fecha', 'is-muted', null];
        if ($o->fecha_publicacion->gt($hoy)) return ['Programada', 'is-info', null];
        $dias = (int) $hoy->diffInDays($o->fechaLimiteVigencia()->copy()->startOfDay(), false);
        if ($dias < 0) return ['Vencida', 'is-muted', $dias];
        return $dias <= 5 ? ['Vence pronto', 'is-warn', $dias] : ['Vigente', 'is-ok', $dias];
    };
    $tarjetas = [
        null => ['Todas', 'fa-briefcase', '', $resumen['total']],
        'vigente' => ['Vigentes', 'fa-check-circle', 'is-ok', $resumen['vigente']],
        'por_vencer' => ['Vencen en 5 días o menos', 'fa-hourglass-half', 'is-oro', $resumen['por_vencer']],
        'vencida' => ['Vencidas', 'fa-archive', 'is-mal', $resumen['vencida']],
    ];
@endphp

<section class="al-hero">
    <div class="al-hero-fila">
        <div class="al-hero-texto">
            <div class="al-kicker"><i class="fas fa-briefcase"></i> Bolsa de trabajo</div>
            <h1>Ofertas y convocatorias</h1>
            <p class="al-hero-sub">Lo que ven estudiantes y egresados en la página de la bolsa. Cada oferta queda vigente {{ \App\Models\BolsaTrabajoOferta::DIAS_VIGENCIA }} días desde su publicación.</p>
        </div>
        <div class="al-hero-acciones">
            <a href="{{ route('bolsa') }}" class="al-btn al-btn-oro" target="_blank" rel="noopener"><i class="fas fa-plus"></i> Publicar oferta</a>
            <a href="{{ route('bolsa') }}" class="al-btn al-btn-claro" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Ver página pública</a>
        </div>
    </div>
</section>

@if (session('success'))
    <div class="al-aviso is-ok" role="status"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
@endif

{{-- Indicadores: también filtran por estado --}}
<div class="al-stats">
    @foreach ($tarjetas as $clave => [$texto, $icono, $tono, $valor])
        <a class="al-stat bt-stat-boton {{ $estadoActual === ($clave ?: null) ? 'is-activo' : '' }}"
           href="{{ route('bolsa-trabajo.ofertas.index', array_filter(array_merge($filtrosActivos, ['estado' => $clave ?: null]))) }}"
           @if ($estadoActual === ($clave ?: null)) aria-current="true" @endif>
            <span class="al-stat-icono {{ $tono }}"><i class="fas {{ $icono }}"></i></span>
            <div><div class="al-stat-valor">{{ $valor }}</div><div class="al-stat-etiqueta">{{ $texto }}</div></div>
        </a>
    @endforeach
</div>

{{-- Filtros --}}
<form method="GET" action="{{ route('bolsa-trabajo.ofertas.index') }}" class="al-card" role="search">
    <div class="bt-filtros">
        <div class="bt-buscar">
            <label for="bt-buscar" class="small font-weight-bold mb-1">Buscar</label>
            <input id="bt-buscar" name="buscar" type="search" class="form-control" value="{{ $f['buscar'] ?? '' }}" placeholder="Puesto, institución o publicador">
        </div>
        <div>
            <label for="bt-estado" class="small font-weight-bold mb-1">Estado</label>
            <select id="bt-estado" name="estado" class="form-control">
                <option value="">Todos</option>
                @foreach (['vigente' => 'Vigentes', 'por_vencer' => 'Vencen pronto', 'vencida' => 'Vencidas', 'programada' => 'Programadas'] as $k => $v)
                    <option value="{{ $k }}" @selected($estadoActual === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="bt-anio" class="small font-weight-bold mb-1">Año</label>
            <select id="bt-anio" name="anio" class="form-control">
                <option value="">Todos</option>
                @foreach ($anios as $a)<option value="{{ $a }}" @selected((int) ($f['anio'] ?? 0) === (int) $a)>{{ $a }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="bt-mes" class="small font-weight-bold mb-1">Mes</label>
            <select id="bt-mes" name="mes" class="form-control">
                <option value="">Todos</option>
                @foreach ($mesesNombres as $num => $nombreMes)<option value="{{ $num }}" @selected((int) ($f['mes'] ?? 0) === $num)>{{ $nombreMes }}</option>@endforeach
            </select>
        </div>
        <div class="bt-botones">
            <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-search"></i> Filtrar</button>
            @if ($filtrosActivos)
                <a href="{{ route('bolsa-trabajo.ofertas.index') }}" class="al-btn al-btn-borde">Limpiar</a>
            @endif
        </div>
    </div>
</form>

<p class="small text-muted mb-2" aria-live="polite">
    {{ $ofertas->total() }} {{ $ofertas->total() === 1 ? 'oferta' : 'ofertas' }}{{ $filtrosActivos ? ' con estos filtros' : '' }}
    @if ($ofertas->total() > $ofertas->count()) · mostrando {{ $ofertas->firstItem() }}–{{ $ofertas->lastItem() }} @endif
</p>

@if ($ofertas->isEmpty())
    <div class="al-card"><div class="al-vacio"><i class="fas fa-briefcase"></i>
        {{ $filtrosActivos ? 'No hay ofertas con estos filtros.' : 'Aún no hay ofertas publicadas.' }}
    </div></div>
@else
    <ul class="bt-grid list-unstyled">
        @foreach ($ofertas as $o)
            @php
                [$estadoTexto, $estadoTono, $dias] = $estadoDe($o);
                $extracto = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>'], ' ', $o->detalles))))), 180);
                $qs = array_filter(array_merge($filtrosActivos, ['page' => $ofertas->currentPage() > 1 ? $ofertas->currentPage() : null]));
            @endphp
            <li>
                <article class="al-card bt-oferta" aria-labelledby="bt-o-{{ $o->id }}">
                    @if ($o->imagen)
                        <button type="button" class="bt-media" data-visor="{{ asset($o->imagen) }}" aria-label="Ampliar imagen de {{ $o->nombre }}">
                            <img src="{{ asset($o->imagen) }}" alt="" loading="lazy" decoding="async">
                            <span class="al-badge {{ $estadoTono }} bt-estado">{{ $estadoTexto }}</span>
                        </button>
                    @else
                        <div class="bt-media bt-media-vacia" aria-hidden="true">
                            <i class="fas fa-briefcase"></i>
                            <span class="al-badge {{ $estadoTono }} bt-estado">{{ $estadoTexto }}</span>
                        </div>
                    @endif
                    <div class="bt-cuerpo">
                        <h3 id="bt-o-{{ $o->id }}">{{ $o->nombre }}</h3>
                        <p class="bt-meta">
                            <span><i class="far fa-calendar-alt" aria-hidden="true"></i> {{ $o->fecha_publicacion?->locale('es')->translatedFormat('d M Y') ?? 'Sin fecha' }}</span>
                            @if ($dias !== null)
                                <span><i class="far fa-clock" aria-hidden="true"></i>
                                    @if ($dias < 0) Venció el {{ $o->fechaLimiteVigencia()->locale('es')->translatedFormat('d M') }}
                                    @elseif ($dias === 0) Vence hoy
                                    @else Vence en {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}
                                    @endif
                                </span>
                            @endif
                        </p>
                        <p class="bt-meta">
                            <span><i class="fas fa-user" aria-hidden="true"></i> {{ $o->nombre_publicador }}{{ $o->relacion_publicador ? ' · ' . $o->relacion_publicador : '' }}</span>
                            @if ($o->telefono_publicador)
                                <span><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $o->telefono_publicador) }}">{{ $o->telefono_publicador }}</a></span>
                            @endif
                            @if ($o->numero_correo)<span><i class="fas fa-hashtag" aria-hidden="true"></i> Oficio {{ $o->numero_correo }}</span>@endif
                        </p>
                        @if ($extracto !== '')<p class="bt-extracto">{{ $extracto }}</p>@endif
                        <details class="bt-detalle">
                            <summary>Ver la oferta completa</summary>
                            <div class="bt-rico">{!! $o->detalles !!}</div>
                        </details>
                    </div>
                    <div class="bt-acciones">
                        <a href="{{ route('bolsa-trabajo.ofertas.edit', $o) }}{{ $qs ? '?' . http_build_query($qs) : '' }}" class="al-btn al-btn-borde"><i class="fas fa-pen"></i> Editar</a>
                        <form action="{{ route('bolsa-trabajo.ofertas.destroy', $o) }}" method="POST" onsubmit="return confirm('¿Eliminar la oferta «{{ addslashes($o->nombre) }}»? No se puede deshacer.');">
                            @csrf @method('DELETE')
                            @foreach ($filtrosActivos as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                            <button type="submit" class="al-btn al-btn-rojo"><i class="fas fa-trash-alt"></i> Eliminar</button>
                        </form>
                    </div>
                </article>
            </li>
        @endforeach
    </ul>
    @if ($ofertas->hasPages())
        <div class="mt-3">{{ $ofertas->links() }}</div>
    @endif
@endif

<dialog id="bt-visor" aria-label="Imagen ampliada">
    <form method="dialog"><button type="submit" aria-label="Cerrar">&times;</button></form>
    <img src="" alt="">
</dialog>
@endsection
@push('scripts')
<script>
(() => {
    const visor = document.getElementById('bt-visor');
    if (!visor || typeof visor.showModal !== 'function') return;
    document.querySelectorAll('[data-visor]').forEach(b => b.addEventListener('click', () => {
        visor.querySelector('img').src = b.dataset.visor;
        visor.showModal();
    }));
    visor.addEventListener('click', e => { if (e.target === visor) visor.close(); });
    visor.addEventListener('close', () => { visor.querySelector('img').removeAttribute('src'); });
})();
</script>
@endpush
