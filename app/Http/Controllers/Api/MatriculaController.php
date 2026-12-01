<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MatriculaResource;
use App\Models\MatriculaPpd;
use Illuminate\Http\Request;

class MatriculaController extends Controller
{
    public function index(Request $request)
    {
        $alumno = $request->user()->alumno;

        // PPD: matrícula por semestre dentro de un periodo anual (matriculas_ppd), con la misma forma de respuesta.
        if (! $alumno && ($ppd = $request->user()->alumnoB)) {
            $matriculas = $ppd->matriculas()->with('periodoActualPpd')->latest()->get()->map(fn (MatriculaPpd $m) => [
                'id' => $m->id,
                'periodo_actual_id' => $m->periodo_actual_ppd_id,
                'periodo_nombre' => trim(($m->periodoActualPpd?->nombre ?? '').' · '.$m->semestre_etiqueta, ' ·'),
                'estado' => $m->estado,
                'comprobante' => $m->comprobante,
                'voucher_verificado' => (bool) $m->voucher_verificado,
                'fecha_completado' => $m->fecha_completado,
                'created_at' => $m->created_at,
            ]);

            return response()->json(['data' => $matriculas]);
        }

        if (! $alumno) {
            return response()->json(['message' => 'No se encontró un perfil de alumno para este usuario.'], 404);
        }

        $matriculas = $alumno->matriculas()
            ->with('periodoActual')
            ->latest()
            ->get();

        return response()->json(['data' => MatriculaResource::collection($matriculas)]);
    }
}
