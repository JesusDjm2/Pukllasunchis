/**
 * Novedades y Comunicados — EESPP Pukllasunchis
 * Visor modal unificado (PDF / Imagen) y filtrado rápido en cliente.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('pkComunicadoModal');
        const modalTitle = document.getElementById('pkNovModalTitle');
        const modalDate = document.getElementById('pkNovModalDate');
        const modalType = document.getElementById('pkNovModalType');
        const modalDesc = document.getElementById('pkNovModalDesc');
        const modalStage = document.getElementById('pkNovModalStage');
        const btnNewTab = document.getElementById('pkNovBtnNewTab');
        const btnDownload = document.getElementById('pkNovBtnDownload');

        function openComunicadoModal(trigger) {
            if (!modalEl || !trigger) return;

            const title = trigger.dataset.title || 'Comunicado';
            const date = trigger.dataset.date || '';
            const desc = trigger.dataset.desc || '';
            const tipo = trigger.dataset.type || 'pdf';
            const url = trigger.dataset.url || '#';
            const filename = trigger.dataset.filename || 'comunicado';

            if (modalTitle) modalTitle.textContent = title;
            if (modalDate) modalDate.innerHTML = date ? '<i class="fa fa-calendar"></i> ' + escapeHtml(date) : '';
            if (modalType) modalType.textContent = tipo === 'pdf' ? 'Documento PDF' : 'Imagen';

            if (modalDesc) {
                if (desc.trim() !== '') {
                    modalDesc.textContent = desc;
                    modalDesc.style.display = 'block';
                } else {
                    modalDesc.textContent = '';
                    modalDesc.style.display = 'none';
                }
            }

            if (btnNewTab) btnNewTab.href = url;
            if (btnDownload) {
                btnDownload.href = url;
                btnDownload.setAttribute('download', filename);
            }

            if (modalStage) {
                modalStage.innerHTML = '';
                if (tipo === 'pdf') {
                    const iframe = document.createElement('iframe');
                    iframe.className = 'pk-nov-modal-iframe';
                    iframe.src = url + '#view=FitH';
                    iframe.title = title;
                    modalStage.appendChild(iframe);
                } else {
                    const img = document.createElement('img');
                    img.className = 'pk-nov-modal-img';
                    img.src = url;
                    img.alt = title;
                    modalStage.appendChild(img);
                }
            }

            if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
                window.jQuery(modalEl).modal('show');
            }
        }

        function clearModalStage() {
            if (modalStage) {
                modalStage.innerHTML = '';
            }
        }

        if (modalEl && window.jQuery) {
            window.jQuery(modalEl).on('hidden.bs.modal', clearModalStage);
        }

        // Click o teclado en tarjetas (ignorando clicks en botones de acción rápida)
        document.querySelectorAll('.pk-nov-card').forEach(function (card) {
            card.addEventListener('click', function (e) {
                if (e.target.closest('.pk-nov-quick-actions')) return;
                e.preventDefault();
                openComunicadoModal(card);
            });

            card.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    if (e.target.closest('.pk-nov-quick-actions')) return;
                    e.preventDefault();
                    openComunicadoModal(card);
                }
            });
        });

        // Filtro rápido en cliente (búsqueda + tipo)
        const searchInput = document.getElementById('pkNovSearch');
        const typeChips = document.querySelectorAll('.pk-nov-chip');
        const items = document.querySelectorAll('.pk-nov-item');
        const visibleCountEl = document.getElementById('pkNovVisibleCount');
        const emptyClientEl = document.getElementById('pkNovEmptyFilter');
        let activeType = 'all';

        function applyClientFilters() {
            const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            let visibleTotal = 0;

            items.forEach(function (item) {
                const text = (item.dataset.search || '').toLowerCase();
                const itemType = item.dataset.type || 'pdf';
                const matchesSearch = q === '' || text.indexOf(q) !== -1;
                const matchesType = activeType === 'all' || itemType === activeType;
                const show = matchesSearch && matchesType;

                item.style.display = show ? '' : 'none';
                if (show) visibleTotal++;
            });

            // Ocultar meses y años que queden sin elementos visibles
            document.querySelectorAll('.pk-nov-month-block').forEach(function (monthBlock) {
                const hasVisible = Array.from(monthBlock.querySelectorAll('.pk-nov-item'))
                    .some(function (el) { return el.style.display !== 'none'; });
                monthBlock.style.display = hasVisible ? '' : 'none';
            });

            document.querySelectorAll('.pk-nov-year-block').forEach(function (yearBlock) {
                const hasVisible = Array.from(yearBlock.querySelectorAll('.pk-nov-item'))
                    .some(function (el) { return el.style.display !== 'none'; });
                yearBlock.style.display = hasVisible ? '' : 'none';
            });

            if (visibleCountEl) visibleCountEl.textContent = String(visibleTotal);
            if (emptyClientEl) emptyClientEl.style.display = visibleTotal === 0 && items.length > 0 ? 'block' : 'none';
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyClientFilters);
        }

        typeChips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                typeChips.forEach(function (c) { c.classList.remove('is-active'); });
                chip.classList.add('is-active');
                activeType = chip.dataset.filterType || 'all';
                applyClientFilters();
            });
        });

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }
    });
})();
