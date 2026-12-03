<?php

namespace App\Http\Controllers;

use App\Models\BolsaTrabajoOferta;
use App\Models\Comunicado;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\TrayectoriaEvento;
use App\Services\HistorialAcademico;
use Illuminate\Http\Request;

/**
 * Intranet propia para egresados (condicion='Egresado') — separada de la intranet de alumno/alumnoB
 * (que asume matrícula activa, cursos del ciclo, sílabos…). Lo que le sirve a un egresado:
 *  - «Mi proceso de titulación» (titulacion/_avance_alumno) o, si aún no lo inicia, la guía con su primer paso.
 *  - Su historial de estudios (notas oficiales archivadas) y su trayectoria (egreso, licencias…).
 *  - Oportunidades: bolsa de trabajo y comunicados recientes.
 *  - Sus datos.
 *
 * Mismo diseño (.al-ui) y menú lateral de su intranet: egresado PPD en layouts.profesionalizacion,
 * egresado FID en layouts.alumno (los dos muestran un menú de egresado).
 */
class EgresadoIntranetController extends Controller
{
    /** Cuántas ofertas y comunicados recientes se muestran en el panel. */
    private const RECIENTES = 3;

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->condicion === 'Egresado', 403);

        $seguimiento = SeguimientoTitulacion::where('user_id', $user->id)
            ->with('estadoTitulacion', 'pti.asesor', 'tesis.asesor', 'actas', 'resoluciones')
            ->first();
        $comun = [
            'eventos' => TrayectoriaEvento::where('user_id', $user->id)->whereNotIn('tipo', ['observacion'])
                ->orderByRaw('COALESCE(fecha_inicio, created_at)')->get(),
            'ofertas' => BolsaTrabajoOferta::orderByDesc('created_at')->orderByDesc('id')->limit(self::RECIENTES)->get(),
            'comunicados' => Comunicado::orderByDesc('fecha_publicacion')->orderByDesc('id')->limit(self::RECIENTES)->get(),
            'promocion' => self::promocion($user),
            'seguimientoEgresado' => self::seguimientoEgresado($user),
        ];

        if ($alumno = $user->alumnoB) {
            // Un egresado siempre puede iniciar su titulación (puedeIniciar() mira el ciclo, y el de «Egresados» no cuenta).
            $guiaTitulacion = ! $seguimiento;
            $cursosPpd = HistorialAcademico::cursosPpdPorCiclo($user);

            return view('egresado.ppd', compact('user', 'alumno', 'seguimiento', 'guiaTitulacion', 'cursosPpd') + $comun);
        }

        // Egresado FID: un egresado siempre puede iniciar su titulación (no depende del ciclo).
        $alumno = $user->alumno;
        $historial = HistorialAcademico::de($user);
        $periodos = $historial['periodos']->where('modalidad', 'FID')->values();

        return view('egresado.intranet', compact('user', 'alumno', 'seguimiento', 'historial', 'periodos') + $comun);
    }

    /**
     * Pestaña «Seguimiento y empleo» del panel: avance de su ficha de seguimiento, última confirmación y la campaña
     * vigente. Null si el módulo aún no está migrado en este entorno: el panel funciona igual sin él.
     */
    private static function seguimientoEgresado(\App\Models\User $user): ?array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('egresado_perfil_versiones')) {
            return null;
        }
        $servicio = app(\App\Services\SeguimientoEgresado\PerfilTerritorialService::class);
        $ultima = \Illuminate\Support\Facades\DB::table('egresado_perfil_versiones')->where('user_id', $user->id)
            ->whereNotNull('confirmado_at')->latest('id')->value('confirmado_at');
        $campana = \App\Models\SeguimientoEgresado\Campana::query()
            ->whereIn('estado', ['activo', 'activa', 'Activo', 'Activa'])
            ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now()->toDateString()))
            ->orderByDesc('fecha_inicio')->first(['id', 'nombre', 'fecha_fin']);

        return [
            'avance' => $servicio->avance($servicio->actual($user->id)),
            'ultima_confirmacion' => $ultima ? \Carbon\Carbon::parse($ultima) : null,
            'campana' => $campana,
            // Última respuesta enviada sin sesión que espera su confirmación.
            'pendiente_id' => \Illuminate\Support\Facades\Schema::hasTable('egresado_respuestas_publicas')
                ? \Illuminate\Support\Facades\DB::table('egresado_respuestas_publicas')->where('user_id', $user->id)->where('estado', 'por_verificar')->max('id')
                : null,
        ];
    }

    /** Promoción según su ciclo de egresados («Egresados 2025-I» → «2025-I»). */
    public static function promocion(\App\Models\User $user): ?string
    {
        $nombre = (string) $user->ciclo?->nombre;

        return preg_match('/egresad[oa]s?\s+(.+)$/iu', $nombre, $m) ? trim($m[1]) : null;
    }
}
