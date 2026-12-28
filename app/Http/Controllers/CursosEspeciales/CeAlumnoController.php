<?php

namespace App\Http\Controllers\CursosEspeciales;

use App\Http\Controllers\Controller;
use App\Models\CursosEspeciales\CeInscripcion;
use App\Models\CursosEspeciales\CeLeccion;
use App\Models\CursosEspeciales\CeProgresoAlumno;
use App\Models\CursosEspeciales\CursoEspecial;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CeAlumnoController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $cursos = CursoEspecial::where('activo', true)->orderBy('orden')->get();

        $inscritoIds = CeInscripcion::where('user_id', $userId)
            ->pluck('curso_especial_id')
            ->flip();

        $progresoPorCurso = [];
        foreach ($cursos->whereIn('id', $inscritoIds->keys()) as $curso) {
            $progresoPorCurso[$curso->id] = $this->calcularPorcentaje($userId, $curso);
        }

        return view('cursos-especiales.alumno.index', [
            'cursos'           => $cursos,
            'inscrito'         => $inscritoIds,
            'progresoPorCurso' => $progresoPorCurso,
        ]);
    }

    public function inscribir(CursoEspecial $curso)
    {
        CeInscripcion::firstOrCreate(
            ['user_id' => Auth::id(), 'curso_especial_id' => $curso->id],
            ['inscrito_at' => now()]
        );

        return redirect()->route('ce.alumno.show', $curso)
            ->with('success', '¡Te inscribiste correctamente! Bienvenido al curso.');
    }

    public function show(CursoEspecial $curso)
    {
        $this->verificarInscripcion($curso);

        $curso->load('niveles.unidades.lecciones', 'niveles.unidades.ejercicios');

        $userId        = Auth::id();
        $todasLecciones = $curso->niveles
            ->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->lecciones));
        $leccionesIds  = $todasLecciones->pluck('id');
        $ejerciciosIds = $curso->niveles->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->ejercicios))->pluck('id');

        $completadas = CeProgresoAlumno::where('user_id', $userId)
            ->whereIn('ce_leccion_id', $leccionesIds)
            ->where('completado', true)
            ->pluck('ce_leccion_id')
            ->flip();

        $completadasEjercicios = CeProgresoAlumno::where('user_id', $userId)
            ->whereIn('ce_ejercicio_id', $ejerciciosIds)
            ->where('completado', true)
            ->pluck('ce_ejercicio_id')
            ->flip();

        $porcentaje = $this->calcularPorcentaje($userId, $curso);

        $totalLecciones    = $leccionesIds->count();
        $totalEjercicios   = $ejerciciosIds->count();
        $completadasCount  = $completadas->count();
        $completadasECount = $completadasEjercicios->count();

        // Siguiente lección pendiente para botón "Continuar curso" (estilo Udemy/Platzi)
        $siguientePendiente = $todasLecciones->first(fn ($l) => ! isset($completadas[$l->id]));
        $minutosRestantes   = (int) $todasLecciones
            ->filter(fn ($l) => ! isset($completadas[$l->id]))
            ->sum(fn ($l) => (int) ($l->duracion_min ?? 0));

        return view('cursos-especiales.alumno.show', compact(
            'curso', 'completadas', 'completadasEjercicios', 'porcentaje',
            'totalLecciones', 'completadasCount', 'totalEjercicios', 'completadasECount',
            'siguientePendiente', 'minutosRestantes'
        ));
    }

    public function leccion(CursoEspecial $curso, CeLeccion $leccion)
    {
        $this->verificarInscripcion($curso);

        $leccion->load('unidad.nivel.curso');

        $userId     = Auth::id();
        $completada = CeProgresoAlumno::where('user_id', $userId)
            ->where('ce_leccion_id', $leccion->id)
            ->where('completado', true)
            ->exists();

        // Navegación continua entre todas las unidades y niveles del curso
        $curso->load('niveles.unidades.lecciones');
        $ordenCurso = $curso->niveles
            ->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->lecciones))
            ->values();
        $idxActual = $ordenCurso->search(fn ($l) => (int) $l->id === (int) $leccion->id);

        $anterior  = ($idxActual !== false && $idxActual > 0) ? $ordenCurso->get($idxActual - 1) : null;
        $siguiente = ($idxActual !== false && $idxActual < $ordenCurso->count() - 1) ? $ordenCurso->get($idxActual + 1) : null;

        $porcentajeCurso = $this->calcularPorcentaje($userId, $curso);

        return view('cursos-especiales.alumno.leccion', compact(
            'curso', 'leccion', 'completada', 'siguiente', 'anterior', 'porcentajeCurso'
        ));
    }

    public function progreso(CursoEspecial $curso)
    {
        $this->verificarInscripcion($curso);

        $curso->load('niveles.unidades.lecciones', 'niveles.unidades.ejercicios');

        $userId        = Auth::id();
        $leccionesIds  = $curso->niveles->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->lecciones))->pluck('id');
        $ejerciciosIds = $curso->niveles->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->ejercicios))->pluck('id');

        $progresoLecciones  = CeProgresoAlumno::where('user_id', $userId)->whereIn('ce_leccion_id', $leccionesIds)->get()->keyBy('ce_leccion_id');
        $progresoEjercicios = CeProgresoAlumno::where('user_id', $userId)->whereIn('ce_ejercicio_id', $ejerciciosIds)->get()->keyBy('ce_ejercicio_id');

        $totalLecciones  = $leccionesIds->count();
        $totalEjercicios = $ejerciciosIds->count();
        $completadasL    = $progresoLecciones->where('completado', true)->count();
        $completadasE    = $progresoEjercicios->where('completado', true)->count();
        $porcentaje      = $totalLecciones + $totalEjercicios > 0
            ? round(($completadasL + $completadasE) / ($totalLecciones + $totalEjercicios) * 100)
            : 0;

        return view('cursos-especiales.alumno.progreso', compact(
            'curso', 'progresoLecciones', 'progresoEjercicios',
            'totalLecciones', 'totalEjercicios', 'completadasL', 'completadasE', 'porcentaje'
        ));
    }

    public function constancia(Request $request, CursoEspecial $curso)
    {
        $this->verificarInscripcion($curso);
        $curso->load('docente:id,nombre', 'niveles.unidades.lecciones', 'niveles.unidades.ejercicios');

        $user = Auth::user();
        $porcentaje = $this->calcularPorcentaje($user->id, $curso);

        if ($porcentaje < 100) {
            return redirect()->route('ce.alumno.progreso', $curso)
                ->with('error', 'Completa el 100% de las lecciones y ejercicios para descargar tu constancia.');
        }

        $totalLecciones = $curso->niveles->sum(fn ($n) => $n->unidades->sum(fn ($u) => $u->lecciones->count()));
        $totalEjercicios = $curso->niveles->sum(fn ($n) => $n->unidades->sum(fn ($u) => $u->ejercicios->count()));
        $totalMinutos = (int) $curso->niveles->sum(fn ($n) => $n->unidades->sum(fn ($u) => $u->lecciones->sum(fn ($l) => (int) ($l->duracion_min ?? 0))));
        $fechaEmision = now()->format('d/m/Y');
        $codigo = strtoupper(sprintf('CE-%d-%d-%s', $curso->id, $user->id, substr(sha1("{$curso->id}|{$user->id}|puklla"), 0, 6)));

        $pdf = Pdf::loadView('cursos-especiales.alumno.constancia-pdf', compact(
            'curso', 'user', 'totalLecciones', 'totalEjercicios', 'totalMinutos', 'fechaEmision', 'codigo'
        ))->setPaper('a4', 'landscape');

        $filename = 'constancia_' . Str::slug($curso->nombre) . '_' . Str::slug($user->name) . '.pdf';

        return $request->boolean('ver') ? $pdf->stream($filename) : $pdf->download($filename);
    }

    private function calcularPorcentaje(int $userId, CursoEspecial $curso): int
    {
        $curso->loadMissing('niveles.unidades.lecciones', 'niveles.unidades.ejercicios');

        $leccionesIds  = $curso->niveles->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->lecciones))->pluck('id');
        $ejerciciosIds = $curso->niveles->flatMap(fn ($n) => $n->unidades->flatMap(fn ($u) => $u->ejercicios))->pluck('id');

        $total = $leccionesIds->count() + $ejerciciosIds->count();
        if ($total === 0) return 0;

        $completadasL = $leccionesIds->isNotEmpty()
            ? CeProgresoAlumno::where('user_id', $userId)->whereIn('ce_leccion_id', $leccionesIds)->where('completado', true)->count()
            : 0;
        $completadasE = $ejerciciosIds->isNotEmpty()
            ? CeProgresoAlumno::where('user_id', $userId)->whereIn('ce_ejercicio_id', $ejerciciosIds)->where('completado', true)->count()
            : 0;

        return (int) round(($completadasL + $completadasE) / $total * 100);
    }

    private function verificarInscripcion(CursoEspecial $curso): void
    {
        if (! CeInscripcion::where('user_id', Auth::id())->where('curso_especial_id', $curso->id)->exists()) {
            abort(403, 'No estás inscrito en este curso.');
        }
    }
}
