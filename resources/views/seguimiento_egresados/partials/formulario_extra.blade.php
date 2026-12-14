{{-- Una pregunta propia en el editor del formulario (compacta). Variables: $i (índice o «__I__» en la plantilla), $p, $tipos. --}}
@php $base = "extras[$i]"; $idx = "extra-$i"; @endphp
<div class="seg-fp-extra">
    <input type="hidden" name="{{ $base }}[clave]" value="{{ $p['clave'] }}">
    <div class="seg-fx-fila">
        <span class="seg-fq-num" data-num>Propia</span>
        <input id="{{ $idx }}-e" class="al-campo seg-fx-pregunta" name="{{ $base }}[etiqueta]" maxlength="300" value="{{ $p['etiqueta'] }}" placeholder="Escribe la pregunta" required aria-label="Texto de la pregunta">
        <span class="seg-fx-orden">
            <button type="button" class="seg-fq-btn" data-mover="arriba" aria-label="Subir pregunta" title="Subir"><i class="fas fa-arrow-up"></i></button>
            <button type="button" class="seg-fq-btn" data-mover="abajo" aria-label="Bajar pregunta" title="Bajar"><i class="fas fa-arrow-down"></i></button>
            <button type="button" class="seg-fq-btn is-peligro" data-quitar aria-label="Quitar pregunta" title="Quitar"><i class="fas fa-trash-alt"></i></button>
        </span>
    </div>
    <div class="seg-fx-opciones">
        <label class="seg-fx-campo"><span>Respuesta</span>
            <select id="{{ $idx }}-t" class="al-campo" name="{{ $base }}[tipo]" data-tipo>
                @foreach ($tipos as $k => $v)<option value="{{ $k }}" @selected($p['tipo'] === $k)>{{ $v }}</option>@endforeach
            </select>
        </label>
        <label class="seg-fx-campo seg-fx-ayuda"><span>Ayuda</span>
            <input id="{{ $idx }}-a" class="al-campo" name="{{ $base }}[ayuda]" maxlength="300" value="{{ $p['ayuda'] }}" placeholder="Opcional">
        </label>
        <label class="seg-switch seg-fx-obligatoria">
            <input type="checkbox" name="{{ $base }}[obligatoria]" value="1" role="switch" @checked($p['obligatoria'])>
            <span class="seg-switch-pista" aria-hidden="true"></span><span>Obligatoria</span>
        </label>
    </div>
    <label class="seg-fx-campo seg-fx-lista" data-opciones @if ($p['tipo'] !== 'opcion') hidden @endif><span>Opciones · una por línea</span>
        <textarea id="{{ $idx }}-o" class="al-campo" name="{{ $base }}[opciones]" rows="3">{{ implode("\n", $p['opciones']) }}</textarea>
    </label>
</div>
