{{-- Modal informativo previo al login para la Revisión de Originalidad / Turnitin (TI cód. 16 / Tesis cód. 37).
     Acepta $etapa ('ti' o 'tesis', por defecto 'ti'). --}}
@php
    $etapaOrig = ($etapa ?? 'ti') === 'tesis' ? 'tesis' : 'ti';
    $modalId = $etapaOrig === 'tesis' ? 'modalOriginalidadTesisIntranet' : 'modalOriginalidadTiIntranet';
    [$origCodigo, $origMonto, $origConcepto] = \App\Models\Titulacion\Solicitud::PAGO_ORIGINALIDAD[$etapaOrig];
@endphp
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 1rem 3rem rgba(0,0,0,0.25); overflow: hidden; font-family: 'Poppins', sans-serif;">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #364651, #243038); padding: 1.25rem 1.5rem;">
                <h5 class="modal-title d-flex align-items-center gap-2 mb-0" id="{{ $modalId }}Label" style="font-size: 1.15rem; font-weight: 600; color: #fff;">
                    <i class="fa fa-spell-check" style="color: #cd9244;"></i> Revisión de Originalidad (Turnitin)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <span style="display: inline-flex; width: 64px; height: 64px; border-radius: 50%; background: #fff8eb; align-items: center; justify-content: center; color: #cd9244; font-size: 28px;">
                        <i class="fa fa-id-card"></i>
                    </span>
                </div>
                <h5 class="font-weight-bold text-dark mb-2">Ingreso a la Intranet Institucional</h5>
                <p class="text-muted mb-3" style="font-size: 15px; line-height: 24px;">
                    La <strong>Solicitud de Revisión de Originalidad (Turnitin)</strong> se realiza desde tu <strong>Intranet</strong>: ingresa con tu cuenta y adjunta tu {{ $etapaOrig === 'tesis' ? 'Tesis' : 'Trabajo de Investigación' }} en Word junto con tu boleta electrónica.
                </p>
                <div class="alert alert-warning text-start mb-0 py-2 px-3" style="font-size: 14px; border-radius: 8px; border-left: 4px solid #cd9244; background-color: #fff9ed; color: #856404;">
                    <i class="fa fa-info-circle me-1"></i> Recuerda adjuntar tu <strong>boleta electrónica oficial</strong> de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> (Concepto: {{ $origConcepto }} | Código: {{ $origCodigo }} | Monto: S/ {{ number_format($origMonto, 2) }}), no el voucher impreso de ventanilla.
                </div>
            </div>
            <div class="modal-footer border-0 bg-light p-3 justify-content-center">
                <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal" style="border-radius: 8px; font-size: 14px;">Cerrar</button>
                <a href="{{ route('mi-titulacion.originalidad') }}" class="pk-btn-intranet-cta">
                    <i class="fa fa-sign-in"></i>
                    <span>Ir al Login de la Intranet</span>
                </a>
            </div>
        </div>
    </div>
</div>
