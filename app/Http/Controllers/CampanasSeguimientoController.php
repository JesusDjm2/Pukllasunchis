<?php

namespace App\Http\Controllers;

use App\Models\SeguimientoEgresado\AsignacionCampana;
use App\Models\SeguimientoEgresado\Campana;
use App\Models\SeguimientoEgresado\Llamada;
use App\Services\SeguimientoEgresado\CampanaAsignacionService;
use App\Services\SeguimientoEgresado\CampanaAvisosService;
use App\Services\SeguimientoEgresado\CampanaFlujoService;
use App\Services\SeguimientoEgresado\CampanaResultadosService;
use App\Services\SeguimientoEgresado\FormularioSeguimientoService;
use App\Services\SeguimientoEgresado\SeguimientoAutorizacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Campañas de seguimiento de egresados, en el orden en que las trabaja Coordinación:
 * Campañas (por periodo) → 1 Datos y público → 2 Formulario → 3 Asignar docentes → 4 Avance → 5 Resultados.
 * Y la lista del docente: «Mis egresados» (llenar el formulario o registrar que no se pudo contactar).
 */
class CampanasSeguimientoController extends Controller
{
    public function __construct(
        private CampanaFlujoService $flujo,
        private SeguimientoAutorizacionService $acceso,
        private FormularioSeguimientoService $formularios,
    ) {
        $this->middleware('auth');
    }

    private function soloCoordinacion(): void
    {
        abort_unless($this->acceso->esPersonalGestion(), 403, 'Solo Coordinación de seguimiento y administración.');
    }

    // ── Lista de campañas ────────────────────────────────────────────────────────────────

    public function index()
    {
        $this->soloCoordinacion();
        $campanas = Campana::orderByDesc('anio')->orderByDesc('semestre')->orderByDesc('fecha_inicio')->orderByDesc('id')->get();
        $resumenes = $campanas->mapWithKeys(fn (Campana $c) => [$c->id => $this->flujo->resumen($c)]);

        return view('seguimiento_egresados.campanas.index', [
            'porPeriodo' => $campanas->groupBy(fn (Campana $c) => $c->periodo()),
            'resumenes' => $resumenes,
            'publicos' => $campanas->mapWithKeys(fn (Campana $c) => [$c->id => $this->flujo->describirPublico($c)]),
            'opciones' => $this->flujo->opcionesFiltro(),
            'poblacion' => $this->flujo->poblacionCompacta(),
            'totalEgresados' => $this->flujo->poblacion()->count(),
        ]);
    }

    public function guardar(Request $request)
    {
        $this->soloCoordinacion();
        $v = $this->validarCampana($request);
        $v['formulario_origen'] = $request->validate([
            'formulario_origen' => ['nullable', 'integer', Rule::exists('egresado_campanas', 'id')],
        ])['formulario_origen'] ?? null;

        $campana = DB::transaction(function () use ($v) {
            ['anio' => $anio, 'semestre' => $semestre] = $v['campana'];
            $n = Campana::where('anio', $anio)->where('semestre', $semestre)->count() + 1;
            do {
                $codigo = sprintf('SEG-%d-%s-%02d', $anio, $semestre, $n++);
            } while (Campana::where('codigo', $codigo)->exists());
            $campana = Campana::create($v['campana'] + ['codigo' => $codigo, 'estado' => 'activa']);
            $this->formularios->copiarDe($campana->id, $v['formulario_origen']);

            return $campana;
        });

        return redirect()->route('seguimiento.formulario', ['campana_id' => $campana->id])
            ->with('success', "Campaña «{$campana->nombre}» creada. Paso 2: revisa su formulario; luego asigna los docentes.");
    }

    // ── 1 · Datos y público ──────────────────────────────────────────────────────────────

    public function datos(Campana $campana)
    {
        $this->soloCoordinacion();
        $cortes = Schema::hasTable('egresado_campana_cortes')
            ? DB::table('egresado_campana_cortes')->where('campana_id', $campana->id)->latest('id')->get(['id', 'created_at'])
            : collect();

        return view('seguimiento_egresados.campanas.datos', $this->comun($campana) + [
            'opciones' => $this->flujo->opcionesFiltro(),
            'poblacion' => $this->flujo->poblacionCompacta(),
            'cortes' => $cortes,
        ]);
    }

