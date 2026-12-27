{{-- Paso «Enlace del TI» / «Enlace de la Tesis»: el estudiante comparte el enlace (enviado) y el
     asesor lo aprueba (aprobado). Con el enlace aprobado se habilita la RD de aprobación de la etapa.
     Espera: $etapaEnlace ('ti' | 'tesis'), $id, $requiere (hito que abre la etapa), $tesis, $avance,
     $egresado, $integrantes. Guarda en titulacion.tesis.guardar (link_{etapa}, _estado y fechas). --}}
@php
    $campo = 'link_'.$etapaEnlace;
    $estadoEnl = $tesis?->estadoEnlace($etapaEnlace);
    $enviadoEn = $tesis?->{$campo.'_enviado_en'};
    $aprobadoEn = $tesis?->{$campo.'_aprobado_en'};
    $nombre = $etapaEnlace === 'ti' ? 'del TI' : 'de la Tesis';
    $bloqueoEnl = ! $estadoEnl ? \App\Services\Titulacion\ReglasProceso::falta($avance, $requiere) : null;
@endphp

@if ($estadoEnl)
    <a href="{{ $tesis->{$campo} }}" target="_blank" rel="noopener" class="tp-enlace"><i class="fas fa-file-alt"></i><span>Abrir el enlace {{ $nombre }}</span><i class="fas fa-external-link-alt"></i></a>
    <div class="tp-enlace-estados">
        <span class="tp-chip tp-chip--hecho"><i class="fas fa-paper-plane"></i> Enviado por el estudiante{{ $enviadoEn ? ' · '.$enviadoEn->format('d/m/Y') : '' }}</span>
        @if ($estadoEnl === 'aprobado')
            <span class="tp-chip tp-chip--hecho"><i class="fas fa-check-double"></i> Aprobado por el asesor{{ $aprobadoEn ? ' · '.$aprobadoEn->format('d/m/Y') : '' }}</span>
        @else
            <span class="tp-chip tp-chip--espera"><i class="fas fa-hourglass-half"></i> Falta la aprobación del asesor</span>
        @endif
    </div>
@endif

@if ($bloqueoEnl)
    <div class="ft-paso-bloqueado mt-2" id="{{ $id }}">
        <i class="fas fa-lock fa-xs mr-1"></i>Registrar: enlace {{ $nombre }} <span>· disponible cuando esté «{{ $bloqueoEnl }}»</span>
    </div>
@else
    <form method="POST" action="{{ route('titulacion.tesis.guardar', $egresado->id) }}" class="tp-form" id="{{ $id }}">
