<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\Publicacion;
use App\Models\Titulacion\SeguimientoTitulacion;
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
        $sufijoMod = ($plantilla === 2 && $modalidad) ? "_{$modalidad}" : '';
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
