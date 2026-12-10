@extends('layouts.seguimiento')
@section('titulo', 'Respuestas · Seguimiento de egresados')
@section('contenido')
@php
    $canales = \App\Services\SeguimientoEgresado\PerfilTerritorialService::CANALES;
    $canalDe = fn ($v) => $v->canal ?: ((int) $v->registrado_por === (int) $v->user_id ? 'egresado' : 'entrevista');
    $chipCanal = ['egresado' => 'is-ok', 'entrevista' => 'is-info', 'formulario_publico' => 'is-warn'];
@endphp
<x-seguimiento.encabezado seccion="respuestas" titulo="Respuestas de la encuesta"
    subtitulo="Lo que respondieron los egresados en su perfil, en las entrevistas y en el formulario sin sesión. Las respuestas sin sesión se validan antes de pasar al perfil.">
    <button type="button" class="al-btn al-btn-claro" data-copiar="{{ route('seguimiento.encuesta') }}"><i class="fas fa-link"></i> Copiar enlace de la encuesta</button>
</x-seguimiento.encabezado>

@if (session('success'))
    <div class="al-aviso is-ok" role="status"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
@endif
@if ($errors->any())
    <div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>{{ $errors->first() }}</div></div>
@endif

{{-- Indicadores del módulo --}}
<div class="al-stats">
    <div class="al-stat">
        <span class="al-stat-icono is-info"><i class="fas fa-id-card"></i></span>
        <div><div class="al-stat-valor">{{ $metricas['con_ficha'] }} <small style="font-size:.8rem;font-weight:700;">/ {{ $metricas['egresados'] }}</small></div><div class="al-stat-etiqueta">Con ficha de seguimiento ({{ $metricas['cobertura'] }} %)</div></div>
    </div>
    <div class="al-stat">
        <span class="al-stat-icono is-oro"><i class="fas fa-inbox"></i></span>
        <div><div class="al-stat-valor">{{ $metricas['por_verificar'] }}</div><div class="al-stat-etiqueta">Por verificar (sin sesión)</div></div>
    </div>
    <div class="al-stat">
        <span class="al-stat-icono is-ok"><i class="fas fa-briefcase"></i></span>
        <div><div class="al-stat-valor">{{ $metricas['trabajan'] }}</div><div class="al-stat-etiqueta">Trabajan{{ $metricas['tasa_empleo'] !== null ? ' · ' . $metricas['tasa_empleo'] . ' % de quienes respondieron' : '' }}</div></div>
    </div>
    <div class="al-stat">
        <span class="al-stat-icono"><i class="fas fa-hands-helping"></i></span>
        <div><div class="al-stat-valor">{{ $metricas['apoyo_abierto'] }}</div><div class="al-stat-etiqueta">Solicitudes de apoyo abiertas</div></div>
    </div>
</div>

