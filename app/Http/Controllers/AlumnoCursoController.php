<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\Curso;
use App\Models\PeriodoActual;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlumnoCursoController extends Controller
{
    public function asignar($id)
    {
        $user = User::with(['alumno.ciclo.cursos', 'alumno.programa'])->findOrFail($id);
        $alumno = $user->alumno;
        $periodoActual = PeriodoActual::actual();

        $cursosCiclo = Curso::where('ciclo_id', $alumno->ciclo_id)
            ->whereHas('ciclo', fn ($q) => $q->where('programa_id', $alumno->programa_id))
            ->orderBy('nombre')
            ->get();

        $ciclosExtras = Ciclo::where('programa_id', $alumno->programa_id)
            ->where('id', '!=', $alumno->ciclo_id)
            ->with(['cursos' => fn ($q) => $q->orderBy('nombre')])
            ->orderBy('id')
            ->get();

        $asignadosIds = $periodoActual
            ? $alumno->cursosDelPeriodo($periodoActual->id)->pluck('cursos.id')->toArray()
            : [];

        // Si no hay asignaciones en este período, los cursos del ciclo se muestran todos seleccionados por
        // defecto (conveniencia para alumnos nuevos). Un inhabilitado NUNCA recibe este default: si un admin
        // lo vació a propósito, debe quedarse vacío en vez de "revivir" con todos los cursos del ciclo marcados.
        $cicloIdsDefecto = ($asignadosIds === [] && ! $user->hasRole('inhabilitado'))
            ? $cursosCiclo->pluck('id')->toArray()
            : [];

        $pendientesActuales = $user->cursosPendientes();
        $etiquetaCiclo = fn ($c) => preg_match('/^[IVX]+$/', trim($c->nombre)) ? 'Ciclo '.trim($c->nombre) : $c->nombre;
        $etiquetasExtras = [];
        $pendientesCursosIds = [];
        foreach ($ciclosExtras as $cicloExtra) {
            $etiqC = $etiquetaCiclo($cicloExtra);
            foreach ($cicloExtra->cursos as $cursoExtra) {
                $etiq = trim($cursoExtra->nombre).' - '.$etiqC;
                $etiquetasExtras[$cursoExtra->id] = $etiq;
                if (in_array($cursoExtra->id, $asignadosIds, true) && in_array($etiq, $pendientesActuales, true)) {
                    $pendientesCursosIds[] = $cursoExtra->id;
                }
            }
        }
        $etiquetasAsignadosPendientes = collect($pendientesCursosIds)->map(fn ($cid) => $etiquetasExtras[$cid] ?? null)->filter()->all();
        $pendientesExtra = array_values(array_diff($pendientesActuales, $etiquetasAsignadosPendientes));

        return view('admin.curso.asignarcursos.asignacion', compact(
            'alumno',
            'periodoActual',
            'cursosCiclo',
            'ciclosExtras',
            'asignadosIds',
            'cicloIdsDefecto',
            'pendientesCursosIds',
            'pendientesExtra'
        ));
    }

    public function guardarCursos(Request $request, $alumnoId)
    {
        $alumno = Alumno::with('user')->findOrFail($alumnoId);
        $periodoActual = PeriodoActual::actual();

        $cursoIds = $request->input('cursos', []);

        $validos = Curso::whereIn('id', $cursoIds)
            ->whereHas('ciclo', fn ($q) => $q->where('programa_id', $alumno->programa_id))
            ->pluck('id')
            ->toArray();

        // Eliminar asignaciones del período actual para este alumno.
        $borrado = DB::table('alumno_cursos')->where('alumno_id', $alumno->id);

        // Para inhabilitados, también se limpian filas heredadas sin período (datos antiguos de antes de que
        // "alumno_cursos" tuviera periodo_actual_id), que de otro modo nunca se borran y lo mantienen visible
        // indefinidamente en las pantallas de calificar. NO se hace esto para alumnos activos: hay ~300
        // asignaciones legítimas de "cursos adicionales" que aún dependen de esas filas sin período.
        if ($alumno->user && $alumno->user->hasRole('inhabilitado')) {
            $borrado->where(function ($q) use ($periodoActual) {
                $q->where('periodo_actual_id', $periodoActual?->id)
                    ->orWhereNull('periodo_actual_id');
            });
        } else {
            $borrado->where('periodo_actual_id', $periodoActual?->id);
        }

        $borrado->delete();

        // Insertar las nuevas asignaciones con el período
        $now = now();
        foreach ($validos as $cursoId) {
            DB::table('alumno_cursos')->insert([
                'alumno_id'        => $alumno->id,
                'curso_id'         => $cursoId,
                'periodo_actual_id' => $periodoActual?->id,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        // Sincronizar cursos adicionales (fuera de su ciclo actual) con users.pendiente.
        if ($alumno->user) {
            $pendientesCursosIds = array_values(array_intersect(
                $validos,
                array_map('intval', (array) $request->input('pendientes_cursos', []))
            ));
            $etiquetaCiclo = fn ($c) => preg_match('/^[IVX]+$/', trim($c->nombre)) ? 'Ciclo '.trim($c->nombre) : $c->nombre;
            $etiquetasNuevas = Curso::with('ciclo')
                ->whereIn('id', $pendientesCursosIds)
                ->where('ciclo_id', '!=', $alumno->ciclo_id)
                ->get()
                ->map(fn ($c) => trim($c->nombre).' - '.$etiquetaCiclo($c->ciclo))
                ->all();
            $extrasPrevios = collect((array) $request->input('pendientes_extra', []))
                ->map(fn ($t) => trim((string) $t))
                ->filter()
                ->all();
            $todasPendientes = collect(array_merge($extrasPrevios, $etiquetasNuevas))
                ->unique()
                ->values();
            $textoPendiente = $todasPendientes->implode(User::SEPARADOR_PENDIENTES);
            if (mb_strlen($textoPendiente) > 500) {
                return back()->withInput()->with('error', 'Demasiados cursos pendientes para guardarlos juntos (máximo 500 caracteres): quite alguno.');
            }
            $alumno->user->update(['pendiente' => $todasPendientes->isEmpty() ? null : $textoPendiente]);
        }

        $periodoNombre = $periodoActual?->nombre ?? 'sin período';

        return redirect()
            ->route('admin')
            ->with('success', "Cursos de {$alumno->user->name} actualizados para el período {$periodoNombre}.");
    }
}
