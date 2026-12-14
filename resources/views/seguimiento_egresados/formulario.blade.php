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

<form method="POST" action="{{ route('seguimiento.formulario.guardar') }}" id="form-formulario" class="al-form">
    @csrf
    @if ($campanaId)<input type="hidden" name="campana_id" value="{{ $campanaId }}">@endif

    {{-- Preguntas del núcleo: una fila por pregunta (texto editable en línea; ayuda y restaurar a demanda) --}}
    <div class="al-card" data-nucleo>
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-layer-group"></i></span>
            <div><h2>Preguntas del núcleo <span class="al-badge is-muted" data-total-visibles>{{ $totalNucleo - count($ocultas) }} de {{ $totalNucleo }} visibles</span></h2>
                <p>Son las mismas en todas las campañas, para poder comparar resultados. Puedes cambiar su texto, agregar una ayuda y ocultar las que no son fijas.</p></div>
        </div>
        <div class="seg-fq-barra">
            <label class="seg-fq-buscar"><i class="fas fa-search" aria-hidden="true"></i><span class="sr-only">Buscar pregunta</span>
                <input type="search" class="al-campo" placeholder="Buscar pregunta…" data-fq-buscar autocomplete="off"></label>
            <div class="seg-fq-filtros" role="radiogroup" aria-label="Mostrar">
                @foreach (['todas' => 'Todas', 'ocultables' => 'Se pueden ocultar', 'ocultas' => 'Ocultas', 'editadas' => 'Editadas'] as $k => $t)
                    <label><input type="radio" name="fq_filtro" value="{{ $k }}" form="fq-nada" data-fq-filtro @checked($k === 'todas')><span>{{ $t }} <small data-fq-cuenta="{{ $k }}"></small></span></label>
                @endforeach
            </div>
            <button type="button" class="al-btn al-btn-borde al-btn-sm" data-abrir-todo><i class="fas fa-expand-alt"></i> Abrir todo</button>
        </div>
        <p class="seg-fq-leyenda"><span><i class="fas fa-lock" aria-hidden="true"></i> <b>Fija</b>: alimenta el padrón, los informes o los avisos; no se oculta.</span>
            <span><span class="seg-fq-mini" aria-hidden="true"></span> <b>Visible</b>: apágala para quitarla del formulario.</span></p>
        <fieldset class="seg-cf" @disabled(! $editable)>

        @foreach ($catalogo as $seccion => $preguntas)
            @php
                $ocultasSeccion = count(array_intersect(array_keys($preguntas), $ocultas));
                $ocultablesSeccion = count(array_filter($preguntas, fn ($p) => $p[1]));
            @endphp
            <details class="seg-fp-seccion" data-fq-seccion @if ($loop->first) open @endif>
                <summary>
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                    <strong>{{ $seccion }}</strong>
                    <span class="al-badge is-muted" data-fq-visibles>{{ count($preguntas) - $ocultasSeccion }} de {{ count($preguntas) }}</span>
                </summary>
                @if ($ocultablesSeccion && $editable)
                    <div class="seg-fq-seccion-acc">
                        <button type="button" data-fq-todas="1"><i class="fas fa-eye"></i> Mostrar todas</button>
                        <button type="button" data-fq-todas="0"><i class="fas fa-eye-slash"></i> Ocultar las que no son fijas</button>
                    </div>
                @endif
                <ol class="seg-fq-lista">
                    @foreach ($preguntas as $clave => [$porDefecto, $ocultable])
                        @php
                            $idq = 'q-' . md5($clave); $numero++;
                            $editada = isset($textos[$clave]); $oculta = in_array($clave, $ocultas, true); $ayuda = $ayudas[$clave] ?? '';
                        @endphp
                        <li class="seg-fq {{ $oculta ? 'is-oculta' : '' }}" data-fq data-ocultable="{{ $ocultable ? 1 : 0 }}" data-original="{{ $porDefecto }}">
                            <span class="seg-fq-num">P{{ $numero }}</span>
                            @if ($ocultable)
                                <label class="seg-fq-vis" title="Visible en el formulario">
                                    <input type="checkbox" name="visibles[{{ $clave }}]" value="1" role="switch" data-visible @checked(! $oculta) aria-label="P{{ $numero }} visible">
                                    <span class="seg-switch-pista" aria-hidden="true"></span>
                                </label>
                            @else
                                <span class="seg-fq-fija" title="Fija: alimenta el padrón, los informes o los avisos; no se puede ocultar"><i class="fas fa-lock"></i><span class="sr-only">Fija</span></span>
                            @endif
                            <div class="seg-fq-texto">
                                <input id="{{ $idq }}-t" class="al-campo" name="textos[{{ $clave }}]" maxlength="300" value="{{ $textos[$clave] ?? $porDefecto }}" aria-label="Texto de P{{ $numero }}" data-fq-texto>
                                <div class="seg-fq-ayuda" @if ($ayuda === '') hidden @endif data-fq-ayuda>
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    <input id="{{ $idq }}-a" class="al-campo" name="ayudas[{{ $clave }}]" maxlength="300" value="{{ $ayuda }}" placeholder="Aclaración breve que verá bajo la pregunta" aria-label="Ayuda de P{{ $numero }}">
                                </div>
                            </div>
                            <div class="seg-fq-acc">
                                @if (in_array($clave, ['contacto.programa', 'contacto.egreso'], true))<span class="seg-fq-rep" title="Solo se pregunta si la escuela no tiene este dato"><i class="fas fa-database"></i><span class="sr-only">Solo se pregunta si la escuela no tiene este dato</span></span>@endif
                                @if (str_contains($clave, '*'))<span class="seg-fq-rep" title="Se repite por cada empleo"><i class="fas fa-redo-alt"></i><span class="sr-only">Se repite por cada empleo</span></span>@endif
                                <button type="button" class="seg-fq-btn {{ $ayuda !== '' ? 'is-activo' : '' }}" data-fq-ver-ayuda title="Ayuda bajo la pregunta" aria-label="Ayuda de P{{ $numero }}" aria-expanded="{{ $ayuda !== '' ? 'true' : 'false' }}"><i class="fas fa-comment-dots"></i></button>
                                <button type="button" class="seg-fq-btn" data-fq-restaurar title="Volver al texto original: {{ $porDefecto }}" aria-label="Restaurar texto original de P{{ $numero }}" @if (! $editada) hidden @endif><i class="fas fa-undo"></i></button>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </details>
        @endforeach
        </fieldset>
        <p class="seg-fq-vacio" data-fq-vacio hidden>Ninguna pregunta coincide con la búsqueda.</p>
    </div>

    {{-- Preguntas propias --}}
    <div class="al-card">
        <div class="al-card-cab">
            <span class="al-card-cab-icono"><i class="fas fa-plus-circle"></i></span>
            <div><h2>Preguntas propias {{ $campana ? 'de esta campaña' : 'de la plantilla' }}</h2>
                <p>Aparecen al final, en «Preguntas de esta campaña». Las de opción y sí/no se resumen en Resultados.</p></div>
        </div>
        <div class="al-card-cuerpo"><fieldset class="seg-cf" @disabled(! $editable)>
            <div id="extras-lista">
                @foreach ($estructura['extras'] as $i => $p)
                    @include('seguimiento_egresados.partials.formulario_extra', ['i' => $i, 'p' => $p, 'tipos' => $tipos])
                @endforeach
            </div>
            <p id="extras-vacio" class="text-muted small mb-2" @if (count($estructura['extras'])) hidden @endif>Aún no hay preguntas propias.</p>
            @if ($editable)
                <button type="button" class="al-btn al-btn-borde" id="extras-agregar" style="min-height:44px;"><i class="fas fa-plus"></i> Agregar pregunta</button>
            @endif
        </fieldset></div>
    </div>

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
    // ── Núcleo: visibilidad, ayuda a demanda, restaurar texto, búsqueda y filtros con conteos en vivo ──
    const nucleo = document.querySelector('[data-nucleo]');
    if (nucleo) {
        const filas = [...nucleo.querySelectorAll('[data-fq]')];
        const secciones = [...nucleo.querySelectorAll('[data-fq-seccion]')];
        const buscar = nucleo.querySelector('[data-fq-buscar]');
        const sinTildes = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const estado = f => {
            const vis = f.querySelector('[data-visible]');
            return { oculta: vis ? !vis.checked : false, ocultable: f.dataset.ocultable === '1',
                editada: f.querySelector('[data-fq-texto]').value.trim() !== f.dataset.original };
        };
        const pasaFiltro = (e, filtro) => filtro === 'todas' || (filtro === 'ocultables' && e.ocultable) || (filtro === 'ocultas' && e.oculta) || (filtro === 'editadas' && e.editada);
        const pintar = () => {
            const filtro = nucleo.querySelector('[data-fq-filtro]:checked').value;
            const q = sinTildes(buscar.value.trim());
            const cuentas = { todas: 0, ocultables: 0, ocultas: 0, editadas: 0 };
            let visiblesTotal = 0, alguna = false;
            filas.forEach(f => {
                const e = estado(f);
                f.classList.toggle('is-oculta', e.oculta);
                f.classList.toggle('is-editada', e.editada);
                f.querySelector('[data-fq-restaurar]').hidden = !e.editada;
                if (!e.oculta) visiblesTotal++;
                const coincide = !q || sinTildes(f.querySelector('[data-fq-texto]').value + ' ' + f.dataset.original + ' ' + f.querySelector('.seg-fq-num').textContent).includes(q);
                if (coincide) { cuentas.todas++; if (e.ocultable) cuentas.ocultables++; if (e.oculta) cuentas.ocultas++; if (e.editada) cuentas.editadas++; }
                f.hidden = !(coincide && pasaFiltro(e, filtro));
            });
            secciones.forEach(s => {
                const propias = [...s.querySelectorAll('[data-fq]')];
                const mostradas = propias.filter(f => !f.hidden).length;
                s.hidden = mostradas === 0;
                if (mostradas) alguna = true;
                if ((q || filtro !== 'todas') && mostradas) s.open = true;
                s.querySelector('[data-fq-visibles]').textContent = `${propias.filter(f => !f.classList.contains('is-oculta')).length} de ${propias.length}`;
            });
            Object.entries(cuentas).forEach(([k, v]) => { nucleo.querySelector(`[data-fq-cuenta="${k}"]`).textContent = v; });
            nucleo.querySelector('[data-total-visibles]').textContent = `${visiblesTotal} de ${filas.length} visibles`;
            nucleo.querySelector('[data-fq-vacio]').hidden = alguna;
        };
        nucleo.addEventListener('change', e => { if (e.target.matches('[data-visible], [data-fq-filtro]')) pintar(); });
        nucleo.addEventListener('input', e => { if (e.target.matches('[data-fq-buscar]')) pintar(); });
        nucleo.addEventListener('focusout', e => { if (e.target.matches('[data-fq-texto]')) pintar(); });
        nucleo.addEventListener('click', e => {
            const ver = e.target.closest('[data-fq-ver-ayuda]');
            if (ver) {
                const caja = ver.closest('[data-fq]').querySelector('[data-fq-ayuda]'), campo = caja.querySelector('input');
                const abrir = caja.hidden;
                if (!abrir && campo.value.trim() && !confirm('¿Quitar la ayuda de esta pregunta?')) return;
                caja.hidden = !abrir; if (!abrir) campo.value = '';
                ver.setAttribute('aria-expanded', String(abrir)); ver.classList.toggle('is-activo', abrir);
                if (abrir) campo.focus();
                return;
            }
            const restaurar = e.target.closest('[data-fq-restaurar]');
            if (restaurar) { const f = restaurar.closest('[data-fq]'), t = f.querySelector('[data-fq-texto]'); t.value = f.dataset.original; t.focus(); pintar(); return; }
            const todas = e.target.closest('[data-fq-todas]');
            if (todas) { todas.closest('[data-fq-seccion]').querySelectorAll('[data-visible]').forEach(i => { i.checked = todas.dataset.fqTodas === '1'; }); pintar(); }
        });
        nucleo.querySelector('[data-abrir-todo]').addEventListener('click', e => {
            const abrir = secciones.some(d => !d.open && !d.hidden);
            secciones.forEach(d => { d.open = abrir; });
            e.currentTarget.innerHTML = abrir ? '<i class="fas fa-compress-alt"></i> Cerrar todo' : '<i class="fas fa-expand-alt"></i> Abrir todo';
        });
        pintar();
    }
    sync();
})();
</script>
@endpush
