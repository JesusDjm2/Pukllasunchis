<?php

namespace App\Services\SeguimientoEgresado;

use App\Models\Programa;
use App\Models\SeguimientoEgresado\AsignacionCampana;
use App\Models\SeguimientoEgresado\Campana;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Flujo de una campaña de seguimiento, en el orden en que la trabaja Coordinación:
 * 1. Datos y público (a quiénes va: FID/PPD, años de egreso, programas) · 2. Formulario · 3. Asignar docentes ·
 * 4. Avance (quién respondió, quién llenó el docente, a quién no se pudo contactar) · 5. Resultados.
 *
 * Solo lee las tablas institucionales (users, alumnos, ppds, trayectoria, titulación); escribe únicamente en las
 * tablas egresado_* del módulo.
 */
class CampanaFlujoService
{
    /** Motivos por los que el docente no pudo contactar al egresado. */
    public const MOTIVOS_NO_CONTACTO = [
        'no_contesta' => 'No contesta llamadas ni mensajes',
        'numero_equivocado' => 'Número equivocado o fuera de servicio',
        'sin_datos' => 'No tiene teléfono ni correo válidos',
        'no_desea' => 'No desea participar',
        'fuera_alcance' => 'Sin señal o fuera del país',
        'fallecido' => 'Falleció (informado por familiares o conocidos)',
        'otro' => 'Otro motivo',
    ];

    /** Estado de cada egresado dentro de una campaña: [etiqueta, clase .al-badge, icono]. */
    public const ESTADOS = [
        'egresado' => ['Respondió el egresado', 'is-ok', 'fa-user-check'],
        'docente' => ['Llenado por el docente', 'is-ok', 'fa-headset'],
        'por_verificar' => ['Respuesta por verificar', 'is-info', 'fa-inbox'],
        'no_contactado' => ['No se pudo contactar', 'is-mal', 'fa-phone-slash'],
        'pendiente' => ['Pendiente', 'is-muted', 'fa-hourglass-half'],
    ];

    private const CUENTAS_PRUEBA = ['auditor.egresada@puklla.test', 'egresado.noasignado@puklla.test'];

    private ?Collection $poblacion = null;

    public function __construct(private GrupoFormacionService $grupos)
    {
    }

    // ── Población de egresados ────────────────────────────────────────────────────────────

    /**
     * Todos los egresados con lo necesario para filtrar: modalidades (FID/PPD), programa, año de egreso y contacto.
     * Una fila por persona (users.id), ordenada por apellidos.
     */
    public function poblacion(): Collection
    {
        return $this->poblacion ??= User::query()
            ->where('condicion', 'Egresado')
            ->whereNotIn('email', self::CUENTAS_PRUEBA)
            ->with(array_merge(GrupoFormacionService::RELACIONES, ['seguimientoTitulacion', 'ciclo']))
            ->orderBy('apellidos')->orderBy('name')
            ->get()
            ->map(function (User $u) {
                $meta = $this->grupos->resolver($u);
                $programa = $this->grupos->programa($u);
                $ficha = $this->grupos->ficha($u);

                return [
                    'user_id' => $u->id,
                    'nombre' => trim($u->apellidos . ', ' . $u->name, ', '),
                    'dni' => $u->dni,
                    'modalidades' => $meta['grupos'],
                    'modalidad' => $meta['grupos'] ? implode(' y ', $meta['grupos']) : 'Por verificar',
                    'programa_id' => $programa?->id,
                    'programa' => $programa?->nombre ?? 'Sin programa',
                    'anio' => $this->anioEgreso($u),
                    'email' => $u->email,
                    'telefono' => $ficha?->numero ?: ($u->telefono ?: null),
                    'telefono_ref' => $ficha?->numero_referencia ?: null,
                ];
            })
            ->keyBy('user_id');
    }

