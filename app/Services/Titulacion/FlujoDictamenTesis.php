<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Orquesta el flujo de revisión de Tesis por Dictaminantes (Paso 2 de Licenciatura):
 *  - Dictamen 1: Asesor/a asignado (8 días hábiles para responder; si observa, 4 días hábiles para el alumno).
 *  - Dictamen 2: Docente de FID libre (8 días hábiles para responder; mismo ciclo si observa).
 */
class FlujoDictamenTesis
{
    public const DIAS_DICTAMINANTE = 8;

    public const DIAS_DICTAMINANTE_2 = 10;

    public const DIAS_ALUMNO_LEVANTAR = 4;

    /** Formato oficial de Dictamen (Google Docs) que se envía a los dictaminantes; se puede cambiar en cada envío. */
    public const FORMATO_DICTAMEN_URL = 'https://docs.google.com/document/d/1C066ccBs8WdOUG8RsyarTZxUpsBkS105/edit?usp=sharing&ouid=101720943339713116186&rtpof=true&sd=true';

    public const ESTADOS = [
        'pendiente' => 'Pendiente de envío',
        'enviado' => 'En revisión por dictaminante',
        'observado' => 'Con observaciones',
        'levantado' => 'Observaciones levantadas (listo para reenviar)',
        'aprobado' => 'Aprobado (Apto)',
    ];

    /**
     * Obtiene el asesor/a asignado al grupo (Tesis o PTI, o participante con función asesor)
     * para actuar como Dictaminante 1.
     */
    public static function asesorParaD1(SeguimientoTitulacion $seg): ?array
    {
        $seg->loadMissing(['tesis.asesor', 'tesis.asesorExterno', 'pti.asesor', 'pti.asesorExterno', 'participantes.docente', 'participantes.asesorExterno']);

        foreach ([$seg->tesis, $seg->pti] as $fuente) {
            if (! $fuente) {
                continue;
            }
            if ($fuente->asesor) {
                return [
                    'docente_id' => $fuente->asesor->id,
                    'asesor_externo_id' => null,
                    'nombre' => trim($fuente->asesor->name.' '.$fuente->asesor->apellidos),
                    'email' => trim((string) $fuente->asesor->email),
                ];
            }
            if ($fuente->asesorExterno) {
                return [
                    'docente_id' => null,
                    'asesor_externo_id' => $fuente->asesorExterno->id,
                    'nombre' => $fuente->asesorExterno->nombreCompleto(),
                    'email' => trim((string) $fuente->asesorExterno->email),
                ];
            }
        }

        $part = $seg->participantes->firstWhere('funcion', 'asesor');
        if ($part) {
            $persona = $part->docente ?? $part->asesorExterno;
            if ($persona) {
                return [
                    'docente_id' => $part->docente_id,
                    'asesor_externo_id' => $part->asesor_externo_id,
                    'nombre' => $part->asesorNombre() ?: 'Asesor(a)',
                    'email' => trim((string) ($persona->email ?? '')),
                ];
            }
        }

        return null;
    }

    /**
     * Lista los docentes de FID con su disponibilidad actual para Dictaminante 2,
     * mostrando si tienen otro dictamen activo y hasta qué fecha están ocupados.
     */
    public static function docentesFidDisponibilidad(): Collection
    {
        $docentes = User::role('docente')
            ->whereHas('docente.cursos.ciclo.programa', fn ($q) => $q->where('modalidad', 'FID'))
            ->orderBy('apellidos')
            ->orderBy('name')
            ->get(['id', 'name', 'apellidos', 'email']);

        $cargasPorDocente = [];
        if (Schema::hasColumn('titulacion_tesis', 'flujo_dictamen')) {
            $tesisActivas = Tesis::whereNotNull('flujo_dictamen')->get(['id', 'titulo', 'flujo_dictamen']);
        } else {
            $tesisActivas = collect();
        }

        foreach ($tesisActivas as $t) {
            $flujo = $t->flujo_dictamen ?? [];
            foreach (['d1' => 'Dictamen 1', 'd2' => 'Dictamen 2'] as $clave => $etiqueta) {
                $bloque = $flujo[$clave] ?? null;
                if (! is_array($bloque)) {
                    continue;
                }
                $estado = $bloque['estado'] ?? null;
                $docId = $bloque['docente_id'] ?? null;
                if (! $docId || ! in_array($estado, ['enviado', 'observado', 'levantado'], true)) {
                    continue;
                }
                $hasta = $estado === 'observado'
                    ? ($bloque['fecha_limite_levantar'] ?? $bloque['fecha_limite_dictamen'] ?? null)
                    : ($bloque['fecha_limite_dictamen'] ?? null);

                // Evitamos duplicar por cada integrante del mismo grupo usando título + etapa + fecha.
                $llave = $etiqueta.'|'.mb_strtolower(trim((string) $t->titulo)).'|'.$hasta;
                $cargasPorDocente[(int) $docId][$llave] = [
                    'etapa' => $etiqueta,
                    'estado' => $estado,
                    'hasta' => $hasta,
                    'titulo' => (string) $t->titulo,
                ];
            }
        }

        return $docentes->map(function (User $u) use ($cargasPorDocente) {
            $cargas = collect($cargasPorDocente[$u->id] ?? [])->values();
            $hastaMax = $cargas->pluck('hasta')->filter()->sortDesc()->first();

            return (object) [
                'id' => $u->id,
                'nombre' => trim($u->apellidos.', '.$u->name),
                'nombre_corto' => trim($u->name.' '.$u->apellidos),
                'email' => trim((string) $u->email),
                'ocupado' => $cargas->isNotEmpty(),
                'cargas' => $cargas,
                'hasta' => $hastaMax,
            ];
        })->sortBy(fn ($d) => ($d->ocupado ? '1-' : '0-').$d->nombre)->values();
    }

    /** Todos los seguimientos del grupo (el actual + compañeros reconocidos). */
    public static function seguimientosGrupo(SeguimientoTitulacion $seg): Collection
    {
        $ids = collect([$seg->user_id])
            ->concat(GrupoTitulacion::companeros($seg)->pluck('id'))
            ->unique()
            ->filter()
            ->values();

        return SeguimientoTitulacion::with('tesis')->whereIn('user_id', $ids)->get();
    }

    /** Propaga `flujo_dictamen` (y opcionalmente `link_tesis`) a todos los integrantes del grupo. */
    public static function sincronizarGrupo(SeguimientoTitulacion $seg, array $flujo, ?string $linkTesis = null): void
    {
        foreach (self::seguimientosGrupo($seg) as $miembro) {
            $datos = ['flujo_dictamen' => $flujo];
            if (filled($linkTesis)) {
                $datos['link_tesis'] = $linkTesis;
            }
            Tesis::updateOrCreate(['seguimiento_id' => $miembro->id], $datos);
        }
    }
}
