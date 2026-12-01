<?php

namespace App\Services\Api;

use App\Http\Controllers\Titulacion\InicioProcesoController;
use App\Http\Controllers\Titulacion\TitulacionController;
use App\Models\ppd;
use App\Models\Programa;
use App\Models\Titulacion\Habilitacion;
use App\Models\User;

/**
 * Qué tipo de estudiante es una cuenta, para que la app arme su dashboard y su menú igual que la web:
 *
 *   fid             FID de los ciclos I–VIII: sin titulación (layouts.alumno, alumnos.index).
 *   fid_titulacion  FID desde el Ciclo IX, habilitado por Secretaría o con proceso ya iniciado:
 *                   lo anterior + su proceso de titulación (guía o avance).
 *   ppd             Profesionalización docente (alumnoB, layouts.profesionalizacion, ppd.index):
 *                   puede titularse desde el Ciclo I.
 *   egresado_fid / egresado_ppd   Intranet de egresado (egresado.intranet): titulación, bolsa, comunicados.
 *
 * Las reglas NO se duplican: salen de los mismos métodos que usa la web (TitulacionController::puedeIniciar,
 * InicioProcesoController::esPpd, Habilitacion::tiene), así que si cambian allá cambian aquí.
 */
class PerfilEstudiante
{
    public const FID = 'fid';

    public const FID_TITULACION = 'fid_titulacion';

    public const PPD = 'ppd';

    public const EGRESADO_FID = 'egresado_fid';

    public const EGRESADO_PPD = 'egresado_ppd';

    /** null si la cuenta no es de estudiante ni de egresado (personal de la institución). */
    public static function de(User $user): ?array
    {
        $esEgresado = $user->condicion === 'Egresado';
        if (! $esEgresado && ! $user->hasAnyRole(['alumno', 'alumnoB'])) {
            return null;
        }

        $user->loadMissing(['ciclo.programa', 'programa']);
        $esPpd = InicioProcesoController::esPpd($user);
        $tieneProceso = $user->seguimientoTitulacion()->exists();
        $habilitado = Habilitacion::tiene($user);
        // Mismo criterio que las intranets web: un egresado siempre puede; un alumno activo, según su ciclo.
        $puedeIniciar = $esEgresado || TitulacionController::puedeIniciar($user);

        $tipo = match (true) {
            $esEgresado => $esPpd ? self::EGRESADO_PPD : self::EGRESADO_FID,
            $esPpd => self::PPD,
            $tieneProceso || $puedeIniciar => self::FID_TITULACION,
            default => self::FID,
        };

        $orden = $user->ciclo?->ordenCiclo();

        return [
            'tipo_panel' => $tipo,
            'modalidad' => $esPpd ? 'PPD' : 'FID',
            'es_egresado' => $esEgresado,
            'ciclo' => $user->ciclo ? [
                'id' => $user->ciclo->id,
                'nombre' => $user->ciclo->nombre,
                // 999 = "Egresados <año>": no es un ciclo de estudio.
                'orden' => $orden !== null && $orden < 999 ? $orden : null,
            ] : null,
            'programa' => ($user->ciclo?->programa ?? $user->programa)?->nombre,
            'titulacion' => [
                'disponible' => $tieneProceso || $puedeIniciar,
                'tiene_proceso' => $tieneProceso,
                'puede_iniciar' => ! $tieneProceso && $puedeIniciar,
                'habilitado_por_secretaria' => $habilitado,
                // shortcut: texto con el ciclo mínimo copiado de TitulacionController::CICLO_MINIMO_TITULACION (privada),
                // exponerla como pública cuando se coordine con el equipo de la web.
                'aviso' => ($tieneProceso || $puedeIniciar) ? null : 'Podrás iniciar tu proceso de titulación desde el Ciclo IX.',
            ],
        ];
    }

    /** Ficha de estudiante de la cuenta: FID (alumnos) o PPD (ppds). */
    public static function ficha(User $user)
    {
        return $user->alumno ?? $user->alumnoB;
    }

    public static function esFichaPpd($ficha): bool
    {
        return $ficha instanceof ppd;
    }

    /**
     * Programa PPD real de una ficha PPD: el de la ficha solo si es de PPD; si no, el del usuario (registros antiguos
     * quedaron con el programa_id de la ficha apuntando a un programa FID).
     *
     * shortcut: copia de PpdController::resolverProgramaPpd (privado en la web); unificar en un servicio compartido
     * cuando se coordine con el equipo de la web.
     */
    public static function programaPpd(ppd $ficha): ?Programa
    {
        $programa = $ficha->programa;
        if ($programa?->esPpd()) {
            return $programa;
        }
        $programaUsuario = $ficha->user?->programa;
        if ($programaUsuario?->esPpd()) {
            return $programaUsuario;
        }

        return $programa ?: $programaUsuario;
    }
}
