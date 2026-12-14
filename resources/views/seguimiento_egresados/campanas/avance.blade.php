@extends('layouts.seguimiento')
@section('titulo', 'Avance · ' . $campana->nombre)
@section('contenido')
@php
    $estados = \App\Services\SeguimientoEgresado\CampanaFlujoService::ESTADOS;
    $motivos = \App\Services\SeguimientoEgresado\CampanaFlujoService::MOTIVOS_NO_CONTACTO;
    $pe = $resumen['por_estado'];
    $total = max(1, $resumen['personas']);
@endphp
<x-seguimiento.encabezado seccion="campanas" titulo="Campañas de seguimiento" />
@include('seguimiento_egresados.partials.campana_pasos', ['paso' => 'avance'])

<div class="al-stats">
    @foreach ([
        ['', $resumen['personas'], 'Personas en la campaña', 'fa-users', ''],
        ['egresado', $pe['egresado'], 'Respondieron ellos mismos', 'fa-user-check', 'is-ok'],
        ['docente', $pe['docente'], 'Llenados por el docente', 'fa-headset', 'is-info'],
        ['no_contactado', $pe['no_contactado'], 'No se pudo contactar', 'fa-phone-slash', 'is-mal'],
        ['pendiente', $pe['pendiente'] + $pe['por_verificar'], 'Pendientes', 'fa-hourglass-half', 'is-oro'],
    ] as [$filtro, $n, $t, $i, $c])
        <a href="#lista" class="al-stat" data-estado="{{ $filtro }}">
            <span class="al-stat-icono {{ $c }}"><i class="fas {{ $i }}"></i></span>
            <span><span class="al-stat-valor">{{ $n }}</span><span class="al-stat-etiqueta">{{ $t }}</span></span>
        </a>
    @endforeach
</div>

<div class="al-card">
    <div class="al-card-cuerpo">
        <div class="d-flex justify-content-between small mb-1"><strong>{{ $resumen['porcentaje'] }} % respondido</strong><span>{{ $resumen['sin_asignar'] }} sin docente asignado</span></div>
        <div class="seg-barra" role="img" aria-label="{{ $resumen['porcentaje'] }} % respondido">
            @foreach (['egresado', 'docente', 'por_verificar', 'no_contactado'] as $e)
                @if ($pe[$e])<span class="is-{{ $e }}" style="width: {{ $pe[$e] * 100 / $total }}%"></span>@endif
            @endforeach
        </div>
        <ul class="seg-leyenda">
            <li><i style="background:var(--al-ok)"></i>Respondió el egresado</li><li><i style="background:var(--al-petroleo)"></i>Llenado por el docente</li>
            <li><i style="background:var(--al-info)"></i>Por verificar (encuesta con DNI)</li><li><i style="background:var(--al-mal)"></i>No se pudo contactar</li>
            <li><i style="background:var(--al-fondo-2)"></i>Pendiente</li>
        </ul>
        @if ($pe['por_verificar'])
            <p class="small mb-0 mt-2"><i class="fas fa-inbox"></i> {{ $pe['por_verificar'] }} {{ $pe['por_verificar'] === 1 ? 'respuesta llegó' : 'respuestas llegaron' }} por la encuesta con DNI: <a href="{{ route('seguimiento.respuestas') }}">valídalas en Respuestas</a>.</p>
        @endif
    </div>
</div>

