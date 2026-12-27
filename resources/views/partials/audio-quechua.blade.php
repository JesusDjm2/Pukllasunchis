@php
    $audioSrc = $src ?? '';
    $audioTitle = $titulo ?? 'Audio informativo en Quechua';
    $audioDesc = $descripcion ?? 'Escucha la información en lengua quechua (Runasimi).';
    $audioBadge = $etiqueta ?? 'Runasimipi · Audio en Quechua';
    $downloadName = $descarga ?? basename(parse_url($audioSrc, PHP_URL_PATH) ?: 'audio-quechua.mp3');
@endphp

@once
    <link rel="stylesheet" href="{{ asset('css/pk-audio-quechua.css') }}?v=1">
@endonce

<section class="pk-aq-card" data-pk-audio-player aria-label="{{ $audioTitle }}">
    <div class="pk-aq-header">
        <div class="pk-aq-meta">
            <span class="pk-aq-badge">
                <span class="pk-aq-eq" aria-hidden="true"><span></span><span></span><span></span></span>
                {{ $audioBadge }}
            </span>
            <h4 class="pk-aq-title">{{ $audioTitle }}</h4>
            <p class="pk-aq-desc">{{ $audioDesc }}</p>
        </div>
    </div>

    <div class="pk-aq-controls">
        <button type="button" class="pk-aq-btn pk-aq-play" aria-label="Reproducir audio" title="Reproducir / Pausar">
            <i class="fas fa-play" aria-hidden="true"></i>
        </button>

        <button type="button" class="pk-aq-btn pk-aq-skip" data-action="back" aria-label="Retroceder 10 segundos" title="Retroceder 10 segundos">
            <i class="fas fa-undo-alt" aria-hidden="true"></i><span>10</span>
        </button>

        <button type="button" class="pk-aq-btn pk-aq-skip" data-action="forward" aria-label="Adelantar 10 segundos" title="Adelantar 10 segundos">
            <span>10</span><i class="fas fa-redo-alt" aria-hidden="true"></i>
        </button>

        <div class="pk-aq-timeline">
            <div class="pk-aq-progress-wrap" role="slider" tabindex="0" aria-label="Progreso del audio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <div class="pk-aq-progress-track">
                    <div class="pk-aq-progress-buffered"></div>
                    <div class="pk-aq-progress-fill"></div>
                </div>
                <div class="pk-aq-progress-thumb"></div>
            </div>
            <div class="pk-aq-times">
                <span class="pk-aq-cur">0:00</span>
                <span class="pk-aq-dur">0:00</span>
            </div>
        </div>

        <div class="pk-aq-extras">
            <button type="button" class="pk-aq-btn pk-aq-speed" title="Velocidad de reproducción" aria-label="Cambiar velocidad de reproducción">1×</button>

            <div class="pk-aq-volume-box">
                <button type="button" class="pk-aq-btn pk-aq-mute" aria-label="Silenciar" title="Silenciar / Activar sonido">
                    <i class="fas fa-volume-up" aria-hidden="true"></i>
                </button>
                <input type="range" class="pk-aq-volume" min="0" max="1" step="0.05" value="1" aria-label="Control de volumen">
            </div>

            <a href="{{ $audioSrc }}" download="{{ $downloadName }}" class="pk-aq-btn pk-aq-download" aria-label="Descargar audio en MP3" title="Descargar audio">
                <i class="fas fa-download" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    <p class="pk-aq-status" role="status" aria-live="polite"></p>

    <audio class="pk-aq-native" preload="metadata" src="{{ $audioSrc }}"></audio>
</section>

@once
    <script src="{{ asset('js/pk-audio-quechua.js') }}?v=1" defer></script>
@endonce