    /**
     * Datos oficiales de UNA persona (los mismos criterios que el padrón): programa, modalidad y año de egreso.
     * Son de la escuela: el formulario no los pregunta si existen y el servidor no acepta otros al guardar.
     */
    public function oficiales(int $userId): array
    {
        $u = User::with(array_merge(GrupoFormacionService::RELACIONES, ['seguimientoTitulacion', 'ciclo']))->find($userId);
        if (! $u) return ['programa' => null, 'modalidad' => null, 'egreso' => null];
        $grupos = $this->grupos->resolver($u)['grupos'];

        return [
            'programa' => $this->grupos->programa($u)?->nombre,
            'modalidad' => $grupos ? implode(' y ', $grupos) : null,
            'egreso' => $this->anioEgreso($u),
        ];
    }

    /**
     * Año de egreso: evento de egreso de la trayectoria; si no, el último año del periodo de estudios de Titulación
     * («2017-II al 2023-I» → 2023); si no, el año del ciclo de egresados («Egresados 2025-I»).
     */
    public function anioEgreso(User $u): ?int
    {
        $evento = $u->trayectoriaEventos->where('tipo', 'egreso')->sortByDesc('fecha_inicio')->first();
        if ($evento?->fecha_inicio) return (int) $evento->fecha_inicio->format('Y');
        foreach ([(string) $u->seguimientoTitulacion?->periodo_estudios, (string) $u->ciclo?->nombre] as $texto) {
            if (preg_match_all('/(19\d{2}|20\d{2})/', $texto, $m)) return (int) end($m[1]);
        }

        return null;
    }

