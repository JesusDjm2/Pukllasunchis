<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ciclo;
use App\Models\PeriodoActualPpd;
use App\Models\ppd;
use App\Services\Api\PerfilEstudiante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lo propio de Profesionalización Docente (PPD) para la app: calificaciones por ciclo con sus competencias y el
 * periodo PPD vigente (anual, con matrícula por semestre). La ficha, los cursos y las matrículas usan los mismos
 * endpoints que FID (/alumno/perfil, /cursos, /matriculas), que ya reconocen la ficha PPD.
 */
class PpdController extends Controller
{
    /** Reglamento: aprobado con 11 o más (vigesimal), igual que alumnos/ppd/calificaciones.blade.php. */
    public const NOTA_MINIMA = 11;

    /**
     * Mismo cálculo que alumnos/ppd/calificaciones.blade.php (web): un bloque por ciclo del programa PPD; por curso,
     * la nota de cada competencia = 40 % proceso (pp_cN_4) + 60 % final (pf_cN_3), y la final del sistema.
     *
     * shortcut: el cálculo vive en la vista web (no en un servicio); si cambia allá hay que cambiarlo aquí.
     * Moverlo a app/Services cuando se coordine con el equipo de la web.
     */
    public function calificaciones(Request $request): JsonResponse
    {
        $ficha = $this->fichaPpd($request);
        if (! $ficha) {
            return response()->json(['message' => 'No se encontró una ficha de Profesionalización Docente para este usuario.'], 404);
        }
        $programa = PerfilEstudiante::programaPpd($ficha);
        if (! $programa) {
            return response()->json(['message' => 'No tienes un programa asignado.'], 404);
        }

        $num = fn ($v) => is_numeric($v) && (float) $v > 0 ? (float) $v : null;

        $ciclos = Ciclo::where('programa_id', $programa->id)
            ->with(['cursos' => fn ($q) => $q->with([
                'competencias', 'docentes',
                'calificacionesppd' => fn ($c) => $c->where('ppd_id', $ficha->id),
            ])->orderBy('nombre')])
            ->get()
            ->sortBy(fn (Ciclo $c) => $c->ordenCiclo())
            ->filter(fn (Ciclo $c) => $c->cursos->isNotEmpty())
            ->values();

        $bloques = $ciclos->map(fn (Ciclo $ciclo) => [
            'ciclo_id' => $ciclo->id,
            'ciclo_nombre' => preg_match('/^ciclo\s/i', $ciclo->nombre) ? $ciclo->nombre : 'Ciclo '.$ciclo->nombre,
            'es_mi_ciclo' => (int) $ciclo->id === (int) $ficha->ciclo_id,
            'cursos' => $ciclo->cursos->map(function ($curso) use ($num) {
                $calif = $curso->calificacionesppd->first();
                $competencias = $curso->competencias
                    ->sortBy(fn ($comp) => (int) preg_replace('/\D/', '', $comp->nombre))->values()->take(3)
                    ->map(function ($comp, $i) use ($calif, $num) {
                        $pp = $num($calif?->{'pp_c'.($i + 1).'_4'});
                        $pf = $num($calif?->{'pf_c'.($i + 1).'_3'});

                        return [
                            'numero' => $i + 1,
                            'nombre' => $comp->nombre,
                            'proceso' => $pp,
                            'final' => $pf,
                            'nota' => $pp !== null && $pf !== null ? round($pp * 0.4 + $pf * 0.6) : null,
                        ];
                    })->values();

                return [
                    'curso_id' => $curso->id,
                    'curso_nombre' => $curso->nombre,
                    'docentes' => $curso->docentes->pluck('nombre')->filter()->join(', '),
                    'competencias' => $competencias,
                    'nivel_desempeno' => $num($calif?->nivel_desempeno),
                    'valoracion' => $num($calif?->calificacion_curso),
                    'nota_final' => $num($calif?->calificacion_sistema),
                    'observaciones' => $calif?->observaciones,
                ];
            })->values(),
        ])->values();

        $finales = $bloques->flatMap(fn ($b) => $b['cursos'])->pluck('nota_final')->filter(fn ($n) => $n !== null);

        return response()->json(['data' => [
            'programa' => $programa->nombre,
            'nota_minima' => self::NOTA_MINIMA,
            'resumen' => [
                'cursos' => $bloques->sum(fn ($b) => $b['cursos']->count()),
                'con_nota' => $finales->count(),
                'promedio' => $finales->isNotEmpty() ? round($finales->avg(), 1) : null,
                'aprobados' => $finales->filter(fn ($n) => $n >= self::NOTA_MINIMA)->count(),
                'desaprobados' => $finales->filter(fn ($n) => $n < self::NOTA_MINIMA)->count(),
            ],
            'ciclos' => $bloques,
        ]]);
    }

    /** Periodo PPD vigente y la matrícula del alumno en él (como la cabecera de ppd.index en la web). */
    public function periodoActual(Request $request): JsonResponse
    {
        $ficha = $this->fichaPpd($request);
        $periodo = PeriodoActualPpd::actual();
        if (! $periodo) {
            return response()->json(['message' => 'No hay un periodo PPD activo actualmente.'], 404);
        }
        $matricula = $ficha ? $ficha->matriculaEnPeriodo($periodo->id) : null;

        return response()->json(['data' => [
            'id' => $periodo->id,
            'nombre' => $periodo->nombre,
            'fecha_inicio' => $periodo->fecha_inicio,
            'fecha_cierre' => $periodo->fecha_cierre,
            'formulario_habilitado' => (bool) $periodo->formulario_habilitado,
            'semestre_matricula' => $periodo->semestre_matricula,
            'matricula' => $matricula ? [
                'estado' => $matricula->estado,
                'semestre' => $matricula->semestre_etiqueta,
                'voucher_verificado' => (bool) $matricula->voucher_verificado,
                'fecha_completado' => $matricula->fecha_completado,
            ] : null,
        ]]);
    }

    private function fichaPpd(Request $request): ?ppd
    {
        return $request->user()->alumnoB;
    }
}
