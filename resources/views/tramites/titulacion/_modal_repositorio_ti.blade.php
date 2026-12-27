{{-- Modal informativo previo al login para el Registro en el Repositorio Institucional Digital (TI cód. 19 / Tesis cód. 34).
     Acepta $etapa ('ti' o 'tesis', por defecto 'ti'). --}}
@php
    $etapaRepo = ($etapa ?? 'ti') === 'tesis' ? 'tesis' : 'ti';
    $modalRepoId = $etapaRepo === 'tesis' ? 'modalRepositorioTesisIntranet' : 'modalRepositorioTiIntranet';
    [$repoCodigo, $repoMonto, $repoConcepto] = $etapaRepo === 'tesis'
        ? [34, 50.00, 'REGISTRO DE TESIS AL REPOSITOR']
        : \App\Models\Titulacion\Solicitud::PAGO_REPOSITORIO_TI;
@endphp
<div class="modal fade" id="{{ $modalRepoId }}" tabindex="-1" aria-labelledby="{{ $modalRepoId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 1rem 3rem rgba(0,0,0,0.25); overflow: hidden; font-family: 'Poppins', sans-serif;">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #364651, #243038); padding: 1.25rem 1.5rem;">
                <h5 class="modal-title d-flex align-items-center gap-2 mb-0" id="{{ $modalRepoId }}Label" style="font-size: 1.15rem; font-weight: 600; color: #fff;">
                    <i class="fa fa-archive" style="color: #cd9244;"></i> Repositorio Institucional Digital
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
                    La <strong>Solicitud de Registro en el Repositorio Institucional Digital</strong> se completa desde tu <strong>Intranet</strong>: ingresa con tu cuenta y adjunta la versión final de tu {{ $etapaRepo === 'tesis' ? 'Tesis' : 'TI' }} en Word, los formatos firmados (Autorización y Declaración de Autenticidad) y el número y archivo de tu boleta electrónica.
                </p>
                <div class="alert alert-warning text-start mb-0 py-2 px-3" style="font-size: 14px; border-radius: 8px; border-left: 4px solid #cd9244; background-color: #fff9ed; color: #856404;">
                    <i class="fa fa-info-circle me-1"></i> Recuerda adjuntar tu <strong>boleta electrónica oficial</strong> de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> (Concepto: {{ $repoConcepto }} | Código: {{ $repoCodigo }} | Monto: S/ {{ number_format($repoMonto, 2) }}), no el voucher impreso de ventanilla.
                </div>
            </div>
            <div class="modal-footer border-0 bg-light p-3 justify-content-center">
                <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal" style="border-radius: 8px; font-size: 14px;">Cerrar</button>
                <a href="{{ route('mi-titulacion.repositorio-ti') }}" class="pk-btn-intranet-cta">
                    <i class="fa fa-sign-in"></i>
                    <span>Ir al Login de la Intranet</span>
                </a>
            </div>
        </div>
    </div>
</div>
