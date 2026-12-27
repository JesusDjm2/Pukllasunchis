<div class="row">
    <div class="col-lg-12">
        <h4 class="mb-2 mt-2">Datos Personales</h4>
    </div>
    <div class="col-lg-6 mb-2">
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" class="form-control form-control-sm @error('email') is-invalid @enderror" id="email"
                name="email" value="{{ old('email', optional($user)->email) }}"
                @if (auth()->check()) readonly @endif required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-lg-6 mb-2">
        <label for="dni">DNI:</label>
        <input type="text" class="form-control form-control-sm @error('dni') is-invalid @enderror" id="dni"
            name="dni" value="{{ old('dni', optional($user)->dni) }}"
            @if (auth()->check()) readonly @endif required>
        @error('dni')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @if (auth()->check())
        <div class="col-lg-6 mb-2">
            <label for="programa_id">Programa:</label>
            <select id="programa_selector" name="programa_id" class="form-control form-control-sm" required readonly>
                <option selected disabled>Elegir Programa:</option>
                @foreach ($programas as $programa)
                    <option value="{{ $programa->id }}"
                        {{ old('programa_id', optional(auth()->user()->programa)->id) == $programa->id ? 'selected' : '' }}>
                        {{ $programa->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-6 mb-2">
            <label for="ciclo_id">Ciclo: <span class="text-danger">*</span></label>
            <select class="form-control form-control-sm mb-2 @error('ciclo_id') is-invalid @enderror"
                id="ciclo_selector" name="ciclo_id" required readonly>
                <option value="" disabled>Seleccionar Ciclo</option>
                @foreach ($ciclos as $ciclo)
                    <option value="{{ $ciclo->id }}"
                        {{ old('ciclo_id', optional(auth()->user()->ciclo)->id) == $ciclo->id ? 'selected' : '' }}>
                        {{ $ciclo->nombre }}
                    </option>
                @endforeach
            </select>
            @error('ciclo_id')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('programa_selector').addEventListener('mousedown', function(event) {
                    event.preventDefault();
                });

                document.getElementById('ciclo_selector').addEventListener('mousedown', function(event) {
                    event.preventDefault();
                });
            });
        </script>
    @else
        <div class="col-lg-6 mb-2">
            <label for="programa_id">Programa:</label>
            <select id="programa_selector" name="programa_id" class="form-control form-control-sm" required>
                <option selected disabled>Elegir Programa:</option>
                @foreach ($programas as $programa)
                    <option value="{{ $programa->id }}" {{ old('programa_id') == $programa->id ? 'selected' : '' }}>
                        {{ $programa->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-6 mb-2">
            <label>Ciclo: <span class="text-danger">*</span></label>
            <select class="form-control form-control-sm mb-2 @error('ciclo_id') is-invalid @enderror"
                id="ciclo_selector" name="ciclo_id" required>
                <option value="" disabled {{ old('ciclo_id') ? '' : 'selected' }}>Elegir Ciclo</option>
                @foreach ($ciclos as $ciclo)
                    <option value="{{ $ciclo->id }}" {{ old('ciclo_id') == $ciclo->id ? 'selected' : '' }}>
                        {{ $ciclo->nombre }}
                    </option>
                @endforeach
            </select>
            @error('ciclo_id')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>
    @endif

    <div class="col-lg-6 mb-2">
        <label for="nombres">Nombres:</label>
        <input type="text" class="form-control form-control-sm @error('nombres') is-invalid @enderror" id="nombres"
            name="nombres" value="{{ old('nombres', optional($user)->name) }}"
            @if (auth()->check()) readonly @endif required>
        @error('nombres')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-lg-6 mb-2">
        <label for="apellidos">Apellidos:</label>
        <input type="text" class="form-control form-control-sm @error('apellidos') is-invalid @enderror"
            id="apellidos" name="apellidos" value="{{ old('apellidos', optional($user)->apellidos) }}"
            @if (auth()->check()) readonly @endif required>
        @error('apellidos')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-lg-6 mb-2">
        <label for="numero">Celular:</label>
        <input type="text" class="form-control form-control-sm @error('numero') is-invalid @enderror" id="numero"
            name="numero" value="{{ old('numero', optional($user)->telefono) }}"
            @if (auth()->check())  @endif required>

        @error('numero')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-lg-6 mb-2">
        <label for="numero_referencia">Celular de contacto de emergencia:</label>
        <input type="text" class="form-control form-control-sm @error('numero_referencia') is-invalid @enderror"
            id="numero_referencia" name="numero_referencia" value="{{ old('numero_referencia') }}" required>
        @error('numero_referencia')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-lg-6 mb-2">
        <label for="procedencia_familiar">¿Su familia procede de una comunidad?:</label>
        <select class="form-control form-control-sm @error('procedencia_familiar') is-invalid @enderror"
            id="procedencia_familiar" name="procedencia_familiar" required>
            <option value="" disabled {{ old('procedencia_familiar') ? '' : 'selected' }}>Selecciona una opción
            </option>
            <option value="Sí, yo aún vivo en la comunidad"
                {{ old('procedencia_familiar') == 'Sí, yo aún vivo en la comunidad' ? 'selected' : '' }}>
                Sí, yo aún vivo en la comunidad
            </option>
            <option value="Sí, mis padres aún viven en la comunidad"
                {{ old('procedencia_familiar') == 'Sí, mis padres aún viven en la comunidad' ? 'selected' : '' }}>
                Sí, mis padres aún viven en la comunidad
            </option>
            <option value="Sí, mis abuelos aún viven en la comunidad"
                {{ old('procedencia_familiar') == 'Sí, mis abuelos aún viven en la comunidad' ? 'selected' : '' }}>
                Sí, mis abuelos aún viven en la comunidad
            </option>
            <option value="Sí, pero ya no vivimos en la comunidad"
                {{ old('procedencia_familiar') == 'Sí, pero ya no vivimos en la comunidad' ? 'selected' : '' }}>
                Sí, pero ya no vivimos en la comunidad
            </option>
            <option value="No, mi familia procede de una zona urbana"
                {{ old('procedencia_familiar') == 'No, mi familia procede de una zona urbana' ? 'selected' : '' }}>
                No, mi familia procede de una zona urbana
            </option>
        </select>
        @error('procedencia_familiar')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-lg-6">
        <label for="direccion">Domicilio: <small> (Comunidad, distrito y provincia. Detalla:
                calle-número/barrio-lote)</small></label>
        <input type="text" class="form-control form-control-sm mb-2 @error('direccion') is-invalid @enderror"
            name="direccion" value="{{ old('direccion', isset($alumno) ? $alumno->direccion : '') }}" required>
        @error('direccion')
            <span class="invalid-feedback" role="alert">
                <strong>{{ $message }}</strong>
            </span>
        @enderror
    </div>

    <div class="col-lg-6">
        <label for="lugar_nacimiento">Lugar de Nacimiento:<span class="text-danger">*</span>
            <small>(Detallar: Región, Provincia, Distrito y dirección)</small>
        </label>
        <input type="text"
            class="form-control form-control-sm mb-2 @error('lugar_nacimiento') is-invalid @enderror"
            name="lugar_nacimiento" value="{{ old('lugar_nacimiento') }}"
            placeholder="Ejemplo: Cusco, Cusco, Santiago, Urb, BloqueA-2" required>
        @error('lugar_nacimiento')
            <span class="invalid-feedback" role="alert">{{ $message }}</span>
        @enderror
    </div>

    <div class="col-lg-6">
        <label for="permanencia_vivienda">Permanencia en la vivienda:<span class="text-danger">*</span>
            <small>(Selecciona la opción que mejor describa tu situación)</small>
        </label>
        <select class="form-control form-control-sm mb-2 @error('permanencia_vivienda') is-invalid @enderror"
            name="permanencia_vivienda" required>
            <option value="" disabled selected>Selecciona una opción</option>
            <option value="Vivo permanentemente en Cusco ciudad"
                {{ old('permanencia_vivienda') == 'Vivo permanentemente en Cusco ciudad' ? 'selected' : '' }}>Vivo
                permanentemente en Cusco ciudad</option>
            <option value="Vivo en comunidad y me traslado al Cusco todos los días para estudiar"
                {{ old('permanencia_vivienda') == 'Vivo en comunidad y me traslado al Cusco todos los días para estudiar' ? 'selected' : '' }}>
                Vivo en comunidad y me traslado al Cusco todos los días para estudiar</option>
            <option value="Estoy en Cusco de lunes a viernes y los fines de semana en mi comunidad"
                {{ old('permanencia_vivienda') == 'Estoy en Cusco de lunes a viernes y los fines de semana en mi comunidad' ? 'selected' : '' }}>
                Estoy en Cusco de lunes a viernes y los fines de semana en mi comunidad</option>
            <option value="Vivo en comunidad y me traslado al Cusco fines de semana"
                {{ old('permanencia_vivienda') == 'Vivo en comunidad y me traslado al Cusco fines de semana' ? 'selected' : '' }}>
                Vivo en comunidad y me traslado al Cusco fines de semana
            </option>
        </select>
        @error('permanencia_vivienda')
            <span class="invalid-feedback" role="alert">{{ $message }}</span>
        @enderror
    </div>
    <script>
        function toggleOtroSector() {
            var select = document.getElementById("sector_laboral_select");
            var inputOtro = document.getElementById("sector_laboral_otro");
            var hiddenInput = document.getElementById("sector_laboral_hidden");

            if (select.value === "Otro") {
                inputOtro.style.display = "block";
                inputOtro.required = true;
                hiddenInput.value = inputOtro.value;
            } else {
                inputOtro.style.display = "none";
                inputOtro.required = false;
                inputOtro.value = "";
                hiddenInput.value = select.value;
            }
        }

        document.getElementById("sector_laboral_otro").addEventListener("input", function() {
            document.getElementById("sector_laboral_hidden").value = this.value;
        });

        document.addEventListener("DOMContentLoaded", function() {
            toggleOtroSector();
        });
    </script>

    <div class="col-lg-6 mb-2">
        <label for="te_consideras">Por tus antepasados y de acuerdo a tus costumbres, te consideras:</label>
        <select class="form-control form-control-sm @error('te_consideras') is-invalid @enderror" id="te_consideras"
            name="te_consideras" required>
            <option value="" disabled selected>Selecciona una opción</option>
            <option value="quechua" {{ old('te_consideras') == 'quechua' ? 'selected' : '' }}>Quechua</option>
            <option value="aymara" {{ old('te_consideras') == 'aymara' ? 'selected' : '' }}>Aymara</option>
            <option value="nativo_amazonia" {{ old('te_consideras') == 'nativo_amazonia' ? 'selected' : '' }}>Nativo o
                indígena de la Amazonía</option>
            <option value="negro_moreno_zambo" {{ old('te_consideras') == 'negro_moreno_zambo' ? 'selected' : '' }}>
                Negro/Moreno/Zambo mulato/Pueblo afroperuano o afrodescendiente</option>
            <option value="blanco" {{ old('te_consideras') == 'blanco' ? 'selected' : '' }}>Blanco</option>
            <option value="mestizo" {{ old('te_consideras') == 'mestizo' ? 'selected' : '' }}>Mestizo</option>
            <option value="otro_pueblo_indigena"
                {{ old('te_consideras') == 'otro_pueblo_indigena' ? 'selected' : '' }}>Perteneciente o parte de otro
                pueblo indígena u originario</option>
            <option value="no_sabe_no_responde" {{ old('te_consideras') == 'no_sabe_no_responde' ? 'selected' : '' }}>
                No sabe/No responde</option>
            <option value="otro" {{ old('te_consideras') == 'otro' ? 'selected' : '' }}>Otro</option>
        </select>
        @error('te_consideras')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="row">
        <div class="col-lg-6 mb-2">
            <label for="lengua_1">Lengua materna:</label>
            <select class="form-control form-control-sm @error('lengua_1') is-invalid @enderror" id="lengua_1"
                name="lengua_1" required>
                <option value="" disabled>Selecciona una opción</option>
                <option value="Quechua" {{ old('lengua_1') == 'Quechua' ? 'selected' : '' }}>Quechua</option>
                <option value="Castellano" {{ old('lengua_1') == 'Castellano' ? 'selected' : '' }}>Castellano</option>
                <option value="Otro" {{ old('lengua_1') == 'Otro' ? 'selected' : '' }}>Otro</option>
            </select>
            @error('lengua_1')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-lg-6 mb-2">
            <label for="lengua_2">Lengua secundaria:</label>
            <select class="form-control form-control-sm @error('lengua_2') is-invalid @enderror" id="lengua_2"
                name="lengua_2" required>
                <option value="" disabled>Selecciona una opción</option>
                <option value="Quechua" {{ old('lengua_2') == 'Quechua' ? 'selected' : '' }}>Quechua</option>
                <option value="Castellano" {{ old('lengua_2') == 'Castellano' ? 'selected' : '' }}>Castellano</option>
                <option value="Otro" {{ old('lengua_2') == 'Otro' ? 'selected' : '' }}>Otro</option>
            </select>
            @error('lengua_2')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const lengua1 = document.getElementById('lengua_1');
            const lengua2 = document.getElementById('lengua_2');

            // Guardar todas las opciones originales
            const opcionesOriginales = Array.from(lengua2.options).map(opt => ({
                value: opt.value,
                text: opt.text,
                disabled: opt.disabled
            }));

            function actualizarOpcionesLengua2() {
                const seleccionLengua1 = lengua1.value;
                // Limpiar opciones actuales
                lengua2.innerHTML = '';
                // Agregar opción por defecto
                const defaultOption = document.createElement('option');
                defaultOption.value = '';
                defaultOption.disabled = true;
                defaultOption.selected = true;
                defaultOption.textContent = 'Selecciona una opción';
                lengua2.appendChild(defaultOption);
                // Filtrar y agregar opciones (excluir la seleccionada en lengua 1)
                opcionesOriginales.forEach(opcion => {
                    // Saltar la opción vacía y la seleccionada en lengua 1
                    if (opcion.value && opcion.value !== seleccionLengua1) {
                        const option = document.createElement('option');
                        option.value = opcion.value;
                        option.textContent = opcion.text;

                        // Mantener el valor de old si existe y es válido
                        const oldValue = '{{ old('lengua_2') }}';
                        if (oldValue && opcion.value === oldValue && oldValue !== seleccionLengua1) {
                            option.selected = true;
                        }

                        lengua2.appendChild(option);
                    }
                });
                // Si no hay opciones disponibles, deshabilitar el select
                if (lengua2.options.length <= 1) {
                    lengua2.disabled = true;
                    // Mostrar mensaje de error personalizado
                    if (!document.getElementById('lengua2-error')) {
                        const errorDiv = document.createElement('div');
                        errorDiv.id = 'lengua2-error';
                        errorDiv.className = 'invalid-feedback d-block';
                        errorDiv.textContent = 'No hay opciones disponibles para Lengua secundaria';
                        lengua2.parentNode.appendChild(errorDiv);
                    }
                } else {
                    lengua2.disabled = false;
                    const errorDiv = document.getElementById('lengua2-error');
                    if (errorDiv) errorDiv.remove();
                }
            }
            // Ejecutar al cargar la página (para mantener estado después de error)
            actualizarOpcionesLengua2();

            // Ejecutar al cambiar lengua 1
            lengua1.addEventListener('change', actualizarOpcionesLengua2);
        });
    </script>
    <div class="col-lg-6 mb-2">
        <label for="estado_civil">Estado Civil: <span class="text-danger">*</span></label>
        <select class="form-control form-control-sm mb-2 @error('estado_civil') is-invalid @enderror"
            name="estado_civil" required>
            <option disabled selected>Seleccionar estado civil</option>
            <option value="Casado"
                {{ old('estado_civil', isset($alumno) ? $alumno->estado_civil : '') == 'Casado' ? 'selected' : '' }}>
                Casado</option>
            <option value="Soltero"
                {{ old('estado_civil', isset($alumno) ? $alumno->estado_civil : '') == 'Soltero' ? 'selected' : '' }}>
                Soltero</option>
            <option value="Viudo"
                {{ old('estado_civil', isset($alumno) ? $alumno->estado_civil : '') == 'Viudo' ? 'selected' : '' }}>
                Viudo</option>
            <option value="Divorciado"
                {{ old('estado_civil', isset($alumno) ? $alumno->estado_civil : '') == 'Divorciado' ? 'selected' : '' }}>
                Divorciado</option>
            <option value="Conviviente"
                {{ old('estado_civil', isset($alumno) ? $alumno->estado_civil : '') == 'Conviviente' ? 'selected' : '' }}>
                Conviviente
            </option>
        </select>
        @error('estado_civil')
            <span class="invalid-feedback" role="alert">
                <strong>{{ $message }}</strong>
            </span>
        @enderror
    </div>

    <div class="col-lg-6 mb-2">
        <label class="d-block">¿Eres padre/madre soltero?</label>
        <div class="form-check form-check-inline">
            <input class="form-check-input @error('p_m_soltero') is-invalid @enderror" type="radio"
                name="p_m_soltero" id="soltero_si" value="1" {{ old('p_m_soltero') == '1' ? 'checked' : '' }}>
            <label class="form-check-label" for="soltero_si">Sí</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input @error('p_m_soltero') is-invalid @enderror" type="radio"
                name="p_m_soltero" id="soltero_no" value="0" {{ old('p_m_soltero') == '0' ? 'checked' : '' }}>
            <label class="form-check-label" for="soltero_no">No</label>
        </div>
        @error('p_m_soltero')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-lg-6 mb-2">
        <label for="num_hijos">Número de Hijos:</label>
        <input type="number" class="form-control form-control-sm @error('num_hijos') is-invalid @enderror"
            id="num_hijos" name="num_hijos" value="{{ old('num_hijos') }}" required>
        @error('num_hijos')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-lg-6 mb-2">
        <label for="sector_socioeconomico">¿A qué sector socioeconómico perteneces?:</label>
        <select class="form-control form-control-sm @error('sector_socioeconomico') is-invalid @enderror"
            id="sector_socioeconomico" name="sector_socioeconomico" required>
            <option disabled selected>Selecciona una opción</option>
            <option value="popular" {{ old('sector_socioeconomico') == 'popular' ? 'selected' : '' }}>Popular</option>
            <option value="medio" {{ old('sector_socioeconomico') == 'medio' ? 'selected' : '' }}>Medio</option>
            <option value="medio_alto" {{ old('sector_socioeconomico') == 'medio_alto' ? 'selected' : '' }}>Medio Alto
            </option>
            <option value="alto" {{ old('sector_socioeconomico') == 'alto' ? 'selected' : '' }}>Alto</option>
        </select>
        @error('sector_socioeconomico')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-lg-6 mb-2">
        <label for="num_comprobante">N° Boleta de pago:
            <small> <span class="text-primary" type="button" data-toggle="modal" data-target="#exampleModal">
                    Ejemplo
                </span></small>
        </label>
        <div class="input-group">
            <input type="text" class="form-control form-control-sm @error('num_comprobante') is-invalid @enderror"
                id="num_comprobante" name="num_comprobante"
                value="{{ optional($user)->beca == 1 ? 'Beca' : (optional($user)->exonerado_pago == 1 ? 'Exonerado' : (old('num_comprobante') ?: '')) }}"
                @if (auth()->check() && (optional($user)->beca == 1 || optional($user)->exonerado_pago == 1)) readonly @endif required>
        </div>
        @error('num_comprobante')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <img src="{{ asset('img/novedades/Boleta-de-pago-PPD.webp') }}" alt="">
            </div>
        </div>
    </div>
</div>
