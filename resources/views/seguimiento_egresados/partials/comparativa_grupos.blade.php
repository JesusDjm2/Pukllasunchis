{{-- Comparación de seguimiento FID / PPD (tarjeta del sistema .al-card). Espera $longitudinalInicial['comparativa_grupos']. --}}
@if(isset($longitudinalInicial['comparativa_grupos']))
<div class="al-card" id="comparativa-grupos">
    <div class="al-card-cab">
        <span class="al-card-cab-icono"><i class="fas fa-balance-scale"></i></span>
        <div><h2>FID y PPD · Comparación de seguimiento</h2><p>Personas, información laboral y empleo de cada grupo de formación.</p></div>
    </div>
    <div class="al-card-cuerpo">
        <div class="table-responsive">
            <table class="table table-sm mb-2">
                <thead><tr><th>Grupo</th><th>Personas</th><th>Con información laboral</th><th>Trabajan</th><th>Empleo / respuestas laborales</th></tr></thead>
                <tbody>
                @foreach($longitudinalInicial['comparativa_grupos']['grupos'] as $grupo => $valores)
                    <tr>
                        <th>{{ $grupo === 'POR_VERIFICAR' ? 'Por verificar' : $grupo }}</th>
                        <td>{{ $valores['personas']['valor'] }}</td>
                        <td>{{ $valores['con_informacion_laboral']['valor'] }}</td>
                        <td>{{ $valores['trabajan']['valor'] }}</td>
                        <td>{{ $valores['tasa_empleo'] === null ? '0 %' : $valores['tasa_empleo'].' %' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted">{{ $longitudinalInicial['comparativa_grupos']['nota'] }}</p>
        <details>
            <summary>Distribución por cohorte de cada grupo</summary>
            @foreach($longitudinalInicial['comparativa_grupos']['grupos'] as $grupo => $valores)
                <h3 class="mt-2">{{ $grupo === 'POR_VERIFICAR' ? 'Por verificar' : $grupo }}</h3>
                @foreach($valores['cohortes'] as $cohorte => $celda)<p class="mb-1">{{ $cohorte }}: {{ is_array($celda) ? ($celda['valor'] ?? 0) : $celda }}</p>@endforeach
            @endforeach
        </details>
    </div>
</div>
@endif
