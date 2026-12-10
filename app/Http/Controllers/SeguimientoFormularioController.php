<?php

namespace App\Http\Controllers;

use App\Models\SeguimientoEgresado\Campana;
use App\Services\SeguimientoEgresado\FormularioSeguimientoService;
use App\Services\SeguimientoEgresado\PerfilTerritorialService;
use App\Services\SeguimientoEgresado\SeguimientoAutorizacionService;
use Illuminate\Http\Request;

/**
 * Formulario de seguimiento: lo ven Coordinación, admin y super-admin; lo editan solo Coordinación y super-admin.
 * Cada campaña tiene su copia (la reciben los docentes en la entrevista y los egresados en su perfil o sin sesión);
 * queda fija desde su primera respuesta.
 */
class SeguimientoFormularioController extends Controller
{
    public function __construct(
        private FormularioSeguimientoService $formularios,
        private SeguimientoAutorizacionService $autorizacion,
    ) {
        $this->middleware('auth');
    }

    public function editar(Request $request)
    {
        abort_unless($this->autorizacion->puedeVerFormulario(), 403);
        abort_unless($this->formularios->disponible(), 503, 'Ejecuta las migraciones de Seguimiento de Egresados.');
        $campanaId = $this->campana($request);
        $formulario = $this->formularios->deCampana($campanaId);
        $campana = $campanaId ? Campana::find($campanaId) : null;
        $flujo = app(\App\Services\SeguimientoEgresado\CampanaFlujoService::class);

        return view('seguimiento_egresados.formulario', [
            // Otras campañas cuyo formulario se puede copiar en esta.
            'campanas' => Campana::when($campanaId, fn ($q) => $q->whereKeyNot($campanaId))
                ->orderByDesc('fecha_inicio')->orderByDesc('id')->get(['id', 'nombre', 'codigo', 'estado', 'anio', 'semestre', 'fecha_inicio', 'fecha_fin']),
            'campanaId' => $campanaId,
            'campana' => $campana,
            // Cabecera con los pasos de la campaña.
            'resumen' => $campana ? $flujo->resumen($campana) : null,
            'publicoTexto' => $campana ? $flujo->describirPublico($campana) : null,
            'formulario' => $formulario,
            'estructura' => $this->formularios->estructura($formulario),
            'catalogo' => $this->formularios->catalogo(),
            'tipos' => FormularioSeguimientoService::TIPOS_EXTRA,
            'respuestas' => $this->formularios->respuestas($formulario),
            'bloqueado' => $this->formularios->bloqueado($formulario),
            'puedeEditar' => $this->autorizacion->puedeEditarFormulario(),
            'editadoPor' => $formulario->actualizado_por ? \App\Models\User::find($formulario->actualizado_por) : null,
        ]);
    }

    public function guardar(Request $request)
    {
        abort_unless($this->autorizacion->puedeEditarFormulario(), 403, 'Solo Coordinación de seguimiento y super-admin editan el formulario.');
        $campanaId = $this->campana($request);
        $request->validate([
            'textos' => 'nullable|array', 'textos.*' => 'nullable|string|max:300',
            'ayudas' => 'nullable|array', 'ayudas.*' => 'nullable|string|max:300',
            'visibles' => 'nullable|array',
            'extras' => 'nullable|array|max:30',
            'extras.*.clave' => 'nullable|string|max:20',
            'extras.*.etiqueta' => 'nullable|string|max:300',
            'extras.*.tipo' => 'nullable|string|max:20',
            'extras.*.opciones' => 'nullable|string|max:3000',
            'extras.*.ayuda' => 'nullable|string|max:300',
        ]);
        $this->formularios->actualizar($this->formularios->deCampana($campanaId), $request->all(), (int) auth()->id());

        if ($campanaId && $request->input('siguiente') === 'asignar') {
            return redirect()->route('seguimiento.campanas.asignar', $campanaId)->with('success', 'Formulario guardado. Paso 3: asigna los egresados a los docentes.');
        }

        return redirect()->route('seguimiento.formulario', array_filter(['campana_id' => $campanaId]))
            ->with('success', $campanaId ? 'Formulario de la campaña guardado. Los docentes y egresados ya responden esta versión.' : 'Plantilla base guardada. Las campañas nuevas parten de esta versión.');
    }

    /** Reemplaza el formulario de una campaña (sin respuestas aún) por el de otra campaña o la plantilla base. */
    public function copiar(Request $request)
    {
        abort_unless($this->autorizacion->puedeEditarFormulario(), 403, 'Solo Coordinación de seguimiento y super-admin editan el formulario.');
        $v = $request->validate([
            'campana_id' => 'required|integer|exists:egresado_campanas,id',
            'origen' => 'nullable|integer|exists:egresado_campanas,id|different:campana_id',
        ]);
        $actual = $this->formularios->deCampana((int) $v['campana_id']);
        if ($this->formularios->bloqueado($actual)) {
            return back()->withErrors(['formulario' => 'Esta campaña ya tiene respuestas: su formulario quedó fijo.']);
        }
        $this->formularios->copiarDe((int) $v['campana_id'], isset($v['origen']) ? (int) $v['origen'] : null);

        return redirect()->route('seguimiento.formulario', ['campana_id' => $v['campana_id']])
            ->with('success', 'Formulario copiado. Revísalo y ajústalo si hace falta.');
    }

    /** El formulario tal como lo responden egresados y docentes, sin guardar nada. */
    public function vistaPrevia(Request $request)
    {
        abort_unless($this->autorizacion->puedeVerFormulario(), 403);
        $campanaId = $this->campana($request);

        return view('seguimiento_egresados.formulario_vista_previa', [
            'campana' => $campanaId ? Campana::find($campanaId) : null,
            'campanaId' => $campanaId,
            'formulario' => $this->formularios->paraFormulario($campanaId),
            'entrevista' => $request->boolean('entrevista'),
        ]);
    }

    private function campana(Request $request): ?int
    {
        $request->validate(['campana_id' => 'nullable|integer|exists:egresado_campanas,id']);

        return $request->filled('campana_id') ? (int) $request->input('campana_id') : null;
    }
}
