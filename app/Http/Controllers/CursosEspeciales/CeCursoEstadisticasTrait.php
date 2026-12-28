<?php

namespace App\Http\Controllers\CursosEspeciales;

use App\Models\CursosEspeciales\CeProgresoAlumno;
use App\Models\CursosEspeciales\CursoEspecial;
use Illuminate\Support\Str;

trait CeCursoEstadisticasTrait
{
    protected function calcularPromedioAvance(CursoEspecial $curso): int
    {
        $curso->loadMissing('niveles.unidades.lecciones', 'niveles.unidades.ejercicios', 'inscripciones');

        [$leccionesIds, $ejerciciosIds, $totalItems] = $this->idsContenidos($curso);
        if ($totalItems === 0) {
            return 0;
        }
        $userIds = $curso->inscripciones->pluck('user_id')->unique()->filter();
        if ($userIds->isEmpty()) {
            return 0;
        }

        $completed = CeProgresoAlumno::whereIn('user_id', $userIds)
            ->where('completado', true)
            ->where(function ($q) use ($leccionesIds, $ejerciciosIds) {
                $q->whereIn('ce_leccion_id', $leccionesIds)
                    ->orWhereIn('ce_ejercicio_id', $ejerciciosIds);
            })
            ->count();

        return (int) min(100, round($completed / ($userIds->count() * $totalItems) * 100));
    }

    protected function generarEstadisticasPorEstudiante(CursoEspecial $curso): array
    {
        $curso->loadMissing(
            'niveles.unidades.lecciones',
            'niveles.unidades.ejercicios',
            'inscripciones.user.programa',
            'inscripciones.user.ciclo'
        );

        [$leccionesIds, $ejerciciosIds, $totalItems] = $this->idsContenidos($curso);
        $userIds = $curso->inscripciones->pluck('user_id')->unique()->filter();

        $progresosRows = $userIds->isEmpty() || $totalItems === 0
            ? collect()
            : CeProgresoAlumno::whereIn('user_id', $userIds)
                ->where('completado', true)
                ->where(function ($q) use ($leccionesIds, $ejerciciosIds) {
                    $q->whereIn('ce_leccion_id', $leccionesIds)
                        ->orWhereIn('ce_ejercicio_id', $ejerciciosIds);
                })
                ->get(['user_id', 'ce_leccion_id', 'ce_ejercicio_id']);

        $progresos = $progresosRows->groupBy('user_id');

        $alumnos = $curso->inscripciones
            ->filter(fn ($inscripcion) => $inscripcion->user !== null)
            ->map(function ($inscripcion) use ($progresos, $totalItems) {
                $user = $inscripcion->user;
                $completedCount = $progresos->get($user->id)?->count() ?? 0;

                return [
                    'user'        => $user,
                    'programa'    => $user->programa?->nombre ?? 'Sin programa',
                    'ciclo'       => $user->ciclo?->nombre ?? 'Sin ciclo',
                    'porcentaje'  => $totalItems > 0 ? (int) min(100, round($completedCount / $totalItems * 100)) : 0,
                    'inscrito_at' => $inscripcion->inscrito_at,
                ];
            });

        $alumnosPorGrupo = $alumnos
            ->groupBy(fn ($item) => $item['programa'] . ' / ' . $item['ciclo'])
            ->sortKeys();

        $promedio = $alumnos->count() ? (int) round($alumnos->avg('porcentaje')) : 0;
        $totalCompletaron = $alumnos->where('porcentaje', '>=', 100)->count();

        // Analítica por unidad (permite detectar dónde se traban los participantes)
        $leccionesCompletadasPorId = $progresosRows->whereNotNull('ce_leccion_id')->groupBy('ce_leccion_id');
        $ejerciciosCompletadosPorId = $progresosRows->whereNotNull('ce_ejercicio_id')->groupBy('ce_ejercicio_id');
        $totalInscritos = max(1, $alumnos->count());

        $avancePorUnidad = collect();
        foreach ($curso->niveles as $nivel) {
            foreach ($nivel->unidades as $unidad) {
                $itemsUnidad = $unidad->lecciones->count() + $unidad->ejercicios->count();
                if ($itemsUnidad === 0) {
                    continue;
                }
                $hits = 0;
                foreach ($unidad->lecciones as $l) {
                    $hits += $leccionesCompletadasPorId->get($l->id)?->count() ?? 0;
                }
                foreach ($unidad->ejercicios as $e) {
                    $hits += $ejerciciosCompletadosPorId->get($e->id)?->count() ?? 0;
                }
                $pct = $alumnos->count() > 0
                    ? (int) min(100, round($hits / ($totalInscritos * $itemsUnidad) * 100))
                    : 0;

                $avancePorUnidad->push([
                    'nivel'  => $nivel->nombre,
                    'unidad' => $unidad->nombre,
                    'items'  => $itemsUnidad,
                    'pct'    => $pct,
                ]);
            }
        }

        return [
            'totalItems'       => $totalItems,
            'alumnos'          => $alumnos,
            'alumnosPorGrupo'  => $alumnosPorGrupo,
            'promedioAvance'   => $promedio,
            'totalCompletaron' => $totalCompletaron,
            'avancePorUnidad'  => $avancePorUnidad,
        ];
    }

    protected function descargarCsvAvance(CursoEspecial $curso)
    {
        $stats = $this->generarEstadisticasPorEstudiante($curso);
        $filename = 'avance_' . Str::slug($curso->nombre) . '_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($stats) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel muestre tildes y ñ correctamente
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Estudiante', 'DNI', 'Correo', 'Programa', 'Ciclo', 'Fecha inscripción', 'Avance (%)', 'Completado'], ';');

            foreach ($stats['alumnos'] as $item) {
                $u = $item['user'];
                $nombre = trim(($u->nombre ?? '') . ' ' . ($u->apellidos ?? '')) ?: ($u->name ?? 'Sin nombre');
                fputcsv($out, [
                    $nombre,
                    $u->dni ?? '',
                    $u->email ?? '',
                    $item['programa'],
                    $item['ciclo'],
                    $item['inscrito_at'] ? $item['inscrito_at']->format('d/m/Y') : '',
                    $item['porcentaje'],
                    $item['porcentaje'] >= 100 ? 'Sí' : 'No',
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function totalContenidos(CursoEspecial $curso): int
    {
        return $curso->niveles->sum(function ($nivel) {
            return $nivel->unidades->sum(fn ($unidad) => $unidad->lecciones->count() + $unidad->ejercicios->count());
        });
    }

    protected function idsContenidos(CursoEspecial $curso): array
    {
        $leccionesIds = $curso->niveles
            ->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->lecciones))
            ->pluck('id')
            ->values();

        $ejerciciosIds = $curso->niveles
            ->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->ejercicios))
            ->pluck('id')
            ->values();

        return [$leccionesIds, $ejerciciosIds, $leccionesIds->count() + $ejerciciosIds->count()];
    }
}
