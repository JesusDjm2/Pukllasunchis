@php
    $fichaPdfVerUrl = route('alumno.ficha.pdf', ['alumno' => $fichaAlumno->id, 'ver' => 1]);
    $fichaPdfEmbedUrl = $fichaPdfVerUrl . '#toolbar=0&navpanes=0&scrollbar=1&view=FitH';
    $fichaPdfDescargaUrl = route('alumno.ficha.pdf', ['alumno' => $fichaAlumno->id]);
    $fichaModalId = $fichaModalId ?? 'modalFichaMatricula';
@endphp

<style>
    .fm-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 1080;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        background: rgba(15, 23, 42, 0.62);
        backdrop-filter: blur(4px);
    }
    .fm-modal-backdrop.is-open {
        display: flex;
    }
    .fm-modal-dialog {
        width: min(980px, 100%);
        height: min(88dvh, 820px);
        display: flex;
        flex-direction: column;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.35);
        overflow: hidden;
    }
    .fm-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.9rem 1.2rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .fm-modal-title-wrap {
        min-width: 0;
    }
    .fm-modal-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        color: inherit;
        line-height: 1.2;
    }
    .fm-modal-sub {
        margin: 0.15rem 0 0;
        font-size: 0.78rem;
        color: #64748b;
    }
    .fm-modal-close {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 0.15s ease;
    }
    .fm-modal-close:hover {
        background: #e2e8f0;
    }
    .fm-modal-body {
        position: relative;
        flex: 1;
        min-height: 0;
        background: #e2e8f0;
    }
    .fm-modal-loader {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.65rem;
        background: #f1f5f9;
        color: #475569;
        font-size: 0.88rem;
        font-weight: 600;
        z-index: 2;
    }
    .fm-modal-loader.is-hidden {
        display: none;
    }
    .fm-modal-iframe {
        width: 100%;
        height: 100%;
        border: 0;
        display: block;
    }
    .fm-modal-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 0.55rem;
        padding: 0.85rem 1.2rem;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .fm-modal-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        min-height: 40px;
        padding: 0.5rem 1rem;
        border-radius: 10px;
        font-size: 0.86rem;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .fm-modal-btn-ver {
        background: #ffffff;
        color: #b88136;
        border-color: #e7d3b3;
    }
    .fm-modal-btn-ver:hover {
        background: #faf4eb;
        color: #8f6123;
        text-decoration: none;
    }
    .fm-modal-btn-dl {
        background: #b88136;
        color: #ffffff;
    }
    .fm-modal-btn-dl:hover {
        background: #9c6b29;
        color: #ffffff;
        text-decoration: none;
        transform: translateY(-1px);
    }

    /* Temas tenue y oscuro */
    body.dim-mode .fm-modal-dialog {
        background: #252b36;
        color: #e8eef5;
        border-color: #3b4454;
    }
    body.dim-mode .fm-modal-head,
    body.dim-mode .fm-modal-foot {
        background: #1f252f;
        border-color: #3b4454;
    }
    body.dim-mode .fm-modal-sub { color: #94a3b8; }
    body.dim-mode .fm-modal-close {
        background: #2c3442;
        border-color: #3b4454;
        color: #e2e8f0;
    }
    body.dim-mode .fm-modal-loader {
        background: #1f252f;
        color: #cbd5e1;
    }
    body.dim-mode .fm-modal-btn-ver {
        background: #2c3442;
        color: #f3c987;
        border-color: #5a4b34;
    }
    body.dark-mode .fm-modal-dialog {
        background: #111827;
        color: #f1f5f9;
        border-color: #334155;
    }
    body.dark-mode .fm-modal-head,
    body.dark-mode .fm-modal-foot {
        background: #1b2434;
        border-color: #334155;
    }
    body.dark-mode .fm-modal-sub { color: #94a3b8; }
    body.dark-mode .fm-modal-close {
        background: #111827;
        border-color: #334155;
        color: #e2e8f0;
    }
    body.dark-mode .fm-modal-loader {
        background: #0f172a;
        color: #cbd5e1;
    }
    body.dark-mode .fm-modal-btn-ver {
        background: #111827;
        color: #f3c987;
        border-color: #59472e;
    }
</style>

<div class="fm-modal-backdrop"
     id="{{ $fichaModalId }}"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $fichaModalId }}-title"
     data-pdf-url="{{ $fichaPdfEmbedUrl }}">
    <div class="fm-modal-dialog">
        <div class="fm-modal-head">
            <div class="fm-modal-title-wrap">
                <h2 class="fm-modal-title" id="{{ $fichaModalId }}-title">
                    <i class="fas fa-file-pdf mr-1" style="color:#b88136" aria-hidden="true"></i>
                    Ficha de Matrícula
                </h2>
                <p class="fm-modal-sub">{{ $fichaAlumno->apellidos }}, {{ $fichaAlumno->nombres }} · DNI {{ $fichaAlumno->dni }}</p>
            </div>
            <button type="button" class="fm-modal-close" data-close-ficha-modal aria-label="Cerrar ventana">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div class="fm-modal-body">
            <div class="fm-modal-loader" data-ficha-loader>
                <i class="fas fa-spinner fa-spin fa-2x" style="color:#b88136" aria-hidden="true"></i>
                <span>Generando vista previa del PDF...</span>
            </div>
            <iframe class="fm-modal-iframe" data-ficha-iframe title="Vista previa de Ficha de Matrícula"></iframe>
        </div>
        <div class="fm-modal-foot">
            <a href="{{ $fichaPdfVerUrl }}" target="_blank" rel="noopener" class="fm-modal-btn fm-modal-btn-ver">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i> Ver PDF en nueva pestaña
            </a>
            <a href="{{ $fichaPdfDescargaUrl }}" class="fm-modal-btn fm-modal-btn-dl">
                <i class="fas fa-download" aria-hidden="true"></i> Descargar PDF
            </a>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function openFichaModal(modal) {
        if (!modal) return;
        var iframe = modal.querySelector('[data-ficha-iframe]');
        var loader = modal.querySelector('[data-ficha-loader]');
        var url = modal.getAttribute('data-pdf-url');
        if (iframe && !iframe.getAttribute('src')) {
            if (loader) loader.classList.remove('is-hidden');
            iframe.onload = function () {
                if (loader) loader.classList.add('is-hidden');
            };
            iframe.setAttribute('src', url);
        }
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeFichaModal(modal) {
        if (!modal) return;
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-open-ficha-modal]');
        if (trigger) {
            e.preventDefault();
            var id = trigger.getAttribute('data-open-ficha-modal') || 'modalFichaMatricula';
            openFichaModal(document.getElementById(id));
            return;
        }
        var closer = e.target.closest('[data-close-ficha-modal]');
        if (closer) {
            closeFichaModal(closer.closest('.fm-modal-backdrop'));
            return;
        }
        if (e.target.classList && e.target.classList.contains('fm-modal-backdrop')) {
            closeFichaModal(e.target);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.fm-modal-backdrop.is-open').forEach(closeFichaModal);
        }
    });
});
</script>
@endpush
@endonce
