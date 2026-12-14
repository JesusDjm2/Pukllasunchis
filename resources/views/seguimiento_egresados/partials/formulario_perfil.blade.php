{{-- Formulario de seguimiento del egresado: las mismas preguntas en su perfil, en la entrevista del docente y en el
     formulario sin sesión. Variables: $esEntrevista, $esPublico, $ultima, $antecedentesHistoricos, $campanaId, $grupoFormacion.
     Las preguntas las arma public/js/perfil-egresado.js (window.PUKLLA_PERFIL). --}}
@php $esPublico = $esPublico ?? false; $esEntrevista = $esEntrevista ?? false; @endphp
<form id="perfil-form">
<section>
    <div class="d-flex flex-wrap justify-content-between align-items-center">
        <h2>1 · Contacto y residencia</h2>
        @unless($esPublico)
        <span class="seg-origen-chip {{ $ultima ? 'seg-origen-confirmado' : 'seg-origen-verificar' }}">
            {{ $ultima ? 'Precargado desde última confirmación' : 'Precargado desde ficha / encuesta (por confirmar)' }}
        </span>
        @endunless
    </div>
    <div class="seg-grid" id="contacto"></div>
    <div id="residencia"></div>
    <details class="mt-2" id="discrepancia-det">
        <summary>¿Algún dato oficial (programa, año de egreso o titulación) no es correcto?</summary>
        <p><small>Reporta aquí cualquier diferencia respecto a tu expediente oficial para que Coordinación y Secretaría Académica lo verifiquen sin alterar directamente las actas.</small></p>
        <div id="discrepancia"></div>
    </details>
    @unless($esEntrevista)
        <details><summary>Contacto alternativo para campañas (opcional)</summary><p>Un contacto de emergencia no se usa para campañas sin tu autorización específica.</p><div id="alterno"></div></details>
    @endunless
</section>

<section>
    <div class="d-flex flex-wrap justify-content-between align-items-center">
        <h2>2 · Trabajo y trayectoria laboral</h2>
        @unless($esPublico)<span class="seg-origen-chip seg-origen-confirmado">Episodios longitudinales activos e históricos</span>@endunless
    </div>
    @if(!$esPublico && !empty($antecedentesHistoricos))
        <details class="mb-3">
            <summary>Antecedentes declarados en encuestas y cortes previos ({{ count($antecedentesHistoricos) }}) — Referencia para contraste</summary>
            @foreach($antecedentesHistoricos as $ant)
                <div class="job">
                    <p class="mb-1"><strong>{{ $ant['fuente_nombre'] }}</strong> · Corte: {{ $ant['fecha_corte'] }} · Fecha de observación: {{ $ant['observada_en'] }}
                        <span class="seg-origen-chip seg-origen-confirmado">{{ $ant['naturaleza'] }} ({{ $ant['calidad'] }}) · Vínculo: {{ $ant['trayectoria_tipo'] }}</span>
                    </p>
                    <p class="mb-1">Situación declarada en ese corte: <strong>{{ $ant['situacion_laboral_declarada'] }}</strong>
                        @if($ant['insercion_educativa_declarada']) · {{ $ant['insercion_educativa_declarada'] }}@endif
                        @if($ant['sector_declarado']) · Sector: {{ $ant['sector_declarado'] }}@endif
                        @if($ant['cargo_declarado']) · Cargo/función: {{ $ant['cargo_declarado'] }}@endif
                        @if($ant['lugar_trabajo_texto_origen']) · Lugar (texto origen): {{ $ant['lugar_trabajo_texto_origen'] }}@endif
                    </p>
                    @if($ant['satisfaccion_historica_archivo'])<p class="mb-0"><small>Satisfacción histórica (archivo previo): {{ $ant['satisfaccion_historica_archivo'] }}</small></p>@endif
                </div>
            @endforeach
        </details>
    @endif
    <div id="situacion"></div>
    <p>Conservamos tus empleos anteriores. Para concluir un empleo, registra su fecha de fin; puedes tener varios empleos actuales.</p>
    <div id="trabajos"></div>
    <button type="button" id="agregar">Añadir un empleo</button>
</section>

<section>
    <h2>3 · Formación y acompañamiento</h2>
    @if(!$esPublico && !empty($antecedentesHistoricos) && collect($antecedentesHistoricos)->contains(fn($a) => !empty($a['aporte_formacion_original']) || !empty($a['necesidades_formacion_original'])))
        <details class="mb-3">
            <summary>Expectativas formativas declaradas en cortes anteriores</summary>
            @foreach($antecedentesHistoricos as $ant)
                @if($ant['aporte_formacion_original'] || $ant['necesidades_formacion_original'])
                    <div class="job">
                        <p class="mb-1"><strong>{{ $ant['fuente_nombre'] }} ({{ $ant['fecha_corte'] }})</strong></p>
                        @if($ant['aporte_formacion_original'])<p class="mb-1"><small>Aporte de formación declarado: {{ $ant['aporte_formacion_original'] }}</small></p>@endif
                        @if($ant['necesidades_formacion_original'])<p class="mb-0"><small>Necesidades formativas declaradas: {{ $ant['necesidades_formacion_original'] }}</small></p>@endif
                    </div>
                @endif
            @endforeach
        </details>
    @endif
    <div id="formacion"></div>
    @unless($esEntrevista)
        <fieldset><legend>¿Hay algo en lo que te gustaría recibir apoyo de Pukllasunchis? (opcional)</legend><div id="apoyo"></div></fieldset>
        @if (config('seguimiento.modulos_extra') && Route::has('ayllu.perfil'))
            <p><a href="{{ route('ayllu.perfil') }}">Editar mi presentación en Ayllu Puklla y regalar una frase o saludo →</a></p>
        @endif
    @endunless
</section>

<details><summary>4 · Mi vínculo con las comunidades (opcional)</summary><p>Queremos conocer los caminos que has construido con las comunidades, hayas permanecido, regresado o llegado a una comunidad distinta de la tuya.</p><div id="comunidad"></div></details>
<details><summary>5 · Encuentros y talleres (opcional)</summary><div id="encuentros"></div></details>

{{-- Preguntas propias de la campaña (las agrega Coordinación en «Formulario»); las arma perfil-egresado.js. --}}
<section id="seccion-extras" hidden>
    <h2>Preguntas de esta campaña</h2>
    <div class="seg-grid" id="extras"></div>
</section>

@if($esEntrevista)
    <section>
        <label><input type="checkbox" id="confirmacion-verbal" required>El egresado confirmó verbalmente los datos registrados en esta entrevista.</label>
        <p>Las observaciones del docente se registran en la llamada, separadas de las respuestas del egresado.</p>
    </section>
@endif

<div class="sticky">
    <button type="submit">{{ $esPublico ? 'Enviar mis respuestas' : ($esEntrevista ? 'Confirmar actualización de campaña' : 'Confirmar y guardar mi perfil') }}</button>
    @if($esPublico)
    @elseif(!$esEntrevista)
        <button type="button" class="secondary" id="borrador">Guardar y continuar después</button>
    @else
        <a class="button secondary" href="{{ route('seguimiento-egresados.mis-asignaciones', array_filter(['campana_id' => $campanaId, 'grupo_formacion' => $grupoFormacion ?? null])) }}">Volver a Mis entrevistas</a>
    @endif
    <p id="estado" role="status" aria-live="polite"></p>
</div>
</form>