{{-- Búsqueda y filtros --}}
<form method="GET" class="al-card">
    <div class="al-card-cuerpo">
        <div class="form-row align-items-end">
            <div class="col-md-4 mb-2">
                <label for="buscar" class="small font-weight-bold mb-1">Buscar</label>
                <input id="buscar" name="buscar" type="search" class="form-control" value="{{ $f['buscar'] ?? '' }}" placeholder="Nombre o DNI del egresado">
            </div>
            <div class="col-md-2 col-6 mb-2">
                <label for="canal" class="small font-weight-bold mb-1">Canal</label>
                <select id="canal" name="canal" class="form-control">
                    <option value="">Todos</option>
                    @foreach ($canales as $k => $v)<option value="{{ $k }}" @selected(($f['canal'] ?? '') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2 col-6 mb-2">
                <label for="grupo_formacion" class="small font-weight-bold mb-1">Grupo</label>
                <select id="grupo_formacion" name="grupo_formacion" class="form-control">
                    @foreach (\App\Services\SeguimientoEgresado\GrupoFormacionService::OPCIONES as $k => $v)<option value="{{ $k }}" @selected($grupo === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md mb-2">
                <label for="campana_id" class="small font-weight-bold mb-1">Campaña</label>
                <select id="campana_id" name="campana_id" class="form-control">
                    <option value="">Todas</option>
                    @foreach ($campanas as $c)<option value="{{ $c->id }}" @selected((int) ($f['campana_id'] ?? 0) === $c->id)>{{ $c->nombre }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-auto mb-2 d-flex" style="gap:.5rem;">
                <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-filter"></i> Filtrar</button>
                <a href="{{ route('seguimiento.respuestas') }}" class="al-btn al-btn-borde" title="Limpiar filtros"><i class="fas fa-times"></i></a>
            </div>
        </div>
    </div>
</form>

{{-- Por verificar --}}
<div class="al-card">
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-inbox"></i></span>
        <div><h2>Por verificar · formulario sin sesión ({{ $pendientes->where('estado', 'por_verificar')->count() }})</h2><p>Respuestas enviadas con DNI, sin iniciar sesión. Valida para pasarlas al perfil (solo lo respondido; lo demás se conserva) o descarta si no corresponden.</p></div>
        <div class="al-card-cab-extra">
            <a href="{{ request()->fullUrlWithQuery(['ver_descartadas' => empty($f['ver_descartadas']) ? 1 : null]) }}" class="al-btn al-btn-borde al-btn-sm">{{ empty($f['ver_descartadas']) ? 'Ver descartadas' : 'Ocultar descartadas' }}</a>
        </div>
    </div>
    <ul class="al-cursos">
        @forelse ($pendientes as $p)
            <li class="al-curso d-block">
                <details>
                    <summary class="d-flex flex-wrap align-items-center" style="gap:.5rem 1rem;">
                        <strong>{{ $p->name }} {{ $p->apellidos }}</strong>
                        <span class="small text-muted">DNI {{ $p->dni ?: '—' }} · {{ \Carbon\Carbon::parse($p->created_at)->format('d/m/Y H:i') }}</span>
                        <span class="al-badge {{ $p->estado === 'descartada' ? 'is-muted' : 'is-warn' }}">{{ $p->estado === 'descartada' ? 'Descartada' : 'Por verificar' }}</span>
                    </summary>
                    <div class="mt-2">
                        @include('seguimiento_egresados.partials.respuesta_detalle', ['d' => json_decode($p->datos, true), 'preguntas' => $preguntasExtra[$p->formulario_id ?? 0] ?? []])
                        @if ($p->estado === 'por_verificar')
                            <div class="d-flex flex-wrap align-items-start mt-2" style="gap:.5rem;">
                                <form method="POST" action="{{ route('seguimiento.respuestas.validar', $p->id) }}">@csrf
                                    <button type="submit" class="al-btn al-btn-oro al-btn-sm"><i class="fas fa-check"></i> Validar y pasar al perfil</button>
                                </form>
                                <form method="POST" action="{{ route('seguimiento.respuestas.descartar', $p->id) }}" class="d-flex flex-wrap" style="gap:.5rem;">@csrf
                                    <input name="motivo" class="form-control form-control-sm" style="width:auto;min-width:220px;" placeholder="Motivo para descartar" required minlength="5" maxlength="500">
                                    <button type="submit" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-times"></i> Descartar</button>
                                </form>
                            </div>
                        @elseif ($p->motivo)
                            <p class="small text-muted mt-2 mb-0">Motivo: {{ $p->motivo }}</p>
                        @endif
                    </div>
                </details>
            </li>
        @empty
            <li class="al-vacio"><i class="fas fa-check-circle"></i>No hay respuestas sin sesión por verificar.</li>
        @endforelse
    </ul>
</div>

{{-- Respuestas registradas en los perfiles --}}
<div class="al-card">
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-clipboard-list"></i></span>
        <div><h2>Respuestas registradas ({{ $versiones->total() }})</h2><p>Cada vez que se guarda la ficha de un egresado: por él mismo, en una entrevista o al validar una respuesta sin sesión.</p></div>
    </div>
    <ul class="al-cursos">
        @forelse ($versiones as $v)
            @php $canal = $canalDe($v); $dv = json_decode($v->datos, true) ?: []; @endphp
            <li class="al-curso d-block">
                <details>
                    <summary class="d-flex flex-wrap align-items-center" style="gap:.5rem 1rem;">
                        <strong>{{ $v->name }} {{ $v->apellidos }}</strong>
                        <span class="small text-muted">DNI {{ $v->dni ?: '—' }} · {{ $v->confirmado_at ? \Carbon\Carbon::parse($v->confirmado_at)->format('d/m/Y H:i') : '—' }}</span>
                        <span class="al-badge {{ $chipCanal[$canal] ?? 'is-muted' }}">{{ $canales[$canal] ?? $canal }}</span>
                        @if ($canal !== 'egresado' && $v->reg_name)<span class="small text-muted">por {{ $v->reg_name }} {{ $v->reg_apellidos }}</span>@endif
                        @if (($dv['trabaja'] ?? null) === 'si')<span class="al-badge is-ok">Trabaja</span>@elseif (($dv['trabaja'] ?? null) === 'no')<span class="al-badge is-muted">No trabaja</span>@endif
                        @if ($v->campana_id)<span class="al-badge is-info"><i class="fas fa-bullhorn"></i> {{ $campanas->firstWhere('id', $v->campana_id)?->nombre ?? 'Campaña '.$v->campana_id }}</span>@endif
                    </summary>
                    <div class="mt-2">@include('seguimiento_egresados.partials.respuesta_detalle', ['d' => $dv, 'preguntas' => $preguntasExtra[$v->formulario_id] ?? []])</div>
                </details>
            </li>
        @empty
            <li class="al-vacio"><i class="fas fa-clipboard"></i>Aún no hay respuestas registradas con estos filtros.</li>
        @endforelse
    </ul>
    @if ($versiones->hasPages())
        <div class="al-card-cuerpo pt-0">{{ $versiones->links() }}</div>
    @endif
</div>

<script>
    document.querySelectorAll('[data-copiar]').forEach(b => b.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(b.dataset.copiar); b.innerHTML = '<i class="fas fa-check"></i> Enlace copiado'; }
        catch { window.prompt('Copia el enlace de la encuesta:', b.dataset.copiar); }
    }));
</script>
@endsection
