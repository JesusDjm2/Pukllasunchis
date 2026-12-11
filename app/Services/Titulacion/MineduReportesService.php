<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\Pti;
use App\Models\Titulacion\Publicacion;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class MineduReportesService
{
    public const TIPOS_TRABAJO = [
        'TRABAJO DE INVESTIGACIÓN',
        'PROYECTO DE INNOVACIÓN',
        'TESIS CUALITATIVA',
        'TESIS CUANTITATIVA',
        'TESIS MIXTA',
        'TRABAJO DE SUFICIENCIA PROFESIONAL DE DOS AÑOS',
        'TRABAJO DE SUFICIENCIA PROFESIONAL PARA QUINTO SUPERIOR',
        'PROYECTO EQUIVALENTE',
    ];

    private const PERIODOS_MAESTRO = [
        '2024 I', '2024 II', '2025 I', '2025 II',
        '2026 I', '2026 II', '2027 I', '2027 II', '2028 I', '2028 II',
    ];

    private const CICLOS_PROYECTOS = ['VII', 'VIII', 'IX', 'X'];

    public function rutaPlantilla(int $numero): string
    {
        return match ($numero) {
            1 => storage_path('app/plantillas_minedu/1_proyectos_investigacion.xlsx'),
            2 => storage_path('app/plantillas_minedu/2_grado_y_titulo.xlsx'),
            3 => storage_path('app/plantillas_minedu/3_publicaciones.xlsx'),
            default => throw new \InvalidArgumentException("Plantilla {$numero} no existe."),
        };
    }

    /**
     * Construye filas y alertas de validación para la Plantilla 1:
     * Proyectos de investigación de estudiantes (ciclos VII, VIII, IX y X).
     */
    public function datosPlantilla1(?int $anio = null, ?string $modalidad = null): array
    {
        $seguimientos = SeguimientoTitulacion::with([
            'user.programa',
            'user.ciclo',
            'estadoTitulacion',
            'pti.asesor',
            'pti.asesorExterno',
            'tesis.asesor',
            'tesis.asesorExterno',
            'actas',
            'resoluciones',
        ])
            ->whereHas('user', function ($q) {
                $q->where('perfil', 'Estudiante')
                    ->whereHas('ciclo', fn ($cq) => $cq->whereIn('nombre', self::CICLOS_PROYECTOS));
            })
            ->orderByDesc('id')
            ->get();

        if ($anio) {
            $seguimientos = $seguimientos->filter(function (SeguimientoTitulacion $s) use ($anio) {
                if ($s->pti?->fecha_pti?->year === $anio) {
                    return true;
                }
                if ($s->fecha_inicio?->year === $anio) {
                    return true;
                }
                // Si está cursando VII-X actualmente sin fecha_pti de otro año o con actividad en el año
                return $s->updated_at?->year === $anio || $s->pti === null || $s->pti?->estado === 'aprobado';
            })->values();
        }

        if ($modalidad) {
            $modUpper = mb_strtoupper($modalidad, 'UTF-8');
            $seguimientos = $seguimientos->filter(function (SeguimientoTitulacion $s) use ($modUpper) {
                return $this->obtenerModalidad($s->user) === $modUpper;
            })->values();
        }

        $grupalesIds = $this->detectarSeguimientosGrupales($seguimientos);
        $titulosRespaldo = $this->titulosRespaldoPorSeguimiento($seguimientos);

        $filas = [];
        foreach ($seguimientos as $seg) {
            $user = $seg->user;
            if (! $user) {
                continue;
            }

            $pti = $seg->pti;
            $tesis = $seg->tesis;
            [$programa] = $this->mapearPrograma($user);
            [$tipoDoc, $numDoc] = $this->mapearDocumento($user->dni);
            [$paterno, $materno] = $this->separarApellidos($user->apellidos);
            $ciclo = $this->normalizarCiclo($user->ciclo?->nombre);

            $esLicenciatura = $pti?->etapa === 'licenciatura' || ($tesis && ! blank($tesis->titulo));
            $motivo = $esLicenciatura
                ? 'OBTENCIÓN DEL TÍTULO DE LICENCIADO EN EDUCACIÓN'
                : 'OBTENCIÓN DEL GRADO DE BACHILLER';

            $tipoTrabajo = $tesis?->tipo_trabajo ?: $pti?->tipo_trabajo;
            $tipoTrabajoInferido = false;
            if (blank($tipoTrabajo)) {
                $tipoTrabajo = $esLicenciatura ? 'TESIS CUALITATIVA' : 'TRABAJO DE INVESTIGACIÓN';
                $tipoTrabajoInferido = true;
            }

            $titulo = trim((string) ($tesis?->titulo ?: $pti?->titulo ?: ($titulosRespaldo[$seg->id] ?? '')));
            $grupal = isset($grupalesIds[$seg->id]) ? 'GRUPAL' : 'INDIVIDUAL';
            $asesorNombre = trim((string) ($tesis?->asesorNombre() ?: $pti?->asesorNombre() ?: ''));
            $tieneAsesor = $asesorNombre !== '' ? 'SI' : 'NO';

            $rdPtiModel = $seg->resoluciones->where('tipo', 'PTI')->first();
            $rdPtiRaw = trim((string) ($pti?->rd_pti ?: $rdPtiModel?->numero_rd ?: ''));
            $rdPti = $this->extraerNumeroRd($rdPtiRaw);
            $tieneRd = $rdPti !== '';

            if ($tieneRd) {
                $estadoElaboracion = 'APROBADO MEDIANTE RESOLUCIÓN DIRECTORAL INSTITUCIONAL';
            } elseif ($pti?->estado === 'pendiente') {
                $estadoElaboracion = 'EN REVISIÓN O AJUSTE';
            } else {
                $estadoElaboracion = 'EN ELABORACIÓN';
            }

            $fechaAprobacion = $pti?->fecha_pti ?? $rdPtiModel?->fecha;
            $fechaRd = $fechaAprobacion?->format('d/m/Y');
            $fechaInicio = $fechaAprobacion?->format('d/m/Y');
            $vigenciaPti = new VigenciaPti($pti);
            $fechaVencimiento = $vigenciaPti->vencimiento
                ?? ($fechaAprobacion ? $fechaAprobacion->copy()->addYears(VigenciaPti::ANIOS_VIGENCIA)->endOfMonth() : null);
            $fechaFin = $fechaVencimiento?->format('d/m/Y');

            $estadoEjecucion = null;
            if ($tieneRd) {
                if ($tesis?->fecha_sustentacion || $tesis?->fecha_exposicion) {
                    $estadoEjecucion = 'EXPEDITO PARA SUSTENTACIÓN O PRESENTACIÓN';
                } elseif ($tesis?->link_ti_estado === 'enviado' || ! blank($pti?->link_iti)) {
                    $estadoEjecucion = 'EN REVISIÓN O AJUSTE';
                } else {
                    $estadoEjecucion = 'EN EJECUCIÓN';
                }
            }

            $alertas = [];
            if ($numDoc === '') {
                $alertas[] = 'Falta DNI';
            }
            if ($titulo === '') {
                $alertas[] = 'Falta título del proyecto';
            }
            if ($tieneRd && ! $fechaRd) {
                $alertas[] = 'Falta fecha emisión RD';
            }
            if ($tieneRd && ! $fechaFin) {
                $alertas[] = 'Falta fecha culminación';
            }

            $filas[] = [
                'seguimiento_id' => $seg->id,
                'user_id' => $user->id,
                'nombre_completo' => trim($user->apellidos.' '.$user->name),
                'modalidad' => $this->obtenerModalidad($user),
                'tipo_trabajo_inferido' => $tipoTrabajoInferido,
                'alertas' => $alertas,
                'raw' => [
                    'dni' => $numDoc,
                    'titulo' => $titulo,
                    'rd_pti' => $rdPtiRaw,
                    'fecha_pti' => $fechaAprobacion?->format('Y-m-d'),
                    'fecha_vencimiento' => $fechaVencimiento?->format('Y-m-d'),
                ],
                'celdas' => [
                    'A' => $programa === 'OTRA' ? 'EDUCACIÓN PRIMARIA' : $programa,
                    'B' => $tipoDoc,
                    'C' => $numDoc,
                    'D' => $paterno,
                    'E' => $materno,
                    'F' => mb_strtoupper(trim((string) $user->name), 'UTF-8'),
                    'G' => $ciclo,
                    'H' => $motivo,
                    'I' => $tipoTrabajo,
                    'J' => $titulo,
                    'K' => $grupal,
                    'L' => $tieneAsesor,
                    'M' => $tieneAsesor === 'SI' ? mb_strtoupper($asesorNombre, 'UTF-8') : null,
                    'N' => $estadoElaboracion,
                    'O' => $tieneRd ? $rdPti : null,
                    'P' => $tieneRd ? $fechaRd : null,
                    'Q' => $tieneRd ? $fechaInicio : null,
                    'R' => $tieneRd ? $fechaFin : null,
                    'S' => $estadoEjecucion,
                ],
            ];
        }

        return $filas;
    }

    /**
     * Determina en lote qué seguimientos pertenecen a un grupo de titulación (2+ integrantes),
     * sumando grupo_id, RDs compartidas, actas compartidas, RD/título de PTI compartido y solicitudes grupales.
     *
     * @return array<int, true>
     */
    private function detectarSeguimientosGrupales(Collection $seguimientos): array
    {
        if ($seguimientos->isEmpty()) {
            return [];
        }

        $grupales = [];

        // 1. Mismo grupo_id compartido por 2+ seguimientos en BD
        $grupoIds = $seguimientos->pluck('grupo_id')->filter()->unique()->values();
        if ($grupoIds->isNotEmpty()) {
            $conteosGrupo = SeguimientoTitulacion::whereIn('grupo_id', $grupoIds)
                ->selectRaw('grupo_id, COUNT(*) as total')
                ->groupBy('grupo_id')
                ->pluck('total', 'grupo_id');
            foreach ($seguimientos as $s) {
                if ($s->grupo_id && ($conteosGrupo[$s->grupo_id] ?? 0) > 1) {
                    $grupales[$s->id] = true;
                }
            }
        }

        // 2. RDs grupales compartidas (mismo tipo + numero_rd normalizado en 2+ seguimientos)
        $rds = \App\Models\Titulacion\Resolucion::whereIn('tipo', GrupoTitulacion::TIPOS_RD_GRUPALES)
            ->where('agrupa', true)
            ->whereNotNull('numero_rd')
            ->get(['seguimiento_id', 'tipo', 'numero_rd']);
        $porClaveRd = [];
        foreach ($rds as $r) {
            $clave = $r->tipo.'|'.GrupoTitulacion::claveRd($r->numero_rd);
            $porClaveRd[$clave][$r->seguimiento_id] = true;
        }
        foreach ($porClaveRd as $segSet) {
            if (count($segSet) > 1) {
                foreach (array_keys($segSet) as $sid) {
                    $grupales[$sid] = true;
                }
            }
        }

        // 3. Actas compartidas (mismo numero_acta en 2+ seguimientos)
        $actas = \App\Models\Titulacion\Acta::whereNotNull('numero_acta')
            ->where('numero_acta', '!=', '')
            ->get(['seguimiento_id', 'numero_acta']);
        $porActa = [];
        foreach ($actas as $a) {
            $clave = mb_strtolower(trim((string) $a->numero_acta), 'UTF-8');
            $porActa[$clave][$a->seguimiento_id] = true;
        }
        foreach ($porActa as $segSet) {
            if (count($segSet) > 1) {
                foreach (array_keys($segSet) as $sid) {
                    $grupales[$sid] = true;
                }
            }
        }

        // 4. PTI con misma RD o mismo título (normalizado) en 2+ seguimientos
        $ptis = Pti::whereNotNull('seguimiento_id')->get(['seguimiento_id', 'rd_pti', 'titulo']);
        $porRdPti = [];
        $porTituloPti = [];
        foreach ($ptis as $p) {
            $rd = $this->extraerNumeroRd((string) $p->rd_pti);
            if ($rd !== '') {
                $porRdPti[mb_strtolower($rd, 'UTF-8')][$p->seguimiento_id] = true;
            }
            $tit = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $p->titulo)), 'UTF-8');
            if (mb_strlen($tit, 'UTF-8') >= 12) {
                $porTituloPti[$tit][$p->seguimiento_id] = true;
            }
        }
        foreach ([$porRdPti, $porTituloPti] as $mapa) {
            foreach ($mapa as $segSet) {
                if (count($segSet) > 1) {
                    foreach (array_keys($segSet) as $sid) {
                        $grupales[$sid] = true;
                    }
                }
            }
        }

        // 5. Solicitudes de PTI con 2+ integrantes
        $userIds = $seguimientos->pluck('user_id')->filter()->unique()->values();
        if ($userIds->isNotEmpty()) {
            $segPorUser = $seguimientos->pluck('id', 'user_id');
            $solicitudesPti = \App\Models\Titulacion\Solicitud::deTipo(\App\Models\Titulacion\Solicitud::PTI)
                ->where('estado', '!=', 'observada')
                ->get(['solicitante_id', 'integrantes']);
            foreach ($solicitudesPti as $sol) {
                $integrantes = collect($sol->integrantes ?? [])->filter(fn ($i) => filled($i['nombre'] ?? null));
                if ($integrantes->count() > 1) {
                    if ($sol->solicitante_id && isset($segPorUser[$sol->solicitante_id])) {
                        $grupales[$segPorUser[$sol->solicitante_id]] = true;
                    }
                    foreach ($integrantes as $int) {
                        $uid = $int['user_id'] ?? null;
                        if ($uid && isset($segPorUser[$uid])) {
                            $grupales[$segPorUser[$uid]] = true;
                        }
                    }
                }
            }
        }

        return $grupales;
    }

    /**
     * Recupera el título del proyecto para seguimientos sin título en tesis/pti
     * buscando en sus solicitudes (atendidas o recibidas) y en compañeros de grupo.
     *
     * @return array<int, string>
     */
    private function titulosRespaldoPorSeguimiento(Collection $seguimientos): array
    {
        $sinTitulo = $seguimientos->filter(function (SeguimientoTitulacion $s) {
            return trim((string) ($s->tesis?->titulo ?: $s->pti?->titulo ?: '')) === '';
        });

        if ($sinTitulo->isEmpty()) {
            return [];
        }

        $respaldo = [];

        // 1. Compañeros con el mismo grupo_id que ya tengan título en tesis/pti
        $grupoIds = $sinTitulo->pluck('grupo_id')->filter()->unique()->values();
        if ($grupoIds->isNotEmpty()) {
            $companeros = SeguimientoTitulacion::with(['pti:id,seguimiento_id,titulo', 'tesis:id,seguimiento_id,titulo'])
                ->whereIn('grupo_id', $grupoIds)
                ->get(['id', 'grupo_id']);
            $tituloPorGrupo = [];
            foreach ($companeros as $c) {
                $t = trim((string) ($c->tesis?->titulo ?: $c->pti?->titulo ?: ''));
                if ($t !== '' && ! isset($tituloPorGrupo[$c->grupo_id])) {
                    $tituloPorGrupo[$c->grupo_id] = $t;
                }
            }
            foreach ($sinTitulo as $s) {
                if ($s->grupo_id && isset($tituloPorGrupo[$s->grupo_id])) {
                    $respaldo[$s->id] = $tituloPorGrupo[$s->grupo_id];
                }
            }
        }

        // 2. Solicitudes (PTI u otras con título) vinculadas al seguimiento, solicitante o integrante
        $pendientes = $sinTitulo->reject(fn (SeguimientoTitulacion $s) => isset($respaldo[$s->id]));
        if ($pendientes->isNotEmpty()) {
            $segIds = $pendientes->pluck('id')->all();
            $userIds = $pendientes->pluck('user_id')->filter()->unique()->all();
            $dnis = $pendientes->map(fn ($s) => trim((string) ($s->user?->dni ?? '')))->filter()->unique()->all();

            $solicitudes = \App\Models\Titulacion\Solicitud::whereNotNull('titulo')
                ->where('titulo', '!=', '')
                ->where('estado', '!=', 'observada')
                ->where(function ($q) use ($segIds, $userIds, $dnis) {
                    $q->whereIn('seguimiento_id', $segIds)
                        ->orWhereIn('solicitante_id', $userIds);
                    foreach ($dnis as $dni) {
                        $q->orWhere('integrantes', 'like', '%'.$dni.'%');
                    }
                })
                ->orderByRaw("CASE WHEN estado = 'atendida' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->get(['seguimiento_id', 'solicitante_id', 'integrantes', 'titulo']);

            foreach ($pendientes as $s) {
                $dni = trim((string) ($s->user?->dni ?? ''));
                $match = $solicitudes->first(function ($sol) use ($s, $dni) {
                    if ((int) $sol->seguimiento_id === (int) $s->id) {
                        return true;
                    }
                    if ((int) $sol->solicitante_id === (int) $s->user_id) {
                        return true;
                    }
                    foreach ((array) ($sol->integrantes ?? []) as $int) {
                        if (($int['user_id'] ?? null) && (int) $int['user_id'] === (int) $s->user_id) {
                            return true;
                        }
                        if ($dni !== '' && trim((string) ($int['dni'] ?? '')) === $dni) {
                            return true;
                        }
                    }

                    return false;
                });

                if ($match && trim((string) $match->titulo) !== '') {
                    $respaldo[$s->id] = trim((string) $match->titulo);
                }
            }
        }

        return $respaldo;
    }

    /**
     * Construye filas y alertas de validación para la Plantilla 2:
     * Obtención del grado de bachiller, título de licenciado o título de profesor.
     *
     * @param  string|null  $modalidad  'FID' | 'PPD' | null (ambos)
     */
    public function datosPlantilla2(?int $anio = null, ?string $modalidad = null): array
    {
        $seguimientos = SeguimientoTitulacion::with([
            'user.programa',
            'estadoTitulacion',
            'pti.asesor',
            'pti.asesorExterno',
            'tesis.asesor',
            'tesis.asesorExterno',
            'actas',
        ])
            ->where(function ($q) {
                $q->whereHas('user', fn ($uq) => $uq->where('perfil', 'Egresado')
                    ->orWhereHas('ciclo', fn ($cq) => $cq->where('nombre', 'like', 'Egresados%')))
                    ->orWhereIn('estado_titulacion_id', [4, 5, 6, 7])
                    ->orWhereHas('tesis', fn ($tq) => $tq->whereNotNull('fecha_sustentacion')
                        ->orWhereNotNull('fecha_exposicion')
                        ->orWhereNotNull('bachiller_sunedu')
                        ->orWhereNotNull('titulo_sunedu'));
            })
            ->orderByDesc('id')
            ->get();

        if ($anio) {
            $seguimientos = $seguimientos->filter(fn (SeguimientoTitulacion $s) => $this->perteneceAlAnio($s, $anio))->values();
        }

        if ($modalidad) {
            $modUpper = mb_strtoupper($modalidad, 'UTF-8');
            $seguimientos = $seguimientos->filter(function (SeguimientoTitulacion $s) use ($modUpper) {
                return $this->obtenerModalidad($s->user) === $modUpper;
            })->values();
        }

        $filas = [];
        foreach ($seguimientos as $seg) {
            $user = $seg->user;
            if (! $user) {
                continue;
            }

            $pti = $seg->pti;
            $tesis = $seg->tesis;
            [$programa, $otraCarrera] = $this->mapearPrograma($user);
            [$tipoDoc, $numDoc] = $this->mapearDocumento($user->dni);
            [$paterno, $materno] = $this->separarApellidos($user->apellidos);
            [$periodoMaestro, $otroPeriodo] = $this->mapearPeriodoEgreso($seg->periodo_estudios);

            $asesorNombre = trim((string) ($tesis?->asesorNombre() ?: $pti?->asesorNombre() ?: ''));
            $recibioAsesoria = $asesorNombre !== '' ? 'SI' : 'NO';

            $estadoId = (int) $seg->estado_titulacion_id;
            $tieneTitulo = $estadoId === 6
                || $this->textoValido($tesis?->titulo_sunedu)
                || (bool) $tesis?->licenciatura_escuela;
            $tieneBachiller = $estadoId === 4
                || $this->textoValido($tesis?->bachiller_sunedu);

            $obtuvo = ($tieneTitulo || $tieneBachiller) ? 'SI' : 'NO';
            $sustento = ($obtuvo === 'SI'
                || $tesis?->fecha_sustentacion !== null
                || $tesis?->fecha_exposicion !== null
                || $seg->actas->isNotEmpty()
                || in_array($estadoId, [4, 5, 6, 7], true)) ? 'SI' : 'NO';

            $gradoObtenido = null;
            $fechaObtencion = null;
            $estadoRegistro = null;

            if ($obtuvo === 'SI') {
                if ($tieneTitulo) {
                    $gradoObtenido = 'TÍTULO DE LICENCIADO EN EDUCACIÓN';
                    $fechaObtencion = ($tesis?->fecha_titulo_sunedu ?? $tesis?->fecha_licenciatura_escuela)?->format('d/m/Y');
                    $estadoRegistro = $this->esRegistradoSunedu($tesis?->titulo_sunedu)
                        ? 'REGISTRADO EN LA SUNEDU'
                        : 'EN PROCESO DE REGISTRO';
                } else {
                    $gradoObtenido = 'BACHILLER EN EDUCACIÓN';
                    $fechaObtencion = $tesis?->fecha_bachiller_sunedu?->format('d/m/Y');
                    $estadoRegistro = $this->esRegistradoSunedu($tesis?->bachiller_sunedu)
                        ? 'REGISTRADO EN LA SUNEDU'
                        : 'EN PROCESO DE REGISTRO';
                }
            }

            $tipoTrabajo = $tesis?->tipo_trabajo ?: $pti?->tipo_trabajo;
            $tipoTrabajoInferido = false;
            if (blank($tipoTrabajo)) {
                $tipoTrabajo = 'TESIS CUALITATIVA';
                $tipoTrabajoInferido = true;
            }

            $alertas = [];
            if ($numDoc === '') {
                $alertas[] = 'Falta DNI';
            }
            if ($periodoMaestro === null) {
                $alertas[] = 'Falta periodo de egreso';
            }
            if ($obtuvo === 'SI' && $fechaObtencion === null) {
                $alertas[] = 'Falta fecha de diploma';
            }

            $filas[] = [
                'seguimiento_id' => $seg->id,
                'user_id' => $user->id,
                'nombre_completo' => trim($user->apellidos.' '.$user->name),
                'modalidad' => $this->obtenerModalidad($user),
                'tipo_trabajo_guardado' => $tesis?->tipo_trabajo ?: $pti?->tipo_trabajo,
                'tipo_trabajo_inferido' => $tipoTrabajoInferido,
                'alertas' => $alertas,
                'raw' => [
                    'dni' => $numDoc,
                    'periodo_estudios' => $seg->periodo_estudios,
                    'obtuvo' => $obtuvo === 'SI',
                    'fecha_diploma' => ($tieneTitulo
                        ? ($tesis?->fecha_titulo_sunedu ?? $tesis?->fecha_licenciatura_escuela)
                        : $tesis?->fecha_bachiller_sunedu)?->format('Y-m-d'),
                ],
                'celdas' => [
                    'A' => $programa,
                    'B' => $otraCarrera,
                    'C' => $tipoDoc,
                    'D' => $numDoc,
                    'E' => $paterno,
                    'F' => $materno,
                    'G' => mb_strtoupper(trim((string) $user->name), 'UTF-8'),
                    'H' => $periodoMaestro,
                    'I' => $otroPeriodo,
                    'J' => $recibioAsesoria,
                    'K' => $recibioAsesoria === 'SI' ? mb_strtoupper($asesorNombre, 'UTF-8') : null,
                    'L' => $tipoTrabajo,
                    'M' => $sustento,
                    'N' => $obtuvo,
                    'O' => $gradoObtenido,
                    'P' => $fechaObtencion,
                    'Q' => $estadoRegistro,
                ],
            ];
        }

        return $filas;
    }

    /**
     * Construye filas y alertas para la Plantilla 3:
     * Investigaciones publicadas por egresados, bachilleres y/o titulados.
     */
    public function datosPlantilla3(?int $anio = null): array
    {
        if (! Schema::hasTable('titulacion_publicaciones')) {
            return [];
        }

        $publicaciones = Publicacion::with(['seguimiento.user.programa', 'seguimiento.tesis', 'user.programa'])
            ->orderByDesc('id')
            ->get();

        if ($anio) {
            $publicaciones = $publicaciones->filter(function (Publicacion $p) use ($anio) {
                return str_contains((string) $p->fecha_publicacion, (string) $anio);
            })->values();
        }

        $filas = [];
        foreach ($publicaciones as $pub) {
            $user = $pub->seguimiento?->user ?? $pub->user;
            if (! $user) {
                continue;
            }

            [$programa, $otraCarrera] = $this->mapearPrograma($user);
            [$tipoDoc, $numDoc] = $this->mapearDocumento($user->dni);
            [$paterno, $materno] = $this->separarApellidos($user->apellidos);

            $anioEgreso = $pub->anio_egreso;
            if (blank($anioEgreso) && $pub->seguimiento?->periodo_estudios) {
                if (preg_match('/(20\d{2})\s*-\s*I{1,2}\s*$/i', $pub->seguimiento->periodo_estudios, $m)) {
                    $anioEgreso = $m[1];
                }
            }

            $anioDiploma = $pub->anio_diploma;
            if (blank($anioDiploma) && $pub->seguimiento?->tesis) {
                $fechaDip = $pub->seguimiento->tesis->fecha_titulo_sunedu
                    ?? $pub->seguimiento->tesis->fecha_licenciatura_escuela
                    ?? $pub->seguimiento->tesis->fecha_bachiller_sunedu;
                $anioDiploma = $fechaDip?->format('Y');
            }

            $filas[] = [
                'id' => $pub->id,
                'nombre_completo' => trim($user->apellidos.' '.$user->name),
                'alertas' => array_filter([
                    $numDoc === '' ? 'Falta DNI' : null,
                    blank($anioEgreso) ? 'Falta año de egreso' : null,
                ]),
                'celdas' => [
                    'A' => $programa,
                    'B' => $otraCarrera,
                    'C' => $tipoDoc,
                    'D' => $numDoc,
                    'E' => $paterno,
                    'F' => $materno,
                    'G' => mb_strtoupper(trim((string) $user->name), 'UTF-8'),
                    'H' => $anioEgreso,
                    'I' => $anioDiploma,
                    'J' => $pub->titulo,
                    'K' => $pub->tipo_publicacion,
                    'L' => $pub->numero_autores,
                    'M' => $pub->nombre_revista,
                    'N' => $pub->issn_isbn,
                    'O' => $pub->fecha_publicacion,
                    'P' => $pub->doi_url,
                ],
            ];
        }

        return $filas;
    }

    /**
     * Genera el Spreadsheet usando la plantilla oficial de MINEDU y limpia filas previas.
     */
    public function generarExcel(int $numeroPlantilla, ?int $anio = null, ?string $modalidad = null): Spreadsheet
    {
        $ruta = $this->rutaPlantilla($numeroPlantilla);
        $spreadsheet = IOFactory::load($ruta);
        $sheet = $spreadsheet->getSheetByName('01_REGISTRO') ?? $spreadsheet->getActiveSheet();

        $columnasTexto = match ($numeroPlantilla) {
            1 => ['C'],
            2 => ['D'],
            3 => ['D', 'N', 'O'],
            default => [],
        };

        $maxCol = match ($numeroPlantilla) {
            1 => 'S',
            2 => 'Q',
            3 => 'P',
            default => 'S',
        };

        // Limpiar cualquier fila de ejemplo previa en 01_REGISTRO (desde fila 2) sin romper validaciones
        $highestRow = $sheet->getHighestRow();
        for ($r = 2; $r <= $highestRow; $r++) {
            foreach (range('A', $maxCol) as $col) {
                $sheet->getCell($col.$r)->setValue(null);
            }
        }

        $filas = match ($numeroPlantilla) {
            1 => $this->datosPlantilla1($anio, $modalidad),
            2 => $this->datosPlantilla2($anio, $modalidad),
            3 => $this->datosPlantilla3($anio),
        };

        $rowNum = 2;
        foreach ($filas as $fila) {
            foreach ($fila['celdas'] as $col => $valor) {
                if ($valor === null || $valor === '') {
                    continue;
                }
                if (in_array($col, $columnasTexto, true)) {
                    $sheet->setCellValueExplicit($col.$rowNum, (string) $valor, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($col.$rowNum, $valor);
                }
            }
            $rowNum++;
        }

        return $spreadsheet;
    }

    private function perteneceAlAnio(SeguimientoTitulacion $s, int $anio): bool
    {
        $t = $s->tesis;
        $p = $s->pti;

        if ($t) {
            foreach (['fecha_sustentacion', 'fecha_exposicion', 'fecha_bachiller_sunedu', 'fecha_titulo_sunedu', 'fecha_licenciatura_escuela'] as $campo) {
                if ($t->{$campo}?->year === $anio) {
                    return true;
                }
            }
        }

        if ($p?->fecha_pti?->year === $anio) {
            return true;
        }

        if ($s->fecha_inicio?->year === $anio || $s->fecha_fin?->year === $anio) {
            return true;
        }

        if (str_contains((string) $s->periodo_estudios, (string) $anio)) {
            return true;
        }

        return $s->updated_at?->year === $anio;
    }

    private function obtenerModalidad(User $user): string
    {
        $prog = $user->programa;
        if (! $prog) {
            return 'FID';
        }
        $mod = $prog->modalidad instanceof \BackedEnum ? $prog->modalidad->value : (string) $prog->modalidad;

        return mb_strtoupper(trim($mod), 'UTF-8') === 'PPD' ? 'PPD' : 'FID';
    }

    /** @return array{0: string, 1: ?string} */
    private function mapearPrograma(User $user): array
    {
        $prog = $user->programa;
        if (! $prog) {
            return ['OTRA', 'SIN PROGRAMA ASIGNADO'];
        }

        $nivelRaw = $prog->nivel instanceof \BackedEnum ? $prog->nivel->value : (string) $prog->nivel;
        $nivel = mb_strtoupper($nivelRaw, 'UTF-8');
        $eib = (bool) $prog->eib;
        $nombre = mb_strtoupper((string) $prog->nombre, 'UTF-8');

        if ($nivel === 'INICIAL' || str_contains($nombre, 'INICIAL')) {
            return [$eib || str_contains($nombre, 'EIB') ? 'EDUCACIÓN INICIAL INTERCULTURAL BILINGÜE' : 'EDUCACIÓN INICIAL', null];
        }

        if ($nivel === 'PRIMARIA' || str_contains($nombre, 'PRIMARIA')) {
            return [$eib || str_contains($nombre, 'EIB') ? 'EDUCACIÓN PRIMARIA INTERCULTURAL BILINGÜE' : 'EDUCACIÓN PRIMARIA', null];
        }

        return ['OTRA', $nombre];
    }

    /** @return array{0: string, 1: string} */
    private function mapearDocumento(?string $dni): array
    {
        $limpio = preg_replace('/\s+/', '', trim((string) $dni));
        if ($limpio === '') {
            return ['DNI', ''];
        }

        if (ctype_digit($limpio) && strlen($limpio) <= 8) {
            return ['DNI', str_pad($limpio, 8, '0', STR_PAD_LEFT)];
        }

        return ['CARNET DE EXTRANJERÍA', $limpio];
    }

    /**
     * Separa apellidos en Paterno y Materno respetando partículas compuestas (DE LA, DEL, DE, LA, etc.).
     *
     * @return array{0: string, 1: string}
     */
    private function separarApellidos(?string $apellidos): array
    {
        $texto = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $apellidos)), 'UTF-8');
        if ($texto === '') {
            return ['', ''];
        }

        $tokens = explode(' ', $texto);
        if (count($tokens) === 1) {
            return [$tokens[0], ''];
        }
        if (count($tokens) === 2) {
            return [$tokens[0], $tokens[1]];
        }

        $particulas = ['DE', 'DEL', 'LA', 'LAS', 'LOS', 'SAN', 'SANTA', 'MC', 'MAC', 'VAN', 'VON', 'Y'];

        // Construir primer apellido desde el inicio
        $i = 0;
        $paterno = [];
        while ($i < count($tokens) - 1) {
            $paterno[] = $tokens[$i];
            if (! in_array($tokens[$i], $particulas, true)) {
                break;
            }
            $i++;
        }

        $materno = array_slice($tokens, $i + 1);
        if (empty($materno)) {
            $materno = [array_pop($paterno)];
        }

        return [implode(' ', $paterno), implode(' ', $materno)];
    }

    private function normalizarCiclo(?string $nombre): string
    {
        $nombre = mb_strtoupper(trim((string) $nombre), 'UTF-8');
        foreach (['VIII', 'VII', 'IX', 'X'] as $c) {
            if ($nombre === $c || str_contains($nombre, $c)) {
                return $c;
            }
        }

        return 'IX';
    }

    /** @return array{0: ?string, 1: ?string} */
    private function mapearPeriodoEgreso(?string $periodoEstudios): array
    {
        $texto = trim((string) $periodoEstudios);
        if ($texto === '') {
            return [null, null];
        }

        // Extraer el último periodo si viene como "2021-I al 2025-II"
        $partes = preg_split('/\s+al\s+/i', $texto);
        $fin = trim(end($partes));
        $normalizado = mb_strtoupper(preg_replace('/\s*-\s*/', ' ', $fin), 'UTF-8');

        if (in_array($normalizado, self::PERIODOS_MAESTRO, true)) {
            return [$normalizado, null];
        }

        return ['OTRO', $fin];
    }

    private function textoValido(?string $valor): bool
    {
        $v = trim((string) $valor);

        return $v !== '' && $v !== '-';
    }

    private function esRegistradoSunedu(?string $valor): bool
    {
        $v = mb_strtoupper(trim((string) $valor), 'UTF-8');

        return str_contains($v, 'SUNEDU') || str_contains($v, 'REGISTRADO');
    }

    /**
     * Extrae el código de resolución (ej. "RD-111" o "088-2021") cuando en BD viene el nombre del PDF.
     */
    private function extraerNumeroRd(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        // Si ya es un código corto sin ".pdf" (ej. "088-2021" o "RD-111-2026")
        if (! str_contains(mb_strtolower($raw, 'UTF-8'), '.pdf') && mb_strlen($raw, 'UTF-8') <= 25) {
            return $raw;
        }

        if (preg_match('/^(?:RD[-\s]*)?(\d+(?:-\d{4})?)/i', $raw, $m)) {
            return str_starts_with(strtoupper($raw), 'RD') ? 'RD-'.$m[1] : $m[1];
        }

        return trim((string) preg_replace('/\.pdf$/i', '', $raw));
    }

    /**
     * Importa fechas de diploma (columna P) y grado/título desde archivos Excel de Plantilla 2.
     *
     * @param  string[]  $rutasExcel
     * @return array{actualizados: int, sin_cambios: int, no_encontrados: string[]}
     */
    public function importarFechasPlantilla2(array $rutasExcel): array
    {
        $actualizados = 0;
        $sinCambios = 0;
        $noEncontrados = [];

        foreach ($rutasExcel as $ruta) {
            $spreadsheet = IOFactory::load($ruta);
            $sheet = $spreadsheet->getSheetByName('01_REGISTRO') ?? $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            for ($r = 2; $r <= $highestRow; $r++) {
                $dni = trim((string) $sheet->getCell('D'.$r)->getFormattedValue());
                $fecha = $this->parsearFechaCelda($sheet->getCell('P'.$r));
                if ($dni === '' || $fecha === null) {
                    continue;
                }

                $user = User::where('dni', $dni)->first();
                if (! $user && str_starts_with($dni, '0')) {
                    $user = User::where('dni', ltrim($dni, '0'))->first();
                }

                $seg = $user
                    ? SeguimientoTitulacion::with('tesis')->where('user_id', $user->id)->first()
                    : null;

                if (! $seg) {
                    $nom = trim($sheet->getCell('E'.$r)->getFormattedValue().' '.$sheet->getCell('F'.$r)->getFormattedValue().' '.$sheet->getCell('G'.$r)->getFormattedValue());
                    $noEncontrados[] = "{$dni}".($nom !== '' ? " ({$nom})" : '');
                    continue;
                }

                $grado = mb_strtoupper(trim((string) $sheet->getCell('O'.$r)->getFormattedValue()), 'UTF-8');
                $tesis = $seg->tesis ?: \App\Models\Titulacion\Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
                $esTitulo = str_contains($grado, 'TÍTULO')
                    || str_contains($grado, 'TITULO')
                    || str_contains($grado, 'LICENCIADO')
                    || str_contains($grado, 'PROFESOR')
                    || (int) $seg->estado_titulacion_id === 6
                    || filled($tesis->titulo_sunedu)
                    || (bool) $tesis->licenciatura_escuela;

                $campo = $esTitulo ? 'fecha_titulo_sunedu' : 'fecha_bachiller_sunedu';
                $actual = $tesis->{$campo}?->format('Y-m-d');

                $cambio = false;
                if ($actual !== $fecha) {
                    $tesis->update([$campo => $fecha]);
                    $cambio = true;
                }

                if (blank($seg->periodo_estudios)) {
                    $colH = trim((string) $sheet->getCell('H'.$r)->getFormattedValue());
                    $colI = trim((string) $sheet->getCell('I'.$r)->getFormattedValue());
                    $periodo = mb_strtoupper($colH, 'UTF-8') === 'OTRO' ? $colI : $colH;
                    if ($periodo !== '') {
                        $seg->update(['periodo_estudios' => mb_substr($periodo, 0, 30)]);
                        $cambio = true;
                    }
                }

                if ($cambio) {
                    $actualizados++;
                } else {
                    $sinCambios++;
                }
            }
        }

        return [
            'actualizados' => $actualizados,
            'sin_cambios' => $sinCambios,
            'no_encontrados' => array_values(array_unique($noEncontrados)),
        ];
    }

    /**
     * Completa registros faltantes desde la hoja "PPD ARCHIVO GENERAL" del Excel "Datos por completar".
     * Solo rellena campos que estén vacíos en el sistema (no sobrescribe datos existentes).
     *
     * @return array{creados: int, actualizados: int, sin_cambios: int, no_encontrados: string[]}
     */
    public function importarArchivoGeneralPpd(string $rutaExcel): array
    {
        $spreadsheet = IOFactory::load($rutaExcel);
        $sheet = $spreadsheet->getSheetByName('PPD ARCHIVO GENERAL');
        if (! $sheet) {
            foreach ($spreadsheet->getAllSheets() as $s) {
                if (stripos($s->getTitle(), 'PPD') !== false) {
                    $sheet = $s;
                    break;
                }
            }
        }
        if (! $sheet) {
            throw new \InvalidArgumentException('No se encontró la hoja "PPD ARCHIVO GENERAL" en el archivo.');
        }

        $norm = static function (?string $txt): string {
            $t = mb_strtolower(trim((string) $txt), 'UTF-8');
            $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

            return (string) preg_replace('/\s+/', ' ', $t);
        };

        $porNombre = [];
        $porTokens = [];
        foreach (User::all(['id', 'name', 'apellidos']) as $u) {
            $k1 = $norm($u->name.' '.$u->apellidos);
            $k2 = $norm($u->apellidos.' '.$u->name);
            $porNombre[$k1] = $u;
            $porNombre[$k2] = $u;
            $tokens = array_values(array_filter(explode(' ', $k1)));
            sort($tokens);
            $tk = implode(' ', $tokens);
            $porTokens[$tk][] = $u;
        }

        $creados = 0;
        $actualizados = 0;
        $sinCambios = 0;
        $noEncontrados = [];
        $highestRow = $sheet->getHighestRow();

        for ($r = 3; $r <= $highestRow; $r++) {
            $est = trim((string) $sheet->getCell('D'.$r)->getFormattedValue());
            if ($est === '') {
                continue;
            }

            $k = $norm($est);
            $user = $porNombre[$k] ?? null;
            if (! $user) {
                $tokens = array_values(array_filter(explode(' ', $k)));
                sort($tokens);
                $tk = implode(' ', $tokens);
                if (isset($porTokens[$tk]) && count($porTokens[$tk]) === 1) {
                    $user = $porTokens[$tk][0];
                }
            }

            if (! $user) {
                $noEncontrados[] = $est;
                continue;
            }

            $seg = SeguimientoTitulacion::with(['pti', 'tesis'])->where('user_id', $user->id)->first();
            $esNuevo = false;
            if (! $seg) {
                $seg = SeguimientoTitulacion::create([
                    'user_id' => $user->id,
                    'estado_titulacion_id' => 1,
                ]);
                $esNuevo = true;
            }

            $titulo = trim((string) $sheet->getCell('F'.$r)->getFormattedValue());
            $asesorTxt = trim((string) $sheet->getCell('G'.$r)->getFormattedValue());
            $asesorId = $asesorTxt !== '' ? ResolverDocente::resolver($asesorTxt) : null;
            $rdPti = trim((string) $sheet->getCell('H'.$r)->getFormattedValue());
            $linkIti = trim((string) $sheet->getCell('I'.$r)->getFormattedValue());
            $fechaExp = $this->parsearFechaCelda($sheet->getCell('J'.$r));
            $bachiller = trim((string) $sheet->getCell('M'.$r)->getFormattedValue());
            $urlRepoTi = trim((string) $sheet->getCell('N'.$r)->getFormattedValue());
            $fechaSust = $this->parsearFechaCelda($sheet->getCell('S'.$r));
            $linkTesis = trim((string) $sheet->getCell('V'.$r)->getFormattedValue());
            $situacion = mb_strtolower(trim((string) $sheet->getCell('W'.$r)->getFormattedValue()), 'UTF-8');
            $urlRepo = trim((string) $sheet->getCell('X'.$r)->getFormattedValue());
            $licenciado = mb_strtolower(trim((string) $sheet->getCell('Y'.$r)->getFormattedValue()), 'UTF-8');
            $sunedu = mb_strtolower(trim((string) $sheet->getCell('Z'.$r)->getFormattedValue()), 'UTF-8');

            $huboCambio = $esNuevo;

            // Completar PTI solo si hay datos y faltan en BD
            if ($titulo !== '' || $asesorId || $rdPti !== '' || $linkIti !== '') {
                $pti = $seg->pti ?: Pti::firstOrCreate(['seguimiento_id' => $seg->id], ['numero' => 1, 'etapa' => 'bachiller']);
                $ptiUpd = [];
                if (blank($pti->titulo) && $titulo !== '') {
                    $ptiUpd['titulo'] = $titulo;
                }
                if (blank($pti->asesor_id) && $asesorId) {
                    $ptiUpd['asesor_id'] = $asesorId;
                }
                if (blank($pti->rd_pti) && $rdPti !== '') {
                    $ptiUpd['rd_pti'] = $rdPti;
                }
                if (blank($pti->link_iti) && $linkIti !== '') {
                    $ptiUpd['link_iti'] = $linkIti;
                }
                if ($ptiUpd) {
                    $pti->update($ptiUpd);
                    $huboCambio = true;
                }
            }

            // Completar Tesis solo si hay datos y faltan en BD
            $hayDatosTesis = $titulo !== '' || $asesorId || $fechaExp || $bachiller !== '' || $urlRepoTi !== ''
                || $fechaSust || $linkTesis !== '' || $situacion !== '' || $urlRepo !== ''
                || $licenciado === 'aceptado' || str_starts_with($sunedu, 's');

            if ($hayDatosTesis) {
                $tesis = $seg->tesis ?: \App\Models\Titulacion\Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
                $tUpd = [];
                if (blank($tesis->titulo) && $titulo !== '') {
                    $tUpd['titulo'] = $titulo;
                }
                if (blank($tesis->asesor_id) && $asesorId) {
                    $tUpd['asesor_id'] = $asesorId;
                }
                if (! $tesis->fecha_exposicion && $fechaExp) {
                    $tUpd['fecha_exposicion'] = $fechaExp;
                }
                if (blank($tesis->bachiller_sunedu) && $bachiller !== '' && str_contains(mb_strtolower($bachiller, 'UTF-8'), 'aceptado')) {
                    $tUpd['bachiller_sunedu'] = 'Aceptado';
                }
                if (blank($tesis->url_repositorio_ti) && $urlRepoTi !== '') {
                    $tUpd['url_repositorio_ti'] = $urlRepoTi;
                }
                if (! $tesis->fecha_sustentacion && $fechaSust) {
                    $tUpd['fecha_sustentacion'] = $fechaSust;
                }
                if (blank($tesis->link_tesis) && $linkTesis !== '') {
                    $tUpd['link_tesis'] = $linkTesis;
                }
                if (blank($tesis->estado) && $situacion !== '') {
                    $estadoMap = match (true) {
                        str_contains($situacion, 'repositorio') && ! str_contains($situacion, 'pendiente') => 'en_repositorio',
                        str_contains($situacion, 'pendiente') => 'pendiente',
                        str_contains($situacion, 'solicit') => 'no_solicito',
                        default => null,
                    };
                    if ($estadoMap) {
                        $tUpd['estado'] = $estadoMap;
                    }
                }
                if (blank($tesis->url_repositorio) && $urlRepo !== '') {
                    $tUpd['url_repositorio'] = $urlRepo;
                }
                if (! $tesis->licenciatura_escuela && $licenciado === 'aceptado') {
                    $tUpd['licenciatura_escuela'] = true;
                }
                if (blank($tesis->titulo_sunedu) && ($sunedu === 'sí' || $sunedu === 'si')) {
                    $tUpd['titulo_sunedu'] = 'REGISTRADO EN LA SUNEDU';
                }
                if ($tUpd) {
                    $tesis->update($tUpd);
                    $huboCambio = true;
                }
            }

            // Ajustar estado del seguimiento solo si está por debajo del hito alcanzado
            $seg->refresh()->load(['pti', 'tesis']);
            $nuevoEstado = (int) $seg->estado_titulacion_id;
            if ($seg->tesis?->licenciatura_escuela || filled($seg->tesis?->titulo_sunedu)) {
                $nuevoEstado = max($nuevoEstado, 6);
            } elseif (filled($seg->tesis?->bachiller_sunedu)) {
                $nuevoEstado = max($nuevoEstado, 4);
            } elseif ($seg->tesis?->fecha_exposicion && $nuevoEstado < 4) {
                $nuevoEstado = 7;
            } elseif (filled($seg->pti?->rd_pti) && $nuevoEstado < 3) {
                $nuevoEstado = 3;
            }
            if ($nuevoEstado !== (int) $seg->estado_titulacion_id) {
                $seg->update(['estado_titulacion_id' => $nuevoEstado]);
                $huboCambio = true;
            }

            if ($esNuevo) {
                $creados++;
            } elseif ($huboCambio) {
                $actualizados++;
            } else {
                $sinCambios++;
            }
        }

        return [
            'creados' => $creados,
            'actualizados' => $actualizados,
            'sin_cambios' => $sinCambios,
            'no_encontrados' => array_values(array_unique($noEncontrados)),
        ];
    }

    private function parsearFechaCelda(\PhpOffice\PhpSpreadsheet\Cell\Cell $cell): ?string
    {
        $raw = $cell->getValue();
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }
        if (is_numeric($raw)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
        $txt = trim((string) $cell->getFormattedValue());
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $txt, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }
        try {
            return Carbon::parse($txt)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
