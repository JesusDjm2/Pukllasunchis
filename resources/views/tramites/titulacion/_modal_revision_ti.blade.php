{{-- Modal informativo previo al login para la Revisión del TI por asesor/a (cód. 15). Se abre desde las vistas
     públicas (/titulacion/investigacion y /tramites/pagos-extraordinarios) cuando no hay sesión; con sesión, el botón
     lleva directo a mi-titulacion.revision-ti, que decide qué ve cada cuenta (MiSolicitudRevisionTiController). --}}
@php [$rtiCodigo, $rtiMonto, $rtiConcepto] = \App\Models\Titulacion\Solicitud::PAGO_REVISION_TI; @endphp
<div class="modal fade" id="modalRevisionTiIntranet" tabindex="-1" aria-labelledby="modalRevisionTiIntranetLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 1rem 3rem rgba(0,0,0,0.25); overflow: hidden; font-family: 'Poppins', sans-serif;">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #364651, #243038); padding: 1.25rem 1.5rem;">
                <h5 class="modal-title d-flex align-items-center gap-2 mb-0" id="modalRevisionTiIntranetLabel" style="font-size: 1.15rem; font-weight: 600; color: #fff;">
                    <i class="fa fa-user-check" style="color: #cd9244;"></i> Revisión del TI por asesor/a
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
                    La <strong>Solicitud de Revisión del Trabajo de Investigación por asesor/a</strong> se completa desde tu <strong>Intranet</strong>: ingresa con tu cuenta y, en «Tu proceso de titulación», abre la revisión del TI. Ingresarás el <strong>enlace editable</strong> de tu TI (con permisos para editar o comentar), el reporte de originalidad (Turnitin), tu comprobante de pago y la fotografía de cada integrante. Se pide con tu <strong>Carta de presentación para la I.E. ya aprobada</strong>.
                </p>
                <div class="alert alert-light border text-start mb-2 py-2 px-3 d-flex align-items-center" style="gap: .75rem; font-size: 13px; border-radius: 8px;">
                    <img src="{{ asset('img/titulacion/ejemplo-foto-carne.png') }}" alt="Ejemplo de fotografía"
                        style="width: 42px; height: 52px; object-fit: cover; border-radius: 6px; border: 1px solid #dee2e6; background: #fff; flex-shrink: 0;">
                    <div class="text-muted" style="line-height: 1.4;">
                        <strong class="text-dark">Fotografías:</strong> Recuerda enviar las fotos con <strong>fondo blanco, mirando de frente y con terno</strong> (ver ejemplo).
                    </div>
                </div>
                <div class="alert alert-warning text-start mb-0 py-2 px-3" style="font-size: 14px; border-radius: 8px; border-left: 4px solid #cd9244; background-color: #fff9ed; color: #856404;">
                    <i class="fa fa-info-circle me-1"></i> Recuerda adjuntar tu <strong>boleta electrónica oficial</strong> de <strong class="caja-cusco-brand" style="color: #d3141b;">Caja Cusco</strong> (Concepto: Revisión de Trabajo de Investigación | Código: {{ $rtiCodigo }} | Monto: S/ {{ number_format($rtiMonto, 2) }}), no el voucher impreso de ventanilla.
                </div>
            </div>
            <div class="modal-footer border-0 bg-light p-3 justify-content-center">
                <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal" style="border-radius: 8px; font-size: 14px;">Cerrar</button>
                <a href="{{ route('mi-titulacion.revision-ti') }}" class="pk-btn-intranet-cta">
                    <i class="fa fa-sign-in"></i>
                    <span>Ir al Login de la Intranet</span>
                </a>
            </div>
        </div>
    </div>
</div>
