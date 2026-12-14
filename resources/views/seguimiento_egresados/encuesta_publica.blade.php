{{-- Encuesta de seguimiento de egresados SIN iniciar sesión (EncuestaPublicaController).
     Paso 1: DNI → se verifica que sea egresado. Paso 2: las mismas preguntas de su perfil, sin datos precargados.
     Sus respuestas quedan «por verificar» hasta que Coordinación las valida o el egresado las confirma en su cuenta. --}}
@extends('layouts.home')
@section('titulo', 'Encuesta de seguimiento de egresados · EESP Pukllasunchis')
@section('contenido')
@include('alumnos.partials.ui')
<link rel="stylesheet" href="{{ asset('css/seguimiento-egresados.css') }}?v={{ filemtime(public_path('css/seguimiento-egresados.css')) }}">

<div class="al-ui pk-seg container py-4" style="max-width: 980px;">
    <section class="al-hero pk-seg-hero">
        <div class="al-hero-fila">
            <div class="al-hero-texto">
                <div class="al-kicker"><i class="fas fa-user-graduate"></i> EESP Pukllasunchis · Egresados</div>
                <h1>Encuesta de seguimiento de egresados</h1>
                <p class="al-hero-sub">Cuéntanos cómo te va: tu situación laboral, dónde vives y en qué podemos acompañarte. Te toma unos minutos.</p>
            </div>
            <div class="al-hero-acciones">
                <a href="{{ route('login') }}" class="al-btn al-btn-claro"><i class="fas fa-sign-in-alt"></i> Tengo cuenta: entrar a la intranet</a>
            </div>
        </div>
    </section>

    @unless ($egresado)
        {{-- Paso 1 · DNI --}}
        <form method="POST" action="{{ route('seguimiento.encuesta.verificar') }}" class="al-card">
            @csrf
            <div class="al-card-cab">
                <span class="al-card-cab-icono"><i class="fas fa-id-card"></i></span>
                <div><h2>1 · Escribe tu DNI</h2><p>Lo usamos solo para reconocer tu registro de egresado(a).</p></div>
            </div>
            <div class="al-card-cuerpo">
                <label for="dni" class="font-weight-bold small mb-1">DNI</label>
                <div class="d-flex flex-wrap" style="gap:.5rem;">
                    <input id="dni" name="dni" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="off"
                           class="form-control" style="max-width:240px;" value="{{ old('dni') }}" placeholder="8 dígitos" required autofocus>
                    <button type="submit" class="al-btn al-btn-oro"><i class="fas fa-arrow-right"></i> Continuar</button>
                </div>
                @error('dni')
                    <div class="al-aviso is-mal mt-3 mb-0" role="alert"><i class="fas fa-exclamation-circle"></i><div>{{ $message }}</div></div>
                @enderror
                <p class="small text-muted mt-3 mb-0"><i class="fas fa-lock mr-1"></i> Tus respuestas son privadas: solo las ve el equipo autorizado de la escuela.</p>
            </div>
        </form>
    @else
        {{-- Paso 2 · Preguntas --}}
        <div class="al-aviso is-ok">
            <i class="fas fa-check-circle"></i>
            <div>
                <strong>Hola, {{ $nombre }}.</strong> Encontramos tu registro de egresado(a). Responde lo que quieras actualizar; lo que dejes en blanco no cambia tus datos.
                <form method="POST" action="{{ route('seguimiento.encuesta.salir') }}" class="d-inline">@csrf
                    <button type="submit" class="btn btn-link btn-sm p-0 align-baseline">¿No eres tú? Cambiar DNI</button>
                </form>
            </div>
        </div>

        <div class="seguimiento-panel"><div class="seg-contenedor">
            <p class="small text-muted mb-3"><i class="fas fa-info-circle mr-1"></i> Tus respuestas quedarán por verificar hasta que Coordinación las revise o tú las confirmes al entrar a tu cuenta.</p>
            @include('seguimiento_egresados.partials.formulario_perfil', [
                'esPublico' => true, 'esEntrevista' => false, 'ultima' => null, 'antecedentesHistoricos' => [], 'campanaId' => null,
            ])
        </div></div>

        <script>
            window.PUKLLA_PERFIL = {
                formulario: @json(app(\App\Services\SeguimientoEgresado\FormularioSeguimientoService::class)->paraFormulario(app(\App\Services\SeguimientoEgresado\FormularioSeguimientoService::class)->campanaParaEgresado($egresado->id))),
                datos: {}, borrador: null, esEntrevista: false, publico: true, campanaId: null,
                {{-- Solo si la escuela ya sabe el programa y el año (sin mostrar los valores a quien escribió el DNI). --}}
                oficiales: @json(collect(app(\App\Services\SeguimientoEgresado\CampanaFlujoService::class)->oficiales($egresado->id))->only(['programa', 'egreso'])->map(fn ($v) => $v !== null)),
                guardar: @json(route('seguimiento.encuesta.guardar')), draft: null,
                divisiones: @json(route('seguimiento.encuesta.divisiones')), lugares: @json(route('seguimiento.encuesta.lugares')),
            };
        </script>
        <script src="{{ asset('js/perfil-egresado.js') }}?v={{ filemtime(public_path('js/perfil-egresado.js')) }}" defer></script>
    @endunless
</div>
@endsection
