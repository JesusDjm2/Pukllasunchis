@php
    $__u = auth()->user();
    $__layout = $__u && $__u->hasRole("admin")
        ? "layouts.admin"
        : ($__u && $__u->hasRole("docente")
            ? "layouts.docente"
            : "layouts.bolsa");
@endphp
@extends($__layout)
@section('titulo')
    <title>Editar oferta — Bolsa de trabajo</title>
@endsection
@section('contenido')
    <style>
        .bo-edit-wrap { background: #f4f6f9; min-height: calc(100vh - 70px); padding: 1.5rem 1.25rem 3rem; }
        .bo-edit-header {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;
            background: linear-gradient(135deg, #1b2a4a 0%, #2c3e5a 100%);
            color: #fff; border-radius: 14px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
            box-shadow: 0 8px 24px rgba(27, 42, 74, 0.14);
        }
        .bo-edit-kicker { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #e2b16e; margin-bottom: 0.2rem; }
        .bo-edit-title { font-size: 1.35rem; font-weight: 800; margin: 0; color: #fff; line-height: 1.25; }
        .bo-edit-sub { font-size: 0.85rem; color: rgba(255, 255, 255, 0.78); margin: 0.25rem 0 0; }
        .bo-edit-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .bo-btn-ghost {
            display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.48rem 0.95rem;
            border-radius: 8px; border: 1px solid rgba(255, 255, 255, 0.28);
            background: rgba(255, 255, 255, 0.10); color: #fff !important;
            font-size: 0.84rem; font-weight: 600; text-decoration: none !important;
            transition: background 0.18s ease, border-color 0.18s ease;
        }
        .bo-btn-ghost:hover { background: rgba(255, 255, 255, 0.2); border-color: rgba(255, 255, 255, 0.5); }

        .bo-card {
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 14px; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.25rem; overflow: hidden;
        }
        .bo-card-head {
            display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;
            padding: 0.9rem 1.25rem; border-bottom: 1px solid #eef2f6; background: #fbfcfd;
        }
        .bo-card-title { font-size: 0.88rem; font-weight: 700; color: #1e293b; margin: 0; display: flex; align-items: center; gap: 0.5rem; }
        .bo-card-title i { color: #cd9244; }
        .bo-card-body { padding: 1.25rem; }

        .bo-label { font-size: 0.78rem; font-weight: 700; letter-spacing: 0.03em; text-transform: uppercase; color: #475569; margin-bottom: 0.4rem; display: block; }
        .bo-edit-wrap .form-control {
            border-radius: 9px; border: 1px solid #cbd5e1; padding: 0.55rem 0.85rem;
            font-size: 0.92rem; color: #1e293b; background: #fff; height: auto;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .bo-edit-wrap .form-control:focus {
            border-color: #cd9244; box-shadow: 0 0 0 3px rgba(205, 146, 68, 0.18);
        }

        .bo-vigencia-box {
            margin-top: 0.65rem; padding: 0.65rem 0.85rem; border-radius: 9px;
            background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.81rem; color: #475569; line-height: 1.45;
        }
        .bo-badge-vigente { background: #dcfce7; color: #166534; font-weight: 700; padding: 0.22rem 0.6rem; border-radius: 999px; font-size: 0.72rem; }
        .bo-badge-novigente { background: #e2e8f0; color: #475569; font-weight: 700; padding: 0.22rem 0.6rem; border-radius: 999px; font-size: 0.72rem; }

        .bo-dropzone {
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.35rem;
            padding: 1rem; border: 2px dashed #cbd5e1; border-radius: 10px; background: #f8fafc;
            cursor: pointer; text-align: center; transition: border-color 0.18s ease, background 0.18s ease;
        }
        .bo-dropzone:hover { border-color: #cd9244; background: rgba(205, 146, 68, 0.05); }
        .bo-dropzone i { font-size: 1.45rem; color: #cd9244; }
        .bo-dropzone-text { font-size: 0.84rem; font-weight: 600; color: #334155; }
        .bo-dropzone-hint { font-size: 0.74rem; color: #64748b; }
        .bo-preview-frame {
            margin-top: 0.9rem; padding: 0.6rem; border-radius: 10px; background: #f1f5f9;
            border: 1px solid #e2e8f0; text-align: center;
        }
        .bo-preview-frame img { max-width: 100%; max-height: 360px; width: auto; height: auto; object-fit: contain; border-radius: 6px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08); }

        .bo-footer-bar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.08); border-radius: 14px;
            padding: 1rem 1.25rem; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        }
        .bo-btn-primary {
            display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.6rem 1.4rem;
            border: 0; border-radius: 9px; background: #cd9244; color: #fff;
            font-size: 0.9rem; font-weight: 700; cursor: pointer;
            transition: background 0.18s ease, transform 0.12s ease, box-shadow 0.18s ease;
        }
        .bo-btn-primary:hover { background: #b9823b; box-shadow: 0 6px 16px rgba(205, 146, 68, 0.30); }
        .bo-btn-cancel {
            display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.58rem 1.15rem;
            border: 1px solid #cbd5e1; border-radius: 9px; background: #fff; color: #475569 !important;
            font-size: 0.88rem; font-weight: 600; text-decoration: none !important;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .bo-btn-cancel:hover { background: #f8fafc; border-color: #94a3b8; }
        @media (max-width: 575.98px) {
            .bo-edit-wrap { padding: 1rem 0.75rem 2.5rem; }
            .bo-footer-bar .bo-btn-primary, .bo-footer-bar .bo-btn-cancel { width: 100%; justify-content: center; }
        }
    </style>

    <div class="container-fluid bo-edit-wrap">
        <header class="bo-edit-header">
            <div>
                <div class="bo-edit-kicker"><i class="fas fa-briefcase mr-1"></i> Bolsa de Trabajo &middot; Gestión</div>
                <h1 class="bo-edit-title">Editar oferta laboral</h1>
                <p class="bo-edit-sub">Actualiza la información, el flyer o la fecha de publicación de la convocatoria.</p>
            </div>
            <div class="bo-edit-actions">
                <a href="{{ route('bolsa') }}" target="_blank" rel="noopener noreferrer" class="bo-btn-ghost">
                    <i class="fas fa-external-link-alt"></i> Ver página pública
                </a>
                <a href="{{ route('bolsa-trabajo.ofertas.index', request()->only(['anio', 'mes'])) }}" class="bo-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </header>

        @if ($errors->any())
            <div class="alert alert-danger rounded shadow-sm mb-4" role="alert">
                <div class="font-weight-bold mb-1"><i class="fas fa-exclamation-circle mr-1"></i> Revisa los siguientes campos:</div>
                <ul class="mb-0 pl-3 small">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('bolsa-trabajo.ofertas.update', $oferta) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @if (request()->filled('anio'))
                <input type="hidden" name="anio" value="{{ request('anio') }}">
            @endif
            @if (request()->filled('mes'))
                <input type="hidden" name="mes" value="{{ request('mes') }}">
            @endif

            <div class="row">
                {{-- Columna principal: Contenido --}}
                <div class="col-lg-8">
                    <div class="bo-card">
                        <div class="bo-card-head">
                            <h2 class="bo-card-title"><i class="fas fa-file-alt"></i> Contenido de la convocatoria</h2>
                        </div>
                        <div class="bo-card-body">
                            <div class="form-group mb-4">
                                <label for="nombre" class="bo-label">Título / Se requiere <span class="text-danger">*</span></label>
                                <input type="text" name="nombre" id="nombre" class="form-control" required
                                    placeholder="Ej. Convocatoria docente — Inicial y Primaria"
                                    value="{{ old('nombre', $oferta->nombre) }}">
                            </div>

                            <div class="form-group mb-0">
                                <label for="detalles" class="bo-label">Detalles del anuncio</label>
                                <textarea name="detalles" id="detalles" class="form-control" rows="12">{{ old('detalles', $oferta->detalles) }}</textarea>
                                <small class="form-text text-muted mt-2">
                                    Incluye ubicación, modalidad, requisitos, honorarios y cómo postular.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="bo-card">
                        <div class="bo-card-head">
                            <h2 class="bo-card-title"><i class="fas fa-user-tie"></i> Datos de quién publica</h2>
                        </div>
                        <div class="bo-card-body">
                            <div class="form-row">
                                <div class="form-group col-md-6 mb-3 mb-md-0">
                                    <label for="nombre_publicador" class="bo-label">Nombre completo <span class="text-danger">*</span></label>
                                    <input type="text" name="nombre_publicador" id="nombre_publicador" class="form-control"
                                        required value="{{ old('nombre_publicador', $oferta->nombre_publicador) }}">
                                </div>
                                <div class="form-group col-md-6 mb-0">
                                    <label for="telefono_publicador" class="bo-label">Teléfono <small class="text-muted text-lowercase font-weight-normal">(opcional)</small></label>
                                    <input type="text" name="telefono_publicador" id="telefono_publicador" class="form-control"
                                        placeholder="Ej. 984 000 000"
                                        value="{{ old('telefono_publicador', $oferta->telefono_publicador) }}">
                                </div>
                            </div>
                            <div class="form-row mt-3">
                                <div class="form-group col-md-6 mb-3 mb-md-0">
                                    <label for="relacion_publicador" class="bo-label">Relación con la institución</label>
                                    <select name="relacion_publicador" id="relacion_publicador" class="form-control">
                                        <option value="">Seleccionar...</option>
                                        @foreach (['Soy de la Asociación Pukllasunchis', 'Alumno de la EESPPP', 'Externo a la Asociación'] as $opcion)
                                            <option value="{{ $opcion }}"
                                                {{ old('relacion_publicador', $oferta->relacion_publicador) === $opcion ? 'selected' : '' }}>
                                                {{ $opcion }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-6 mb-0">
                                    <label for="numero_correo" class="bo-label">N.° de contacto / correo / oficio</label>
                                    <input type="text" name="numero_correo" id="numero_correo" class="form-control"
                                        placeholder="Ej. correo@institucion.edu.pe"
                                        value="{{ old('numero_correo', $oferta->numero_correo) }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Columna lateral: Vigencia y Flyer --}}
                <div class="col-lg-4">
                    <div class="bo-card">
                        <div class="bo-card-head">
                            <h2 class="bo-card-title"><i class="far fa-calendar-alt"></i> Publicación y vigencia</h2>
                            <span class="{{ $oferta->vigente ? 'bo-badge-vigente' : 'bo-badge-novigente' }}">
                                {{ $oferta->vigente ? 'Vigente' : 'No vigente' }}
                            </span>
                        </div>
                        <div class="bo-card-body">
                            <label for="fecha_publicacion" class="bo-label">Fecha de publicación <span class="text-danger">*</span></label>
                            <input type="date" name="fecha_publicacion" id="fecha_publicacion" class="form-control" required
                                value="{{ old('fecha_publicacion', optional($oferta->fecha_publicacion)->format('Y-m-d')) }}">
                            <div class="bo-vigencia-box">
                                <i class="fas fa-info-circle mr-1 text-muted"></i>
                                Vigencia informativa de <strong>{{ \App\Models\BolsaTrabajoOferta::DIAS_VIGENCIA }} días</strong>
                                desde su publicación (hasta el
                                <strong>{{ optional($oferta->fechaLimiteVigencia())->locale('es')->translatedFormat('d \\d\\e F \\d\\e\\l Y') }}</strong>).
                            </div>
                        </div>
                    </div>

                    <div class="bo-card">
                        <div class="bo-card-head">
                            <h2 class="bo-card-title"><i class="far fa-image"></i> Flyer de la oferta</h2>
                        </div>
                        <div class="bo-card-body">
                            <label for="imagen" class="bo-dropzone mb-0">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <span class="bo-dropzone-text">{{ $oferta->imagen ? 'Cambiar flyer' : 'Subir flyer' }}</span>
                                <span class="bo-dropzone-hint">JPG, PNG o WEBP (se muestra completo sin recortar)</span>
                            </label>
                            <input type="file" name="imagen" id="imagen" class="d-none" accept=".jpg,.jpeg,.png,.webp">
                            <div class="bo-preview-frame" id="boPreviewFrame" @unless ($oferta->imagen) style="display:none;" @endunless>
                                <small class="text-muted d-block mb-2 font-weight-bold" id="boPreviewLabel">
                                    {{ $oferta->imagen ? 'Imagen actual' : 'Vista previa' }}
                                </small>
                                <img id="boPreviewImg" src="{{ $oferta->imagen ? asset($oferta->imagen) : '' }}" alt="Vista previa del flyer">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bo-footer-bar">
                <span class="small text-muted"><i class="fas fa-asterisk text-danger mr-1" style="font-size:0.65rem;"></i>Campos obligatorios</span>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="{{ route('bolsa-trabajo.ofertas.index', request()->only(['anio', 'mes'])) }}" class="bo-btn-cancel">
                        Cancelar
                    </a>
                    <button type="submit" class="bo-btn-primary">
                        <i class="fas fa-save"></i> Guardar cambios
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js"></script>
    <script>
        tinymce.init({
            selector: '#detalles',
            height: 360,
            menubar: false,
            plugins: 'lists link',
            toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link | removeformat',
            language: 'es',
            branding: false
        });

        (function () {
            var input = document.getElementById('imagen');
            var frame = document.getElementById('boPreviewFrame');
            var img = document.getElementById('boPreviewImg');
            var label = document.getElementById('boPreviewLabel');
            if (!input || !frame || !img) return;
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (!file) return;
                var reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    if (label) label.textContent = 'Nueva imagen seleccionada: ' + file.name;
                    frame.style.display = 'block';
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>
@endsection
