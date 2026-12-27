@extends($layout)

@section('titulo', 'PTI vencido — Trámite detenido')

@section('contenido')
@include('titulacion.carta._estilos')
<div class="container-fluid py-3">
    <div class="al-ui" style="max-width:760px;margin:0 auto;">
        <div class="al-card">
            <div class="al-card-cab">
                <span class="cr-num" style="background:#dc3545;"><i class="fas fa-hourglass-end"></i></span>
                <div>
                    <h2>Trámite detenido: tu PTI venció</h2>
                    <p>No es posible continuar con esta solicitud mientras tu Plan de Trabajo de Investigación esté vencido.</p>
                </div>
            </div>
            <div class="al-card-cuerpo">
                <div class="al-aviso is-mal">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        @if ($vigencia->vencimiento)
                            Tu Plan de Trabajo de Investigación (PTI) venció el <strong>{{ $vigencia->vencimiento->format('d/m/Y') }}</strong>.
                        @else
                            Tu Plan de Trabajo de Investigación (PTI) figura como <strong>vencido</strong>.
                        @endif
                        @if ($puedeAmpliar)
                            Aún estás dentro de los 2 días de tolerancia (hasta el <strong>{{ $vigencia->limiteSolicitarAmpliacion()->format('d/m/Y') }}</strong>) para solicitar una <strong>ampliación de plazo</strong>, o puedes iniciar un nuevo PTI desde cero.
                        @else
                            El plazo reglamentario para solicitar ampliación caducó{{ $vigencia->limiteSolicitarAmpliacion() ? ' el '.$vigencia->limiteSolicitarAmpliacion()->format('d/m/Y') : '' }}. Debes iniciar nuevamente el proceso desde cero con un <strong>nuevo PTI</strong>.
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center mt-3" style="gap:.6rem;">
                    @if ($puedeAmpliar)
                        <a href="{{ route('mi-titulacion.ampliacion-pti') }}" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-signature mr-1"></i>Solicitar ampliación de plazo
                        </a>
                    @endif
                    <a href="{{ route('mi-titulacion.solicitud-pti') }}" class="btn {{ $puedeAmpliar ? 'btn-outline-danger' : 'btn-danger' }} btn-sm">
                        <i class="fas fa-redo-alt mr-1"></i>Iniciar nuevo PTI
                    </a>
                    <a href="{{ $volverUrl }}" class="btn btn-outline-secondary btn-sm ml-auto">
                        <i class="fas fa-arrow-left mr-1"></i>Volver a mi proceso
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
