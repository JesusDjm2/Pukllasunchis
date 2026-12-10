<?php

namespace App\Services\SeguimientoEgresado;

use App\Models\SeguimientoEgresado\AsignacionCampana;
use App\Models\SeguimientoEgresado\GrupoEntrevistador;
use App\Models\User;

/**
 * Quién puede hacer qué en Seguimiento de Egresados. Dos perfiles propios del módulo:
 *
 *  - Coordinación de seguimiento (rol «seguimiento-egresados»): todo el módulo — campañas, habilitar docentes
 *    asignándoles egresados, entrevistas, casos (incluidos los confidenciales), analítica y exportaciones.
 *    admin y super-admin tienen el mismo alcance por su rol de sistema.
 *  - Docentes (su rol «docente» de siempre): entrevistan SOLO a los egresados que Coordinación les asignó en una
 *    campaña vigente. Habilitarlos no les cambia el rol; sin asignación no ven nada del módulo.
 *
 * El egresado (users.condicion = 'Egresado') solo ve y actualiza su propia ficha.
 */
class SeguimientoAutorizacionService
{
    /** Único rol propio del módulo: Coordinación de seguimiento. */
    public const ROL_COORDINACION = 'seguimiento-egresados';

    /** Coordinación de seguimiento, admin o super-admin: alcance completo del módulo. */
    public function esPersonalGestion(?User $user = null): bool
    {
        $user = $user ?: auth()->user();

        return (bool) $user?->hasAnyRole(['admin', 'super-admin', self::ROL_COORDINACION]);
    }

    /** Los casos confidenciales de Bienestar los atiende Coordinación (ya no hay un perfil aparte). */
    public function esBienestarSocial(?User $user = null): bool
    {
        return $this->esPersonalGestion($user);
    }

    /** Egresado o alumno: acceso exclusivo a su propia información. */
    public function esEgresadoOAlumno(?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) return false;

        return $user->esEgresado() || $user->hasAnyRole(['alumno', 'alumnoB']);
    }

    /**
     * Docente habilitado como entrevistador: tiene egresados asignados en una campaña activa (o integra un grupo
     * de entrevistadores activo). Coordinación también entrevista.
     */
    public function esDocenteOEntrevistador(?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) return false;
        if ($this->esPersonalGestion($user)) return true;

        return $user->hasRole('docente')
            && (AsignacionCampana::activos()->where('docente_user_id', $user->id)->exists()
                || GrupoEntrevistador::tieneGrupoActivo($user->id));
    }

    /**
     * ¿Puede consultar la ficha de este egresado?
     * - El propio egresado, sí. Coordinación, a todo el padrón.
     * - Un docente, SOLO si se lo asignaron en una campaña o grupo vigente (si no, 403).
     */
    public function puedeConsultarEgresado(int $targetUserId, ?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) return false;
        if ((int) $user->id === $targetUserId || $this->esPersonalGestion($user)) return true;

        return $user->hasRole('docente')
            && (AsignacionCampana::esDocenteAsignado($user->id, $targetUserId)
                || GrupoEntrevistador::esEntrevistadorAsignado($user->id, $targetUserId));
    }

    /** Actualizar la ficha: el propio egresado, Coordinación o el docente al que se lo asignaron. */
    public function puedeModificarEgresado(int $targetUserId, ?User $user = null): bool
    {
        return $this->puedeConsultarEgresado($targetUserId, $user);
    }

    /** Registrar llamadas: Coordinación o el docente asignado (el egresado no registra llamadas). */
    public function puedeRegistrarLlamada(int $targetUserId, ?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user || (int) $user->id === $targetUserId) return $this->esPersonalGestion($user);

        return $this->puedeConsultarEgresado($targetUserId, $user);
    }

    public function puedeGestionarGrupos(?User $user = null): bool
    {
        return $this->esPersonalGestion($user);
    }

    public function puedeGestionarCasos(?User $user = null): bool
    {
        return $this->esPersonalGestion($user);
    }

    public function puedeVerNotasConfidencialesBienestar(?User $user = null): bool
    {
        return $this->esPersonalGestion($user);
    }

    /** Analítica y exportaciones: Coordinación (antes también Dirección; ahora lo hace Coordinación). */
    public function puedeAccederLaboratorio(?User $user = null): bool
    {
        return $this->esPersonalGestion($user);
    }

    public function puedeExportarAnalitica(?User $user = null): bool
    {
        return $this->esPersonalGestion($user);
    }

    /** Ver el formulario de seguimiento (plantilla y copia de cada campaña): Coordinación, admin y super-admin. */
    public function puedeVerFormulario(?User $user = null): bool
    {
        return $this->esPersonalGestion($user);
    }

    /** Editar el formulario: solo Coordinación de seguimiento y super-admin (admin lo ve, pero no lo cambia). */
    public function puedeEditarFormulario(?User $user = null): bool
    {
        $user = $user ?: auth()->user();

        return (bool) $user?->hasAnyRole(['super-admin', self::ROL_COORDINACION]);
    }

    /**
     * Pestaña «Mis entrevistas»: solo docentes con egresados asignados. Coordinación y administración no entrevistan
     * (asignan); por eso no la ven aunque el servidor les permita abrir una ficha.
     */
    public function veMisEntrevistas(?User $user = null): bool
    {
        $user = $user ?: auth()->user();

        return $user && ! $this->esPersonalGestion($user) && $this->esDocenteOEntrevistador($user);
    }

    /** Entrada al módulo para el personal: Coordinación o docente habilitado. */
    public function puedeAccederDashboard(?User $user = null): bool
    {
        return $this->esDocenteOEntrevistador($user);
    }
}
