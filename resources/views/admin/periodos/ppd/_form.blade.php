{{-- Formulario de período PPD, común a crear y editar (estilos: public/css/pk-periodo-form.css).
     Espera $periodo (PeriodoActualPpd, o null al crear). Mobile first: una columna en el celular
     con Guardar fijo abajo; en PC, datos a la izquierda y publicación de notas a la derecha. --}}
@php
    $editando = (bool) $periodo;
    $fecha = fn (string $campo) => old($campo, $periodo?->{$campo} ? \Carbon\Carbon::parse($periodo->{$campo})->format('Y-m-d') : '');
    $calendario = $periodo?->calendario;
    $esImagen = $calendario && preg_match('/\.(jpe?g|png|webp)$/i', $calendario);
@endphp
<link rel="stylesheet" href="{{ asset('css/pk-periodo-form.css') }}?v={{ filemtime(public_path('css/pk-periodo-form.css')) }}">

<div class="pf">
    <div class="pf-cab">
        <div class="pf-cab__texto">
            <div class="pf-kicker">Profesionalización Docente · {{ $editando ? 'Editar período' : 'Nuevo período' }}</div>
            <h1 class="pf-titulo">{{ $editando ? $periodo->nombre : 'Crear período PPD' }}</h1>
            @if ($editando)
                <span class="pf-chip {{ $periodo->actual ? 'is-ok' : '' }}">
                    <i class="fas {{ $periodo->actual ? 'fa-check-circle' : 'fa-circle' }} fa-xs"></i>{{ $periodo->actual ? 'Período actual' : 'No es el período actual' }}
                </span>
            @endif
        </div>
        <a href="{{ route('periodoactual.index') }}" class="pf-volver"><i class="fas fa-arrow-left fa-sm"></i> Volver</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Revise los datos:</strong>
            <ul class="mb-0 pl-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ $editando ? route('periodos.admin.ppd.update', $periodo) : route('periodos.admin.ppd.store') }}"
        method="POST" enctype="multipart/form-data">
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="pf-grid">
            <div>
                {{-- 1 · Datos del período --}}
                <section class="pf-card">
                    <div class="pf-card__cab">
                        <span class="pf-card__icono"><i class="fas fa-calendar-alt"></i></span>
                        <div>
                            <h2 class="pf-card__titulo">Datos del período</h2>
                            <p class="pf-card__ayuda">PPD dura un año y se matricula por semestre.</p>
                        </div>
                    </div>
                    <div class="pf-campos pf-campos--2">
                        <div class="pf-campo pf-campo--total">
                            <label for="pf-nombre">Nombre</label>
                            <input type="text" name="nombre" id="pf-nombre" class="form-control @error('nombre') is-invalid @enderror"
                                value="{{ old('nombre', $periodo?->nombre) }}" placeholder="Ej.: PPD 2027" maxlength="255" required>
                        </div>
                        <div class="pf-campo">
                            <label for="pf-inicio">Fecha de inicio</label>
                            <input type="date" name="fecha_inicio" id="pf-inicio" class="form-control @error('fecha_inicio') is-invalid @enderror"
                                value="{{ $fecha('fecha_inicio') }}">
                        </div>
                        <div class="pf-campo">
                            <label for="pf-cierre">Fecha de cierre</label>
                            <input type="date" name="fecha_cierre" id="pf-cierre" class="form-control @error('fecha_cierre') is-invalid @enderror"
                                value="{{ $fecha('fecha_cierre') }}">
                        </div>
                        <div class="pf-campo pf-campo--total">
                            <label for="pf-semestre">Matrícula abierta para</label>
                            <select name="semestre_matricula" id="pf-semestre" class="form-control @error('semestre_matricula') is-invalid @enderror">
                                @php $sem = (int) old('semestre_matricula', $periodo?->semestre_matricula ?? 1); @endphp
                                <option value="1" @selected($sem === 1)>1.er semestre (Ciclo I)</option>
                                <option value="2" @selected($sem === 2)>2.º semestre (Ciclo II)</option>
                            </select>
                            <small class="pf-nota">Al matricularse, el alumno queda registrado en este semestre. Cámbielo antes de habilitar el formulario del 2.º semestre.</small>
                        </div>
                        <div class="pf-campo pf-campo--total">
                            <input type="hidden" name="actual" value="0">
                            <label class="pf-switch" for="pf-actual">
                                <input type="checkbox" name="actual" value="1" id="pf-actual" @checked(old('actual', $periodo?->actual))>
                                <span>
                                    <strong>Período actual</strong>
                                    <small>Solo uno puede serlo: al marcarlo, el que lo era deja de serlo.</small>
                                </span>
                            </label>
                        </div>
                    </div>
                </section>

                {{-- 2 · Calendario --}}
                <section class="pf-card">
                    <div class="pf-card__cab">
                        <span class="pf-card__icono"><i class="far fa-image"></i></span>
                        <div>
                            <h2 class="pf-card__titulo">Calendario</h2>
                            <p class="pf-card__ayuda">Imagen o PDF (máx. 4 MB). {{ $calendario ? 'Si sube uno nuevo, reemplaza al actual.' : '' }}</p>
                        </div>
                    </div>
                    <div class="pf-campo">
                        <label for="pf-calendario" class="sr-only">Archivo del calendario</label>
                        <input type="file" name="calendario" id="pf-calendario" accept=".jpg,.jpeg,.png,.webp,.pdf"
                            class="form-control @error('calendario') is-invalid @enderror">
                    </div>
                    @if ($calendario)
                        <div class="pf-archivo">
                            @if ($esImagen)
                                <a href="{{ asset($calendario) }}" target="_blank" rel="noopener">
                                    <img src="{{ asset($calendario) }}" alt="Calendario actual" class="pf-archivo__mini" loading="lazy" width="56" height="56">
                                </a>
                            @else
                                <span class="pf-archivo__mini pf-archivo__mini--pdf"><i class="far fa-file-pdf"></i></span>
                            @endif
                            <div class="pf-archivo__texto">
                                Calendario actual<br>
                                <a href="{{ asset($calendario) }}" target="_blank" rel="noopener">Ver en tamaño completo <i class="fas fa-external-link-alt fa-xs"></i></a>
                            </div>
                        </div>
                    @endif
                </section>
            </div>

            {{-- 3 · Publicación de notas --}}
            <div>
                @include('admin.periodos.ppd._publicacion_notas', ['periodo' => $periodo])
            </div>
        </div>

        <div class="pf-acciones">
            <a href="{{ route('periodoactual.index') }}" class="btn btn-light border">Cancelar</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ $editando ? 'Guardar cambios' : 'Crear período' }}</button>
        </div>
    </form>
</div>
