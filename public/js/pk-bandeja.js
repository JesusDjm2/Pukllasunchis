/*
 * Bandejas de solicitudes de Titulación (tablas .ca-tabla):
 * 1) Un clic en la fila abre/cierra su detalle (.js-ca-revisar).
 * 2) Un clic en cualquier adjunto (.ca-anexos a.ca-anexo) lo abre en un popup visor
 *    en la misma vista (imágenes, PDFs, enlaces o Word/PPT), con botones para abrir
 *    en nueva ventana o descargar.
 */
(function () {
    if (window.__pkBandeja) return;
    window.__pkBandeja = true;

    document.addEventListener('click', function (e) {
        var fila = e.target.closest('.ca-tabla tr.ca-fila');
        if (!fila || e.target.closest('a, button, input, select, textarea, label, summary, details, form')) return;
        if (window.getSelection && String(window.getSelection()).length) return;
        var boton = fila.querySelector('.js-ca-revisar');
        if (boton) boton.click();
    });

    var modal = null;
    function asegurarVisor() {
        if (modal) return modal;
        var style = document.createElement('style');
        style.textContent =
            '.pk-bv-back{position:fixed;inset:0;background:rgba(15,23,42,.62);backdrop-filter:blur(2px);z-index:1090;display:none;align-items:center;justify-content:center;padding:1rem}' +
            '.pk-bv-back.is-open{display:flex}' +
            '.pk-bv-box{background:#fff;color:#0f172a;border-radius:14px;width:min(980px,96vw);height:min(86vh,820px);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.35)}' +
            '.pk-bv-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.75rem 1rem;background:#1b2e43;color:#fff;flex-shrink:0}' +
            '.pk-bv-title{font-size:.95rem;font-weight:700;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' +
            '.pk-bv-acts{display:flex;align-items:center;gap:.45rem;flex-shrink:0}' +
            '.pk-bv-btn{display:inline-flex;align-items:center;gap:.35rem;font-size:.78rem;font-weight:600;padding:.34rem .7rem;border-radius:7px;border:1px solid rgba(255,255,255,.28);background:rgba(255,255,255,.1);color:#fff !important;text-decoration:none !important;cursor:pointer}' +
            '.pk-bv-btn:hover{background:rgba(255,255,255,.22)}' +
            '.pk-bv-btn--pri{background:#2563eb;border-color:#2563eb}' +
            '.pk-bv-btn--pri:hover{background:#1d4ed8}' +
            '.pk-bv-close{background:rgba(255,255,255,.12);border:0;color:#fff;width:30px;height:30px;border-radius:7px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}' +
            '.pk-bv-close:hover{background:rgba(255,255,255,.25)}' +
            '.pk-bv-body{flex:1 1 auto;background:#f1f5f9;display:flex;align-items:center;justify-content:center;overflow:auto;position:relative}' +
            '.pk-bv-body iframe{width:100%;height:100%;border:0;background:#fff}' +
            '.pk-bv-body img{max-width:100%;max-height:100%;object-fit:contain;padding:.75rem;border-radius:6px}' +
            '.pk-bv-msg{text-align:center;padding:2rem;max-width:440px;color:#475569;font-size:.9rem}' +
            '.pk-bv-msg i{display:block;font-size:2.4rem;color:#64748b;margin-bottom:.75rem}' +
            'body.dark-mode .pk-bv-box{background:#0f172a;color:#e2e8f0}' +
            'body.dark-mode .pk-bv-body{background:#1e293b}' +
            'body.dark-mode .pk-bv-msg{color:#cbd5e1}' +
            'body.dim-mode .pk-bv-head{background:#6d2842}';
        document.head.appendChild(style);

        modal = document.createElement('div');
        modal.className = 'pk-bv-back';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.innerHTML =
            '<div class="pk-bv-box">' +
                '<div class="pk-bv-head">' +
                    '<h3 class="pk-bv-title" id="pkBvTitle">Archivo adjunto</h3>' +
                    '<div class="pk-bv-acts">' +
                        '<a href="#" target="_blank" rel="noopener" class="pk-bv-btn" id="pkBvNew"><i class="fas fa-external-link-alt"></i> Nueva ventana</a>' +
                        '<a href="#" download class="pk-bv-btn pk-bv-btn--pri" id="pkBvDown"><i class="fas fa-download"></i> Descargar</a>' +
                        '<button type="button" class="pk-bv-close" id="pkBvClose" aria-label="Cerrar"><i class="fas fa-times"></i></button>' +
                    '</div>' +
                '</div>' +
                '<div class="pk-bv-body" id="pkBvBody"></div>' +
            '</div>';
        document.body.appendChild(modal);

        function cerrar() {
            modal.classList.remove('is-open');
            document.getElementById('pkBvBody').innerHTML = '';
        }
        modal.addEventListener('click', function (e) { if (e.target === modal) cerrar(); });
        document.getElementById('pkBvClose').addEventListener('click', cerrar);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('is-open')) cerrar(); });
        return modal;
    }

    function urlPreviewExterna(url) {
        if (/docs\.google\.com\/(document|spreadsheets|presentation)\/d\//i.test(url)) {
            return url.replace(/\/(edit|view)(\?.*)?$/i, '/preview');
        }
        if (/drive\.google\.com\/file\/d\//i.test(url)) {
            return url.replace(/\/view(\?.*)?$/i, '/preview');
        }
        return url;
    }

    function abrirVisor(url, titulo, esFotoForzada) {
        var m = asegurarVisor();
        var body = document.getElementById('pkBvBody');
        var btnNew = document.getElementById('pkBvNew');
        var btnDown = document.getElementById('pkBvDown');
        document.getElementById('pkBvTitle').textContent = titulo || 'Archivo adjunto';
        btnNew.href = url;

        var esLocal = url.indexOf('/mi-titulacion/') !== -1 || url.indexOf(location.origin) === 0;
        var downUrl = esLocal && url.indexOf('?') === -1 ? url + '?descargar=1' : (esLocal ? url + '&descargar=1' : url);
        btnDown.href = downUrl;
        btnDown.style.display = esLocal ? '' : 'none';

        body.innerHTML = '<div class="pk-bv-msg"><i class="fas fa-circle-notch fa-spin"></i>Cargando vista previa…</div>';
        m.classList.add('is-open');

        if (esFotoForzada) {
            var imgDirecta = document.createElement('img');
            imgDirecta.src = url;
            imgDirecta.alt = titulo || 'Imagen adjunta';
            body.innerHTML = '';
            body.appendChild(imgDirecta);
            return;
        }

        if (!esLocal) {
            if (/drive\.google\.com\/drive\/folders\//i.test(url)) {
                body.innerHTML = '<div class="pk-bv-msg"><i class="fab fa-google-drive"></i><strong>Carpeta de Google Drive</strong><p class="mt-2 mb-3">Las carpetas externas se abren en una nueva pestaña.</p><a href="' + url + '" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt mr-1"></i>Abrir carpeta en nueva ventana</a></div>';
                return;
            }
            var iframe = document.createElement('iframe');
            iframe.src = urlPreviewExterna(url);
            body.innerHTML = '';
            body.appendChild(iframe);
            return;
        }

        fetch(url, { method: 'HEAD', credentials: 'same-origin' })
            .then(function (res) {
                var ct = (res.headers.get('Content-Type') || '').toLowerCase();
                if (ct.indexOf('image/') === 0) {
                    var img = document.createElement('img');
                    img.src = url;
                    img.alt = titulo || 'Imagen adjunta';
                    body.innerHTML = '';
                    body.appendChild(img);
                } else if (ct.indexOf('application/pdf') !== -1) {
                    var iframe = document.createElement('iframe');
                    iframe.src = url;
                    body.innerHTML = '';
                    body.appendChild(iframe);
                } else {
                    body.innerHTML = '<div class="pk-bv-msg"><i class="fas fa-file-alt"></i><strong>Vista previa no disponible para este formato</strong><p class="mt-2 mb-3">Los documentos Word/PowerPoint se descargan para verlos en tu equipo.</p><a href="' + downUrl + '" download class="btn btn-sm btn-primary"><i class="fas fa-download mr-1"></i>Descargar archivo</a></div>';
                }
            })
            .catch(function () {
                var iframe = document.createElement('iframe');
                iframe.src = url;
                body.innerHTML = '';
                body.appendChild(iframe);
            });
    }

    document.addEventListener('click', function (e) {
        var btnCerrar = e.target.closest('[data-dismiss="modal"], [data-bs-dismiss="modal"]');
        if (btnCerrar) {
            var m = btnCerrar.closest('.modal');
            if (m) {
                if (window.bootstrap && window.bootstrap.Modal) {
                    var inst = window.bootstrap.Modal.getInstance(m) || new window.bootstrap.Modal(m);
                    inst.hide();
                } else if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
                    window.jQuery(m).modal('hide');
                }
                setTimeout(function () {
                    if (m.classList.contains('show')) {
                        m.classList.remove('show');
                        m.style.display = 'none';
                        m.setAttribute('aria-hidden', 'true');
                        document.body.classList.remove('modal-open');
                        document.body.style.removeProperty('padding-right');
                        document.querySelectorAll('.modal-backdrop').forEach(function (b) { b.remove(); });
                    }
                }, 150);
            }
        }
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
        var enlace = e.target.closest('.ca-anexos a.ca-anexo, .rt-fotos a.rt-foto, .ca-acciones a[target="_blank"]');
        if (!enlace) return;
        var href = enlace.getAttribute('href');
        if (!href || href === '#') return;
        e.preventDefault();
        var esFoto = enlace.classList.contains('rt-foto') || !!enlace.querySelector('img') || /\.(jpe?g|png|gif|webp)(\?.*)?$/i.test(href);
        abrirVisor(enlace.href, enlace.getAttribute('title') || enlace.textContent.trim(), esFoto);
    });
})();