<fieldset class="ft-area" @disabled(! \App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.tesis.guardar'))>
        @csrf
        <input type="hidden" name="mensaje_ok" value="paso">
        <div class="form-row">
            <div class="form-group col-12 mb-2">
                <label class="tp-label" for="{{ $id }}-link">Enlace {{ $nombre }} (lo comparte el estudiante)</label>
                <input type="url" name="{{ $campo }}" id="{{ $id }}-link" class="form-control" value="{{ $tesis?->{$campo} }}" placeholder="https://drive.google.com/…">
            </div>
            <div class="form-group col-12 mb-2">
                <span class="tp-label d-block">Estado</span>
                <div class="tp-enlace-opciones">
                    @foreach (\App\Models\Titulacion\Tesis::ESTADOS_ENLACE as $valor => $etiqueta)
                        <label class="tp-enlace-opcion">
                            <input type="radio" name="{{ $campo }}_estado" value="{{ $valor }}" @checked(($estadoEnl ?? 'enviado') === $valor)>
                            <span><i class="fas {{ $valor === 'aprobado' ? 'fa-check-double' : 'fa-paper-plane' }}"></i> {{ $etiqueta }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="form-group col-sm-6 mb-2">
                <label class="tp-label" for="{{ $id }}-env">Fecha de envío</label>
                <input type="date" name="{{ $campo }}_enviado_en" id="{{ $id }}-env" class="form-control" value="{{ $enviadoEn?->format('Y-m-d') }}">
            </div>
            <div class="form-group col-sm-6 mb-2">
                <label class="tp-label" for="{{ $id }}-apr">Fecha de aprobación</label>
                <input type="date" name="{{ $campo }}_aprobado_en" id="{{ $id }}-apr" class="form-control" value="{{ $aprobadoEn?->format('Y-m-d') }}">
            </div>
        </div>
        <div class="small text-muted mb-2"><i class="fas fa-info-circle mr-1"></i>Si deja las fechas vacías se registra la de hoy. Con el enlace aprobado por el asesor se habilita la RD de aprobación {{ $etapaEnlace === 'ti' ? 'de exposición' : 'de sustentación' }}.</div>
        @include('titulacion._aplicar_grupo', ['idCasilla' => $id.'-grupo'])
        <button type="submit" class="btn tp-btn"><i class="fas fa-check mr-1"></i>{{ $estadoEnl ? 'Guardar cambios' : 'Guardar' }}</button>
    </fieldset>
</form>
@endif

@if ($etapaEnlace === 'tesis')
    @php
        $reportesOrig = ($seguimiento->documentos ?? collect())->whereIn('tipo', ['Originalidad', 'Reporte IA'])->values();
        $puedeSubirDoc = \App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.documentos.guardar');
        $puedeEliminarDoc = \App\Services\Titulacion\AreasTitulacion::puedeRuta('titulacion.documentos.eliminar');
    @endphp
    <div class="border rounded p-3 mt-3 bg-white">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:.5rem;">
            <strong class="small text-uppercase text-muted"><i class="fas fa-file-pdf mr-1"></i>Reportes de originalidad e IA</strong>
            <span class="badge badge-light border">{{ $reportesOrig->count() }} archivo(s)</span>
        </div>

        @if ($reportesOrig->isNotEmpty())
            <ul class="ft-docs mb-3">
                @foreach ($reportesOrig as $doc)
                    @php $esPdf = $doc->url && \App\Services\Titulacion\ArchivosRd::nombreDesdeUrl($doc->url); @endphp
                    <li class="ft-docs__item">
                        <span class="ft-docs__icono"><i class="fas {{ $esPdf ? 'fa-file-pdf' : 'fa-link' }}"></i></span>
                        <div class="ft-rd-linea__info">
                            <span class="badge {{ $doc->tipo === 'Reporte IA' ? 'badge-info' : 'badge-secondary' }} mr-1">{{ $doc->tipo }}</span>
                            <strong class="small">{{ $doc->descripcion ?: $doc->tipo }}</strong>
                            @if ($doc->created_at)
                                <div class="small text-muted">Registrado el {{ $doc->created_at->format('d/m/Y') }}</div>
                            @endif
                        </div>
                        <div class="ft-acciones">
                            @if ($doc->url)
                                <a href="{{ $doc->url }}" target="_blank" rel="noopener" class="ft-accion" title="{{ $esPdf ? 'Ver PDF' : 'Abrir enlace' }}"><i class="fas fa-external-link-alt"></i></a>
                            @endif
                            @if ($puedeEliminarDoc)
                                <form method="POST" action="{{ route('titulacion.documentos.eliminar', $doc->id) }}" data-confirm="Se eliminará este reporte." data-confirm-danger data-confirm-titulo="¿Eliminar reporte?">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="volver_a" value="proceso">
                                    <button type="submit" class="ft-accion ft-accion--peligro" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="small text-muted mb-2">Aún no se han subido los reportes PDF en esta ficha.</div>
        @endif

        @if ($puedeSubirDoc)
            <form method="POST" action="{{ route('titulacion.documentos.guardar', $egresado->id) }}" enctype="multipart/form-data" class="border-top pt-2">
                @csrf
                <input type="hidden" name="tipo" value="Originalidad">
                <input type="hidden" name="volver_a" value="proceso">
                <div class="form-row">
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold mb-1">1. Reporte de originalidad (PDF, máx. 20 MB)</label>
                        <input type="file" name="archivo_originalidad" accept=".pdf,application/pdf" class="form-control-file form-control-sm mb-1">
                        <input type="text" name="descripcion" maxlength="255" class="form-control form-control-sm" placeholder="Ej.: Turnitin — 14% (opcional)">
                    </div>
                    <div class="form-group col-md-6 mb-2">
                        <label class="small font-weight-bold mb-1">2. Reporte de IA (PDF, máx. 20 MB)</label>
                        <input type="file" name="archivo_ia" accept=".pdf,application/pdf" class="form-control-file form-control-sm mb-1">
                        <input type="text" name="descripcion_ia" maxlength="255" class="form-control form-control-sm" placeholder="Ej.: Reporte IA — 0% (opcional)">
                    </div>
                    <div class="form-group col-12 mb-2">
                        <label class="small font-weight-bold mb-1">… o pegar enlace del reporte <span class="text-muted font-weight-normal">(si no sube PDF)</span></label>
                        <input type="url" name="url" class="form-control form-control-sm" placeholder="https://drive.google.com/...">
                    </div>
                </div>
                @include('titulacion._aplicar_grupo', ['idCasilla' => $id.'-rep-grupo'])
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-upload mr-1"></i>Subir reporte(s)</button>
            </form>
        @endif
    </div>
@endif
