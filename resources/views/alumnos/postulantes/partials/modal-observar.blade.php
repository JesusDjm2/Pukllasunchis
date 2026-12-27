{{-- Modal compartido para registrar observación de documento / inscripción en FID y PPD --}}
<div class="modal fade" id="modalObservarPostulante" tabindex="-1" role="dialog" aria-labelledby="modalObservarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" id="formObservarPostulante" class="modal-content">
            @csrf
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title font-weight-bold" id="modalObservarTitulo">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Observar inscripción
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-2 small text-muted">
                    Postulante: <strong id="observarNombrePostulante" class="text-dark"></strong>
                </p>
                <div class="form-group">
                    <label for="observarMotivoTexto" class="font-weight-bold small">Motivo de la observación <span class="text-danger">*</span></label>
                    <textarea name="motivo_observacion" id="observarMotivoTexto" rows="4" class="form-control" required maxlength="1000"
                        placeholder="Ej.: El voucher no es legible o el DNI adjunto está incompleto..."></textarea>
                </div>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="observarNotificarCheck" name="notificar" value="1" checked>
                    <label class="form-check-label small" for="observarNotificarCheck">
                        Enviar correo automático al postulante con el motivo de la observación
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-warning btn-sm font-weight-bold">
                    <i class="fas fa-save mr-1"></i> Guardar observación
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalObservar(actionUrl, nombre, motivoActual) {
        const form = document.getElementById('formObservarPostulante');
        form.action = actionUrl;
        document.getElementById('observarNombrePostulante').textContent = nombre;
        document.getElementById('observarMotivoTexto').value = motivoActual || '';
        $('#modalObservarPostulante').modal('show');
    }
</script>
