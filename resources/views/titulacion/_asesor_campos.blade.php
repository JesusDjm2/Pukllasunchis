{{-- Campos de un asesor: alta y edición. $a (o null), $prefijo para los id, $conViejos: mostrar lo escrito tras un error. --}}
@php
    $valor = fn (string $campo) => $conViejos ? old($campo) : ($a?->{$campo});
@endphp
<div class="as-campos">
    <div class="as-campo">
        <label for="{{ $prefijo }}-nombres">Nombres <span class="as-req">*</span></label>
        <input type="text" id="{{ $prefijo }}-nombres" name="nombres" class="al-campo" maxlength="120" value="{{ $valor('nombres') }}" required>
    </div>
    <div class="as-campo">
        <label for="{{ $prefijo }}-apellidos">Apellidos <span class="as-req">*</span></label>
        <input type="text" id="{{ $prefijo }}-apellidos" name="apellidos" class="al-campo" maxlength="120" value="{{ $valor('apellidos') }}" required>
    </div>
    <div class="as-campo">
        <label for="{{ $prefijo }}-dni">DNI</label>
        <input type="text" id="{{ $prefijo }}-dni" name="dni" class="al-campo" maxlength="15" inputmode="numeric" value="{{ $valor('dni') }}">
    </div>
    <div class="as-campo">
        <label for="{{ $prefijo }}-orcid">Código ORCID</label>
        <input type="text" id="{{ $prefijo }}-orcid" name="orcid" class="al-campo" maxlength="50" placeholder="0000-0000-0000-0000" value="{{ $valor('orcid') }}">
    </div>
    <div class="as-campo">
        <label for="{{ $prefijo }}-telefono">Teléfono</label>
        <input type="tel" id="{{ $prefijo }}-telefono" name="telefono" class="al-campo" maxlength="30" value="{{ $valor('telefono') }}">
    </div>
    <div class="as-campo">
        <label for="{{ $prefijo }}-email">Correo</label>
        <input type="email" id="{{ $prefijo }}-email" name="email" class="al-campo" maxlength="150" value="{{ $valor('email') }}">
    </div>
    <div class="as-campo as-campo--ancho">
        <label for="{{ $prefijo }}-institucion">Institución</label>
        <input type="text" id="{{ $prefijo }}-institucion" name="institucion" class="al-campo" maxlength="150" placeholder="Si es externo" value="{{ $valor('institucion') }}">
    </div>
    <div class="as-campo as-campo--ancho">
        <label for="{{ $prefijo }}-firma">Firma digital</label>
        <div class="as-firma">
            @if ($a?->firma)
                <a href="{{ route('titulacion.asesores.firma', $a->id) }}" target="_blank" rel="noopener" class="as-firma__vista" title="Ver firma en tamaño real">
                    <img src="{{ route('titulacion.asesores.firma', $a->id) }}" alt="Firma de {{ $a->nombreCompleto() }}" loading="lazy">
                </a>
            @endif
            <div class="as-firma__campos">
                <input type="file" id="{{ $prefijo }}-firma" name="firma" class="al-campo" accept="image/png,image/jpeg,image/webp">
                <small>{{ $a?->firma ? 'Sube otra imagen para reemplazarla.' : 'Imagen PNG con fondo transparente (también JPG o WEBP), máx. 1 MB.' }}</small>
                @if ($a?->firma)
                    <label class="as-firma__quitar"><input type="checkbox" name="quitar_firma" value="1"> Quitar la firma</label>
                @endif
            </div>
        </div>
    </div>
</div>
