<?php

namespace App\Services\Alumno;

use App\Models\Alumno;
use App\Models\Curso;
use App\Models\PeriodoActual;
use App\Models\Periodotres;
use Illuminate\Support\Collection;

class ProgresoLenguaIndigena
{
    public const NOTA_APROBATORIA = 11;

    /**
     * Calcula el progreso en los cursos de Lengua Indígena u Originaria
     * para estudiantes de FID — Programa Inicial. Retorna null si no aplica.
     */
    public static function para(Alumno $alumno, ?PeriodoActual $periodoActual = null, ?Collection $cursosDelAlumno = null): ?array
    {
        $nombrePrograma = mb_strtolower($alumno->programa->nombre ?? '');
        if (! str_contains($nombrePrograma, 'inicial')) {
            return null;
        }

        $cursosLengua = Curso::with('ciclo')
            ->whereHas('ciclo', fn ($q) => $q->where('programa_id', $alumno->programa_id))
            ->where(fn ($q) => $q
                ->where('nombre', 'like', '%lengua ind%')
                ->orWhere('nombre', 'like', '%lengua originaria%'))
            ->get()
            ->sortBy(fn (Curso $c) => $c->ciclo?->ordenCiclo() ?? 999)
            ->values();

        if ($cursosLengua->isEmpty()) {
            return null;
        }

        $cursoIds = $cursosLengua->pluck('id');
        $cursosDelAlumno ??= collect();
        $p2Visible = ! $periodoActual || $periodoActual->parcial2DesempenoVisible();
        $ordenCicloAlumno = $alumno->ciclo?->ordenCiclo() ?? 0;

        // Historial en `periodos` agrupado por curso_id
        $historiales = $alumno->periodo()
            ->with('periodoActual')
            ->whereIn('curso_id', $cursoIds)
            ->get()
            ->groupBy('curso_id');

        // Notas finales del periodo actual (`periodotres`) si ya son visibles
        $actualesP3 = $p2Visible
            ? Periodotres::where('alumno_id', $alumno->id)
                ->whereIn('curso_id', $cursoIds)
                ->get()
                ->keyBy('curso_id')
            : collect();

        $items = $cursosLengua->map(function (Curso $curso) use (
            $historiales,
            $actualesP3,
            $cursosDelAlumno,
            $periodoActual,
            $ordenCicloAlumno
        ) {
            $cicloCurso = $curso->ciclo;
            $cicloNombre = $cicloCurso?->numeroRomano ?: ($cicloCurso?->nombre ?? '—');
            $ordenCurso = $cicloCurso?->ordenCiclo() ?? 999;

            $enCursoActual = $cursosDelAlumno->contains('id', $curso->id);
            $regP3 = $actualesP3->get($curso->id);
            $regHist = self::mejorRegistro($historiales->get($curso->id) ?? collect());

            $nota = null;
            $nivelLogro = null;
            $periodoNombre = null;

            if ($regP3 && is_numeric($regP3->calificacion_sistema)) {
                $nota = (float) $regP3->calificacion_sistema;
                $nivelLogro = $regP3->calificacion_curso;
                $periodoNombre = $periodoActual?->nombre;
            } elseif ($regHist && is_numeric($regHist->calificacion_sistema)) {
                $nota = (float) $regHist->calificacion_sistema;
                $nivelLogro = $regHist->calificacion_curso;
                $periodoNombre = $regHist->periodoActual?->nombre;
            }

            if ($nota !== null && $nota >= self::NOTA_APROBATORIA) {
                $estado = 'aprobado';
                $etiqueta = 'Aprobado';
                $tono = 'ok';
                $detalle = $periodoNombre ? "Periodo {$periodoNombre}" : 'Curso aprobado';
            } elseif ($enCursoActual) {
                $estado = 'en_curso';
                $etiqueta = 'En curso';
                $tono = 'info';
                $detalle = $periodoActual?->nombre ? "Cursando en {$periodoActual->nombre}" : 'Matriculado actualmente';
            } elseif ($nota !== null && $nota < self::NOTA_APROBATORIA) {
                $estado = 'desaprobado';
                $etiqueta = 'Por subsanar';
                $tono = 'mal';
                $detalle = $periodoNombre ? "Periodo {$periodoNombre}" : 'Requiere subsanación';
            } elseif ($ordenCicloAlumno >= $ordenCurso) {
                $estado = 'pendiente';
                $etiqueta = 'Pendiente';
                $tono = 'warn';
                $detalle = "Corresponde al Ciclo {$cicloNombre}";
            } else {
                $estado = 'por_cursar';
                $etiqueta = 'Por cursar';
                $tono = 'muted';
                $detalle = "Se lleva en el Ciclo {$cicloNombre}";
            }

            return (object) [
                'curso' => $curso,
                'ciclo_nombre' => $cicloNombre,
                'estado' => $estado,
                'etiqueta' => $etiqueta,
                'tono' => $tono,
                'nota' => $nota !== null ? (fmod($nota, 1.0) === 0.0 ? (int) $nota : $nota) : null,
                'nivel_logro' => ($nivelLogro && $nivelLogro !== '-') ? $nivelLogro : null,
                'periodo_nombre' => $periodoNombre,
                'detalle' => $detalle,
            ];
        });

        $total = $items->count();
        $aprobados = $items->where('estado', 'aprobado')->count();
        $enCurso = $items->where('estado', 'en_curso')->count();

        return [
            'total' => $total,
            'aprobados' => $aprobados,
            'en_curso' => $enCurso,
            'porcentaje' => (int) round(($aprobados / max(1, $total)) * 100),
            'items' => $items,
        ];
    }

    private static function mejorRegistro(Collection $registros): mixed
    {
        if ($registros->isEmpty()) {
            return null;
        }

        return $registros->sortByDesc(function ($r) {
            return is_numeric($r->calificacion_sistema) ? (float) $r->calificacion_sistema : -1;
        })->first();
    }
}
