@extends('layouts.seguimiento')
@section('titulo', ($campana ? 'Formulario · ' . $campana->nombre : 'Plantilla del formulario') . ' · Seguimiento de egresados')
@section('contenido')
@php
    $editable = $puedeEditar && ! $bloqueado;
    $textos = $estructura['textos']; $ayudas = $estructura['ayudas']; $ocultas = $estructura['ocultas'];
    $previa = fn (bool $entrevista = false) => route('seguimiento.formulario.vista-previa', array_filter(['campana_id' => $campanaId, 'entrevista' => $entrevista ? 1 : null]));
    $totalNucleo = collect($catalogo)->flatten(1)->count();
    $numero = 0;
@endphp
<x-seguimiento.encabezado seccion="formulario" :titulo="$campana ? 'Campañas de seguimiento' : 'Plantilla del formulario'"
    :subtitulo="$campana ? null : 'Cada campaña nueva parte de una copia de esta plantilla (o del formulario de otra campaña).'">
    @unless ($campana)<a href="{{ route('seguimiento.campanas.index') }}" class="al-btn al-btn-claro"><i class="fas fa-arrow-left"></i> Campañas</a>@endunless
</x-seguimiento.encabezado>

@if ($campana)
    @include('seguimiento_egresados.partials.campana_pasos', ['paso' => 'formulario'])
@else
    @if (session('success'))<div class="al-aviso is-ok" role="status"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>@endif
    @if ($errors->any())<div class="al-aviso is-mal" role="alert"><i class="fas fa-exclamation-triangle"></i><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
@endif

{{-- Estado del formulario y acciones --}}
<div class="al-card">
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-list-alt"></i></span>
        <div><h2>{{ $campana ? 'Preguntas de la campaña' : 'Plantilla base' }}</h2>
            <p>{{ $campana ? 'Las responden los egresados en su intranet (o con su DNI) y los docentes cuando llenan el formulario de un egresado.' : 'Se usa al crear campañas nuevas.' }}</p></div>
        <div class="al-card-cab-extra d-flex flex-wrap" style="gap:.4rem;">
            <a href="{{ $previa() }}" class="al-btn al-btn-borde al-btn-sm" target="_blank" rel="noopener"><i class="fas fa-eye"></i> Como egresado</a>
            <a href="{{ $previa(true) }}" class="al-btn al-btn-borde al-btn-sm" target="_blank" rel="noopener"><i class="fas fa-headset"></i> Como docente</a>
        </div>
    </div>
    <div class="al-card-cuerpo">
        <div class="d-flex flex-wrap align-items-center" style="gap:.4rem;">
            @if (! $campana)
                <span class="al-badge is-info">Siempre editable</span>
            @elseif ($bloqueado)
                <span class="al-badge is-warn"><i class="fas fa-lock"></i> Fijo · {{ $respuestas }} {{ $respuestas === 1 ? 'respuesta' : 'respuestas' }}</span>
            @else
                <span class="al-badge is-ok">Editable hasta la primera respuesta</span>
            @endif
            <span class="al-badge is-muted">{{ $totalNucleo - count($ocultas) }} preguntas del núcleo visibles · {{ count($estructura['extras']) }} propias</span>
            <span class="al-badge is-muted">Versión {{ $formulario->version }}</span>
            @if ($editadoPor)<span class="small text-muted">Editado por {{ $editadoPor->name }} {{ $editadoPor->apellidos }} · {{ \Carbon\Carbon::parse($formulario->updated_at)->format('d/m/Y H:i') }}</span>@endif
        </div>
        @if (! $puedeEditar)
            <div class="al-aviso is-info mb-0 mt-2" role="note"><i class="fas fa-info-circle"></i><div>Puedes revisar el formulario. Solo Coordinación de seguimiento y super-admin lo editan.</div></div>
        @elseif ($bloqueado)
            <div class="al-aviso is-warn mb-0 mt-2" role="note"><i class="fas fa-lock"></i><div>Esta campaña ya recibió respuestas: su formulario quedó fijo para que todas sean comparables. Para la próxima, crea una campaña nueva y copia este formulario.</div></div>
        @elseif ($campana)
            <details class="mt-2">
                <summary class="small"><i class="fas fa-copy"></i> Copiar el formulario de otra campaña o de la plantilla</summary>
                <form method="POST" action="{{ route('seguimiento.formulario.copiar') }}" class="d-flex flex-wrap align-items-end mt-2" style="gap:.5rem;"
                      onsubmit="return confirm('Se reemplazarán las preguntas actuales de esta campaña. ¿Continuar?');">
                    @csrf <input type="hidden" name="campana_id" value="{{ $campanaId }}">
                    <div class="flex-fill"><label class="sr-only" for="copiar-origen">Copiar de</label>
                        <select id="copiar-origen" name="origen" class="form-control">
                            <option value="">Plantilla base</option>
                            @foreach ($campanas as $c)<option value="{{ $c->id }}">{{ $c->nombre }} ({{ $c->periodo() }})</option>@endforeach
                        </select></div>
                    <button class="al-btn al-btn-borde" style="min-height:44px;"><i class="fas fa-copy"></i> Copiar</button>
                </form>
            </details>
        @endif
    </div>
