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
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-language"></i></span>
        <div>
            <h2>Progreso en Lengua Indígena</h2>
            <p>Ruta de cursos extracurriculares de Lengua Indígena u Originaria (Ciclos II, IV y VI).</p>
        </div>
        <div class="al-card-cab-extra">
            <span class="al-badge {{ $aprobados === $total && $total > 0 ? 'is-ok' : 'is-info' }}">
                {{ $aprobados }} de {{ $total }} {{ $aprobados === 1 ? 'aprobado' : 'aprobados' }} · {{ $porcentaje }}%
            </span>
        </div>
    </div>

    <div class="al-card-cuerpo pt-2">
        <div class="al-li-bar" role="progressbar" aria-valuenow="{{ $porcentaje }}" aria-valuemin="0" aria-valuemax="100" aria-label="Porcentaje de cursos de Lengua Indígena aprobados">
            <div class="al-li-bar-fill" style="width: {{ $porcentaje }}%;"></div>
        </div>

        <div class="al-li-grid">
            @foreach ($items as $item)
                @php
                    $icono = $iconos[$item->estado] ?? 'fa-circle';
                @endphp
                <article class="al-li-step is-{{ $item->tono }}">
                    <div class="al-li-step-top">
                        <span class="al-li-ciclo">Ciclo {{ $item->ciclo_nombre }}</span>
                        <span class="al-badge is-{{ $item->tono }}">
                            <i class="fas {{ $icono }} mr-1"></i>{{ $item->etiqueta }}
                        </span>
                    </div>

                    <div class="al-li-nombre">{{ $item->curso->nombre }}</div>

                    <div class="al-li-meta">
                        @if ($item->nota !== null)
                            <span class="al-li-nota">
                                Nota: <strong>{{ $item->nota }}</strong>
                                @if ($item->nivel_logro)
                                    <span>({{ $item->nivel_logro }})</span>
                                @endif
                            </span>
                            <span class="al-li-sep">·</span>
                        @endif
                        <span>{{ $item->detalle }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<style>
    .al-li-bar {
        height: 8px;
        border-radius: 999px;
        background: var(--al-fondo-2);
        border: 1px solid var(--al-borde);
        overflow: hidden;
        margin-bottom: 1rem;
    }
    .al-li-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--al-petroleo) 0%, var(--al-ok) 100%);
        transition: width .35s ease;
    }
    .al-li-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .85rem;
    }
    @media (max-width: 991.98px) {
        .al-li-grid { grid-template-columns: 1fr; }
    }
    .al-li-step {
        background: var(--al-fondo-2);
        border: 1px solid var(--al-borde);
        border-left-width: 4px;
        border-radius: 12px;
        padding: .85rem 1rem;
        display: flex;
        flex-direction: column;
        gap: .4rem;
    }
    .al-li-step.is-ok    { border-left-color: var(--al-ok); }
    .al-li-step.is-info  { border-left-color: var(--al-info); }
    .al-li-step.is-warn  { border-left-color: var(--al-warn); }
    .al-li-step.is-mal   { border-left-color: var(--al-mal); }
    .al-li-step.is-muted { border-left-color: var(--al-suave); }
    .al-li-step-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        flex-wrap: wrap;
    }
    .al-li-ciclo {
        font-size: .72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--al-suave);
    }
    .al-li-nombre {
        font-size: .92rem;
        font-weight: 700;
        color: var(--al-texto);
        line-height: 1.3;
    }
    .al-li-meta {
        font-size: .78rem;
        color: var(--al-suave);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .3rem;
        margin-top: auto;
    }
    .al-li-nota strong {
        color: var(--al-texto);
    }
</style>
