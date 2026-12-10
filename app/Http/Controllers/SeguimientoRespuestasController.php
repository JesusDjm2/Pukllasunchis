<?php

namespace App\Http\Controllers;

use App\Models\SeguimientoEgresado\Campana;
use App\Models\SeguimientoEgresado\Caso;
use App\Models\User;
use App\Services\SeguimientoEgresado\GrupoFormacionService;
use App\Services\SeguimientoEgresado\PerfilTerritorialService;
use App\Services\SeguimientoEgresado\SeguimientoAutorizacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bandeja de respuestas de la encuesta de seguimiento (como las bandejas de solicitudes de Titulación):
 * indicadores del módulo, respuestas «por verificar» del formulario sin sesión (validar o descartar) y todas las
 * respuestas registradas en los perfiles, con búsqueda por nombre o DNI y filtros.
 */
class SeguimientoRespuestasController extends Controller
{
    private const CUENTAS_PRUEBA = ['auditor.egresada@puklla.test', 'egresado.noasignado@puklla.test'];

    public function __construct(
        private SeguimientoAutorizacionService $autorizacion,
        private PerfilTerritorialService $perfil,
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        abort_unless($this->autorizacion->esPersonalGestion(), 403);
        abort_unless(Schema::hasTable('egresado_respuestas_publicas'), 503, 'Ejecuta las migraciones de Seguimiento de Egresados.');
        $f = $request->validate([
            'buscar' => 'nullable|string|max:100',
            'canal' => 'nullable|in:egresado,entrevista,formulario_publico',
            'grupo_formacion' => 'nullable|in:TODOS,FID,PPD,COMPARAR,POR_VERIFICAR',
            'campana_id' => 'nullable|integer',
            'ver_descartadas' => 'nullable|boolean',
        ]);
        $grupo = $f['grupo_formacion'] ?? 'TODOS';

        // Egresados del grupo elegido (FID/PPD) que cumplen la búsqueda por nombre o DNI.
        $egresados = User::query()->where('condicion', 'Egresado')->whereNotIn('email', self::CUENTAS_PRUEBA);
        app(GrupoFormacionService::class)->aplicar($egresados, $grupo);
        $idsGrupo = (clone $egresados)->pluck('users.id');
        if (! empty($f['buscar'])) {
            $b = trim($f['buscar']);
            $egresados->where(fn ($q) => $q->where('users.dni', 'like', "%$b%")
                ->orWhereRaw("CONCAT(users.name, ' ', COALESCE(users.apellidos, '')) LIKE ?", ["%$b%"]));
        }
        $idsFiltro = $egresados->pluck('users.id');

        $metricas = $this->metricas($idsGrupo);

        // Por verificar (formulario sin sesión)
        $pendientes = DB::table('egresado_respuestas_publicas as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->whereIn('r.user_id', $idsFiltro)
            ->whereIn('r.estado', ! empty($f['ver_descartadas']) ? ['por_verificar', 'descartada'] : ['por_verificar'])
            ->when(! empty($f['campana_id']), fn ($q) => $q->where('r.campana_id', $f['campana_id']))
            ->orderByDesc('r.id')
            ->get(['r.*', 'u.name', 'u.apellidos', 'u.dni']);

        // Respuestas registradas en los perfiles
        $versiones = DB::table('egresado_perfil_versiones as v')
            ->join('users as u', 'u.id', '=', 'v.user_id')
            ->leftJoin('users as reg', 'reg.id', '=', 'v.registrado_por')
            ->whereIn('v.user_id', $idsFiltro)
            ->when(! empty($f['canal']), function ($q) use ($f) {
                // Versiones antiguas sin canal: lo deduce quién la registró.
                $q->where(fn ($w) => $w->where('v.canal', $f['canal'])->orWhere(fn ($x) => $x->whereNull('v.canal')
                    ->when($f['canal'] === 'egresado', fn ($y) => $y->whereColumn('v.registrado_por', 'v.user_id'))
                    ->when($f['canal'] === 'entrevista', fn ($y) => $y->whereColumn('v.registrado_por', '!=', 'v.user_id'))
                    ->when($f['canal'] === 'formulario_publico', fn ($y) => $y->whereRaw('1 = 0'))));
            })
            // Cada respuesta guarda su campaña; las anteriores a ese registro se ubican por la actualización de la campaña.
            ->when(! empty($f['campana_id']), fn ($q) => $q->where(fn ($w) => $w->where('v.campana_id', $f['campana_id'])
                ->orWhere(fn ($x) => $x->whereNull('v.campana_id')->whereExists(fn ($s) => $s->from('egresado_actualizaciones as a')
                    ->whereColumn('a.user_id', 'v.user_id')->where('a.campana_id', $f['campana_id'])))))
            ->orderByDesc('v.id')
            ->select(['v.id', 'v.user_id', 'v.registrado_por', 'v.canal', 'v.campana_id', 'v.formulario_id', 'v.datos', 'v.confirmado_at',
                'u.name', 'u.apellidos', 'u.dni', 'reg.name as reg_name', 'reg.apellidos as reg_apellidos'])
            ->paginate(20)->withQueryString();

        $campanas = Campana::orderByDesc('fecha_inicio')->get(['id', 'nombre']);
        // Texto de las preguntas propias por formulario (la copia de una campaña queda fija desde su primera respuesta).
        $idsFormulario = collect($versiones->items())->pluck('formulario_id')->merge($pendientes->pluck('formulario_id'))->filter()->unique();
        $preguntasExtra = DB::table('egresado_formularios')->whereIn('id', $idsFormulario->all() ?: [0])->pluck('estructura', 'id')
            ->map(fn ($e) => collect(json_decode($e, true)['extras'] ?? [])->pluck('etiqueta', 'clave')->all());

        return view('seguimiento_egresados.respuestas', compact('metricas', 'pendientes', 'versiones', 'campanas', 'f', 'grupo', 'preguntasExtra'));
    }

    public function validar(int $respuesta)
    {
        abort_unless($this->autorizacion->esPersonalGestion(), 403);
        $this->perfil->aplicarRespuestaPublica($respuesta, 'validada');

        return back()->with('success', 'Respuesta validada: ya forma parte del perfil del egresado.');
    }

    public function descartar(Request $request, int $respuesta)
    {
        abort_unless($this->autorizacion->esPersonalGestion(), 403);
        $v = $request->validate(['motivo' => 'required|string|min:5|max:500']);
        $n = DB::table('egresado_respuestas_publicas')->where('id', $respuesta)->where('estado', 'por_verificar')->update([
            'estado' => 'descartada', 'motivo' => $v['motivo'], 'revisado_por' => auth()->id(), 'revisado_at' => now(), 'updated_at' => now(),
        ]);
        abort_unless($n === 1, 404, 'La respuesta ya fue revisada.');

        return back()->with('success', 'Respuesta descartada; no se aplicó al perfil.');
    }

    /** Indicadores del grupo: cobertura de fichas, por verificar, situación laboral y apoyo pendiente. */
    private function metricas($idsGrupo): array
    {
        $ids = $idsGrupo->all() ?: [0];
        $ultimas = DB::table('egresado_perfil_versiones')->whereIn('user_id', $ids)->groupBy('user_id')->selectRaw('MAX(id) as id')->pluck('id');
        $perfiles = DB::table('egresado_perfil_versiones')->whereIn('id', $ultimas->all() ?: [0])->pluck('datos')
            ->map(fn ($d) => json_decode($d, true) ?: []);
        $conFicha = $perfiles->count();
        $trabajan = $perfiles->where('trabaja', 'si')->count();
        $conTrabajoDeclarado = $perfiles->whereIn('trabaja', ['si', 'no'])->count();

        return [
            'egresados' => count($idsGrupo),
            'con_ficha' => $conFicha,
            'cobertura' => count($idsGrupo) ? round(100 * $conFicha / count($idsGrupo)) : 0,
            'por_verificar' => DB::table('egresado_respuestas_publicas')->whereIn('user_id', $ids)->where('estado', 'por_verificar')->count(),
            'trabajan' => $trabajan,
            'tasa_empleo' => $conTrabajoDeclarado ? round(100 * $trabajan / $conTrabajoDeclarado) : null,
            'apoyo_abierto' => Caso::whereIn('user_id', $ids)->whereNotIn('estado', ['Resuelto', 'Cerrado'])->count(),
        ];
    }
}
