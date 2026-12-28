<?php

namespace App\Http\Controllers\CursosEspeciales;

use App\Http\Controllers\Controller;
use App\Http\Controllers\CursosEspeciales\CeCursoEstadisticasTrait;
use App\Models\Ciclo;
use App\Models\CursosEspeciales\CeInscripcion;
use App\Models\CursosEspeciales\CursoEspecial;
use App\Models\Docente;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CursoEspecialController extends Controller
{
    use CeCursoEstadisticasTrait;

    public function index()
    {
        $cursos = CursoEspecial::with([
            'niveles.unidades.lecciones',
            'niveles.unidades.ejercicios',
            'inscripciones.user.programa',
            'inscripciones.user.ciclo',
        ])
            ->withCount('inscripciones')
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        foreach ($cursos as $curso) {
            $curso->promedio_avance = $this->calcularPromedioAvance($curso);
        }

        return view('cursos-especiales.admin.index', compact('cursos'));
    }

    public function create()
    {
        $docentes = Docente::orderBy('nombre')->get();
        return view('cursos-especiales.admin.create', compact('docentes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre'      => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'imagen'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'activo'      => 'boolean',
            'orden'       => 'nullable|integer|min:0',
            'docente_id'  => 'nullable|exists:docentes,id',
        ]);

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $request->file('imagen')->store('cursos-especiales', 'uploads');
        }

        $data['activo'] = $request->boolean('activo', true);
        CursoEspecial::create($data);
        return redirect()->route('ce.cursos.index')->with('success', 'Curso creado correctamente.');
    }

    public function show(CursoEspecial $curso)
    {
        $curso->load([
            'niveles.unidades.lecciones',
            'niveles.unidades.ejercicios',
            'inscripciones.user.programa',
            'inscripciones.user.ciclo',
        ]);

        $estadisticas = $this->generarEstadisticasPorEstudiante($curso);
        $programas = Programa::orderBy('nombre')->get(['id', 'nombre']);
        $ciclos = Ciclo::orderBy('id')->get(['id', 'nombre']);

        return view('cursos-especiales.admin.show', array_merge(
            ['curso' => $curso, 'programas' => $programas, 'ciclos' => $ciclos],
            $estadisticas
        ));
    }

    public function exportarAvance(CursoEspecial $curso)
    {
        return $this->descargarCsvAvance($curso);
    }

    public function inscripcionMasiva(Request $request, CursoEspecial $curso)
    {
        $data = $request->validate([
            'rol'         => 'required|in:alumno,alumnoB,docente',
            'programa_id' => 'nullable|exists:programas,id',
            'ciclo_id'    => 'nullable|exists:ciclos,id',
        ]);

        $query = User::role($data['rol']);
        if (! empty($data['programa_id'])) {
            $query->where('programa_id', $data['programa_id']);
        }
        if (! empty($data['ciclo_id'])) {
            $query->where('ciclo_id', $data['ciclo_id']);
        }

        $userIds = $query->pluck('id');
        if ($userIds->isEmpty()) {
            return back()->with('error', 'No se encontraron usuarios con ese filtro para inscribir.');
        }

        $yaInscritos = CeInscripcion::where('curso_especial_id', $curso->id)
            ->whereIn('user_id', $userIds)
            ->pluck('user_id')
            ->all();

        $nuevosIds = $userIds->diff($yaInscritos)->values();
        if ($nuevosIds->isEmpty()) {
            return back()->with('success', 'Todos los usuarios filtrados ya estaban inscritos en este curso.');
        }

        $ahora = now();
        $rows = $nuevosIds->map(fn ($id) => [
            'user_id'           => $id,
            'curso_especial_id' => $curso->id,
            'inscrito_at'       => $ahora,
            'created_at'        => $ahora,
            'updated_at'        => $ahora,
        ])->all();

        CeInscripcion::insertOrIgnore($rows);

        return back()->with('success', "Se inscribieron {$nuevosIds->count()} usuario(s) nuevos en «{$curso->nombre}».");
    }

    public function edit(CursoEspecial $curso)
    {
        $docentes = Docente::orderBy('nombre')->get();
        return view('cursos-especiales.admin.edit', compact('curso', 'docentes'));
    }

    public function update(Request $request, CursoEspecial $curso)
    {
        $data = $request->validate([
            'nombre'      => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'imagen'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'activo'      => 'boolean',
            'orden'       => 'nullable|integer|min:0',
            'docente_id'  => 'nullable|exists:docentes,id',
        ]);

        if ($request->hasFile('imagen')) {
            if ($curso->imagen) {
                Storage::disk('uploads')->delete($curso->imagen);
            }
            $data['imagen'] = $request->file('imagen')->store('cursos-especiales', 'uploads');
        }

        $data['activo'] = $request->boolean('activo');

        $curso->update($data);

        return redirect()->route('ce.cursos.index')->with('success', 'Curso actualizado.');
    }

    public function toggleActivo(CursoEspecial $curso)
    {
        $curso->update(['activo' => ! $curso->activo]);

        $estado = $curso->activo ? 'publicado' : 'pasado a borrador';
        return back()->with('success', "Curso «{$curso->nombre}» {$estado}.");
    }

    public function destroy(CursoEspecial $curso)
    {
        if ($curso->imagen) {
            Storage::disk('uploads')->delete($curso->imagen);
        }

        $curso->delete();

        return redirect()->route('ce.cursos.index')->with('success', 'Curso eliminado.');
    }
}
