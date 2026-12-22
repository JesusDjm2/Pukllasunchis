<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Resumen agregado de guardados de notas por curso y parcial (total, primer y último guardado).
 * Lo comparten la vista de docentes (junto a los porcentajes) y la Bitácora de calificaciones.
 */
class ResumenGuardadoCursos
{
    public const TABLAS = [
        1 => 'periodouno',
        2 => 'periodo_dos',
        3 => 'periodo_tres',
        'ppd' => 'calificacionesppds',
    ];

    /**
     * @param  iterable<int>|null  $cursoIds  Si se pasa, filtra solo esos cursos; si es null, consulta todos.
     * @return array<int, array<int|string, array{total: int, primer_guardado: ?Carbon, ultimo_guardado: ?Carbon}>>
     */
    public static function porCursos(?iterable $cursoIds = null): array
    {
        $ids = $cursoIds === null
            ? null
            : Collection::wrap($cursoIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();

        if ($ids !== null && $ids === []) {
            return [];
        }

        $resultado = [];

        foreach (self::TABLAS as $parte => $tabla) {
            $query = DB::table($tabla)
                ->selectRaw('curso_id, COUNT(*) as total, MIN(created_at) as primer_guardado, MAX(updated_at) as ultimo_guardado')
                ->groupBy('curso_id');

            if ($ids !== null) {
                $query->whereIn('curso_id', $ids);
            }

            foreach ($query->get() as $fila) {
                $resultado[(int) $fila->curso_id][$parte] = [
                    'total' => (int) $fila->total,
                    'primer_guardado' => $fila->primer_guardado ? Carbon::parse($fila->primer_guardado) : null,
                    'ultimo_guardado' => $fila->ultimo_guardado ? Carbon::parse($fila->ultimo_guardado) : null,
                ];
            }
        }

        return $resultado;
    }
}
