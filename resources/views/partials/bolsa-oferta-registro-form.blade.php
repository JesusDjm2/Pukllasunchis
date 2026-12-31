{{--
    Formulario público de registro de oferta (bolsa de trabajo).
    Variables: $prefix (string, ids únicos), $redirectTo ('bolsa'|'index')
--}}
@php
    $prefix = $prefix ?? 'bolsa_form';
    $redirectTo = $redirectTo ?? 'bolsa';
    $listadoAnio = $listadoAnio ?? null;
    $listadoMes = $listadoMes ?? null;
@endphp
<form action="{{ route('bolsa-trabajo.ofertas.store') }}" method="POST" enctype="multipart/form-data"
    id="{{ $prefix }}_form">
    @csrf
    <input type="hidden" name="form_context" value="bolsa_oferta">
    <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
    @if ($listadoAnio !== null && $listadoAnio !== '')
        <input type="hidden" name="bolsa_listado_anio" value="{{ $listadoAnio }}">
    @endif
    @if ($listadoMes !== null && $listadoMes !== '')
        <input type="hidden" name="bolsa_listado_mes" value="{{ $listadoMes }}">
    @endif
    <style>
        .bolsa-oferta-registro-form .bo-reg-section {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #a2691f;
            margin: 0 0 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }

        .bolsa-oferta-registro-form .form-group {
            margin-bottom: 1.05rem;
        }

        .bolsa-oferta-registro-form label {
            font-weight: 600;
            font-size: 0.82rem;
            color: #334155;
            margin-bottom: 0.35rem;
            display: block;
        }

        .bolsa-oferta-registro-form .form-control {
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            padding: 0.5rem 0.8rem;
            font-size: 0.9rem;
            color: #1e293b;
            height: auto;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .bolsa-oferta-registro-form .form-control:focus {
            border-color: #cd9244;
            box-shadow: 0 0 0 3px rgba(205, 146, 68, 0.18);
        }

        .bolsa-oferta-registro-form .bolsa-form-separador {
            border: none;
            border-top: 1px solid #e2e8f0;
            margin: 1.35rem 0 1.15rem;
        }

        .bolsa-oferta-registro-form .bo-reg-dropzone {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 0.95rem;
            border: 1.5px dashed #cbd5e1;
            border-radius: 9px;
            background: #f8fafc;
            cursor: pointer;
            transition: border-color 0.18s ease, background 0.18s ease;
        }

        .bolsa-oferta-registro-form .bo-reg-dropzone:hover {
            border-color: #cd9244;
            background: rgba(205, 146, 68, 0.05);
        }

        .bolsa-oferta-registro-form .bo-reg-dropzone i {
            font-size: 1.25rem;
            color: #cd9244;
            flex-shrink: 0;
        }

        .bolsa-oferta-registro-form .bo-reg-preview {
            margin-top: 0.65rem;
            padding: 0.5rem;
            border-radius: 8px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            text-align: center;
            display: none;
        }

        .bolsa-oferta-registro-form .bo-reg-preview img {
            max-width: 100%;
            max-height: 240px;
            object-fit: contain;
            border-radius: 6px;
        }

        .bolsa-oferta-registro-form .bolsa-form-envio {
            margin-top: 1.5rem;
            text-align: center;
        }

        .bolsa-oferta-registro-form .bo-reg-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-width: 210px;
            padding: 0.7rem 1.75rem;
            border: 0;
            border-radius: 9px;
            background: #cd9244;
            color: #fff;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.18s ease, box-shadow 0.18s ease;
        }

        .bolsa-oferta-registro-form .bo-reg-submit:hover {
            background: #b9823b;
            box-shadow: 0 6px 18px rgba(205, 146, 68, 0.28);
        }

        @media (max-width: 575.98px) {
            .bolsa-oferta-registro-form .bo-reg-submit { width: 100%; }
        }
    </style>

    <div class="bolsa-oferta-registro-form">
        <div class="bo-reg-section"><i class="fas fa-bullhorn"></i> Información de la convocatoria</div>

        <div class="form-group">
            <label for="{{ $prefix }}_nombre">Se requiere <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="{{ $prefix }}_nombre" name="nombre"
                placeholder="Ej. Docente de Inicial / Auxiliar de Primaria"
                value="{{ old('nombre') }}" required maxlength="255">
        </div>

        <div class="form-group">
            <label for="{{ $prefix }}_detalles">Detalles del anuncio</label>
            <textarea class="form-control" id="{{ $prefix }}_detalles" name="detalles" rows="5"
                placeholder="Ubicación, modalidad, requisitos, honorarios y forma de postulación…">{{ old('detalles') }}</textarea>
        </div>

        <div class="form-group">
            <label for="{{ $prefix }}_numero_correo">N.° de contacto / correo</label>
            <input type="text" class="form-control" id="{{ $prefix }}_numero_correo"
                name="numero_correo" placeholder="Ej. correo@institucion.edu.pe o 984 000 000"
                value="{{ old('numero_correo') }}" maxlength="50">
        </div>

        <div class="form-group">
            <label for="{{ $prefix }}_imagen">Flyer o imagen <small class="text-muted font-weight-normal">(opcional &middot; JPG, PNG, WEBP)</small></label>
            <label for="{{ $prefix }}_imagen" class="bo-reg-dropzone mb-0">
                <i class="fas fa-cloud-upload-alt"></i>
                <span class="small text-secondary font-weight-bold" id="{{ $prefix }}_img_name">Seleccionar imagen del flyer</span>
            </label>
            <input type="file" class="d-none" id="{{ $prefix }}_imagen" name="imagen"
                accept=".jpg,.jpeg,.png,.webp">
            <div class="bo-reg-preview" id="{{ $prefix }}_preview">
                <img id="{{ $prefix }}_preview_img" src="" alt="Vista previa del flyer">
            </div>
        </div>

        <hr class="bolsa-form-separador">
        <div class="bo-reg-section"><i class="fas fa-user-check"></i> Datos de quién publica</div>

        <div class="row">
            <div class="form-group col-12 col-sm-6">
                <label for="{{ $prefix }}_nombre_publicador">Nombre completo <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="{{ $prefix }}_nombre_publicador"
                    name="nombre_publicador" value="{{ old('nombre_publicador') }}" required maxlength="255">
            </div>
            <div class="form-group col-12 col-sm-6">
                <label for="{{ $prefix }}_telefono_publicador">Teléfono <small class="text-muted font-weight-normal">(opcional)</small></label>
                <input type="text" class="form-control" id="{{ $prefix }}_telefono_publicador"
                    name="telefono_publicador" value="{{ old('telefono_publicador') }}" maxlength="50">
            </div>
        </div>

        <div class="form-group">
            <label for="{{ $prefix }}_relacion_publicador">Relación con la institución <small class="text-muted font-weight-normal">(opcional)</small></label>
            <select class="form-control" id="{{ $prefix }}_relacion_publicador" name="relacion_publicador">
                <option value="">Seleccionar...</option>
                @foreach (['Soy de la Asociación Pukllasunchis', 'Alumno de la EESPPP', 'Externo a la Asociación'] as $opcion)
                    <option value="{{ $opcion }}" {{ old('relacion_publicador') === $opcion ? 'selected' : '' }}>
                        {{ $opcion }}</option>
                @endforeach
            </select>
        </div>

        <div class="bolsa-form-envio">
            <button type="submit" class="bo-reg-submit">
                <i class="fas fa-paper-plane"></i> Enviar registro
            </button>
        </div>
    </div>

    <script>
        (function () {
            var input = document.getElementById('{{ $prefix }}_imagen');
            var label = document.getElementById('{{ $prefix }}_img_name');
            var wrap = document.getElementById('{{ $prefix }}_preview');
            var img = document.getElementById('{{ $prefix }}_preview_img');
            if (!input || !wrap || !img) return;
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (!file) return;
                if (label) label.textContent = file.name;
                var reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    wrap.style.display = 'block';
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>
</form>
