<?php

namespace App\Http\Controllers;

use App\Models\SeguimientoEgresado\AsignacionCampana;
use App\Models\SeguimientoEgresado\Campana;
use App\Models\User;
use App\Services\SeguimientoEgresado\GrupoFormacionService;
use App\Services\SeguimientoEgresado\PerfilTerritorialService;
use App\Services\SeguimientoEgresado\SeguimientoAutorizacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Inicio de una entrevista de seguimiento: primero el DNI del egresado, luego su ficha para confirmar que es la
 * persona correcta y recién después el formulario (PerfilEgresadoController@entrevista, ya llenado con su perfil).
 *
 * Privacidad: un docente solo encuentra a los egresados que tiene asignados en una campaña vigente. Si el DNI no
 * corresponde a uno de ellos recibe el mismo mensaje que si no existiera, para no revelar datos de otras personas.
 */
class SeguimientoEntrevistaController extends Controller
{
    public function __construct(
        private SeguimientoAutorizacionService $autorizacion,
        private GrupoFormacionService $grupos,
    ) {
        $this->middleware('auth');
    }

    public function buscar(Request $request)
    {
        abort_unless($this->autorizacion->esDocenteOEntrevistador(), 403);
        $request->validate(['dni' => 'nullable|string|max:20']);

        $dni = preg_replace('/\D/', '', (string) $request->query('dni', ''));
        $egresado = null;
        $ficha = null;
        $mensaje = null;

        if ($request->filled('dni')) {
            if (strlen($dni) !== 8) {
                $mensaje = 'Escribe los 8 dígitos del DNI.';
            } else {
                $egresado = $this->egresadoPorDni($dni);
                if (! $egresado || ! $this->autorizacion->puedeConsultarEgresado($egresado->id)) {
                    Log::info('Seguimiento: búsqueda de entrevista por DNI sin resultado autorizado', [
                        'actor_id' => auth()->id(), 'encontrado' => (bool) $egresado,
                    ]);
                    $egresado = null;
                    $mensaje = $this->autorizacion->esPersonalGestion()
                        ? 'No hay un egresado registrado con ese DNI.'
                        : 'No tienes asignado a un egresado con ese DNI. Si crees que es un error, consulta con Coordinación de seguimiento.';
                } else {
                    $ficha = $this->ficha($egresado);
                    if ($ficha['campanas']->isEmpty()) {
                        $mensaje = 'No hay una campaña de seguimiento vigente para registrar esta entrevista. Coordinación debe crear o activar una.';
                    }
                }
            }
        }

        return view('seguimiento_egresados.entrevista_buscar', compact('dni', 'egresado', 'ficha', 'mensaje'));
    }

    /** Egresado por DNI: en su cuenta o en su ficha de alumno FID o PPD. */
    private function egresadoPorDni(string $dni): ?User
    {
        return User::query()
            ->where('condicion', 'Egresado')
            ->where(fn ($q) => $q->where('dni', $dni)
                ->orWhereHas('alumno', fn ($a) => $a->where('dni', $dni))
                ->orWhereHas('alumnoB', fn ($a) => $a->where('dni', $dni)))
            ->with([...GrupoFormacionService::RELACIONES, 'seguimientoTitulacion.estadoTitulacion'])
            ->first();
    }

    /** Datos para confirmar la identidad antes de entrevistar (sin contactos ni datos sensibles). */
    private function ficha(User $egresado): array
    {
        $clasificacion = $this->grupos->resolver($egresado);
        $egreso = $egresado->trayectoriaEventos->firstWhere('tipo', 'egreso')?->fecha_inicio?->format('Y');
        $titulacion = $egresado->seguimientoTitulacion;
        $avance = null;
        if (Schema::hasTable('egresado_perfil_versiones')) {
            $perfil = app(PerfilTerritorialService::class);
            $avance = $perfil->avance($perfil->actual($egresado->id));
        }

        return [
            'grupo' => $clasificacion['etiqueta'],
            'programa' => $this->grupos->programa($egresado)?->nombre ?? 'Programa por verificar',
            'egreso' => $egreso ?: EgresadoIntranetController::promocion($egresado) ?: 'Por verificar',
            'titulacion' => $titulacion ? $titulacion->avance()->estadoNombre() : 'Sin expediente de titulación',
            'avance' => $avance,
            'campanas' => $this->campanasParaEntrevistar($egresado),
        ];
    }

    /** Campañas vigentes en las que esta persona puede entrevistar a este egresado. */
    private function campanasParaEntrevistar(User $egresado): Collection
    {
        $vigentes = Campana::query()
            ->whereIn('estado', ['activo', 'activa', 'Activo', 'Activa'])
            ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now()->toDateString()))
            ->orderByDesc('fecha_inicio');

        if (! $this->autorizacion->esPersonalGestion()) {
            $vigentes->whereIn('id', AsignacionCampana::activos()
                ->where('docente_user_id', auth()->id())
                ->where('egresado_user_id', $egresado->id)
                ->select('campana_id'));
        }

        return $vigentes->get(['id', 'nombre', 'codigo']);
    }
}
