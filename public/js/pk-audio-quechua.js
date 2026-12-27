/**
 * Reproductor de Audio en Quechua — EESPP Pukllasunchis
 * Inicializa todos los contenedores [data-pk-audio-player] de forma independiente.
 */
(function () {
    'use strict';

    const SPEEDS = [0.75, 1, 1.25, 1.5];

    function formatTime(seconds) {
        if (!Number.isFinite(seconds) || seconds < 0) return '0:00';
        const mins = Math.floor(seconds / 60);
        const secs = Math.floor(seconds % 60);
        return mins + ':' + (secs < 10 ? '0' : '') + secs;
    }

    function initPlayer(card) {
        if (card.dataset.pkAqInit === '1') return;
        card.dataset.pkAqInit = '1';

        const audio = card.querySelector('.pk-aq-native');
        const playBtn = card.querySelector('.pk-aq-play');
        const playIcon = playBtn ? playBtn.querySelector('i') : null;
        const backBtn = card.querySelector('[data-action="back"]');
        const fwdBtn = card.querySelector('[data-action="forward"]');
        const progressWrap = card.querySelector('.pk-aq-progress-wrap');
        const fill = card.querySelector('.pk-aq-progress-fill');
        const thumb = card.querySelector('.pk-aq-progress-thumb');
        const bufferedBar = card.querySelector('.pk-aq-progress-buffered');
        const curEl = card.querySelector('.pk-aq-cur');
        const durEl = card.querySelector('.pk-aq-dur');
        const speedBtn = card.querySelector('.pk-aq-speed');
        const muteBtn = card.querySelector('.pk-aq-mute');
        const muteIcon = muteBtn ? muteBtn.querySelector('i') : null;
        const volumeInput = card.querySelector('.pk-aq-volume');
        const statusEl = card.querySelector('.pk-aq-status');

        if (!audio || !playBtn || !progressWrap) return;

        let speedIndex = 1; // 1x por defecto
        let isDragging = false;

        function setPlayingUI(playing) {
            card.classList.toggle('is-playing', playing);
            playBtn.setAttribute('aria-label', playing ? 'Pausar audio' : 'Reproducir audio');
            if (playIcon) {
                playIcon.className = playing ? 'fas fa-pause' : 'fas fa-play';
            }
        }

        function updateProgressUI(time, duration) {
            const pct = duration > 0 ? Math.min(100, Math.max(0, (time / duration) * 100)) : 0;
            if (fill) fill.style.width = pct + '%';
            if (thumb) thumb.style.left = pct + '%';
            if (curEl) curEl.textContent = formatTime(time);
            progressWrap.setAttribute('aria-valuenow', String(Math.round(pct)));
        }

        function updateVolumeUI() {
            const muted = audio.muted || audio.volume === 0;
            if (muteIcon) {
                if (muted) {
                    muteIcon.className = 'fas fa-volume-mute';
                } else if (audio.volume < 0.5) {
                    muteIcon.className = 'fas fa-volume-down';
                } else {
                    muteIcon.className = 'fas fa-volume-up';
                }
            }
            if (muteBtn) {
                muteBtn.setAttribute('aria-label', muted ? 'Activar sonido' : 'Silenciar');
            }
            if (volumeInput) {
                volumeInput.value = muted ? '0' : String(audio.volume);
            }
        }

        function pauseOtherPlayers() {
            document.querySelectorAll('.pk-aq-native').forEach(function (other) {
                if (other !== audio && !other.paused) {
                    other.pause();
                }
            });
        }

        playBtn.addEventListener('click', function () {
            if (statusEl) statusEl.classList.remove('is-visible');
            if (audio.paused) {
                pauseOtherPlayers();
                const playPromise = audio.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(function () {
                        setPlayingUI(false);
                    });
                }
            } else {
                audio.pause();
            }
        });

        if (backBtn) {
            backBtn.addEventListener('click', function () {
                audio.currentTime = Math.max(0, (audio.currentTime || 0) - 10);
            });
        }

        if (fwdBtn) {
            fwdBtn.addEventListener('click', function () {
                const dur = Number.isFinite(audio.duration) ? audio.duration : (audio.currentTime + 10);
                audio.currentTime = Math.min(dur, (audio.currentTime || 0) + 10);
            });
        }

        if (speedBtn) {
            speedBtn.addEventListener('click', function () {
                speedIndex = (speedIndex + 1) % SPEEDS.length;
                const rate = SPEEDS[speedIndex];
                audio.playbackRate = rate;
                speedBtn.textContent = rate + '×';
            });
        }

        if (muteBtn) {
            muteBtn.addEventListener('click', function () {
                audio.muted = !audio.muted;
                if (!audio.muted && audio.volume === 0) {
                    audio.volume = 0.8;
                }
                updateVolumeUI();
            });
        }

        if (volumeInput) {
            volumeInput.addEventListener('input', function () {
                const val = parseFloat(volumeInput.value);
                audio.volume = Number.isFinite(val) ? val : 1;
                audio.muted = audio.volume === 0;
                updateVolumeUI();
            });
        }

        function seekFromClientX(clientX) {
            const rect = progressWrap.getBoundingClientRect();
            if (!rect.width || !Number.isFinite(audio.duration) || audio.duration <= 0) return;
            const ratio = Math.min(1, Math.max(0, (clientX - rect.left) / rect.width));
            const targetTime = ratio * audio.duration;
            audio.currentTime = targetTime;
            updateProgressUI(targetTime, audio.duration);
        }

        progressWrap.addEventListener('pointerdown', function (e) {
            isDragging = true;
            progressWrap.classList.add('is-dragging');
            if (progressWrap.setPointerCapture) {
                progressWrap.setPointerCapture(e.pointerId);
            }
            seekFromClientX(e.clientX);
        });

        progressWrap.addEventListener('pointermove', function (e) {
            if (!isDragging) return;
            seekFromClientX(e.clientX);
        });

        function stopDragging() {
            if (!isDragging) return;
            isDragging = false;
            progressWrap.classList.remove('is-dragging');
        }

        progressWrap.addEventListener('pointerup', stopDragging);
        progressWrap.addEventListener('pointercancel', stopDragging);

        progressWrap.addEventListener('keydown', function (e) {
            if (!Number.isFinite(audio.duration) || audio.duration <= 0) return;
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                audio.currentTime = Math.min(audio.duration, audio.currentTime + 5);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                audio.currentTime = Math.max(0, audio.currentTime - 5);
            } else if (e.key === ' ' || e.key === 'Enter') {
                e.preventDefault();
                playBtn.click();
            }
        });

        audio.addEventListener('loadedmetadata', function () {
            if (durEl) durEl.textContent = formatTime(audio.duration);
        });

        audio.addEventListener('durationchange', function () {
            if (durEl && Number.isFinite(audio.duration)) {
                durEl.textContent = formatTime(audio.duration);
            }
        });

        audio.addEventListener('progress', function () {
            if (!bufferedBar || !Number.isFinite(audio.duration) || audio.duration <= 0) return;
            if (audio.buffered.length > 0) {
                const end = audio.buffered.end(audio.buffered.length - 1);
                bufferedBar.style.width = Math.min(100, (end / audio.duration) * 100) + '%';
            }
        });

        audio.addEventListener('timeupdate', function () {
            if (isDragging) return;
            updateProgressUI(audio.currentTime, audio.duration);
        });

        audio.addEventListener('play', function () { setPlayingUI(true); });
        audio.addEventListener('pause', function () { setPlayingUI(false); });
        audio.addEventListener('ended', function () {
            setPlayingUI(false);
            updateProgressUI(0, audio.duration);
        });

        audio.addEventListener('error', function () {
            setPlayingUI(false);
            if (statusEl) {
                statusEl.textContent = 'No se pudo cargar el audio en este momento. Intenta recargar la página o descargarlo.';
                statusEl.classList.add('is-visible');
            }
        });

        updateVolumeUI();
    }

    function initAll() {
        document.querySelectorAll('[data-pk-audio-player]').forEach(initPlayer);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
