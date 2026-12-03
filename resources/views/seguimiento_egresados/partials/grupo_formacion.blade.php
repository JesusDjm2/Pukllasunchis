{{-- Filtro común «Grupo de egresados» (FID / PPD) de las pantallas de Seguimiento. Conserva los demás parámetros de la URL. --}}
@php
    $grupoSeleccionado = $grupoFormacion ?? request('grupo_formacion', 'TODOS');
@endphp
<form method="GET" class="al-card puklla-grupo-formacion">
    <div class="al-card-cuerpo d-flex flex-wrap align-items-center" style="gap:.5rem 1rem;">
        @foreach(request()->except('grupo_formacion','page') as $clave => $valor)
            @if(is_scalar($valor))<input type="hidden" name="{{ $clave }}" value="{{ $valor }}">@endif
        @endforeach
        <label for="grupo-formacion-global" class="mb-0 font-weight-bold"><i class="fas fa-users mr-1" style="color:var(--al-oro);"></i> Grupo de egresados</label>
        <select id="grupo-formacion-global" name="grupo_formacion" class="form-control form-control-sm" style="width:auto;min-width:200px;" onchange="this.form.submit()">
            @foreach(App\Services\SeguimientoEgresado\GrupoFormacionService::OPCIONES as $codigo => $etiqueta)
                <option value="{{ $codigo }}" @selected($grupoSeleccionado === $codigo)>{{ $etiqueta }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="al-btn al-btn-borde">Aplicar grupo</button></noscript>
        <small class="text-muted" style="flex:1 1 280px;">FID/PPD es una clasificación académica; no modifica permisos. Una persona con ambos egresos se cuenta una sola vez en el conjunto.</small>
    </div>
</form>