{{-- Avisos a los egresados que aún no respondieron (campanita + correo, por tandas) --}}
<div class="al-card" id="avisos">
    <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-bell"></i></span>
        <div><h2>Avisar a quienes no respondieron</h2>
            <p>Llega a su campanita y, si tienen correo, también por correo con el enlace a la encuesta con DNI. Nadie recibe el mismo aviso dos veces.</p></div></div>
    <div class="al-card-cuerpo">
        <p class="seg-avisos-linea">
            <strong>{{ $avisos['pendientes'] }}</strong> {{ $avisos['pendientes'] === 1 ? 'pendiente' : 'pendientes' }}
            @if ($avisos['sin_correo']) · {{ $avisos['sin_correo'] }} sin correo válido (solo campanita) @endif
            · {{ $avisos['avisados'] }} {{ $avisos['avisados'] === 1 ? 'persona avisada' : 'personas avisadas' }}
            @if ($avisos['ultimo']) · último aviso {{ \Carbon\Carbon::parse($avisos['ultimo'])->diffForHumans() }} @endif
        </p>
        @if (! $avisos['puede'])
            <div class="al-aviso is-info mb-0" role="note"><i class="fas fa-info-circle"></i><div>{{ $avisos['motivo'] }}</div></div>
        @else
            <div class="seg-avisos-acciones">
                @foreach (\App\Services\SeguimientoEgresado\CampanaAvisosService::TIPOS as $tipo => $etiqueta)
                    @php $n = $avisos['por_avisar'][$tipo]; @endphp
                    <form method="POST" action="{{ route('seguimiento.campanas.avisar', $campana) }}" class="seg-avisos-form"
                          onsubmit="return confirm('¿Enviar «{{ $etiqueta }}» a {{ min($n, \App\Services\SeguimientoEgresado\CampanaAvisosService::TANDA) }} {{ $n === 1 ? 'persona' : 'personas' }}? Se envía por tandas de {{ \App\Services\SeguimientoEgresado\CampanaAvisosService::TANDA }}.');">
                        @csrf
                        <input type="hidden" name="tipo" value="{{ $tipo }}">
                        <button type="submit" class="al-btn {{ $tipo === $avisos['sugerido'] ? 'al-btn-oro' : 'al-btn-borde' }}" @disabled($n === 0)>
                            <i class="fas {{ $tipo === 'apertura' ? 'fa-paper-plane' : 'fa-redo' }}"></i> {{ $etiqueta }}
                        </button>
                        <small>{{ $n === 0 ? 'Nadie por avisar' : ($n > \App\Services\SeguimientoEgresado\CampanaAvisosService::TANDA ? $n . ' por avisar · ' . \App\Services\SeguimientoEgresado\CampanaAvisosService::TANDA . ' por clic' : $n . ' por avisar') }}</small>
                    </form>
                @endforeach
            </div>
            <p class="small text-muted mb-0 mt-2">El recordatorio no se envía a quien recibió un aviso de esta campaña en los últimos {{ \App\Services\SeguimientoEgresado\CampanaAvisosService::DIAS_ENTRE }} días.</p>
        @endif
    </div>
</div>

{{-- Por docente --}}
<div class="al-card">
    <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-user-tie"></i></span>
        <div><h2>Avance por docente</h2><p>Cerrados = respondidos + no contactados (con su motivo).</p></div></div>
    @if ($porDocente->isEmpty())
        <div class="al-card-cuerpo"><p class="mb-0">Aún no hay docentes asignados. <a href="{{ route('seguimiento.campanas.asignar', $campana) }}">Asignar docentes</a></p></div>
    @else
        <div class="al-tabla-marco"><table class="al-tabla">
            <thead><tr><th>Docente</th><th>Asignados</th><th>Respondidos</th><th>No contactados</th><th>Pendientes</th><th style="min-width:140px;">Cerrados</th></tr></thead>
            <tbody>
                @foreach ($porDocente as $d)
                    <tr>
                        <td><a href="#lista" data-docente="{{ $d['docente_id'] }}"><strong>{{ $d['docente'] }}</strong></a></td>
                        <td>{{ $d['asignados'] }}</td>
                        <td>{{ $d['respondidos'] }} @if ($d['llenados_docente'])<small class="text-muted">({{ $d['llenados_docente'] }} por el docente)</small>@endif</td>
                        <td>{{ $d['no_contactados'] }}</td>
                        <td>{{ $d['pendientes'] }}</td>
                        <td><div class="d-flex align-items-center" style="gap:.5rem;"><div class="seg-barra flex-fill"><span class="is-egresado" style="width:{{ $d['porcentaje'] }}%"></span></div><strong>{{ $d['porcentaje'] }} %</strong></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
</div>

