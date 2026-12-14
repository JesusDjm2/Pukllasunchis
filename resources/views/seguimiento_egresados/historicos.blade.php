@extends('layouts.seguimiento')
@section('titulo', 'Importar datos · Seguimiento')
@section('contenido')
<x-seguimiento.encabezado seccion="historicos" titulo="Importar datos de egresados"
    subtitulo="Encuestas y registros que se llenaron fuera del sistema (Excel). Primero ves una vista previa; nada se guarda hasta que confirmes." />

@if ($errors->any())
    <div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif

@if ($previa)
    @php
        $esForm = $previa['tipo'] === 'formulario';
        $revisar = array_merge($previa['sin_coincidencia'], $previa['ambiguas']);
        $n = count($previa['emparejadas']);
    @endphp
    <section class="al-card">
        <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-eye"></i></span>
            <div><h2>Vista previa · {{ $esForm ? 'Encuesta (formulario de Google)' : 'Servicio al Perú' }}</h2>
                <p>{{ $previa['archivo'] }}@if (! $esForm) · hoja «{{ $previa['hoja'] }}» · corte {{ \Carbon\Carbon::parse($previa['fecha_corte'])->format('d/m/Y') }}@else · respuestas del {{ \Carbon\Carbon::parse($previa['periodo'][0])->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($previa['periodo'][1])->format('d/m/Y') }}@endif</p></div></div>
        <div class="al-card-cuerpo">
            <div class="al-stats seg-imp-stats">
                @foreach ([
                    [$previa['total'], 'Filas leídas', 'fa-table', ''],
                    [$n, $esForm ? 'Personas que se importan' : 'Egresados encontrados por DNI', 'fa-user-check', 'is-ok'],
                    [count($revisar), 'Para revisar (no se importan)', 'fa-user-times', count($revisar) ? 'is-warn' : ''],
                    [$previa['duplicadas'], 'Respuestas repetidas (queda la última)', 'fa-clone', ''],
                ] as [$valor, $etiqueta, $icono, $clase])
                    <div class="al-stat"><span class="al-stat-icono {{ $clase }}"><i class="fas {{ $icono }}"></i></span>
                        <span><span class="al-stat-valor">{{ $valor }}</span><span class="al-stat-etiqueta">{{ $etiqueta }}</span></span></div>
                @endforeach
            </div>

            @if ($esForm)
                <div class="al-aviso is-info" role="note"><i class="fas fa-info-circle"></i><div>
                    Se crea la campaña cerrada <strong>«Encuesta egresados {{ substr($previa['periodo'][0], 0, 4) }} (formulario de Google)»</strong> con una respuesta por persona y su fecha original.
                    Programa y año de egreso se toman del sistema. Trabajo, lugar y «¿tiene que ver con educación?» son texto libre: se interpretan de forma aproximada y la respuesta original queda guardada tal cual.
                    @if ($previa['campana_existente']) <strong>Ya se importó antes ({{ $previa['campana_existente']['respuestas'] }} respuestas): se reemplaza.</strong>@endif
                    @if ($previa['aproximadas']) {{ $previa['aproximadas'] }} {{ $previa['aproximadas'] === 1 ? 'nombre coincide' : 'nombres coinciden' }} sin ser idéntico: revísalos abajo.@endif
                </div></div>
            @else
                <div class="al-aviso is-info" role="note"><i class="fas fa-info-circle"></i><div>
                    Se guarda un registro por egresado (estado del servicio, extensiones, resolución, trabajo y observaciones).
                    @if ($previa['existentes']) <strong>{{ $previa['existentes'] }} ya tienen registro: se actualizan con los datos de este archivo.</strong>@endif
                    Bachiller y licenciatura no se copian: el sistema los toma de Titulación.
                </div></div>
            @endif

            @if ($revisar)
                <h3 class="seg-imp-titulo"><i class="fas fa-user-times"></i> Para revisar: no se importan</h3>
                <p class="small text-muted">Corrige el nombre o el DNI en el Excel (o en la ficha del egresado) y vuelve a subirlo.</p>
                <div class="al-tabla-marco"><table class="al-tabla seg-imp-tabla">
                    <thead><tr><th>Fila</th><th>Nombre en el archivo</th><th>Motivo</th></tr></thead>
                    <tbody>@foreach ($revisar as $f)
                        <tr><td>{{ $f['fila'] }}</td><td>{{ $f['nombre'] }}</td>
                            <td>{{ isset($f['candidatos']) ? 'Varios egresados posibles: ' . implode(' · ', $f['candidatos']) : $f['motivo'] }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            @endif

            <details class="seg-imp-lista">
                <summary>Ver las {{ $n }} personas que se importan</summary>
                <div class="al-tabla-marco"><table class="al-tabla seg-imp-tabla">
                    <thead><tr><th>Fila</th>@if ($esForm)<th>Nombre en el archivo</th>@endif<th>Egresado en el sistema</th>@if (! $esForm)<th>Estado del servicio</th>@endif</tr></thead>
                    <tbody>@foreach ($previa['emparejadas'] as $f)
                        <tr><td>{{ $f['fila'] }}</td>
                            @if ($esForm)<td>{{ $f['nombre'] }}</td>@endif
                            <td>{{ $f['egresado'] }} @if ($esForm && ! $f['exacto'])<span class="al-badge is-warn">Revisar</span>@endif</td>
                            @if (! $esForm)<td>{{ \App\Models\SeguimientoEgresado\ServicioPeru::ESTADOS[$f['datos']['estado_servicio']][0] ?? 'Sin dato' }}</td>@endif</tr>
                    @endforeach</tbody>
                </table></div>
            </details>
        </div>
        <div class="al-form-pie seg-imp-pie">
            <form method="POST" action="{{ route('seguimiento.historicos.cancelar') }}">@csrf
                <button type="submit" class="al-btn al-btn-borde">Cancelar</button></form>
            <form method="POST" action="{{ route('seguimiento.historicos.aplicar') }}" onsubmit="this.querySelector('button').disabled = true;">@csrf
                <input type="hidden" name="tipo" value="{{ $previa['tipo'] }}">
                <button type="submit" class="al-btn al-btn-oro" @disabled($n === 0)><i class="fas fa-file-import"></i> Importar {{ $n }} {{ $n === 1 ? 'registro' : 'registros' }}</button></form>
        </div>
    </section>
@else
    <div class="seg-imp-grid">
        <section class="al-card">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fab fa-google"></i></span>
                <div><h2>Encuesta de egresados (formulario de Google)</h2>
                    <p>Exportación de respuestas: nombre, año de egreso, trabajo, lugar, si es en educación, teléfono y «¿cómo estás?». Se empareja por nombre.</p></div></div>
            <div class="al-card-cuerpo">
                @forelse ($historicas as $h)
                    <p class="small mb-2"><i class="fas fa-check-circle text-success"></i> Importada: <a href="{{ route('seguimiento.campanas.resultados', $h['campana']) }}">{{ $h['campana']->nombre }}</a> · {{ $h['respuestas'] }} respuestas. Subir de nuevo la reemplaza.</p>
                @empty
                    <p class="small text-muted mb-2">Aún no se importó ninguna.</p>
                @endforelse
                <form method="POST" action="{{ route('seguimiento.historicos.previa') }}" enctype="multipart/form-data" class="al-form seg-imp-form">@csrf
                    <input type="hidden" name="tipo" value="formulario">
                    <label>Archivo de Excel (.xlsx)
                        <input type="file" name="archivo" class="al-campo" accept=".xlsx,.xls" required></label>
                    <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-eye"></i> Ver vista previa</button>
                </form>
            </div>
        </section>
        <section class="al-card">
            <div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-flag"></i></span>
                <div><h2>Registro Servicio al Perú</h2>
                    <p>Excel de seguimiento del compromiso PRONABEC: DNI, extensiones, estado del servicio (leyenda N, I, AC, P, X), resolución, trabajo y observaciones.</p></div></div>
            <div class="al-card-cuerpo">
                @if ($servicio['registros'])
                    <p class="small mb-2"><i class="fas fa-check-circle text-success"></i> {{ $servicio['registros'] }} egresados registrados
                        @if ($servicio['corte']) · corte {{ \Carbon\Carbon::parse($servicio['corte'])->format('d/m/Y') }}@endif ·
                        <a href="{{ route('seguimiento.servicio-peru') }}">ver Servicio al Perú</a>. Subir de nuevo actualiza a quienes estén en el archivo.</p>
                @else
                    <p class="small text-muted mb-2">Aún no se importó.</p>
                @endif
                <form method="POST" action="{{ route('seguimiento.historicos.previa') }}" enctype="multipart/form-data" class="al-form seg-imp-form">@csrf
                    <input type="hidden" name="tipo" value="servicio">
                    <label>Archivo de Excel (.xlsx)
                        <input type="file" name="archivo" class="al-campo" accept=".xlsx,.xls" required></label>
                    <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-eye"></i> Ver vista previa</button>
                </form>
            </div>
        </section>
    </div>
    <p class="small text-muted"><i class="fas fa-lock"></i> El archivo se guarda solo mientras ves la vista previa y se borra al importar o cancelar. Contiene datos personales (Ley 29733).</p>
@endif
@endsection
