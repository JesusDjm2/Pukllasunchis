<?php

namespace App\Http\Controllers\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\BitacoraIntentoFallido;
use App\Models\BitacoraSesion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\User;
use App\Services\ResumenGuardadoCursos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BitacoraAccesosController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('q', ''));
        $rol = trim((string) $request->query('rol', ''));

        $sesiones = BitacoraSesion::with('usuario')
            ->when($buscar !== '', function ($query) use ($buscar) {
                $like = '%' . addcslashes($buscar, '%_\\') . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('email_snapshot', 'like', $like)
                        ->orWhere('rol_snapshot', 'like', $like)
                        ->orWhereHas('usuario', function ($uq) use ($like) {
                            $uq->where('name', 'like', $like)
                                ->orWhere('apellidos', 'like', $like)
                                ->orWhereRaw("CONCAT(COALESCE(name, ''), ' ', COALESCE(apellidos, '')) LIKE ?", [$like])
                                ->orWhere('email', 'like', $like);
                        });
                });
            })
            ->when($rol !== '', function ($query) use ($rol) {
                $like = '%' . addcslashes($rol, '%_\\') . '%';
                $query->where('rol_snapshot', 'like', $like);
            })
            ->orderByDesc('login_at')
            ->paginate(30)
            ->withQueryString();

        $rolesFiltro = ['super-admin', 'admin', 'docente', 'tutor', 'alumno', 'secretaria', 'investigador'];

        return view('admin.bitacora-accesos.index', compact('sesiones', 'buscar', 'rol', 'rolesFiltro'));
    }

    public function activos()
    {
        $lifetime = (int) config('session.lifetime');

        $filas = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes($lifetime)->timestamp)
            ->orderByDesc('last_activity')
            ->get();

        $usuarios = User::with('roles')
            ->whereIn('id', $filas->pluck('user_id')->unique())
            ->get()
            ->keyBy('id');

        $conectados = $filas->map(function ($fila) use ($usuarios) {
            return [
                'usuario' => $usuarios->get($fila->user_id),
                'ultima_actividad' => Carbon::createFromTimestamp($fila->last_activity),
            ];
        });

        return view('admin.bitacora-accesos.activos', compact('conectados'));
    }

    public function fallidos(Request $request)
    {
        $buscar = trim((string) $request->query('q', ''));
        $cuenta = in_array($request->query('cuenta'), ['real', 'inexistente'], true) ? $request->query('cuenta') : '';

        $intentos = BitacoraIntentoFallido::with('usuario')
            ->when($buscar !== '', fn ($q) => $q->where('email_intentado', 'like', '%' . addcslashes($buscar, '%_\\') . '%'))
            ->when($cuenta === 'real', fn ($q) => $q->whereNotNull('user_id'))
            ->when($cuenta === 'inexistente', fn ($q) => $q->whereNull('user_id'))
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        $resumen = [
            'total' => BitacoraIntentoFallido::count(),
            'ultimas24' => BitacoraIntentoFallido::where('created_at', '>=', now()->subDay())->count(),
            'reales' => BitacoraIntentoFallido::whereNotNull('user_id')->count(),
            'inexistentes' => BitacoraIntentoFallido::whereNull('user_id')->count(),
        ];

        // Correos con varios fallos en la última semana: contraseña olvidada o alguien probando una cuenta ajena.
        $insistentes = BitacoraIntentoFallido::select('email_intentado', DB::raw('MAX(user_id) as user_id'), DB::raw('COUNT(*) as veces'), DB::raw('MAX(created_at) as ultimo'))
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('email_intentado')
            ->having('veces', '>=', 3)
            ->orderByDesc('veces')
            ->limit(8)
            ->get();
        $usuariosInsistentes = User::whereIn('id', $insistentes->pluck('user_id')->filter())->get()->keyBy('id');

        return view('admin.bitacora-accesos.fallidos', compact('intentos', 'resumen', 'insistentes', 'usuariosInsistentes', 'buscar', 'cuenta'));
    }

    public function calificaciones(Request $request)
    {
        $buscar = trim((string) $request->query('q', ''));
        $docenteId = (int) $request->query('docente_id', 0);
        $modalidad = in_array($request->query('modalidad'), ['fid', 'ppd'], true) ? $request->query('modalidad') : '';

        $cursos = Curso::with([
            'ciclo.programa',
            'docentes:id,nombre,email',
            'competencias:id',
            'competenciasSeleccionadas:id',
        ])
            ->whereHas('docentes')
            ->when($buscar !== '', function ($query) use ($buscar) {
                $like = '%' . addcslashes($buscar, '%_\\') . '%';
                $query->where(function ($q) use ($buscar, $like) {
                    $q->where('nombre', 'like', $like)
                        ->orWhereHas('docentes', fn ($dq) => $dq->where('nombre', 'like', $like)->orWhere('email', 'like', $like));
                    if (ctype_digit($buscar)) {
                        $q->orWhere('id', (int) $buscar);
                    }
                });
            })
            ->when($docenteId > 0, fn ($q) => $q->whereHas('docentes', fn ($dq) => $dq->where('docentes.id', $docenteId)))
            ->when($modalidad === 'fid', fn ($q) => $q->whereHas('ciclo.programa', fn ($pq) => $pq->fid()))
            ->when($modalidad === 'ppd', fn ($q) => $q->whereHas('ciclo.programa', fn ($pq) => $pq->ppd()))
            ->orderBy('nombre')
            ->paginate(25)
            ->withQueryString();

        $resumenCursos = ResumenGuardadoCursos::porCursos($cursos->pluck('id'));
        $docentes = Docente::orderBy('nombre')->get(['id', 'nombre']);

        $totalesGlobales = [
            'p1Cursos' => DB::table('periodouno')->distinct('curso_id')->count('curso_id'),
            'p2Cursos' => DB::table('periodo_dos')->distinct('curso_id')->count('curso_id'),
            'p3Cursos' => DB::table('periodo_tres')->distinct('curso_id')->count('curso_id'),
            'ppdCursos' => DB::table('calificacionesppds')->distinct('curso_id')->count('curso_id'),
        ];

        return view('admin.bitacora-accesos.calificaciones', compact(
            'cursos',
            'resumenCursos',
            'docentes',
            'buscar',
            'docenteId',
            'modalidad',
            'totalesGlobales'
        ));
    }
}
