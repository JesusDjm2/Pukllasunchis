@extends('layouts.seguimiento')
@section('titulo','Red Puklla de Egresados')
@section('contenido')
<style>@scope (.seguimiento-panel) {

        :scope { --puklla-crema: var(--al-fondo-2); --puklla-ocre: var(--al-oro); --puklla-granate: var(--al-petroleo); --puklla-granate-dark: var(--al-petroleo-2); --puklla-verde: var(--al-ok); --puklla-azul: var(--al-petroleo); --card-bg: var(--al-fondo); --ink: var(--al-texto); --ink-muted: var(--al-suave); --border-line: var(--al-borde); --shadow: var(--al-sombra); --radius: 14px; color: var(--al-texto); }
        * { box-sizing: border-box; }
        button, input, select, textarea { font: inherit; }
        button { cursor: pointer; }





        /* Card Styles */
        .card {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--border-line);
            margin-bottom: 24px;
            overflow: hidden;
        }
        .card-header {
            padding: 16px 20px;
            background: var(--al-fondo-2, #FAFAFA);
            border-bottom: 1px solid var(--border-line);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .card-title {
            font-size: 15px;
            font-weight: 800;
            color: var(--ink);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-:scope { padding: 20px; }

        /* Comparison Grid */
        .comparison-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }
        @media (max-width: 900px) {
            .comparison-grid { grid-template-columns: 1fr; }
        }

        /* KPI Card */
        .kpi-card {
            background: var(--al-fondo, #FFF);
            border: 1px solid var(--border-line);
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 12px;
        }
        .kpi-value {
            font-size: 24px;
            font-weight: 800;
            color: var(--puklla-verde);
            margin: 4px 0;
        }
        .kpi-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--ink-muted);
        }

        /* Geographic Bars */
        .geo-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }
        .geo-label { width: 140px; font-weight: 700; font-size: 12px; color: var(--al-texto, #374151); }
        .geo-track { flex: 1; background: var(--al-fondo-2, #E5E7EB); height: 16px; border-radius: 8px; overflow: hidden; }
        .geo-fill { background: var(--puklla-verde); height: 100%; border-radius: 8px; }
        .geo-count { width: 45px; text-align: right; font-weight: 800; font-size: 13px; color: var(--ink); }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            border: 0;
            text-decoration: none;
        }
        .btn-verde { background: var(--puklla-verde); color: #FFF; }
        .btn-granate { background: var(--puklla-granate); color: #FFF; }
        .btn-outline { background: transparent; border: 1px solid var(--border-line); color: var(--ink); }

}</style>
<div class="seguimiento-panel">
<x-seguimiento.encabezado seccion="campanas" :titulo="'Territorio de la campaña · ' . $campana->nombre"
    subtitulo="Conocimiento geográfico antes y después de la campaña: datos confirmados, mudanzas y datos completados.">
    <a href="{{ route('seguimiento.campanas.monitoreo', ['campanaId' => $campana->id]) }}" class="al-btn al-btn-claro"><i class="fas fa-chart-line"></i> Volver al monitoreo</a>
</x-seguimiento.encabezado>
@include('seguimiento_egresados.partials.grupo_formacion')
<div id="app-layout">
    <!-- Sidebar -->


    <!-- Main Workspace -->
    <div class="main-content">
        <div class="container">
            <!-- Privacidad Estadística y UBIGEO Notice -->
            <div style="background: var(--al-ok-f, #F0FDF4); border: 1px solid var(--al-ok-f, #BBF7D0); padding: 12px 18px; border-radius: 8px; color: var(--al-ok, #166534); font-size: 13px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-shield-alt fa-lg"></i>
                <span>
                    <strong>Criterio de Privacidad Institucional:</strong> Las representaciones territoriales se agregan por Departamento, Provincia y Distrito con codificación oficial UBIGEO. No se exponen coordenadas exactas ni direcciones domiciliarias privadas.
                </span>
            </div>

            <!-- Comparación Antes y Después -->
            <div class="comparison-grid">
                <!-- Estado Previo (Basal) -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-history text-secondary"></i>
                            <span>Estado Basal Previo a la Campaña</span>
                        </h2>
                        <span style="background: var(--al-fondo-2, #F3F4F6); padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 700; color: var(--al-texto, #374151);">
                            Padrón: {{ $metricasTerritoriales['total_padron'] }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="kpi-card">
                            <div class="kpi-label">Residencia Previa Registrada</div>
                            <div class="kpi-value" style="color: var(--al-info, #2563EB);">
                                {{ $metricasTerritoriales['basal']['residencia_conocida'] }}
                            </div>
                            <div style="font-size: 12px; color: var(--al-suave, #718096);">
                                Cobertura basal: <strong>{{ round(($metricasTerritoriales['basal']['residencia_conocida'] / $metricasTerritoriales['total_padron']) * 100, 1) }}%</strong>
                            </div>
                        </div>

                        <div class="kpi-card">
                            <div class="kpi-label">Residencia Previa Desconocida</div>
                            <div class="kpi-value" style="color: var(--al-warn, #D97706);">
                                {{ $metricasTerritoriales['basal']['residencia_desconocida'] }}
                            </div>
                            <div style="font-size: 12px; color: var(--al-suave, #718096);">
                                Casos sin departamento/provincia en ficha histórica
                            </div>
                        </div>

                        <div class="kpi-card">
                            <div class="kpi-label">Lugar de Trabajo Previo Conocido</div>
                            <div class="kpi-value" style="color: var(--al-ok, #059669);">
                                {{ $metricasTerritoriales['basal']['trabajo_conocido'] }}
                            </div>
                            <div style="font-size: 12px; color: var(--al-suave, #718096);">
                                Con institución empleadora y ubicación declarada
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Estado Posterior (Actualizaciones en Campaña) -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-sync-alt text-success"></i>
                            <span>Actualizaciones Territoriales en la Campaña</span>
                        </h2>
                        <span style="background: var(--al-ok-f, #DEF7EC); padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 700; color: var(--al-ok, #03543F);">
                            Campaña: {{ $campana->codigo }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="kpi-card">
                            <div class="kpi-label">Residencia Confirmada Sin Cambios</div>
                            <div class="kpi-value" style="color: var(--al-ok, #10B981);">
                                {{ $metricasTerritoriales['actualizado']['residencia_confirmada'] }}
                            </div>
                            <div style="font-size: 12px; color: var(--al-suave, #718096);">
                                Ratificaron su residencia institucional vigente
                            </div>
                        </div>

                        <div class="kpi-card">
                            <div class="kpi-label">Residencia Registrada Por Primera Vez</div>
                            <div class="kpi-value" style="color: var(--al-ok, #047857);">
                                {{ $metricasTerritoriales['actualizado']['residencia_primera_vez'] }}
                            </div>
                            <div style="font-size: 12px; color: var(--al-suave, #718096);">
                                Casos que carecían de datos y fueron completados
                            </div>
                        </div>

                        <div class="kpi-card">
                            <div class="kpi-label">Residencia Modificada (Mudanzas Confirmadas)</div>
                            <div class="kpi-value" style="color: #6366F1;">
                                {{ $metricasTerritoriales['actualizado']['residencia_modificada'] }}
                            </div>
                            <div style="font-size: 12px; color: var(--al-suave, #718096);">
                                Cambio efectivo de domicilio respecto al registro previo
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Distribución Geográfica Agregada -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-map-signs text-warning"></i>
                        <span>Distribución Territorial por Provincias de la Región Cusco</span>
                    </h2>
                    <span style="background: var(--al-warn-f, #FEF3C7); padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 700; color: var(--al-warn, #854D0E);">
                        Ámbito Regional Principal
                    </span>
                </div>
                <div class="card-body">
                    <p style="font-size: 13px; color: var(--al-suave, #6B7280); margin-bottom: 16px;">
                        Concentración de egresados según provincia de residencia declarada o asignada en el padrón:
                    </p>

                    @php
                        $maxProv = max($metricasTerritoriales['distribucion_provincias_cusco'] ?: [1]);
                    @endphp

                    @foreach ($metricasTerritoriales['distribucion_provincias_cusco'] as $provincia => $cantidad)
                        <div class="geo-bar">
                            <div class="geo-label">{{ $provincia }}</div>
                            <div class="geo-track">
                                <div class="geo-fill" style="width: {{ round(($cantidad / $maxProv) * 100) }}%;"></div>
                            </div>
                            <div class="geo-count">{{ $cantidad }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Distribución por Departamentos del Perú -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-flag text-danger"></i>
                        <span>Presencia de Egresados por Departamento</span>
                    </h2>
                </div>
                <div class="card-body">
                    @php
                        $maxDep = max($metricasTerritoriales['distribucion_departamentos'] ?: [1]);
                    @endphp

                    @foreach ($metricasTerritoriales['distribucion_departamentos'] as $departamento => $cantidad)
                        <div class="geo-bar">
                            <div class="geo-label">{{ $departamento }}</div>
                            <div class="geo-track">
                                <div class="geo-fill" style="width: {{ round(($cantidad / $maxDep) * 100) }}%; background: var(--puklla-granate);"></div>
                            </div>
                            <div class="geo-count">{{ $cantidad }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
@push('scripts')

@endpush
