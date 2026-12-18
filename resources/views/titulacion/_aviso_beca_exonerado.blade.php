<div class="al-aviso is-ok mb-3">
    <i class="fas fa-award"></i>
    <div>
        <strong>Exonerado de pago por Beca:</strong>
        {{ isset($tesistas) && $tesistas->count() > 1 ? 'Todos los integrantes del grupo cuentan' : 'Cuentas' }}
        con beneficio de Beca, por lo que no es necesario realizar pago ni adjuntar boleta electrónica en este trámite regular de titulación.
    </div>
</div>