</div>

<form method="POST" action="{{ route('seguimiento.formulario.guardar') }}" id="form-formulario">
    @csrf
    @if ($campanaId)<input type="hidden" name="campana_id" value="{{ $campanaId }}">@endif
    <fieldset @disabled(! $editable) class="m-0 p-0 border-0" style="min-width:0;">

    {{-- Preguntas del núcleo --}}
    <div class="al-card">
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-lock"></i></span>
            <div><h2>Preguntas del núcleo</h2>
                <p>Con ellas se comparan los resultados entre campañas: no se borran ni cambian de tipo. Puedes ajustar su texto, agregar una ayuda y ocultar las opcionales.</p></div>
            <div class="al-card-cab-extra"><button type="button" class="al-btn al-btn-borde al-btn-sm" data-abrir-todo><i class="fas fa-expand-alt"></i> Abrir todo</button></div>
        </div>
        @foreach ($catalogo as $seccion => $preguntas)
            @php $ocultasSeccion = count(array_intersect(array_keys($preguntas), $ocultas)); @endphp
            <details class="seg-fp-seccion" @if ($loop->first) open @endif>
                <summary>
                    <strong>{{ $seccion }}</strong>
                    <span class="al-badge is-muted">{{ count($preguntas) - $ocultasSeccion }} de {{ count($preguntas) }} visibles</span>
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                </summary>
                <ul class="seg-fp-lista">
                    @foreach ($preguntas as $clave => [$porDefecto, $ocultable])
                        @php $idq = 'q-' . md5($clave); $editada = isset($textos[$clave]); $oculta = in_array($clave, $ocultas, true); $numero++; @endphp
                        <li class="seg-fp-item {{ $oculta ? 'is-oculta' : '' }}">
                            <div class="seg-fp-cab">
                                <span class="seg-fp-num">P{{ $numero }}</span>
                                @if ($ocultable)
                                    <label class="seg-fp-mostrar"><input type="checkbox" name="visibles[{{ $clave }}]" value="1" data-visible @checked(! $oculta)> Mostrar</label>
                                    <span class="al-badge is-muted">Opcional</span>
                                @else
                                    <span class="al-badge is-info">Siempre visible</span>
                                @endif
                                @if (str_contains($clave, '*'))<span class="al-badge is-muted">Se repite por cada empleo</span>@endif
                                @if ($editada)<span class="al-badge is-ok">Texto editado</span>@endif
                            </div>
                            @if ($editada)<p class="seg-fp-original">Texto original: {{ $porDefecto }}</p>@endif
                            <div class="seg-fp-campos">
                                <div>
                                    <label for="{{ $idq }}-t">Pregunta</label>
                                    <input id="{{ $idq }}-t" class="form-control" name="textos[{{ $clave }}]" maxlength="300" value="{{ $textos[$clave] ?? $porDefecto }}">
                                </div>
                                <div>
                                    <label for="{{ $idq }}-a">Ayuda (opcional)</label>
                                    <input id="{{ $idq }}-a" class="form-control" name="ayudas[{{ $clave }}]" maxlength="300" value="{{ $ayudas[$clave] ?? '' }}" placeholder="Aclaración breve bajo la pregunta">
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endforeach
    </div>

    {{-- Preguntas propias --}}
    <div class="al-card">
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-plus-circle"></i></span>
            <div><h2>Preguntas propias {{ $campana ? 'de esta campaña' : 'de la plantilla' }}</h2>
                <p>Aparecen al final, en «Preguntas de esta campaña». Las de opción y sí/no se resumen en Resultados.</p></div>
        </div>
        <div class="al-card-cuerpo">
            <div id="extras-lista">
                @foreach ($estructura['extras'] as $i => $p)
                    @include('seguimiento_egresados.partials.formulario_extra', ['i' => $i, 'p' => $p, 'tipos' => $tipos])
                @endforeach
            </div>
            <p id="extras-vacio" class="text-muted small mb-2" @if (count($estructura['extras'])) hidden @endif>Aún no hay preguntas propias.</p>
            @if ($editable)
                <button type="button" class="al-btn al-btn-borde" id="extras-agregar" style="min-height:44px;"><i class="fas fa-plus"></i> Agregar pregunta</button>
            @endif
        </div>
    </div>
    </fieldset>

    @if ($editable)
        <div class="seg-fp-barra">
            <span class="small text-muted mr-auto">{{ $campana ? 'Lo verán egresados y docentes desde que la campaña esté en curso.' : 'Se aplica a las campañas que se creen después.' }}</span>
            <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-save"></i> Guardar formulario</button>
            @if ($campana)
                <button type="submit" name="siguiente" value="asignar" class="al-btn al-btn-borde">Guardar y asignar docentes <i class="fas fa-arrow-right"></i></button>
            @endif
        </div>
    @elseif ($campana)
        <div class="seg-fp-barra"><a href="{{ route('seguimiento.campanas.asignar', $campana) }}" class="al-btn al-btn-oro">Siguiente: asignar docentes <i class="fas fa-arrow-right"></i></a></div>
    @endif