    /** Opciones para los filtros: años con egresados (más reciente primero) y programas con su modalidad. */
    public function opcionesFiltro(): array
    {
        $pob = $this->poblacion();
        $conteoProg = $pob->countBy('programa_id');

        return [
            'anios' => $pob->pluck('anio')->filter()->unique()->sortDesc()->values()->all(),
            'programas' => Programa::query()->orderBy('nombre')->get()
                ->filter(fn ($p) => isset($conteoProg[$p->id]))
                ->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'modalidad' => $p->modalidad?->value, 'total' => $conteoProg[$p->id]])
                ->values()->all(),
        ];
    }

    /** Lista compacta [modalidades, año, programa_id] para contar el público en el navegador (sin datos personales). */
    public function poblacionCompacta(): array
    {
        return $this->poblacion()->map(fn ($f) => [$f['modalidades'], $f['anio'], $f['programa_id']])->values()->all();
    }

    /** ¿La persona pertenece al público de la campaña? Público vacío = todos los egresados. */
    public function enPublico(array $fila, array $publico): bool
    {
        if ($publico['modalidades'] && ! array_intersect($fila['modalidades'], $publico['modalidades'])) return false;
        if ($publico['anios'] && ! in_array($fila['anio'], $publico['anios'], true)) return false;
        if ($publico['programas'] && ! in_array($fila['programa_id'], $publico['programas'], true)) return false;

        return true;
    }

    /** Egresados del público de la campaña. */
    public function publicoDe(Campana $campana): Collection
    {
        $publico = $campana->publicoNormalizado();

        return $this->poblacion()->filter(fn ($f) => $this->enPublico($f, $publico));
    }

    /** Texto corto del público: «FID · egresados 2023 y 2024 · 2 programas». */
    public function describirPublico(Campana $campana): string
    {
        $p = $campana->publicoNormalizado();
        $partes = [$p['modalidades'] ? implode(' y ', $p['modalidades']) : 'FID y PPD'];
        $partes[] = $p['anios'] ? 'egreso ' . $this->listaNatural(collect($p['anios'])->sort()->values()->all()) : 'todos los años';
        if ($p['programas']) {
            $nombres = Programa::whereIn('id', $p['programas'])->pluck('nombre');
            $partes[] = $nombres->count() <= 2 ? $nombres->implode(' y ') : $nombres->count() . ' programas';
        }

        return implode(' · ', $partes);
    }

    private function listaNatural(array $items): string
    {
        if (count($items) <= 1) return (string) ($items[0] ?? '');

        return implode(', ', array_slice($items, 0, -1)) . ' y ' . end($items);
    }

    // ── Estado de cada egresado en una campaña ────────────────────────────────────────────

    /**
     * Estado de cada persona en la campaña, con su asignación activa (si la tiene). Prevalece la respuesta:
     * aunque el docente haya marcado «no se pudo contactar», si luego el formulario se completa cuenta como respondido.
     *
     * @return Collection<int, array{estado:string, asignacion:?AsignacionCampana, respondido_at:?string, canal:?string}>
     */
    public function estados(Campana $campana, ?Collection $ids = null): Collection
    {
        $asignaciones = AsignacionCampana::activos()->where('campana_id', $campana->id)
            ->when($ids, fn ($q) => $q->whereIn('egresado_user_id', $ids->all() ?: [0]))
            ->with('docente:id,name,apellidos')->orderBy('id')->get()->keyBy('egresado_user_id');

        $versiones = Schema::hasColumn('egresado_perfil_versiones', 'campana_id')
            ? DB::table('egresado_perfil_versiones')->where('campana_id', $campana->id)
                ->when($ids, fn ($q) => $q->whereIn('user_id', $ids->all() ?: [0]))
                ->orderBy('id')->get(['user_id', 'canal', 'created_at'])->keyBy('user_id')
            : collect();

        $porVerificar = Schema::hasTable('egresado_respuestas_publicas')
            ? DB::table('egresado_respuestas_publicas')->where('campana_id', $campana->id)->where('estado', 'por_verificar')
                ->when($ids, fn ($q) => $q->whereIn('user_id', $ids->all() ?: [0]))
                ->pluck('created_at', 'user_id')
            : collect();

        $personas = ($ids ?? $asignaciones->keys()->merge($versiones->keys())->merge($porVerificar->keys()))->unique();

        return $personas->mapWithKeys(function ($id) use ($asignaciones, $versiones, $porVerificar) {
            $asig = $asignaciones->get($id);
            $v = $versiones->get($id);
            $estado = match (true) {
                $v !== null => $v->canal === 'entrevista' ? 'docente' : 'egresado',
                $porVerificar->has($id) => 'por_verificar',
                $asig?->no_contacto_motivo !== null => 'no_contactado',
                default => 'pendiente',
            };

            return [$id => [
                'estado' => $estado,
                'asignacion' => $asig,
                'respondido_at' => $v?->created_at ?? $porVerificar->get($id),
                'canal' => $v?->canal,
            ]];
        });
    }

    /**
     * Personas de la campaña (su público + quienes fueron asignados o respondieron fuera del público), con estado.
     */
    public function filasCampana(Campana $campana): Collection
    {
        $pob = $this->poblacion();
        $publico = $campana->publicoNormalizado();
        $estados = $this->estados($campana);
        $ids = $pob->filter(fn ($f) => $this->enPublico($f, $publico))->keys()->merge($estados->keys())->unique();
        $estados = $this->estados($campana, $ids);

        return $ids->filter(fn ($id) => $pob->has($id))->map(function ($id) use ($pob, $estados, $publico) {
            $f = $pob->get($id);
            $e = $estados->get($id);
            $asig = $e['asignacion'];

            return $f + [
                'en_publico' => $this->enPublico($f, $publico),
                'estado' => $e['estado'],
                'respondido_at' => $e['respondido_at'],
                'asignacion_id' => $asig?->id,
                'docente_id' => $asig?->docente_user_id,
                'docente' => $asig?->docente ? trim($asig->docente->name . ' ' . $asig->docente->apellidos) : null,
                'no_contacto_motivo' => $asig?->no_contacto_motivo,
                'no_contacto_detalle' => $asig?->no_contacto_detalle,
            ];
        })->sortBy('nombre')->values();
    }

    /** Conteos de la campaña: por estado, asignados, sin asignar y avance (respondidos / personas). */
    public function resumen(Campana $campana, ?Collection $filas = null): array
    {
        $filas ??= $this->filasCampana($campana);
        $porEstado = array_fill_keys(array_keys(self::ESTADOS), 0);
        foreach ($filas as $f) $porEstado[$f['estado']]++;
        $total = $filas->count();
        $respondidos = $porEstado['egresado'] + $porEstado['docente'];

        return [
            'personas' => $total,
            'asignados' => $filas->whereNotNull('asignacion_id')->count(),
            'sin_asignar' => $filas->whereNull('asignacion_id')->count(),
            'por_estado' => $porEstado,
            'respondidos' => $respondidos,
            'cerrados' => $respondidos + $porEstado['no_contactado'],
            'porcentaje' => $total ? (int) round($respondidos * 100 / $total) : 0,
        ];
    }

    /** Avance por docente: asignados, respondidos, no contactados y pendientes. */
    public function porDocente(Collection $filas): Collection
    {
        return $filas->whereNotNull('docente_id')->groupBy('docente_id')->map(function ($grupo) {
            $cuenta = $grupo->countBy('estado');
            $respondidos = ($cuenta['egresado'] ?? 0) + ($cuenta['docente'] ?? 0);

            return [
                'docente_id' => $grupo->first()['docente_id'],
                'docente' => $grupo->first()['docente'],
                'asignados' => $grupo->count(),
                'respondidos' => $respondidos,
                'llenados_docente' => $cuenta['docente'] ?? 0,
                'no_contactados' => $cuenta['no_contactado'] ?? 0,
                'pendientes' => ($cuenta['pendiente'] ?? 0) + ($cuenta['por_verificar'] ?? 0),
                'porcentaje' => (int) round(($respondidos + ($cuenta['no_contactado'] ?? 0)) * 100 / max(1, $grupo->count())),
            ];
        })->sortBy('docente')->values();
    }

    // ── Asignación (Coordinación) ─────────────────────────────────────────────────────────

    /**
     * Asigna los egresados elegidos a uno o varios docentes (con varios, en partes iguales y en el orden de la lista).
     * Quien ya estaba con otro docente se reasigna conservando el historial; quien ya está con uno de los elegidos
     * no cambia. Un egresado tiene un solo docente por campaña.
     *
     * @return array{nuevos:int, reasignados:int, sin_cambio:int}
     */
    public function asignar(Campana $campana, array $egresadoIds, array $docenteIds, int $actorId): array
    {
        $docentes = User::role('docente')->whereIn('id', $docenteIds)->orderBy('apellidos')->pluck('id')->all();
        if (! $docentes) throw new \InvalidArgumentException('Elige al menos un docente.');
        $egresados = User::where('condicion', 'Egresado')->whereIn('id', $egresadoIds)->pluck('id')->all();
        if (! $egresados) throw new \InvalidArgumentException('Elige al menos un egresado.');
        // Respetar el orden en que llegaron (el de la lista filtrada en pantalla).
        $egresados = array_values(array_intersect(array_map('intval', $egresadoIds), $egresados));

        return DB::transaction(function () use ($campana, $egresados, $docentes, $actorId) {
            $c = Campana::lockForUpdate()->findOrFail($campana->id);
            if (! $c->abierta()) throw new \InvalidArgumentException('La campaña está cerrada: ya no se asigna.');
            $actuales = AsignacionCampana::activos()->where('campana_id', $c->id)->whereIn('egresado_user_id', $egresados)
                ->lockForUpdate()->get()->keyBy('egresado_user_id');
            $ahora = now();
            $res = ['nuevos' => 0, 'reasignados' => 0, 'sin_cambio' => 0];
            $i = 0;
            foreach ($egresados as $egresadoId) {
                $actual = $actuales->get($egresadoId);
                if ($actual && in_array((int) $actual->docente_user_id, $docentes, true)) { $res['sin_cambio']++; continue; }
                $docenteId = $docentes[$i++ % count($docentes)];
                if ($actual) {
                    $actual->update(['estado' => 'reasignado', 'motivo_reasignacion' => 'Reasignado por Coordinación']);
                    $res['reasignados']++;
                } else {
                    $res['nuevos']++;
                }
                AsignacionCampana::create([
                    'campana_id' => $c->id, 'docente_user_id' => $docenteId, 'egresado_user_id' => $egresadoId,
                    'estado' => 'asignado', 'asignado_por' => $actorId, 'fecha_asignacion' => $ahora,
                    'docente_anterior_id' => $actual?->docente_user_id,
                    'motivo_reasignacion' => $actual ? 'Reasignado por Coordinación' : null,
                    'es_ensayo' => (bool) $c->es_ensayo,
                    'observaciones' => $actual ? 'Reasignación desde la pantalla Asignar' : 'Asignación desde la pantalla Asignar',
                ]);
            }

            return $res;
        });
    }

    /** Quita la asignación (el egresado queda sin docente en esta campaña; el historial se conserva). */
    public function quitar(Campana $campana, array $egresadoIds): int
    {
        if (! $campana->abierta()) throw new \InvalidArgumentException('La campaña está cerrada.');

        return AsignacionCampana::activos()->where('campana_id', $campana->id)->whereIn('egresado_user_id', $egresadoIds)
            ->update(['estado' => 'retirado', 'motivo_reasignacion' => 'Asignación retirada por Coordinación', 'updated_at' => now()]);
    }

    /**
     * El docente registra que no pudo contactar al egresado (o quita esa marca con $motivo null).
     * También queda en el historial de llamadas de la campaña.
     */
    public function marcarNoContacto(AsignacionCampana $asignacion, ?string $motivo, ?string $detalle, int $actorId): void
    {
        if ($motivo !== null && ! isset(self::MOTIVOS_NO_CONTACTO[$motivo])) {
            throw new \InvalidArgumentException('Motivo no válido.');
        }
        DB::transaction(function () use ($asignacion, $motivo, $detalle, $actorId) {
            $asignacion->update([
                'no_contacto_motivo' => $motivo,
                'no_contacto_detalle' => $motivo ? $detalle : null,
                'no_contacto_at' => $motivo ? now() : null,
            ]);
            if ($motivo) {
                \App\Models\SeguimientoEgresado\Llamada::create([
                    'user_id' => $asignacion->egresado_user_id, 'campana_id' => $asignacion->campana_id,
                    'docente_user_id' => $actorId, 'resultado' => 'No se pudo contactar: ' . self::MOTIVOS_NO_CONTACTO[$motivo],
                    'tipo_resultado' => 'no_contactado', 'es_contacto_efectivo' => false, 'es_ensayo' => (bool) $asignacion->es_ensayo,
                    'observaciones' => $detalle, 'encuestador' => trim(auth()->user()?->name . ' ' . auth()->user()?->apellidos),
                    'fecha_hora' => now(),
                ]);
            }
        });
    }

    // ── Campaña que responde un egresado ──────────────────────────────────────────────────

    /**
     * Campañas en curso que le tocan a un egresado: en las que está asignado y aquellas cuyo público lo incluye.
     * Ordenadas: primero donde está asignado, luego la que vence antes.
     */
    public function campanasEnCursoDe(int $userId): Collection
    {
        $hoy = now()->toDateString();
        $enCurso = Campana::query()->whereIn('estado', ['activo', 'activa', 'Activo', 'Activa'])
            ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $hoy))
            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy))
            ->get();
        if ($enCurso->isEmpty()) return collect();

        $asignadas = AsignacionCampana::activos()->where('egresado_user_id', $userId)
            ->whereIn('campana_id', $enCurso->modelKeys())->pluck('campana_id')->all();
        $fila = $this->poblacion()->get($userId);

        return $enCurso->filter(fn (Campana $c) => in_array($c->id, $asignadas, true) || ($fila && $this->enPublico($fila, $c->publicoNormalizado())))
            // Orden: primero las que aún no respondió, luego donde tiene docente asignado, luego la que vence antes;
            // a igual fecha, la de público definido (más específica) y después la más reciente.
            ->sortBy(fn (Campana $c) => [
                $this->respondio($userId, $c->id) ? 1 : 0,
                in_array($c->id, $asignadas, true) ? 0 : 1,
                substr((string) $c->fecha_fin, 0, 10) ?: '9999',
                array_filter($c->publicoNormalizado()) ? 0 : 1,
                -$c->id,
            ])
            ->values();
    }

    /** ¿Ya respondió (o le llenaron) el formulario de esta campaña? */
    public function respondio(int $userId, int $campanaId): bool
    {
        return Schema::hasColumn('egresado_perfil_versiones', 'campana_id')
            && DB::table('egresado_perfil_versiones')->where('user_id', $userId)->where('campana_id', $campanaId)->exists();
    }
}
