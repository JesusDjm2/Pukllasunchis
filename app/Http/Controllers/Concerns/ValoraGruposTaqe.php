<?php

namespace App\Http\Controllers\Concerns;

use App\Models\TaqeGrupo;
use App\Models\TaqeValoracion;
use Illuminate\Http\Request;

/**
 * Operaciones de valoración (1–5) y selección para Repositorio / Tesis sobre grupos de Investigaciones.
 */
trait ValoraGruposTaqe
{
    private function guardarValoracionGrupo(Request $request, TaqeGrupo $grupo, string $rolEvaluador)
    {
        $data = $request->validate([
            'puntaje' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:1000',
        ], [
            'puntaje.required' => 'Selecciona un puntaje del 1 al 5.',
            'puntaje.min' => 'El puntaje mínimo es 1.',
            'puntaje.max' => 'El puntaje máximo es 5.',
        ]);

        TaqeValoracion::updateOrCreate(
            [
                'taqe_grupo_id' => $grupo->id,
                'user_id' => auth()->id(),
            ],
            [
                'rol_evaluador' => $rolEvaluador,
                'puntaje' => (int) $data['puntaje'],
                'comentario' => isset($data['comentario']) && trim($data['comentario']) !== '' ? trim($data['comentario']) : null,
            ]
        );

        return back()->with('success', 'Valoración registrada ('.$data['puntaje'].'/5) para "'.$grupo->nombre.'".');
    }

    private function alternarRepositorioGrupo(TaqeGrupo $grupo)
    {
        $nuevo = ! $grupo->seleccionado_repositorio;
        $grupo->update([
            'seleccionado_repositorio' => $nuevo,
            'seleccionado_por_user_id' => $nuevo ? auth()->id() : null,
            'seleccionado_at' => $nuevo ? now() : null,
        ]);

        return back()->with('success', $nuevo
            ? '"'.$grupo->nombre.'" marcado como Seleccionado para Repositorio / Tesis.'
            : '"'.$grupo->nombre.'" retirado de la selección de Repositorio.');
    }
}