</form>

@if ($editable)
    <template id="extras-plantilla">
        @include('seguimiento_egresados.partials.formulario_extra', ['i' => '__I__', 'p' => ['clave' => '', 'etiqueta' => '', 'tipo' => 'texto', 'opciones' => [], 'obligatoria' => false, 'ayuda' => ''], 'tipos' => $tipos])
    </template>
@endif
@endsection
@push('scripts')
<script>
(() => {
    const lista = document.getElementById('extras-lista');
    const vacio = document.getElementById('extras-vacio');
    const plantilla = document.getElementById('extras-plantilla');
    const tipos = @json($tipos);
    const sync = () => {
        vacio.hidden = lista.children.length > 0;
        [...lista.querySelectorAll('.seg-fp-extra')].forEach((fila, i, todas) => {
            const tipo = fila.querySelector('[data-tipo]').value;
            fila.querySelector('[data-opciones]').hidden = tipo !== 'opcion';
            fila.querySelector('[data-num]').textContent = `Propia ${i + 1}`;
            fila.querySelector('[data-tipo-texto]').textContent = tipos[tipo] || tipo;
            const [subir, bajar] = fila.querySelectorAll('[data-mover]');
            if (subir) subir.disabled = i === 0;
            if (bajar) bajar.disabled = i === todas.length - 1;
        });
    };
    let n = lista.children.length + 1000;
    document.getElementById('extras-agregar')?.addEventListener('click', () => {
        lista.insertAdjacentHTML('beforeend', plantilla.innerHTML.replaceAll('__I__', String(n++)));
        sync();
        lista.lastElementChild.querySelector('input[name$="[etiqueta]"]').focus();
    });
    lista.addEventListener('change', e => { if (e.target.matches('[data-tipo]')) sync(); });
    lista.addEventListener('click', e => {
        const quitar = e.target.closest('[data-quitar]');
        if (quitar && confirm('¿Quitar esta pregunta del formulario?')) { quitar.closest('.seg-fp-extra').remove(); sync(); return; }
        const mover = e.target.closest('[data-mover]');
        if (mover) {
            const fila = mover.closest('.seg-fp-extra');
            const destino = mover.dataset.mover === 'arriba' ? fila.previousElementSibling : fila.nextElementSibling?.nextElementSibling;
            lista.insertBefore(fila, mover.dataset.mover === 'arriba' ? destino : destino ?? null);
            sync(); mover.focus();
        }
    });
    // Preguntas ocultas del núcleo: se atenúan al desmarcar «Mostrar».
    document.addEventListener('change', e => { if (e.target.matches('[data-visible]')) e.target.closest('.seg-fp-item').classList.toggle('is-oculta', !e.target.checked); });
    document.querySelector('[data-abrir-todo]')?.addEventListener('click', e => {
        const secciones = [...document.querySelectorAll('.seg-fp-seccion')];
        const abrir = secciones.some(d => !d.open);
        secciones.forEach(d => { d.open = abrir; });
        e.currentTarget.innerHTML = abrir ? '<i class="fas fa-compress-alt"></i> Cerrar todo' : '<i class="fas fa-expand-alt"></i> Abrir todo';
    });
    sync();
})();
</script>
@endpush