    public function actualizar(Request $request, Campana $campana)
    {
        $this->soloCoordinacion();
        abort_unless($campana->abierta(), 422, 'La campaña está cerrada.');
        $campana->update($this->validarCampana($request)['campana']);

        return redirect()->route('seguimiento.campanas.datos', $campana)->with('success', 'Datos de la campaña guardados.');
    }

    private function validarCampana(Request $request): array
    {
        $v = $request->validate([
            'nombre' => 'required|string|max:100',
            'anio' => 'required|integer|min:2015|max:' . (date('Y') + 1),
            'semestre' => 'required|in:I,II',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'descripcion' => 'nullable|string|max:2000',
            'modalidades' => 'nullable|array', 'modalidades.*' => 'in:FID,PPD',
            'anios' => 'nullable|array', 'anios.*' => 'integer|min:1990|max:2100',
            'programas' => 'nullable|array', 'programas.*' => 'integer|exists:programas,id',
            'es_ensayo' => 'nullable|boolean',
        ], [], ['fecha_fin' => 'fecha de fin', 'fecha_inicio' => 'fecha de inicio']);

        return ['campana' => [
            'nombre' => $v['nombre'], 'anio' => $v['anio'], 'semestre' => $v['semestre'],
            'fecha_inicio' => $v['fecha_inicio'], 'fecha_fin' => $v['fecha_fin'],
            'descripcion' => $v['descripcion'] ?? '',
            'publico' => [
                'modalidades' => array_values(array_unique($v['modalidades'] ?? [])),
                'anios' => array_values(array_unique(array_map('intval', $v['anios'] ?? []))),
                'programas' => array_values(array_unique(array_map('intval', $v['programas'] ?? []))),
            ],
            'es_ensayo' => $request->boolean('es_ensayo'),
        ]];
    }

    // ── 3 · Asignar docentes ─────────────────────────────────────────────────────────────

    public function asignar(Campana $campana)
    {
        $this->soloCoordinacion();
        $filas = $this->flujo->filasCampana($campana);
        // Para elegir a quién asignar se ofrece todo el padrón (el público de la campaña viene marcado por defecto).
        $resto = $this->flujo->poblacion()->except($filas->pluck('user_id')->all())
            ->map(fn ($f) => $f + ['en_publico' => false, 'estado' => null, 'asignacion_id' => null, 'docente_id' => null, 'docente' => null]);
        $docentes = app(CampanaAsignacionService::class)->obtenerDocentesElegibles()->reject(fn ($d) => $d['es_test'])->values();
        $carga = $filas->whereNotNull('docente_id')->countBy('docente_id');

        return view('seguimiento_egresados.campanas.asignar', $this->comun($campana) + [
            'filas' => $filas->concat($resto->values())->values(),
            'docentes' => $docentes->map(fn ($d) => $d + ['en_campana' => (int) ($carga[$d['user_id']] ?? 0)]),
            'opciones' => $this->flujo->opcionesFiltro(),
        ]);
    }

    public function asignarGuardar(Request $request, Campana $campana)
    {
        $this->soloCoordinacion();
        $v = $request->validate([
            'accion' => 'required|in:asignar,quitar',
            'egresados' => 'required|array|min:1', 'egresados.*' => 'integer',
            'docentes' => 'required_if:accion,asignar|array', 'docentes.*' => 'integer',
        ], ['egresados.required' => 'Marca al menos un egresado.', 'docentes.required_if' => 'Elige al menos un docente.']);

        try {
            if ($v['accion'] === 'quitar') {
                $n = $this->flujo->quitar($campana, $v['egresados']);
                $msg = $n ? "Se quitó la asignación de {$n} " . ($n === 1 ? 'egresado' : 'egresados') . '.' : 'Los egresados marcados no tenían docente asignado.';
            } else {
                $r = $this->flujo->asignar($campana, $v['egresados'], $v['docentes'], (int) auth()->id());
                $msg = collect([
                    $r['nuevos'] ? "{$r['nuevos']} " . ($r['nuevos'] === 1 ? 'asignado' : 'asignados') : null,
                    $r['reasignados'] ? "{$r['reasignados']} " . ($r['reasignados'] === 1 ? 'reasignado' : 'reasignados') . ' a otro docente' : null,
                    $r['sin_cambio'] ? "{$r['sin_cambio']} ya " . ($r['sin_cambio'] === 1 ? 'estaba' : 'estaban') . ' con ese docente' : null,
                ])->filter()->implode(' · ') . '.';
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['asignar' => $e->getMessage()])->withInput();
        }

        return redirect()->route('seguimiento.campanas.asignar', $campana)->with('success', $msg);
    }

