@extends('layouts.superadmin')
@section('titulo', 'Historial de calificaciones por periodo')
@section('contenido')
    @include('alumnos.partials.ui')

    <div class="container-fluid al-ui pb-4">
        @include('admin.bitacora-accesos._tabs', [
            'activo' => 'bitacora.calificaciones',
            'sub' => 'Resumen de guardados por curso y periodo: cuántos registros tiene cada parcial y las fechas exactas del primer y último guardado en base de datos.',
        ])

        <div class="al-stats mb-3">
            <div class="al-stat">
                <div class="al-stat-num">{{ number_format($totalesGlobales['p1Cursos']) }}</div>
                <div class="al-stat-lbl">Cursos FID con Parcial 1</div>
            </div>
            <div class="al-stat">
                <div class="al-stat-num">{{ number_format($totalesGlobales['p2Cursos']) }}</div>
                <div class="al-stat-lbl">Cursos FID con Parcial 2</div>
            </div>
            <div class="al-stat">
                <div class="al-stat-num">{{ number_format($totalesGlobales['p3Cursos']) }}</div>
                <div class="al-stat-lbl">Cursos FID con Desempeño</div>
            </div>
            <div class="al-stat">
                <div class="al-stat-num">{{ number_format($totalesGlobales['ppdCursos']) }}</div>
                <div class="al-stat-lbl">Cursos PPD con notas</div>
            </div>
        </div>

        <article class="al-card">
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas fa-clipboard-check"></i></span>
                <div>
                    <h2>Guardados por curso y parcial</h2>
                    <p>Consulta directa sobre <code>periodouno</code>, <code>periodo_dos</code>, <code>periodo_tres</code> y <code>calificacionesppds</code>.</p>
                </div>
                <span class="al-card-cab-extra">
                    <span class="al-badge is-muted">{{ number_format($cursos->total()) }} {{ $buscar !== '' || $docenteId > 0 || $modalidad !== '' ? 'con este filtro' : 'cursos' }}</span>
                </span>
            </div>

            <form class="al-filtros" method="GET" action="{{ route('bitacora.calificaciones') }}" role="search">
                <input type="search" name="q" value="{{ $buscar }}" class="al-campo" placeholder="Buscar curso, ID (ej. 42) o docente…" aria-label="Buscar curso o docente">
                <select name="docente_id" class="al-campo" aria-label="Filtrar por docente">
                    <option value="">Todos los docentes</option>
                    @foreach ($docentes as $doc)
                        <option value="{{ $doc->id }}" @selected($docenteId === (int) $doc->id)>{{ $doc->nombre }}</option>
                    @endforeach
                </select>
                <select name="modalidad" class="al-campo" aria-label="Filtrar por modalidad">
                    <option value="">FID y PPD</option>
                    <option value="fid" @selected($modalidad === 'fid')>Solo FID</option>
                    <option value="ppd" @selected($modalidad === 'ppd')>Solo PPD</option>
                </select>
                <button type="submit" class="al-btn al-btn-petroleo al-btn-sm"><i class="fas fa-search"></i> Filtrar</button>
                @if ($buscar !== '' || $docenteId > 0 || $modalidad !== '')
                    <a href="{{ route('bitacora.calificaciones') }}" class="al-btn al-btn-borde al-btn-sm"><i class="fas fa-times"></i> Quitar filtros</a>
                @endif
            </form>

            @if ($cursos->isEmpty())
                <div class="al-vacio">
                    <i class="fas fa-folder-open"></i>
                    Ningún curso coincide con los filtros seleccionados.
                </div>
            @else
                <div class="al-tabla-marco">
                    <table class="al-tabla">
                        <thead>
                            <tr>
                                <th class="al-num">ID</th>
                                <th>Curso / Programa</th>
                                <th>Docente(s)</th>
                                <th>Parcial 1</th>
                                <th>Parcial 2</th>
                                <th>Desempeño / PPD</th>
                                <th class="text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cursos as $curso)
                                @php
                                    $esPpd = $curso->esPpd();
                                    $datos = $resumenCursos[$curso->id] ?? [];
                                    $primerDoc = $curso->docentes->first();
                                    $comps = $curso->competenciasSeleccionadas->isNotEmpty()
                                        ? $curso->competenciasSeleccionadas->pluck('id')->all()
                                        : ($curso->competencias->count() <= 3 ? $curso->competencias->pluck('id')->all() : []);
                                    $urlCalificar = $primerDoc
                                        ? route($esPpd ? 'competencias.calificar.ppd' : 'competencias.calificar', [
                                            'docente' => $primerDoc->id,
                                            'curso' => $curso->id,
                                            'competencias' => $comps,
                                        ])
                                        : null;
                                    $renderCelda = function (?array $info) {
                                        if (! $info || ($info['total'] ?? 0) === 0) {
                                            return '<span class="al-badge is-muted">0 reg.</span>';
                                        }
                                        $primero = $info['primer_guardado']?->format('d/m/Y H:i') ?? '—';
                                        $ultimo = $info['ultimo_guardado']?->format('d/m/Y H:i') ?? '—';
                                        return '<div class="mb-1"><span class="al-badge is-ok">' . $info['total'] . ' reg.</span></div>'
                                            . '<div class="small text-nowrap" style="font-variant-numeric:tabular-nums">'
                                            . '<span class="al-suave">1.º:</span> ' . e($primero) . '<br>'
                                            . '<span class="al-suave">Últ.:</span> <strong>' . e($ultimo) . '</strong>'
                                            . '</div>';
                                    };
                                @endphp
                                <tr>
                                    <td class="al-num">#{{ $curso->id }}</td>
                                    <td>
                                        <div class="font-weight-bold">{{ $curso->nombre }}</div>
                                        <div class="small al-suave">
                                            <span class="al-badge {{ $esPpd ? 'is-aviso' : 'is-petroleo' }}">{{ $esPpd ? 'PPD' : 'FID' }}</span>
                                            {{ $curso->ciclo?->programa?->nombre ?? '' }} · {{ $curso->ciclo?->nombre ?? '' }}
                                        </div>
                                    </td>
                                    <td>
                                        @foreach ($curso->docentes as $doc)
                                            <div class="small">
                                                <a href="{{ route('bitacora.calificaciones', ['docente_id' => $doc->id]) }}" title="Filtrar por este docente">{{ $doc->nombre }}</a>
                                            </div>
                                        @endforeach
                                    </td>
                                    @if ($esPpd)
                                        <td colspan="2" class="al-suave small">— (Modalidad PPD)</td>
                                        <td>{!! $renderCelda($datos['ppd'] ?? null) !!}</td>
                                    @else
                                        <td>{!! $renderCelda($datos[1] ?? null) !!}</td>
                                        <td>{!! $renderCelda($datos[2] ?? null) !!}</td>
                                        <td>{!! $renderCelda($datos[3] ?? null) !!}</td>
                                    @endif
                                    <td class="text-right text-nowrap">
                                        @if ($urlCalificar)
                                            <a href="{{ $urlCalificar }}" class="al-btn al-btn-borde al-btn-sm" target="_blank" title="Abrir vista de calificaciones">
                                                <i class="fas fa-external-link-alt"></i> Ver notas
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($cursos->hasPages())
                    <div class="al-paginacion">{{ $cursos->links() }}</div>
                @endif
            @endif
        </article>
    </div>
@endsection