{{-- Lista de personas --}}
<div class="al-card" id="lista">
    <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-list"></i></span>
        <div><h2>Egresados de la campaña</h2><p id="lista-contador"></p></div></div>
    <div class="al-card-cuerpo">
        <div class="seg-filtros">
            <div><label class="sr-only" for="a-buscar">Buscar</label><input id="a-buscar" type="search" class="form-control" placeholder="Buscar por nombre o DNI" autocomplete="off"></div>
            <div><label class="sr-only" for="a-estado">Estado</label>
                <select id="a-estado" class="form-control"><option value="">Todos los estados</option>
                    @foreach ($estados as $k => [$t])<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></div>
            <div><label class="sr-only" for="a-docente">Docente</label>
                <select id="a-docente" class="form-control"><option value="">Todos los docentes</option><option value="sin">Sin docente</option>
                    @foreach ($porDocente as $d)<option value="{{ $d['docente_id'] }}">{{ $d['docente'] }}</option>@endforeach</select></div>
        </div>
    </div>
    <ul class="seg-filas" id="a-lista">
        @foreach ($filas as $f)
            @php [$eTxt, $eCls, $eIco] = $estados[$f['estado']]; @endphp
            <li class="seg-fila" data-texto="{{ mb_strtolower($f['nombre'] . ' ' . $f['dni'], 'UTF-8') }}" data-estado="{{ $f['estado'] }}" data-doc="{{ $f['docente_id'] }}">
                <div class="seg-fila-cuerpo">
                    <div>
                        <div class="seg-fila-nombre">{{ $f['nombre'] }}</div>
                        <div class="seg-fila-meta"><span>{{ $f['modalidad'] }} · {{ $f['programa'] }} · Egreso {{ $f['anio'] ?? '—' }}</span>
                            <span>{{ $f['docente'] ? 'Docente: ' . $f['docente'] : 'Sin docente' }}</span></div>
                        @if ($f['estado'] === 'no_contactado')
                            <div class="small mt-1"><strong>{{ $motivos[$f['no_contacto_motivo']] ?? $f['no_contacto_motivo'] }}</strong>@if ($f['no_contacto_detalle']) — {{ $f['no_contacto_detalle'] }}@endif</div>
                        @endif
                    </div>
                    <div class="seg-fila-lado">
                        <span class="al-badge {{ $eCls }}"><i class="fas {{ $eIco }}"></i> {{ $eTxt }}@if ($f['respondido_at']) · {{ \Carbon\Carbon::parse($f['respondido_at'])->format('d/m') }}@endif</span>
                        @if ($campana->enCurso())
                            <a class="al-btn al-btn-borde al-btn-sm" style="min-height:40px;" href="{{ route('seguimiento.panel.entrevista', ['egresado' => $f['user_id'], 'campana_id' => $campana->id]) }}"><i class="fas fa-pen"></i> {{ in_array($f['estado'], ['egresado', 'docente'], true) ? 'Ver / editar' : 'Llenar' }}</a>
                        @endif
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
    <p class="al-vacio m-3" id="a-vacia" hidden>Nadie coincide con los filtros.</p>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const filas = [...document.querySelectorAll('#a-lista .seg-fila')];
    const [buscar, estado, docente] = ['a-buscar', 'a-estado', 'a-docente'].map(id => document.getElementById(id));
    const pag = SegPaginar(filas, { clave: 'avance', inicio: document.getElementById('lista') });
    const aplicar = () => {
        const q = buscar.value.trim().toLocaleLowerCase('es');
        let n = 0;
        filas.forEach(li => {
            const d = li.dataset;
            const est = estado.value === 'pendiente' ? ['pendiente', 'por_verificar'].includes(d.estado) : (!estado.value || d.estado === estado.value);
            const ok = (!q || d.texto.includes(q)) && est && (!docente.value || (docente.value === 'sin' ? !d.doc : d.doc === docente.value));
            li.dataset.coincide = ok ? '1' : '0'; if (ok) n++;
        });
        pag.refrescar();
        document.getElementById('lista-contador').textContent = n === filas.length ? `${n} personas` : `${n} de ${filas.length} coinciden con los filtros`;
        document.getElementById('a-vacia').hidden = n > 0;
    };
    [buscar, estado, docente].forEach(el => el.addEventListener(el.type === 'search' ? 'input' : 'change', aplicar));
    // Los indicadores y los nombres de docente filtran la lista.
    document.querySelectorAll('[data-estado]').forEach(a => a.tagName === 'A' && a.addEventListener('click', () => { estado.value = a.dataset.estado; docente.value = ''; aplicar(); }));
    document.querySelectorAll('[data-docente]').forEach(a => a.addEventListener('click', () => { docente.value = a.dataset.docente; estado.value = ''; aplicar(); }));
    aplicar();
})();
</script>
@endpush
