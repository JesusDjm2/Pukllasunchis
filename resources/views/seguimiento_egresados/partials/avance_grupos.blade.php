@if(isset($avancePorGrupo))
<div class="al-card">
<div class="al-card-cab"><span class="al-card-cab-icono"><i class="fas fa-tasks"></i></span><div><h2>Avance de seguimiento · FID / PPD</h2><p>Contacto y actualización de cada grupo de formación.</p></div></div>
<div class="al-card-cuerpo"><div class="table-responsive"><table class="table table-sm mb-2"><thead><tr><th>Grupo</th><th>Asignados únicos</th><th>Contactados</th><th>Actualizados</th><th>Pendientes</th><th>Avance</th></tr></thead><tbody>
@foreach($avancePorGrupo as $grupo => $dato)
<tr><th>{{ $grupo === 'POR_VERIFICAR' ? 'Por verificar' : $grupo }}</th><td>{{ $dato['personas'] }}</td><td>{{ $dato['contactados'] }}</td><td>{{ $dato['actualizados'] }}</td><td>{{ $dato['pendientes'] }}</td><td>{{ $dato['avance_pct'] === null ? 'No calculable' : $dato['avance_pct'].' %' }} @if($dato['avance_pct'] !== null)<progress max="100" value="{{ $dato['avance_pct'] }}" aria-label="Avance {{ $grupo }}"></progress>@endif</td></tr>
@endforeach
</tbody></table></div><small class="text-muted">Cada porcentaje usa los asignados de su propio grupo. Las personas con ambos egresos pueden aparecer en ambas columnas; el total conjunto no se obtiene sumándolas.</small>
</div></div>
@endif
