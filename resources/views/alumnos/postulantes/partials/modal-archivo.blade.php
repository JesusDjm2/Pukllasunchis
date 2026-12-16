{{-- Modal visor de archivos adjuntos sin salir de la vista --}}
<div class="modal fade" id="modalVisorArchivo" tabindex="-1" role="dialog" aria-labelledby="visorArchivoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius:14px; overflow:hidden;">
            <div class="modal-header" style="background: var(--al-petroleo-2, #253449); color:#fff;">
                <h5 class="modal-title font-weight-bold d-flex align-items-center" id="visorArchivoTitulo" style="font-size:1rem;">
                    <i class="fas fa-file-alt mr-2 text-warning"></i>
                    <span id="visorArchivoNombre">Documento adjunto</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3 text-center" id="visorArchivoCuerpo" style="background: var(--al-fondo-2, #f5f7fa); min-height: 260px;">
            </div>
            <div class="modal-footer d-flex flex-wrap justify-content-between align-items-center" style="gap:.5rem;">
                <button type="button" class="al-btn al-btn-borde al-btn-sm" data-dismiss="modal">
                    <i class="fas fa-times"></i> Cerrar
                </button>
                <div class="d-flex flex-wrap" style="gap:.5rem;">
                    <a href="#" id="visorBtnDescargar" class="al-btn al-btn-verde al-btn-sm" download>
                        <i class="fas fa-download"></i> Descargar
                    </a>
                    <a href="#" id="visorBtnNuevaVentana" class="al-btn al-btn-petroleo al-btn-sm" target="_blank" rel="noopener">
                        <i class="fas fa-external-link-alt"></i> Abrir en nueva ventana
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function abrirVisorArchivo(url, titulo, rutaOriginal) {
        const nombreEl = document.getElementById('visorArchivoNombre');
        const cuerpoEl = document.getElementById('visorArchivoCuerpo');
        const btnDesc = document.getElementById('visorBtnDescargar');
        const btnNew = document.getElementById('visorBtnNuevaVentana');

        nombreEl.textContent = titulo || 'Documento adjunto';
        btnNew.href = url;
        btnDesc.href = url.indexOf('/admision/') !== -1
            ? (url + (url.indexOf('?') !== -1 ? '&' : '?') + 'download=1')
            : url;

        const ref = (rutaOriginal || url).toLowerCase().split('?')[0];
        const esImagen = /\.(jpe?g|png|gif|webp|bmp)$/i.test(ref);

        cuerpoEl.innerHTML = '';
        if (esImagen) {
            const img = document.createElement('img');
            img.src = url;
            img.alt = titulo || 'Imagen adjunta';
            img.className = 'img-fluid rounded shadow-sm';
            img.style.maxHeight = '72vh';
            img.style.objectFit = 'contain';
            cuerpoEl.appendChild(img);
        } else {
            const iframe = document.createElement('iframe');
            iframe.src = url;
            iframe.style.width = '100%';
            iframe.style.height = '72vh';
            iframe.style.border = '0';
            iframe.style.borderRadius = '8px';
            iframe.style.background = '#fff';
            cuerpoEl.appendChild(iframe);
        }

        $('#modalVisorArchivo').modal('show');
    }

    document.addEventListener('DOMContentLoaded', function() {
        $('#modalVisorArchivo').on('hidden.bs.modal', function() {
            const cuerpoEl = document.getElementById('visorArchivoCuerpo');
            if (cuerpoEl) cuerpoEl.innerHTML = '';
        });
    });
</script>
