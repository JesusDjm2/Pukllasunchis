<?php

namespace App\Services;

use App\Models\Calificacionesppd;
use App\Models\Curso;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Datos de calificaciones de un curso PPD, compartidos entre la exportación
 * individual del docente y la exportación masiva por periodo en /docente.
 */
class CalificacionesPpdService
{
    public static function alumnosDelCurso(Curso $curso): Collection
    {
        $alumnos = User::with(['ciclo.programa', 'alumnoB', 'roles'])
            ->where(function ($q) {
                $q->whereHas('roles', fn ($r) => $r->where('name', 'alumnoB'))
                    ->orWhere(function ($q2) {
                        $q2->whereHas('roles', fn ($r) => $r->where('name', 'inhabilitado'))
                            ->where('perfil', '!=', 'Retirado');
                    });
            })
            ->where('programa_id', $curso->ciclo?->programa_id)
            ->where(function ($q) {
                $q->whereNull('condicion')->orWhere('condicion', '!=', 'Egresado');
            })
            ->orderBy('apellidos')
            ->get();

        $alumnos->each(function ($alumno) {
            $alumno->es_inhabilitado = $alumno->roles->contains('name', 'inhabilitado');
        });

        return $alumnos;
    }

    public static function datosCurso(Curso $curso): array
    {
        $numero = fn ($v) => is_numeric($v) ? (float) $v : null;

        $competencias = $curso->competencias
            ->sortBy(fn ($comp) => (int) preg_replace('/\D/', '', $comp->nombre))
            ->values()
            ->take(3);

        $notas = Calificacionesppd::where('curso_id', $curso->id)->get();
        $porPpd = $notas->whereNotNull('ppd_id')->keyBy('ppd_id');
        $porUser = $notas->whereNotNull('user_id')->keyBy('user_id');

        $filas = self::alumnosDelCurso($curso)->map(function ($u) use ($porPpd, $porUser, $competencias, $numero) {
            $cal = ($u->alumnoB ? $porPpd->get($u->alumnoB->id) : null) ?? $porUser->get($u->id);
            $comps = [];
            foreach ($competencias->keys() as $k) {
                $pp = $numero($cal?->{'pp_c'.($k + 1).'_4'});
                $pf = $numero($cal?->{'pf_c'.($k + 1).'_3'});
                $comps[] = ($pp !== null && $pf !== null) ? round($pp * 0.4 + $pf * 0.6) : null;
            }

            return [
                'nombre' => trim($u->apellidos.', '.$u->name, ', '),
                'estado' => $u->es_inhabilitado ? 'Inhabilitado' : null,
                'comps' => $comps,
                'nivel' => filled($cal?->nivel_desempeno) ? $cal->nivel_desempeno : null,
                'calificacion' => $numero($cal?->calificacion_curso),
                'nota' => $numero($cal?->calificacion_sistema),
                'observaciones' => $cal?->observaciones,
            ];
        })->values()->all();

        return ['curso' => $curso, 'esPpd' => true, 'competencias' => $competencias, 'filas' => $filas];
    }
}
