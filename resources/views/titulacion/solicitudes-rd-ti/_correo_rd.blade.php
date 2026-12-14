@php
    use App\Http\Controllers\Titulacion\SolicitudRdTiController;

    $rdPreferida = $rds->firstWhere('disponible', true) ?? $rds->first();
    $numeroInicial = $rdPreferida['numero_rd'] ?? ($r->datos['numero_rd'] ?? null);
    $sugerencia = SolicitudRdTiController::sugerenciaCorreo($r, $numeroInicial);
    $esFilaOld = old('fila') == $r->id;
@endphp

<div class="rt-correo-box" data-titulo="{{ $r->titulo ?: 'su Trabajo de Investigación' }}">
    <label class="rt-campo">RD generada previamente
        @if ($rds->isNotEmpty())
            <select name="resolucion_id" class="form-control form-control-sm js-rdti-select">
                <option value="" data-numero="">— Seleccionar otra o subir PDF abajo —</option>
                @foreach ($rds as $rd)
                    @php
                        $sel = $esFilaOld
                            ? (string) old('resolucion_id') === (string) $rd['id']
                            : ($rdPreferida && $rdPreferida['id'] === $rd['id']);
                        $etiEstado = $rd['es_pdf'] ? 'PDF adjunto' : ($rd['es_enlace'] ? 'Enlace' : 'Sin archivo');
                    @endphp
                    <option value="{{ $rd['id'] }}" data-numero="{{ $rd['numero_limpio'] }}" @selected($sel)>
                        {{ $rd['tipo_nombre'] }}{{ $rd['numero_rd'] ? ' · '.$rd['numero_rd'] : '' }} ({{ $etiEstado }})
                    </option>
                @endforeach
            </select>
            @if ($rdPreferida && $rdPreferida['disponible'])
                <small class="text-success">
                    <i class="fas fa-check-circle mr-1"></i>Se adjuntará la RD seleccionada ·
                    <a href="{{ $rdPreferida['archivo'] }}" target="_blank" rel="noopener">Ver documento</a>
                </small>
            @else
                <small class="text-warning"><i class="fas fa-exclamation-triangle mr-1"></i>La RD aún no tiene PDF guardado; puedes subirlo abajo o generarlo en su ficha.</small>
            @endif
        @else
            <small class="text-muted">No hay RDs registradas en su ficha todavía. Puedes generar la RD en la ficha o subir el PDF abajo.</small>
        @endif
    </label>

    <label class="rt-campo">Subir PDF de la RD <small>(opcional si ya elegiste una RD con archivo)</small>
        <input type="file" name="pdf" accept="application/pdf" class="form-control-file form-control-sm">
    </label>

    <div class="rt-campo">Para
        @forelse ($destinos as $idx => $dest)
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="{{ $prefix }}-dest-{{ $idx }}" name="destinatarios[]" value="{{ $dest['email'] }}"
                    @checked(! $esFilaOld || collect(old('destinatarios', []))->contains($dest['email']))>
                <label class="custom-control-label font-weight-normal" for="{{ $prefix }}-dest-{{ $idx }}">
                    {{ $dest['nombre'] }} <span class="text-muted">({{ $dest['email'] }})</span>
                </label>
            </div>
        @empty
            <small class="text-danger">No hay correos válidos registrados para este grupo.</small>
        @endforelse
    </div>

    <label class="rt-campo">Asunto del correo
        <input type="text" name="asunto" maxlength="200" class="form-control form-control-sm js-rdti-asunto"
            value="{{ $esFilaOld && old('asunto') !== null ? old('asunto') : $sugerencia['asunto'] }}">
    </label>

    <div class="rt-campo">
        <div class="d-flex justify-content-between align-items-center">
            <span>Mensaje del correo <small>(editable)</small></span>
            <button type="button" class="btn btn-link btn-sm p-0 js-rdti-regenerar" title="Volver a generar el mensaje formal con el N° de RD seleccionado">
                <i class="fas fa-magic mr-1"></i>Regenerar mensaje
            </button>
        </div>
        <textarea name="mensaje_correo" rows="5" maxlength="5000" class="form-control form-control-sm js-rdti-mensaje">{{ $esFilaOld && old('mensaje_correo') !== null ? old('mensaje_correo') : $sugerencia['mensaje'] }}</textarea>
        <small>El correo incluirá automáticamente el saludo personalizado al estudiante y la firma de Secretaría.</small>
    </div>
</div>
