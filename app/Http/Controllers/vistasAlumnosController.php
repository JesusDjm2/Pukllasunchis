<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\Curso;
use App\Models\PeriodoActual;
use App\Models\Programa;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Str;

class vistasAlumnosController extends Controller
{
    public function form()
    {
        $programas = Programa::all();
        $ciclos = Ciclo::all();
        $user = auth()->user();
        if ($user) {
            $periodoActual = PeriodoActual::actual();
            $alumno = $user->alumno;
            $yaMatriculado = false;
            if ($periodoActual && $alumno) {
                $yaMatriculado = $alumno->matriculas()
                    ->where('periodo_actual_id', $periodoActual->id)
                    ->exists();
            }
            return view('alumnos.vistasAlumnos.formulario', compact('programas', 'ciclos', 'user', 'periodoActual', 'yaMatriculado'));
        }
        return view('alumnos.vistasAlumnos.postulantes');
    }
    public function obtenerCiclos($programaId)
    {
        $ciclos = Ciclo::where('programa_id', $programaId)->get();
        return response()->json($ciclos);
    }
    /* public function getCursos($cicloId)
    {
        $cursos = Curso::where('ciclo_id', $cicloId)->get();
        return response()->json($cursos);
    } */
    public function getCursos($cicloId)
    {
        $cursos = Curso::with('ciclo') // 👈 importante
            ->where('ciclo_id', $cicloId)
            ->get();

        return response()->json($cursos);
    }
    public function exportarFichaPDF(Request $request, Alumno $alumno)
    {
        $alumno->load(['ciclo.cursos', 'cursos', 'programa']);
        $periodoActual = PeriodoActual::where('actual', true)->first();
        $pdf = Pdf::loadView('alumnos.vistasAlumnos.pdf', compact('alumno', 'periodoActual'));
        $filename = 'ficha_' . Str::slug($alumno->apellidos . '_' . $alumno->nombres) . '.pdf';

        if ($request->boolean('ver')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }
}
