{{-- Una pregunta propia en el editor del formulario. Variables: $i (índice o «__I__» en la plantilla), $p, $tipos. --}}
@php $base = "extras[$i]"; $idx = "extra-$i"; @endphp
<div class="seg-fp-extra">
    <input type="hidden" name="{{ $base }}[clave]" value="{{ $p['clave'] }}">
    <div class="seg-fp-extra-cab">
        <span class="seg-fp-num" data-num>Propia</span>
        <span class="al-badge is-info" data-tipo-texto>{{ $tipos[$p['tipo']] ?? $p['tipo'] }}</span>
        @if ($p['obligatoria'])<span class="al-badge is-warn">Obligatoria</span>@endif
        <span class="seg-fp-orden">
            <button type="button" class="al-btn al-btn-borde al-btn-sm" data-mover="arriba" aria-label="Subir pregunta"><i class="fas fa-arrow-up"></i></button>
            <button type="button" class="al-btn al-btn-borde al-btn-sm" data-mover="abajo" aria-label="Bajar pregunta"><i class="fas fa-arrow-down"></i></button>
        </span>
    </div>
    <div class="seg-fp-campos">
        <div class="seg-fp-ancho">
            <label for="{{ $idx }}-e">Pregunta</label>
            <input id="{{ $idx }}-e" class="form-control" name="{{ $base }}[etiqueta]" maxlength="300" value="{{ $p['etiqueta'] }}" placeholder="Escribe la pregunta" required>
        </div>
        <div>
            <label for="{{ $idx }}-t">Tipo de respuesta</label>
            <select id="{{ $idx }}-t" class="form-control" name="{{ $base }}[tipo]" data-tipo>
                @foreach ($tipos as $k => $v)<option value="{{ $k }}" @selected($p['tipo'] === $k)>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="{{ $idx }}-a">Ayuda (opcional)</label>
            <input id="{{ $idx }}-a" class="form-control" name="{{ $base }}[ayuda]" maxlength="300" value="{{ $p['ayuda'] }}">
        </div>
        <div class="seg-fp-ancho" data-opciones @if ($p['tipo'] !== 'opcion') hidden @endif>
            <label for="{{ $idx }}-o">Opciones (una por línea)</label>
            <textarea id="{{ $idx }}-o" class="form-control" name="{{ $base }}[opciones]" rows="3">{{ implode("\n", $p['opciones']) }}</textarea>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mt-2" style="gap:.5rem;">
        <label class="seg-fp-mostrar mb-0"><input type="checkbox" name="{{ $base }}[obligatoria]" value="1" @checked($p['obligatoria'])> Obligatoria</label>
        <button type="button" class="al-btn al-btn-borde al-btn-sm" data-quitar style="min-height:44px;"><i class="fas fa-trash-alt"></i> Quitar</button>
    </div>
</div>