    // ── 4 · Avance ───────────────────────────────────────────────────────────────────────

    public function avance(Campana $campana)
    {
        $this->soloCoordinacion();
        $filas = $this->flujo->filasCampana($campana);

        return view('seguimiento_egresados.campanas.avance', $this->comun($campana, $filas) + [
            'filas' => $filas,
            'porDocente' => $this->flujo->porDocente($filas),
            'avisos' => app(CampanaAvisosService::class)->estado($campana, $filas),
        ]);
    }

    /** Excel de la campaña (resumen, respuestas por persona y avance por docente). Solo Coordinación. */
    public function exportar(Campana $campana)
    {
        $this->soloCoordinacion();
        $export = new \App\Exports\SeguimientoCampanaExport($campana, $this->flujo, app(CampanaResultadosService::class), $this->formularios,
            trim(auth()->user()->name . ' ' . auth()->user()->apellidos));
        $libro = $export->libro();

        return response()->streamDownload(function () use ($libro) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save('php://output');
        }, $export->nombreArchivo(), ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Avisa (campanita + correo) a una tanda de egresados que aún no respondieron. */
    public function avisar(Request $request, Campana $campana)
    {
        $this->soloCoordinacion();
        $tipo = $request->validate(['tipo' => ['required', Rule::in(array_keys(CampanaAvisosService::TIPOS))]])['tipo'];
        $servicio = app(CampanaAvisosService::class);
        if ($motivo = $servicio->motivoBloqueo($campana)) {
            return back()->with('error', $motivo);
        }
        $r = $servicio->enviar($campana, $tipo);
        $msg = $r['enviados'] === 0
            ? 'No había a quién avisar: todos los pendientes ya recibieron este aviso.'
            : "Aviso enviado a {$r['enviados']} " . ($r['enviados'] === 1 ? 'persona' : 'personas') . " ({$r['correos']} también por correo)."
                . ($r['quedan'] ? " Quedan {$r['quedan']}: vuelve a pulsar el botón para la siguiente tanda." : '')
                . ($r['fallidos'] ? " No se pudo avisar a {$r['fallidos']} (ver registro)." : '');

        return redirect()->to(route('seguimiento.campanas.avance', $campana) . '#avisos')->with($r['fallidos'] ? 'error' : 'success', $msg);
    }

    // ── 5 · Resultados ───────────────────────────────────────────────────────────────────

    public function resultados(Request $request, Campana $campana)
    {
        $this->soloCoordinacion();
        $filas = $this->flujo->filasCampana($campana);
        $servicio = app(CampanaResultadosService::class);
        // Ficha de matrícula: de quienes respondieron (por defecto) o de todas las personas de la campaña.
        $fichaDe = $request->query('ficha') === 'todos' ? 'todos' : 'respondieron';
        $idsFicha = $fichaDe === 'todos' ? $filas->pluck('user_id') : $filas->whereIn('estado', ['egresado', 'docente'])->pluck('user_id');

        return view('seguimiento_egresados.campanas.resultados', $this->comun($campana, $filas) + [
            'r' => $servicio->construir($campana, $filas),
            'ficha' => $servicio->fichaMatricula($idsFicha),
            'fichaDe' => $fichaDe,
            // Cruce de respuestas con datos de la escuela o de la ficha (parámetros con «c_» para no chocar con «ficha»).
            'cruce' => $servicio->cruce($campana, (string) $request->query('por', 'modalidad'),
                ['modalidad' => $request->query('c_modalidad'), 'anio' => $request->query('c_anio'), 'programa' => $request->query('c_programa')]),
            'opcionesFiltro' => $this->flujo->opcionesFiltro(),
            'minimo' => CampanaResultadosService::MINIMO_CONFIABLE,
        ]);
    }

    /** Datos que comparten las pantallas de una campaña (cabecera con sus pasos). */
    private function comun(Campana $campana, $filas = null): array
    {
        return [
            'campana' => $campana,
            'resumen' => $this->flujo->resumen($campana, $filas),
            'publicoTexto' => $this->flujo->describirPublico($campana),
        ];
    }

    // ── Docente: Mis egresados ───────────────────────────────────────────────────────────

    public function misEgresados(Request $request)
    {
        abort_unless($this->acceso->esDocenteOEntrevistador(), 403, 'No tienes egresados asignados en este momento.');
        $docenteId = (int) auth()->id();
        $asignaciones = AsignacionCampana::activos()->where('docente_user_id', $docenteId)
            ->whereHas('campana', fn ($q) => $q->whereIn('estado', ['activo', 'activa', 'Activo', 'Activa']))
            ->with('campana')->get();
        $campanas = $asignaciones->pluck('campana')->unique('id')->sortBy('fecha_fin')->values();
        $pob = $this->flujo->poblacion();
        $perfil = app(\App\Services\SeguimientoEgresado\PerfilTerritorialService::class);

        $porCampana = $campanas->mapWithKeys(function (Campana $c) use ($asignaciones, $pob, $perfil, $docenteId) {
            $mias = $asignaciones->where('campana_id', $c->id);
            $estados = $this->flujo->estados($c, $mias->pluck('egresado_user_id'));
            $historial = Llamada::where('campana_id', $c->id)->where('docente_user_id', $docenteId)
                ->whereIn('user_id', $mias->pluck('egresado_user_id'))->latest('fecha_hora')->get()->groupBy('user_id');

            $filas = $mias->map(function (AsignacionCampana $a) use ($pob, $estados, $perfil, $historial, $c) {
                $f = $pob->get($a->egresado_user_id);
                if (! $f) return null;
                $p = $perfil->actual($a->egresado_user_id);
                // Registro de consulta de datos de contacto (trazabilidad del acceso del docente).
                \App\Models\SeguimientoEgresado\AccesoContacto::create(['user_id_consultante' => auth()->id(), 'rol_consultante' => 'docente entrevistador',
                    'user_id_consultado' => $a->egresado_user_id, 'identificador_consultado' => (string) $a->egresado_user_id,
                    'finalidad' => 'Campaña asignada ' . $c->id, 'fecha_hora' => now()]);

                return $f + [
                    'asignacion' => $a,
                    'estado' => $estados->get($a->egresado_user_id)['estado'] ?? 'pendiente',
                    'telefono' => $p['contacto']['telefono'] ?? $f['telefono'],
                    'email' => $p['contacto']['correo'] ?? $f['email'],
                    'alterno' => ! empty($p['contacto_alterno']['autorizado']) ? $p['contacto_alterno'] : null,
                    'historial' => $historial->get($a->egresado_user_id, collect())->take(10),
                ];
            })->filter()->sortBy(fn ($f) => [array_search($f['estado'], ['pendiente', 'por_verificar', 'no_contactado', 'docente', 'egresado'], true), $f['nombre']])->values();

            return [$c->id => $filas];
        });

        return view('seguimiento_egresados.docente.mis_egresados', [
            'campanas' => $campanas,
            'porCampana' => $porCampana,
            'motivos' => CampanaFlujoService::MOTIVOS_NO_CONTACTO,
        ]);
    }

    public function noContacto(Request $request, AsignacionCampana $asignacion)
    {
        abort_unless((int) $asignacion->docente_user_id === (int) auth()->id() || $this->acceso->esPersonalGestion(), 403);
        abort_unless(in_array($asignacion->estado, ['asignado', 'contactado', 'completado'], true), 422, 'Esta asignación ya no está activa.');
        abort_unless($asignacion->campana?->enCurso(), 422, 'La campaña no está en curso.');
        $v = $request->validate([
            'motivo' => ['nullable', Rule::in(array_keys(CampanaFlujoService::MOTIVOS_NO_CONTACTO))],
            'detalle' => 'nullable|string|max:1000|required_if:motivo,otro',
        ], ['detalle.required_if' => 'Cuenta brevemente el motivo.']);
        $this->flujo->marcarNoContacto($asignacion, $v['motivo'] ?? null, $v['detalle'] ?? null, (int) auth()->id());

        return back()->with('success', ($v['motivo'] ?? null) ? 'Registrado: no se pudo contactar.' : 'Se quitó la marca «no se pudo contactar».');
    }
}
