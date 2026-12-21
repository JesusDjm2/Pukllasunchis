{{-- Progreso en cursos de Lengua Indígena u Originaria (FID — Programa Inicial).
     Espera $progreso (array retornado por App\Services\Alumno\ProgresoLenguaIndigena::para()). --}}
@php
    $items = $progreso['items'] ?? collect();
    $total = $progreso['total'] ?? 0;
    $aprobados = $progreso['aprobados'] ?? 0;
    $porcentaje = $progreso['porcentaje'] ?? 0;
    $iconos = [
        'aprobado' => 'fa-check-circle',
        'en_curso' => 'fa-spinner',
        'desaprobado' => 'fa-exclamation-circle',
        'pendiente' => 'fa-clock',
        'por_cursar' => 'fa-hourglass-half',
    ];
@endphp

<section class="al-card al-li-card" aria-label="Progreso en Lengua Indígena">
    <div class="al-card-cab al-li-cab">
        <span class="al-card-cab-icono al-li-icono"><i class="fas fa-language"></i></span>
        <div>
            <span class="al-li-kicker"><i class="fas fa-award mr-1"></i>Ruta extracurricular · Quechua</span>
            <h2>Progreso en Lengua Indígena</h2>
            <p>Seguimiento obligatorio de Lengua Indígena u Originaria en los Ciclos II, IV y VI.</p>
        </div>
        <div class="al-card-cab-extra">
            <span class="al-li-resumen-pill {{ $aprobados === $total && $total > 0 ? 'is-ok' : 'is-info' }}">
                <i class="fas {{ $aprobados === $total && $total > 0 ? 'fa-trophy' : 'fa-chart-line' }} mr-1"></i>
                {{ $aprobados }} de {{ $total }} {{ $aprobados === 1 ? 'aprobado' : 'aprobados' }} · {{ $porcentaje }}%
            </span>
        </div>
    </div>

    <div class="al-card-cuerpo pt-2">
        <div class="al-li-bar-head">
            <span>Avance de la ruta</span>
            <strong>{{ $porcentaje }}% completado</strong>
        </div>
        <div class="al-li-bar" role="progressbar" aria-valuenow="{{ $porcentaje }}" aria-valuemin="0" aria-valuemax="100" aria-label="Porcentaje de cursos de Lengua Indígena aprobados">
            <div class="al-li-bar-fill" style="width: {{ $porcentaje }}%;"></div>
        </div>

        <div class="al-li-grid">
            @foreach ($items as $idx => $item)
                @php
                    $icono = $iconos[$item->estado] ?? 'fa-circle';
                    $numPaso = $idx + 1;
                @endphp
                <article class="al-li-step is-{{ $item->tono }}">
                    <div class="al-li-step-top">
                        <span class="al-li-ciclo">
                            <span class="al-li-num">
                                @if ($item->estado === 'aprobado')
                                    <i class="fas fa-check"></i>
                                @else
                                    {{ $numPaso }}
                                @endif
                            </span>
                            Ciclo {{ $item->ciclo_nombre }}
                        </span>
                        <span class="al-badge is-{{ $item->tono }}">
                            <i class="fas {{ $icono }} mr-1"></i>{{ $item->etiqueta }}
                        </span>
                    </div>

                    <div class="al-li-nombre">{{ $item->curso->nombre }}</div>

                    <div class="al-li-meta">
                        @if ($item->nota !== null)
                            <span class="al-li-nota-pill">
                                Nota: <strong>{{ $item->nota }}</strong>
                                @if ($item->nivel_logro)
                                    <span class="al-li-logro">· {{ $item->nivel_logro }}</span>
                                @endif
                            </span>
                        @endif
                        <span class="al-li-detalle">{{ $item->detalle }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<style>
    .al-li-card {
        border-top: 3px solid #d97706 !important;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
    }
    .al-li-cab {
        background: linear-gradient(135deg, rgba(217, 119, 6, .08) 0%, rgba(15, 118, 110, .05) 100%);
        border-bottom: 1px solid var(--al-borde);
    }
    .al-li-icono {
        background: linear-gradient(135deg, #d97706, #b45309) !important;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(217, 119, 6, .28);
    }
    .al-li-kicker {
        display: inline-block;
        font-size: .68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: #b45309;
        background: rgba(217, 119, 6, .12);
        border: 1px solid rgba(217, 119, 6, .25);
        padding: .12rem .5rem;
        border-radius: 999px;
        margin-bottom: .3rem;
    }
    .al-li-resumen-pill {
        display: inline-flex;
        align-items: center;
        font-size: .8rem;
        font-weight: 700;
        padding: .35rem .75rem;
        border-radius: 999px;
    }
    .al-li-resumen-pill.is-info {
        background: rgba(37, 99, 235, .1);
        color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, .25);
    }
    .al-li-resumen-pill.is-ok {
        background: rgba(16, 185, 129, .14);
        color: #047857;
        border: 1px solid rgba(16, 185, 129, .3);
    }
    .al-li-bar-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: .76rem;
        color: var(--al-suave);
        margin-bottom: .35rem;
    }
    .al-li-bar-head strong {
        color: var(--al-texto);
        font-weight: 700;
    }
    .al-li-bar {
        height: 10px;
        border-radius: 999px;
        background: var(--al-fondo-2);
        border: 1px solid var(--al-borde);
        overflow: hidden;
        margin-bottom: 1.05rem;
    }
    .al-li-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #d97706 0%, #0d9488 55%, #16a34a 100%);
        transition: width .35s ease;
    }
    .al-li-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .9rem;
    }
    @media (max-width: 991.98px) {
        .al-li-grid { grid-template-columns: 1fr; }
    }
    .al-li-step {
        background: var(--al-fondo-2);
        border: 1px solid var(--al-borde);
        border-left-width: 4px;
        border-radius: 12px;
        padding: .95rem 1.05rem;
        display: flex;
        flex-direction: column;
        gap: .5rem;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .al-li-step:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, .05);
    }
    .al-li-step.is-ok    { border-left-color: var(--al-ok); border-color: rgba(16, 185, 129, .28); border-left-width: 4px; background: rgba(16, 185, 129, .05); }
    .al-li-step.is-info  { border-left-color: var(--al-info); border-color: rgba(59, 130, 246, .28); border-left-width: 4px; background: rgba(59, 130, 246, .06); }
    .al-li-step.is-warn  { border-left-color: var(--al-warn); border-color: rgba(245, 158, 11, .3); border-left-width: 4px; background: rgba(245, 158, 11, .06); }
    .al-li-step.is-mal   { border-left-color: var(--al-mal); border-color: rgba(239, 68, 68, .28); border-left-width: 4px; background: rgba(239, 68, 68, .05); }
    .al-li-step.is-muted { border-left-color: var(--al-suave); border-style: dashed; opacity: .88; }
    .al-li-step-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        flex-wrap: wrap;
    }
    .al-li-ciclo {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        font-size: .73rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--al-suave);
    }
    .al-li-num {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .68rem;
        font-weight: 800;
        background: var(--al-borde);
        color: var(--al-texto);
    }
    .al-li-step.is-ok .al-li-num { background: var(--al-ok); color: #fff; }
    .al-li-step.is-info .al-li-num { background: var(--al-info); color: #fff; }
    .al-li-step.is-warn .al-li-num { background: var(--al-warn); color: #fff; }
    .al-li-step.is-mal .al-li-num { background: var(--al-mal); color: #fff; }
    .al-li-nombre {
        font-size: .95rem;
        font-weight: 700;
        color: var(--al-texto);
        line-height: 1.32;
    }
    .al-li-meta {
        font-size: .78rem;
        color: var(--al-suave);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem;
        margin-top: auto;
        padding-top: .25rem;
    }
    .al-li-nota-pill {
        display: inline-flex;
        align-items: center;
        gap: .2rem;
        padding: .15rem .5rem;
        border-radius: 6px;
        background: rgba(15, 23, 42, .06);
        color: var(--al-texto);
        font-weight: 600;
    }
    .al-li-logro { color: var(--al-suave); font-weight: 500; }
    .dark-mode .al-li-kicker, .dim-mode .al-li-kicker { color: #fbbf24; background: rgba(251, 191, 36, .14); border-color: rgba(251, 191, 36, .3); }
    .dark-mode .al-li-resumen-pill.is-info, .dim-mode .al-li-resumen-pill.is-info { color: #93c5fd; background: rgba(59, 130, 246, .16); border-color: rgba(59, 130, 246, .35); }
    .dark-mode .al-li-resumen-pill.is-ok, .dim-mode .al-li-resumen-pill.is-ok { color: #6ee7b7; background: rgba(16, 185, 129, .16); border-color: rgba(16, 185, 129, .35); }
    .dark-mode .al-li-nota-pill, .dim-mode .al-li-nota-pill { background: rgba(255, 255, 255, .08); }
</style>
