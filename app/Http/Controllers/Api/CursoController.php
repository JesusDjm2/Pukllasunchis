<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CalificacionResource;
use App\Http\Resources\CursoResource;
use App\Models\Alumno;
use App\Models\Curso;
use App\Models\PeriodoActual;
use App\Models\ppd;
use App\Services\Api\PerfilEstudiante;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CursoController extends Controller
{
    public function index(Request $request)
    {
        $alumno = $request->user()->alumno;

        if (! $alumno && ($ppd = $request->user()->alumnoB)) {
            return response()->json(['data' => CursoResource::collection($this->cursosPpd($ppd))]);
        }

        if (! $alumno) {
            return response()->json(['message' => 'Aún no tienes una ficha de alumno activa. Si eres estudiante regular, comunícate con Secretaría para completarla.'], 404);
        }

        $cursos = $this->cursosDelPeriodoActual($alumno);
        $cursos->loadMissing([
            'docentes',
            'competencias',
            'ciclo.programa',
            'silabos',
            'silabosPdf',
            'periodos' => fn ($q) => $q->where('alumno_id', $alumno->id),
            'periododos' => fn ($q) => $q->where('alumno_id', $alumno->id),
            'periodotres' => fn ($q) => $q->where('alumno_id', $alumno->id),
        ]);

        return response()->json(['data' => CursoResource::collection($cursos->sortBy('nombre')->values())]);
    }

    public function show(Request $request, Curso $curso)
    {
        $alumno = $request->user()->alumno;
        $curso->loadMissing([
            'docentes',
            'competencias',
            'ciclo.programa',
            'silabos',
            'silabosPdf',
            'periodos' => fn ($q) => $alumno ? $q->where('alumno_id', $alumno->id) : $q,
            'periododos' => fn ($q) => $alumno ? $q->where('alumno_id', $alumno->id) : $q,
            'periodotres' => fn ($q) => $alumno ? $q->where('alumno_id', $alumno->id) : $q,
        ]);

        return response()->json(['data' => new CursoResource($curso)]);
    }

    public function calificaciones(Request $request)
    {
        $alumno = $request->user()->alumno;

        if (! $alumno) {
            return response()->json(['message' => 'Aún no tienes una ficha de alumno activa. Si eres estudiante regular, comunícate con Secretaría para completarla.'], 404);
        }

        // Misma fuente que AlumnoController@calificaciones (web): el modelo
        // `Periodo` (tabla `periodos`), no `Calificacion` (`calificacions`,
        // que está vacía en producción — nadie escribe ahí). `Periodo` sí
        // trae `periodo_actual_id`, por eso permite agrupar por período.
        $periodos = $alumno->periodo()->with(['curso.ciclo.programa', 'periodoActual'])->get();

        $anteriores = $periodos
            ->groupBy(fn ($p) => optional($p->periodoActual)->nombre ?? 'Sin periodo')
            ->sortKeys()
            ->map(fn ($grupo) => CalificacionResource::collection($grupo->values()));

        // Período actual: mismos cursos que GET /cursos, cada uno con sus
        // notas de Parcial 1 (`PeriodoUno`), Parcial 2 (`PeriodoDos`) y
        // Promedio (`PeriodoTres`) — tres modelos separados de `Periodo`,
        // igual que `calificaciones.blade.php` en la web.
        $periodoActual = PeriodoActual::actual();
        $p1Visible = ! $periodoActual || $periodoActual->parcial1Visible();
        $p2Visible = ! $periodoActual || $periodoActual->parcial2DesempenoVisible();

        $cursosPeriodoActual = $this->cursosDelPeriodoActual($alumno)
            ->sortBy('nombre')
            ->values()
            ->map(function (Curso $curso) use ($alumno) {
                $p1 = $curso->periodos()->where('alumno_id', $alumno->id)->first();
                $p2 = $curso->periododos()->where('alumno_id', $alumno->id)->first();
                $p3 = $curso->periodotres()->where('alumno_id', $alumno->id)->first();

                return [
                    'curso_id' => $curso->id,
                    'curso_nombre' => $curso->nombre,
                    'ciclo_nombre' => $curso->ciclo?->nombre,
                    'programa_nombre' => $curso->ciclo?->programa?->nombre,
                    'creditos' => $curso->creditos,
                    'horas' => $curso->horas,
                    'parcial_1' => $this->notaParcial($p1),
                    'parcial_2' => $this->notaParcial($p2),
                    'promedio' => $this->notaParcial($p3),
                    'observaciones' => $p2?->observaciones ?? $p1?->observaciones,
                ];
            });

        return response()->json([
            'data' => [
                'periodo_actual' => [
                    'periodo_nombre' => optional($periodoActual)->nombre,
                    'p1_visible' => $p1Visible,
                    'p2_visible' => $p2Visible,
                    'fecha_p1_visible' => $periodoActual?->fechaNotasVisibles(1)?->format('d/m/Y'),
                    'fecha_p2_visible' => $periodoActual?->fechaNotasVisibles(2)?->format('d/m/Y'),
                    'cursos' => $cursosPeriodoActual,
                ],
                'anteriores' => $anteriores->isEmpty() ? (object) [] : $anteriores,
            ],
        ]);
    }

    private function notaParcial($parcial): ?array
    {
        if (! $parcial) {
            return null;
        }

        return [
            'valoracion_curso' => $parcial->valoracion_curso,
            'calificacion_curso' => $parcial->calificacion_curso,
            'calificacion_sistema' => $parcial->calificacion_sistema,
        ];
    }

    /**
     * Misma lógica que `AlumnoController@index`/`@calificaciones` (web):
     * fuente primaria son las asignaciones explícitas en `alumno_cursos`
     * para el período actual; si no hay ninguna, todos los cursos del ciclo
     * propio del alumno.
     */
    private function cursosDelPeriodoActual(Alumno $alumno): Collection
    {
        $periodoActual = PeriodoActual::actual();

        $cursosAsignados = $periodoActual
            ? $alumno->cursosDelPeriodo($periodoActual->id)->with('ciclo')->get()
            : collect();

        return $cursosAsignados->isNotEmpty()
            ? $cursosAsignados
            : ($alumno->ciclo ? $alumno->ciclo->cursos : collect());
    }

    /**
     * Mismos cursos que PpdController@index (web): todos los del programa PPD (es anual, se ven todos sus ciclos),
     * ordenados por ciclo y nombre. La app los agrupa por `ciclo_nombre`.
     */
    private function cursosPpd(ppd $ficha): Collection
    {
        $programa = PerfilEstudiante::programaPpd($ficha);
        if (! $programa) {
            return collect();
        }

        return Curso::whereHas('ciclo', fn ($q) => $q->where('programa_id', $programa->id))
            ->with(['ciclo.programa', 'docentes' => fn ($q) => $q->orderBy('nombre'), 'competencias', 'silabos', 'silabosPdf'])
            ->orderBy('ciclo_id')
            ->orderBy('nombre')
            ->get();
    }
}
