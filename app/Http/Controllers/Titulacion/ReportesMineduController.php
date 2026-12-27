<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\Publicacion;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Services\Titulacion\MineduReportesService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesMineduController extends Controller
{
    public function __construct(private MineduReportesService $service)
    {
    }

    public function index(Request $request)
    {
        $anioParam = $request->input('anio', '2026');
        $anio = $anioParam === 'todos' ? null : (int) $anioParam;
        $tab = $request->input('tab', '2');

        $filas1 = $this->service->datosPlantilla1($anio);
        $filas2 = $this->service->datosPlantilla2($anio);
        $filas3 = $this->service->datosPlantilla3($anio);

        $egresadosSelect = SeguimientoTitulacion::with('user')
            ->whereHas('user')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'nombre' => trim(($s->user->apellidos ?? '').' '.($s->user->name ?? '')),
                'dni' => $s->user->dni ?? '',
            ]);

        return view('titulacion.reportes-minedu', [
            'anioParam' => $anioParam,
            'anio' => $anio,
            'tab' => $tab,
            'filas1' => $filas1,
            'filas2' => $filas2,
            'filas3' => $filas3,
            'tiposTrabajo' => MineduReportesService::TIPOS_TRABAJO,
            'tiposPublicacion' => Publicacion::TIPOS_PUBLICACION,
            'numerosAutores' => Publicacion::NUMEROS_AUTORES,
            'egresadosSelect' => $egresadosSelect,
        ]);
    }

    public function descargar(Request $request, int $plantilla): StreamedResponse
    {
        abort_unless(in_array($plantilla, [1, 2, 3], true), 404);

        $anioParam = $request->input('anio', '2026');
        $anio = $anioParam === 'todos' ? null : (int) $anioParam;
        $modalidad = strtoupper((string) $request->input('modalidad', ''));
        $modalidad = in_array($modalidad, ['FID', 'PPD'], true) ? $modalidad : null;

        $spreadsheet = $this->service->generarExcel($plantilla, $anio, $modalidad);

        $nombres = [
            1 => '1_Reporte_de_proyectos_de_investigacion',
            2 => '2_Reporte_de_grado_y_titulo',
            3 => '3_Reporte_de_publicaciones',
        ];
        $sufijoMod = (in_array($plantilla, [1, 2], true) && $modalidad) ? "_{$modalidad}" : '';
        $sufijo = $anio ? "_{$anio}" : '_todos';
        $filename = $nombres[$plantilla].$sufijoMod.$sufijo.'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function actualizarTipoTrabajo(Request $request, SeguimientoTitulacion $seguimiento)
    {
        $request->validate([
            'tipo_trabajo' => 'required|in:'.implode(',', MineduReportesService::TIPOS_TRABAJO),
        ]);

        if ($seguimiento->tesis) {
            $seguimiento->tesis->update(['tipo_trabajo' => $request->tipo_trabajo]);
        } elseif ($seguimiento->pti) {
            $seguimiento->pti->update(['tipo_trabajo' => $request->tipo_trabajo]);
        }

        return back()->with('success', 'Tipo de trabajo actualizado.');
    }

    /**
     * Completa o corrige directamente desde el dashboard de Reportes MINEDU los datos
     * faltantes de Plantilla 1 (DNI, título, RD PTI, fechas) y Plantilla 2 (DNI, periodo, fecha de diploma).
     */
    public function completar(Request $request, SeguimientoTitulacion $seguimiento)
    {
        $data = $request->validate([
            'plantilla' => 'required|in:1,2',
            'dni' => 'nullable|string|max:20',
            'titulo' => 'nullable|string|max:1000',
            'rd_pti' => 'nullable|string|max:120',
            'fecha_pti' => 'nullable|date',
            'fecha_vencimiento' => 'nullable|date',
            'periodo_estudios' => 'nullable|string|max:30',
            'tipo_diploma' => 'nullable|in:bachiller,titulo',
            'fecha_diploma' => 'nullable|date',
        ]);

        $user = $seguimiento->user;
        if ($user && array_key_exists('dni', $data) && filled($data['dni'])) {
            $user->update(['dni' => trim($data['dni'])]);
        }

        if ($data['plantilla'] === '1') {
            $pti = $seguimiento->pti ?: \App\Models\Titulacion\Pti::firstOrCreate(['seguimiento_id' => $seguimiento->id]);
            $ptiUpdate = [];
            if (array_key_exists('titulo', $data) && filled($data['titulo'])) {
                $tituloLimpio = trim($data['titulo']);
                $ptiUpdate['titulo'] = $tituloLimpio;
                if ($seguimiento->tesis) {
                    $seguimiento->tesis->update(['titulo' => $tituloLimpio]);
                }
            }
            if (array_key_exists('rd_pti', $data) && filled($data['rd_pti'])) {
                $ptiUpdate['rd_pti'] = trim($data['rd_pti']);
            }
            if (! empty($data['fecha_pti'])) {
                $ptiUpdate['fecha_pti'] = $data['fecha_pti'];
            }
            if (! empty($data['fecha_vencimiento'])) {
                if ($pti->vencimiento_ampliado) {
                    $ptiUpdate['vencimiento_ampliado'] = $data['fecha_vencimiento'];
                } else {
                    $ptiUpdate['fecha_vencimiento'] = $data['fecha_vencimiento'];
                }
            }
            if ($ptiUpdate) {
                $pti->update($ptiUpdate);
                foreach (GrupoTitulacion::companeros($seguimiento) as $comp) {
                    if ($compSeg = $comp->seguimientoTitulacion) {
                        $compPti = $compSeg->pti ?: \App\Models\Titulacion\Pti::firstOrCreate(['seguimiento_id' => $compSeg->id]);
                        $compPti->update($ptiUpdate);
                        if (isset($ptiUpdate['titulo']) && $compSeg->tesis) {
                            $compSeg->tesis->update(['titulo' => $ptiUpdate['titulo']]);
                        }
                    }
                }
            }
        } else {
            if (array_key_exists('periodo_estudios', $data) && filled($data['periodo_estudios'])) {
                $seguimiento->update(['periodo_estudios' => trim($data['periodo_estudios'])]);
            }
            if (! empty($data['fecha_diploma'])) {
                $tesis = $seguimiento->tesis ?: \App\Models\Titulacion\Tesis::firstOrCreate(['seguimiento_id' => $seguimiento->id]);
                $esTitulo = match ($data['tipo_diploma'] ?? null) {
                    'titulo' => true,
                    'bachiller' => false,
                    default => (int) $seguimiento->estado_titulacion_id === 6
                        || filled($tesis->titulo_sunedu)
                        || (bool) $tesis->licenciatura_escuela,
                };
                $tesis->update([
                    $esTitulo ? 'fecha_titulo_sunedu' : 'fecha_bachiller_sunedu' => $data['fecha_diploma'],
                ]);
            }
        }

        $nombre = trim(($user->apellidos ?? '').' '.($user->name ?? ''));

        return back()->with('success', 'Datos actualizados para '.($nombre ?: 'el registro').'. Ya puedes exportar el Excel actualizado.');
    }

    /** Completa en lote la fecha de RD PTI (y opcionalmente culminación) para varios estudiantes de Plantilla 1. */
    public function completarMasivo(Request $request)
    {
        $data = $request->validate([
            'seguimiento_ids' => 'required|array|min:1',
            'seguimiento_ids.*' => 'integer|exists:seguimiento_titulacion,id',
            'fecha_pti' => 'required|date',
            'fecha_vencimiento' => 'nullable|date',
        ], [
            'seguimiento_ids.required' => 'Selecciona al menos un estudiante de la tabla.',
            'fecha_pti.required' => 'Ingresa la Fecha de emisión de la RD PTI.',
        ]);

        $actualizados = [];
        $seguimientos = SeguimientoTitulacion::with('pti')->whereIn('id', $data['seguimiento_ids'])->get();

        foreach ($seguimientos as $seg) {
            $grupo = collect([$seg])->concat(
                GrupoTitulacion::companeros($seg)->map(fn ($u) => $u->seguimientoTitulacion)->filter()
            );
            foreach ($grupo as $miembro) {
                if (isset($actualizados[$miembro->id])) {
                    continue;
                }
                $pti = $miembro->pti ?: \App\Models\Titulacion\Pti::firstOrCreate(['seguimiento_id' => $miembro->id]);
                $upd = ['fecha_pti' => $data['fecha_pti']];
                if (! empty($data['fecha_vencimiento'])) {
                    if ($pti->vencimiento_ampliado) {
                        $upd['vencimiento_ampliado'] = $data['fecha_vencimiento'];
                    } else {
                        $upd['fecha_vencimiento'] = $data['fecha_vencimiento'];
                    }
                }
                $pti->update($upd);
                $actualizados[$miembro->id] = true;
            }
        }

        return back()->with('success', 'Se actualizó la fecha RD PTI en lote para '.count($actualizados).' estudiante(s). Ya puedes exportar el Excel.');
    }

    /**
     * Importa masivamente fechas de diploma (columna P) desde uno o más archivos Excel de Plantilla 2.
     */
    public function importarFechas(Request $request)
    {
        $request->validate([
            'archivos' => 'required|array|min:1',
            'archivos.*' => 'file|mimes:xlsx,xls,zip|max:25600',
        ]);

        $rutas = array_map(fn ($f) => $f->getRealPath(), $request->file('archivos'));

        // Si subieron Archivo Investigaciones o Cuadro de exposiciones aquí, redirigir al sincronizador completo
        $creados = 0;
        $actualizados = 0;
        $sinCambios = 0;
        $noEncontrados = [];
        $rutasPlantilla2 = [];

        foreach ($rutas as $ruta) {
            $ss = IOFactory::load($ruta);
            $esLibroCompleto = $ss->getSheetByName('PPD ARCHIVO GENERAL')
                || $ss->getSheetByName('FID ARCHIVO GENERAL')
                || $ss->getSheetByName('EXPO-SUST')
                || $ss->getSheetByName('EXP (FID)');
            if ($esLibroCompleto) {
                $r = $this->service->importarArchivoInvestigaciones($ruta);
                $creados += $r['creados'];
                $actualizados += $r['actualizados'];
                $sinCambios += $r['sin_cambios'];
                $noEncontrados = array_merge($noEncontrados, $r['no_encontrados']);
            } else {
                $rutasPlantilla2[] = $ruta;
            }
        }

        if (! empty($rutasPlantilla2)) {
            $res = $this->service->importarFechasPlantilla2($rutasPlantilla2);
            $actualizados += $res['actualizados'];
            $sinCambios += $res['sin_cambios'];
            $noEncontrados = array_merge($noEncontrados, $res['no_encontrados']);
        }

        $msg = "Importación completada: {$actualizados} registros actualizados, {$sinCambios} ya estaban al día.";
        if ($creados > 0) {
            $msg = "Sincronización completada: {$creados} creados, {$actualizados} actualizados, {$sinCambios} sin cambios.";
        }
        if (! empty($noEncontrados)) {
            $noEncontrados = array_values(array_unique($noEncontrados));
            $muestra = implode(', ', array_slice($noEncontrados, 0, 8));
            $extra = count($noEncontrados) > 8 ? ' (+'.(count($noEncontrados) - 8).' más)' : '';
            $msg .= ' Sin coincidencia en sistema: '.$muestra.$extra.'.';
        }

        return redirect()->route('titulacion.reportes-minedu.index', ['tab' => $request->input('tab', '2'), 'anio' => $request->input('anio', '2026')])
            ->with('success', $msg);
    }

    /**
     * Completa registros faltantes desde "Archivo Investigaciones.xlsx" (PPD, FID, Promociones y Asesores).
     */
    public function importarArchivoGeneralPpd(Request $request)
    {
        $request->validate([
            'archivo' => 'required|file|mimes:xlsx,xls,zip|max:25600',
        ]);

        $res = $this->service->importarArchivoInvestigaciones($request->file('archivo')->getRealPath());

        $msg = "Sincronización Archivo Investigaciones: {$res['creados']} seguimientos creados, {$res['actualizados']} actualizados, {$res['sin_cambios']} sin cambios.";
        if (! empty($res['campos'])) {
            $det = collect($res['campos'])
                ->map(fn ($cnt, $campo) => "{$campo}: {$cnt}")
                ->implode(', ');
            $msg .= " Campos completados ({$det}).";
        }
        if (! empty($res['no_encontrados'])) {
            $muestra = implode(', ', array_slice($res['no_encontrados'], 0, 8));
            $extra = count($res['no_encontrados']) > 8 ? ' (+'.(count($res['no_encontrados']) - 8).' más)' : '';
            $msg .= ' Sin usuario en sistema: '.$muestra.$extra.'.';
        }

        return redirect()->route('titulacion.reportes-minedu.index', ['tab' => $request->input('tab', '2'), 'anio' => $request->input('anio', '2026')])
            ->with('success', $msg);
    }

    public function storePublicacion(Request $request)
    {
        $data = $request->validate([
            'seguimiento_id' => 'required|exists:seguimiento_titulacion,id',
            'anio_egreso' => 'nullable|string|max:10',
            'anio_diploma' => 'nullable|string|max:10',
            'titulo' => 'required|string|max:1000',
            'tipo_publicacion' => 'required|in:'.implode(',', Publicacion::TIPOS_PUBLICACION),
            'numero_autores' => 'required|in:'.implode(',', Publicacion::NUMEROS_AUTORES),
            'nombre_revista' => 'required|string|max:255',
            'issn_isbn' => 'required|string|max:80',
            'fecha_publicacion' => 'required|string|max:20',
            'doi_url' => 'nullable|string|max:500',
        ]);

        $seg = SeguimientoTitulacion::findOrFail($data['seguimiento_id']);
        $data['user_id'] = $seg->user_id;
        $data['created_by'] = auth()->id();

        Publicacion::create($data);

        return redirect()->route('titulacion.reportes-minedu.index', ['tab' => '3', 'anio' => $request->input('anio', '2026')])
            ->with('success', 'Publicación registrada para el reporte MINEDU.');
    }

    public function destroyPublicacion(Publicacion $publicacion)
    {
        $publicacion->delete();

        return back()->with('success', 'Publicación eliminada.');
    }
}
