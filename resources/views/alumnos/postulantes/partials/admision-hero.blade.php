@include('alumnos.partials.ui')

@php
    $seccion = $seccion ?? 'fid'; // 'fid' | 'ppd' | 'convocatorias'
    $kicker = $kicker ?? 'Módulo de Admisión';
    $titulo = $titulo ?? 'Admisión';
    $subtitulo = $subtitulo ?? '';
@endphp

<div class="al-hero">
    <div class="al-hero-fila">
        <div class="al-hero-texto">
            <div class="al-kicker">{{ $kicker }}</div>
            <h1>{{ $titulo }}</h1>
            @if ($subtitulo)
                <p class="al-hero-sub">{{ $subtitulo }}</p>
            @endif
            @if (! empty($chips))
                <div class="al-chips">
                    @foreach ($chips as $chip)
                        <span class="al-chip {{ $chip['clase'] ?? '' }}">
                            @if (! empty($chip['icono']))
                                <i class="fas {{ $chip['icono'] }}"></i>
                            @endif
                            {{ $chip['texto'] }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="al-hero-acciones">
            <a href="{{ route('regulares.index') }}"
               class="al-btn al-btn-sm {{ $seccion === 'fid' ? 'al-btn-oro' : 'al-btn-claro' }}">
                <i class="fas fa-user-graduate"></i> FID
            </a>
            <a href="{{ route('postulantes.ppd.index') }}"
               class="al-btn al-btn-sm {{ $seccion === 'ppd' ? 'al-btn-oro' : 'al-btn-claro' }}">
                <i class="fas fa-chalkboard-teacher"></i> PPD
            </a>
            <a href="{{ route('admin-fids.index') }}"
               class="al-btn al-btn-sm {{ $seccion === 'convocatorias' ? 'al-btn-oro' : 'al-btn-claro' }}">
                <i class="fas fa-calendar-alt"></i> Convocatorias
            </a>
        </div>
    </div>
</div>
