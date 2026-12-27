<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\Asesor;
use App\Models\Titulacion\Pti;
use App\Models\Titulacion\Publicacion;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Tesis;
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
            ->where(fn ($q) => $q->where('es_procan', false)->orWhereNull('es_procan'))
            ->where(function ($q) {
                $q->whereHas('pti', fn ($pq) => $pq->whereNotNull('rd_pti')->where('rd_pti', '!=', ''))
                    ->orWhereHas('resoluciones', fn ($rq) => $rq->where('tipo', 'PTI')->whereNotNull('numero_rd')->where('numero_rd', '!=', ''));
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

            $fechaAprobacion = $pti?->fecha_pti ?? $rdPtiModel?->fecha ?? $seg->fecha_inicio;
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
                $q->where(function ($reg) {
                    $reg->where(fn ($p) => $p->where('es_procan', false)->orWhereNull('es_procan'))
                        ->where(function ($r) {
                            $r->whereIn('estado_titulacion_id', [4, 5, 6, 7])
                                ->orWhereHas('tesis', fn ($tq) => $tq->whereNotNull('fecha_sustentacion')
                                    ->orWhereNotNull('bachiller_sunedu')
                                    ->orWhereNotNull('titulo_sunedu')
                                    ->orWhere('licenciatura_escuela', true));
                        });
                })->orWhere(function ($pro) {
                    $pro->where('es_procan', true)
                        ->where(function ($p) {
                            $p->whereIn('estado_titulacion_id', [5, 6])
                                ->orWhereHas('tesis', fn ($tq) => $tq->whereNotNull('rd_tesis')
                                    ->orWhereNotNull('titulo_sunedu')
                                    ->orWhere('licenciatura_escuela', true));
                        });
                });
            })
            ->where(function ($q) {
                $q->whereHas('user', fn ($uq) => $uq->where('perfil', 'Egresado')
                    ->orWhereHas('ciclo', fn ($cq) => $cq->where('nombre', 'like', 'Egresados%')))
                    ->orWhere('es_procan', true)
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

            $esProcan = (bool) $seg->es_procan;
            $estadoId = (int) $seg->estado_titulacion_id;
            $tieneTitulo = $estadoId === 6
                || $this->textoValido($tesis?->titulo_sunedu)
                || (bool) $tesis?->licenciatura_escuela;
            // PROCAN obtuvo el Bachiller en otra institución: no se reporta como Bachiller nuestro,
            // solo toma en cuenta su proceso de Licenciatura.
            // Para alumnos regulares (FID y PPD), si ya realizó Licenciatura también debe figurar su Bachiller.
            $tieneBachiller = ! $esProcan && (
                $tieneTitulo
                || $estadoId === 4
                || $this->textoValido($tesis?->bachiller_sunedu)
            );

            $tipoTrabajo = $tesis?->tipo_trabajo ?: $pti?->tipo_trabajo;
            $tipoTrabajoInferido = false;
            if (blank($tipoTrabajo)) {
                $tipoTrabajo = 'TESIS CUALITATIVA';
                $tipoTrabajoInferido = true;
            }

            $gradosAExportar = [];
            if ($tieneTitulo) {
                $gradosAExportar[] = 'titulo';
            }
            if ($tieneBachiller) {
                $gradosAExportar[] = 'bachiller';
            }
            if ($gradosAExportar === []) {
                $gradosAExportar[] = null;
            }

            foreach ($gradosAExportar as $tipoDiploma) {
                $obtuvo = $tipoDiploma !== null ? 'SI' : 'NO';
                $sustento = $obtuvo === 'SI'
                    ? 'SI'
                    : ($esProcan
                        ? (($tesis?->fecha_sustentacion !== null
                            || $seg->actas->where('tipo', 'tesis')->isNotEmpty()
                            || $estadoId === 5) ? 'SI' : 'NO')
                        : (($tesis?->fecha_sustentacion !== null
                            || $tesis?->fecha_exposicion !== null
                            || $seg->actas->isNotEmpty()
                            || in_array($estadoId, [4, 5, 6, 7], true)) ? 'SI' : 'NO'));

                $gradoObtenido = null;
                $fechaCarbon = null;
                $estadoRegistro = null;

                if ($tipoDiploma === 'titulo') {
                    $gradoObtenido = 'TÍTULO DE LICENCIADO EN EDUCACIÓN';
                    $fechaCarbon = $tesis?->fecha_titulo_sunedu ?? $tesis?->fecha_licenciatura_escuela;
                    $estadoRegistro = $this->esRegistradoSunedu($tesis?->titulo_sunedu)
                        ? 'REGISTRADO EN LA SUNEDU'
                        : 'EN PROCESO DE REGISTRO';
                } elseif ($tipoDiploma === 'bachiller') {
                    $gradoObtenido = 'BACHILLER EN EDUCACIÓN';
                    $fechaCarbon = $tesis?->fecha_bachiller_sunedu;
                    $estadoRegistro = $this->esRegistradoSunedu($tesis?->bachiller_sunedu)
                        ? 'REGISTRADO EN LA SUNEDU'
                        : 'EN PROCESO DE REGISTRO';
                }

                $fechaObtencion = $fechaCarbon?->format('d/m/Y');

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
                    'es_procan' => $esProcan,
                    'retirado' => $user->perfil === 'Retirado',
                    'tipo_trabajo_guardado' => $tesis?->tipo_trabajo ?: $pti?->tipo_trabajo,
                    'tipo_trabajo_inferido' => $tipoTrabajoInferido,
                    'alertas' => $alertas,
                    'raw' => [
                        'dni' => $numDoc,
                        'periodo_estudios' => $seg->periodo_estudios,
                        'obtuvo' => $obtuvo === 'SI',
                        'tipo_diploma' => $tipoDiploma,
                        'fecha_diploma' => $fechaCarbon?->format('Y-m-d'),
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
        if ($highestRow >= 2) {
            $sheet->getStyle("A2:{$maxCol}{$highestRow}")->getFont()->getColor()->setRGB('000000');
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
    /**
     * Completa registros faltantes desde el libro "Archivo Investigaciones.xlsx"
     * (hojas PPD ARCHIVO GENERAL, FID ARCHIVO GENERAL, Prom* y Relación de asesores).
     * Solo rellena campos vacíos sin sobrescribir datos ya registrados en BD.
     *
     * @return array{creados: int, actualizados: int, sin_cambios: int, no_encontrados: string[], campos: array<string, int>}
     */
    public function importarArchivoGeneralPpd(string $rutaExcel): array
    {
        return $this->importarArchivoInvestigaciones($rutaExcel);
    }

    /**
     * Sincroniza datos faltantes para MINEDU y el proceso de titulación desde todas las hojas
     * relevantes de "Archivo Investigaciones.xlsx" (o equivalentes).
     *
     * @return array{creados: int, actualizados: int, sin_cambios: int, no_encontrados: string[], campos: array<string, int>}
     */
    public function importarArchivoInvestigaciones(string $rutaExcel): array
    {
        $spreadsheet = IOFactory::load($rutaExcel);

        $indiceUsuarios = $this->construirIndiceUsuarios();
        $indiceAsesoresExternos = $this->construirIndiceAsesoresExternos();

        $resumen = [
            'creados' => [],
            'actualizados' => [],
            'sin_cambios' => [],
            'no_encontrados' => [],
            'campos' => [],
        ];

        $hojaPpd = $spreadsheet->getSheetByName('PPD ARCHIVO GENERAL');
        if (! $hojaPpd) {
            foreach ($spreadsheet->getAllSheets() as $s) {
                if (stripos($s->getTitle(), 'PPD') !== false) {
                    $hojaPpd = $s;
                    break;
                }
            }
        }
        if ($hojaPpd) {
            $this->procesarHojaArchivoGeneral($hojaPpd, 'PPD', $indiceUsuarios, $indiceAsesoresExternos, $resumen);
        }

        $hojaFid = $spreadsheet->getSheetByName('FID ARCHIVO GENERAL');
        if ($hojaFid) {
            $this->procesarHojaArchivoGeneral($hojaFid, 'FID', $indiceUsuarios, $indiceAsesoresExternos, $resumen);
        }

        if (! $hojaPpd && ! $hojaFid) {
            if ($spreadsheet->getSheetByName('EXPO-SUST') || $spreadsheet->getSheetByName('EXP (FID)')) {
                $cuadro = $this->importarCuadroExposiciones($rutaExcel);

                return [
                    'creados' => 0,
                    'actualizados' => $cuadro['actualizados'],
                    'sin_cambios' => $cuadro['sin_cambios'],
                    'no_encontrados' => [],
                    'campos' => $cuadro['campos'],
                ];
            }

            throw new \InvalidArgumentException('No se encontró la hoja "PPD ARCHIVO GENERAL", "FID ARCHIVO GENERAL" ni "EXPO-SUST" en el archivo.');
        }

        $promociones = [
            'Prom2020-Egre2025' => '2020-I al 2025-I',
            'Prom2019-Egr2024' => '2019-I al 2024-I',
            'Prom 2018-Egr2023' => '2018-I al 2023-II',
            'Prom 2017 I-Egres2022' => '2017-I al 2022-II',
            'Prom 2016 - Egr 2021' => '2016-I al 2021-II',
        ];
        foreach ($promociones as $nombreHoja => $periodoDefault) {
            if ($hojaProm = $spreadsheet->getSheetByName($nombreHoja)) {
                $this->procesarHojaPromocion($hojaProm, $periodoDefault, $indiceUsuarios, $resumen);
            }
        }

        if ($hojaRel1 = $spreadsheet->getSheetByName('Relación de asesores')) {
            $this->procesarHojaRelacionAsesoresBloques($hojaRel1, $indiceUsuarios, $indiceAsesoresExternos, $resumen);
        }
        if ($hojaRel2 = $spreadsheet->getSheetByName('Relación Asesores')) {
            $this->procesarHojaRelacionAsesoresTabla($hojaRel2, $indiceUsuarios, $indiceAsesoresExternos, $resumen);
        }

        $creadosCount = count($resumen['creados']);
        $actualizadosSet = array_diff_key($resumen['actualizados'], $resumen['creados']);
        $sinCambiosSet = array_diff_key($resumen['sin_cambios'], $resumen['creados'], $actualizadosSet);

        return [
            'creados' => $creadosCount,
            'actualizados' => count($actualizadosSet),
            'sin_cambios' => count($sinCambiosSet),
            'no_encontrados' => array_values(array_unique($resumen['no_encontrados'])),
            'campos' => $resumen['campos'],
        ];
    }

    private function procesarHojaArchivoGeneral(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $modalidad,
        array $indiceUsuarios,
        array $indiceAsesoresExternos,
        array &$resumen
    ): void {
        $esPpd = $modalidad === 'PPD';
        $highestRow = $sheet->getHighestDataRow();
        $maxCol = $esPpd ? 'Z' : 'AC';
        $rows = $sheet->rangeToArray("A3:{$maxCol}{$highestRow}", null, true, false);

        foreach ($rows as $idx => $row) {
            $r = $idx + 3;
            $estRaw = trim((string) ($esPpd ? ($row[3] ?? '') : ($row[4] ?? '')));
            if ($estRaw === '' || mb_strtolower($estRaw, 'UTF-8') === 'estudiante') {
                continue;
            }

            $nombres = $this->dividirNombresEstudiantes($estRaw);
            $segsEnFila = [];

            foreach ($nombres as $nombreEst) {
                $user = $this->buscarUsuarioPorNombre($nombreEst, $indiceUsuarios);
                if (! $user) {
                    $resumen['no_encontrados'][] = $nombreEst;
                    continue;
                }

                $anioIngreso = trim((string) ($esPpd ? ($row[0] ?? '') : ($row[1] ?? '')));
                $periodo = $this->mapearPeriodoPorIngreso($anioIngreso, $modalidad);
                $tituloTi = trim((string) ($esPpd ? ($row[5] ?? '') : ($row[6] ?? '')));
                $tituloTesis = trim((string) ($esPpd ? ($row[5] ?? '') : ($row[8] ?? '')));
                if ($tituloTesis === '' && $tituloTi !== '') {
                    $tituloTesis = $tituloTi;
                }
                if ($tituloTi === '' && $tituloTesis !== '') {
                    $tituloTi = $tituloTesis;
                }

                $situacionCol = trim((string) ($esPpd ? ($row[2] ?? '') : ($row[3] ?? '')));
                $datos = [
                    'telefono' => $this->limpiarTelefono((string) ($esPpd ? ($row[4] ?? '') : ($row[5] ?? ''))),
                    'periodo_estudios' => $periodo,
                    'es_retirado' => str_contains(mb_strtolower($situacionCol, 'UTF-8'), 'retirad'),
                    'titulo_pti' => $tituloTi,
                    'titulo_tesis' => $tituloTesis,
                    'asesor_txt' => trim((string) ($esPpd ? ($row[6] ?? '') : ($row[7] ?? ''))),
                    'rd_pti' => trim((string) ($esPpd ? ($row[7] ?? '') : ($row[10] ?? ''))),
                    'link_iti' => trim((string) ($esPpd ? ($row[8] ?? '') : ($row[11] ?? ''))),
                    'fecha_exp' => $this->parsearFechaCelda($sheet->getCell(($esPpd ? 'J' : 'M').$r)),
                    'bachiller' => trim((string) ($esPpd ? ($row[12] ?? '') : ($row[14] ?? ''))),
                    'url_repo_ti' => trim((string) ($esPpd ? ($row[13] ?? '') : ($row[15] ?? ''))),
                    'link_d1' => trim((string) ($esPpd ? ($row[15] ?? '') : ($row[18] ?? ''))),
                    'link_d2' => trim((string) ($esPpd ? ($row[17] ?? '') : ($row[20] ?? ''))),
                    'fecha_sust' => $this->parsearFechaCelda($sheet->getCell(($esPpd ? 'S' : 'V').$r)),
                    'link_tesis' => trim((string) ($esPpd ? ($row[21] ?? '') : ($row[24] ?? ''))),
                    'situacion' => mb_strtolower(trim((string) ($esPpd ? ($row[22] ?? '') : ($row[25] ?? ''))), 'UTF-8'),
                    'url_repo' => trim((string) ($esPpd ? ($row[23] ?? '') : ($row[26] ?? ''))),
                    'licenciado' => mb_strtolower(trim((string) ($esPpd ? ($row[24] ?? '') : ($row[27] ?? ''))), 'UTF-8'),
                    'sunedu_txt' => mb_strtolower(trim((string) ($esPpd ? ($row[25] ?? '') : '')), 'UTF-8'),
                    'fecha_sunedu' => $esPpd ? null : $this->parsearFechaCelda($sheet->getCell('AC'.$r)),
                ];

                $seg = $this->aplicarDatosFilaTitulacion($user, $datos, $indiceAsesoresExternos, $resumen);
                if ($seg) {
                    $segsEnFila[] = $seg;
                }
            }

            if (count($segsEnFila) > 1) {
                $this->asegurarGrupoCompartido($segsEnFila, $resumen);
            }
        }
    }

    private function procesarHojaPromocion(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $periodoDefault,
        array $indiceUsuarios,
        array &$resumen
    ): void {
        $highestRow = $sheet->getHighestDataRow();
        $rows = $sheet->rangeToArray("A3:J{$highestRow}", null, true, false);

        foreach ($rows as $row) {
            $estRaw = trim((string) ($row[4] ?? ''));
            if ($estRaw === '' || mb_strtolower($estRaw, 'UTF-8') === 'estudiante') {
                continue;
            }

            foreach ($this->dividirNombresEstudiantes($estRaw) as $nombreEst) {
                $user = $this->buscarUsuarioPorNombre($nombreEst, $indiceUsuarios);
                if (! $user) {
                    continue;
                }

                $datos = [
                    'periodo_estudios' => $periodoDefault,
                    'bachiller' => trim((string) ($row[5] ?? '')),
                    'situacion' => mb_strtolower(trim((string) ($row[6] ?? '')), 'UTF-8'),
                    'url_repo' => trim((string) ($row[7] ?? '')),
                    'licenciado' => mb_strtolower(trim((string) ($row[8] ?? '')), 'UTF-8'),
                    'sunedu_txt' => mb_strtolower(trim((string) ($row[9] ?? '')), 'UTF-8'),
                ];
                $this->aplicarDatosFilaTitulacion($user, $datos, [], $resumen);
            }
        }
    }

    private function procesarHojaRelacionAsesoresBloques(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        array $indiceUsuarios,
        array $indiceAsesoresExternos,
        array &$resumen
    ): void {
        $highestRow = $sheet->getHighestDataRow();
        $rows = $sheet->rangeToArray("A1:B{$highestRow}", null, true, false);
        $asesorActual = '';

        foreach ($rows as $row) {
            $colA = trim((string) ($row[0] ?? ''));
            $colB = trim((string) ($row[1] ?? ''));
            if (preg_match('/^Asesor(?:a)?\s*:\s*(.+)$/iu', $colA, $m)) {
                $asesorActual = trim($m[1]);
                continue;
            }
            if ($asesorActual === '' || $colB === '' || stripos($colB, 'Nombre de estudiantes') !== false) {
                continue;
            }
            foreach ($this->dividirNombresEstudiantes($colB) as $nombreEst) {
                $user = $this->buscarUsuarioPorNombre($nombreEst, $indiceUsuarios);
                if ($user) {
                    $this->aplicarDatosFilaTitulacion($user, ['asesor_txt' => $asesorActual], $indiceAsesoresExternos, $resumen);
                }
            }
        }
    }

    private function procesarHojaRelacionAsesoresTabla(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        array $indiceUsuarios,
        array $indiceAsesoresExternos,
        array &$resumen
    ): void {
        $highestRow = $sheet->getHighestDataRow();
        $rows = $sheet->rangeToArray("B2:D{$highestRow}", null, true, false);

        foreach ($rows as $row) {
            $asesorTxt = trim((string) ($row[0] ?? ''));
            $estRaw = trim((string) ($row[2] ?? ''));
            if ($asesorTxt === '' || $estRaw === '') {
                continue;
            }
            foreach ($this->dividirNombresEstudiantes($estRaw) as $nombreEst) {
                $user = $this->buscarUsuarioPorNombre($nombreEst, $indiceUsuarios);
                if ($user) {
                    $this->aplicarDatosFilaTitulacion($user, ['asesor_txt' => $asesorTxt], $indiceAsesoresExternos, $resumen);
                }
            }
        }
    }

    private function aplicarDatosFilaTitulacion(
        User $user,
        array $datos,
        array $indiceAsesoresExternos,
        array &$resumen
    ): ?SeguimientoTitulacion {
        $contar = static function (string $campo) use (&$resumen): void {
            $resumen['campos'][$campo] = ($resumen['campos'][$campo] ?? 0) + 1;
        };

        $huboCambio = false;

        if (! empty($datos['telefono']) && blank($user->telefono)) {
            $user->update(['telefono' => $datos['telefono']]);
            $huboCambio = true;
            $contar('telefono');
        }

        $seg = SeguimientoTitulacion::with(['pti', 'tesis'])->where('user_id', $user->id)->first();
        $esNuevo = false;
        if (! $seg) {
            $seg = SeguimientoTitulacion::create([
                'user_id' => $user->id,
                'estado_titulacion_id' => 1,
            ]);
            $esNuevo = true;
            $resumen['creados'][$seg->id] = true;
        }

        if (! empty($datos['es_retirado']) && ! $seg->tesis?->licenciatura_escuela && blank($seg->tesis?->bachiller_sunedu) && blank($seg->tesis?->titulo_sunedu)) {
            $userUpd = [];
            if ($user->perfil !== 'Retirado') {
                $userUpd['perfil'] = 'Retirado';
            }
            if ($user->condicion === 'Egresado') {
                $userUpd['condicion'] = 'Regular';
            }
            if ($userUpd) {
                $user->update($userUpd);
                $huboCambio = true;
                $contar('retirado');
            }
            if (blank($seg->observaciones)) {
                $seg->update(['observaciones' => 'Retirado(a) según Archivo Investigaciones']);
                $huboCambio = true;
            }
        }

        if (! empty($datos['periodo_estudios']) && blank($seg->periodo_estudios)) {
            $seg->update(['periodo_estudios' => $datos['periodo_estudios']]);
            $huboCambio = true;
            $contar('periodo_estudios');
        }

        [$asesorId, $asesorExternoId] = ! empty($datos['asesor_txt'])
            ? $this->resolverAsesorCompleto($datos['asesor_txt'], $indiceAsesoresExternos)
            : [null, null];

        $tituloPti = $datos['titulo_pti'] ?? '';
        $rdPti = $datos['rd_pti'] ?? '';
        $linkIti = $datos['link_iti'] ?? '';

        if ($tituloPti !== '' || $asesorId || $asesorExternoId || $rdPti !== '' || $linkIti !== '') {
            $pti = $seg->pti ?: Pti::firstOrCreate(['seguimiento_id' => $seg->id], ['numero' => 1, 'etapa' => 'bachiller']);
            $ptiUpd = [];
            if (blank($pti->titulo) && $tituloPti !== '') {
                $ptiUpd['titulo'] = $tituloPti;
                $contar('pti_titulo');
            }
            if (blank($pti->asesor_id) && blank($pti->asesor_externo_id)) {
                if ($asesorId) {
                    $ptiUpd['asesor_id'] = $asesorId;
                    $contar('pti_asesor');
                } elseif ($asesorExternoId) {
                    $ptiUpd['asesor_externo_id'] = $asesorExternoId;
                    $contar('pti_asesor');
                }
            }
            if (blank($pti->rd_pti) && $rdPti !== '') {
                $ptiUpd['rd_pti'] = $rdPti;
                $contar('rd_pti');
            }
            if (blank($pti->link_iti) && $linkIti !== '') {
                $ptiUpd['link_iti'] = $linkIti;
                $contar('link_iti');
            }
            if ($ptiUpd) {
                $pti->update($ptiUpd);
                $huboCambio = true;
            }
        }

        $tituloTesis = $datos['titulo_tesis'] ?? '';
        $fechaExp = $datos['fecha_exp'] ?? null;
        $bachiller = $datos['bachiller'] ?? '';
        $urlRepoTi = $datos['url_repo_ti'] ?? '';
        $linkD1 = $datos['link_d1'] ?? '';
        $linkD2 = $datos['link_d2'] ?? '';
        $fechaSust = $datos['fecha_sust'] ?? null;
        $linkTesis = $datos['link_tesis'] ?? '';
        $situacion = $datos['situacion'] ?? '';
        $urlRepo = $datos['url_repo'] ?? '';
        $licenciado = $datos['licenciado'] ?? '';
        $suneduTxt = $datos['sunedu_txt'] ?? '';
        $fechaSunedu = $datos['fecha_sunedu'] ?? null;

        $hayDatosTesis = $tituloTesis !== '' || $asesorId || $asesorExternoId || $fechaExp
            || $bachiller !== '' || $urlRepoTi !== '' || $linkD1 !== '' || $linkD2 !== ''
            || $fechaSust || $linkTesis !== '' || $situacion !== '' || $urlRepo !== ''
            || $licenciado === 'aceptado' || str_starts_with($suneduTxt, 's') || $fechaSunedu;

        if ($hayDatosTesis) {
            $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
            $tUpd = [];
            if (blank($tesis->titulo) && $tituloTesis !== '') {
                $tUpd['titulo'] = $tituloTesis;
                $contar('tesis_titulo');
            }
            if (blank($tesis->asesor_id) && blank($tesis->asesor_externo_id)) {
                if ($asesorId) {
                    $tUpd['asesor_id'] = $asesorId;
                    $contar('tesis_asesor');
                } elseif ($asesorExternoId) {
                    $tUpd['asesor_externo_id'] = $asesorExternoId;
                    $contar('tesis_asesor');
                }
            }
            if (! $tesis->fecha_exposicion && $fechaExp) {
                $tUpd['fecha_exposicion'] = $fechaExp;
                $contar('fecha_exposicion');
            }
            if (blank($tesis->bachiller_sunedu) && $bachiller !== '' && str_contains(mb_strtolower($bachiller, 'UTF-8'), 'aceptado')) {
                $tUpd['bachiller_sunedu'] = 'Aceptado';
                $contar('bachiller_sunedu');
            }
            if (blank($tesis->url_repositorio_ti) && $this->esUrlValida($urlRepoTi)) {
                $tUpd['url_repositorio_ti'] = $urlRepoTi;
                $contar('url_repositorio_ti');
            }
            $enlacesDict = array_values(array_filter([$linkD1, $linkD2], fn ($u) => $this->esUrlValida($u)));
            if (empty($tesis->enlaces_dictamen) && ! empty($enlacesDict)) {
                $tUpd['enlaces_dictamen'] = $enlacesDict;
                $contar('enlaces_dictamen');
            }
            if (! $tesis->fecha_sustentacion && $fechaSust) {
                $tUpd['fecha_sustentacion'] = $fechaSust;
                $contar('fecha_sustentacion');
            }
            if (blank($tesis->link_tesis) && $this->esUrlValida($linkTesis)) {
                $tUpd['link_tesis'] = $linkTesis;
                $contar('link_tesis');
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
                    $contar('tesis_estado');
                }
            }
            if (blank($tesis->url_repositorio) && $urlRepo !== '' && mb_strtolower($urlRepo, 'UTF-8') !== 'ok') {
                $tUpd['url_repositorio'] = $urlRepo;
                $contar('url_repositorio');
            }
            if (! $tesis->licenciatura_escuela && $licenciado === 'aceptado') {
                $tUpd['licenciatura_escuela'] = true;
                $contar('licenciatura_escuela');
            }
            if (blank($tesis->titulo_sunedu) && (str_starts_with($suneduTxt, 's') || $fechaSunedu)) {
                $tUpd['titulo_sunedu'] = 'REGISTRADO EN LA SUNEDU';
                $contar('titulo_sunedu');
            }
            if (! $tesis->fecha_titulo_sunedu && $fechaSunedu) {
                $tUpd['fecha_titulo_sunedu'] = $fechaSunedu;
                $contar('fecha_titulo_sunedu');
            }
            if ($tUpd) {
                $tesis->update($tUpd);
                $huboCambio = true;
            }
        }

        $seg->refresh()->load(['pti', 'tesis', 'actas', 'resoluciones']);
        $estadoAnterior = (int) $seg->estado_titulacion_id;
        $seg->recalcularEstado();
        if ((int) $seg->estado_titulacion_id !== $estadoAnterior) {
            $huboCambio = true;
            $contar('estado_titulacion_id');
        }

        if (! $esNuevo) {
            if ($huboCambio) {
                $resumen['actualizados'][$seg->id] = true;
            } else {
                $resumen['sin_cambios'][$seg->id] = true;
            }
        }

        return $seg;
    }

    /** @param SeguimientoTitulacion[] $seguimientos */
    private function asegurarGrupoCompartido(array $seguimientos, array &$resumen): void
    {
        $grupoId = collect($seguimientos)->pluck('grupo_id')->filter()->first();
        if (! $grupoId) {
            $grupoId = ((int) SeguimientoTitulacion::max('grupo_id')) + 1;
        }
        foreach ($seguimientos as $seg) {
            if (! $seg->grupo_id) {
                $seg->update(['grupo_id' => $grupoId]);
                $resumen['actualizados'][$seg->id] = true;
                $resumen['campos']['grupo_id'] = ($resumen['campos']['grupo_id'] ?? 0) + 1;
            }
        }
    }

    private function construirIndiceUsuarios(): array
    {
        $indice = [];
        foreach (User::all(['id', 'name', 'apellidos', 'telefono']) as $u) {
            $tokens = array_values(array_filter(
                explode(' ', $this->normalizarTexto($u->apellidos.' '.$u->name)),
                static fn ($x) => strlen($x) > 1
            ));
            $indice[] = ['user' => $u, 'tokens' => $tokens];
        }

        return $indice;
    }

    private function construirIndiceAsesoresExternos(): array
    {
        $indice = [];
        foreach (Asesor::all(['id', 'nombres', 'apellidos']) as $a) {
            $tokens = array_values(array_filter(
                explode(' ', $this->normalizarTexto($a->nombres.' '.$a->apellidos)),
                static fn ($x) => strlen($x) > 1
            ));
            $indice[] = ['id' => $a->id, 'tokens' => $tokens];
        }

        return $indice;
    }

    private function buscarUsuarioPorNombre(string $nombre, array $indiceUsuarios): ?User
    {
        $buscados = array_values(array_filter(
            explode(' ', $this->normalizarTexto($nombre)),
            static fn ($x) => strlen($x) > 1
        ));
        if (count($buscados) < 2) {
            return null;
        }

        $mejorPuntaje = 0;
        $ganadores = [];
        foreach ($indiceUsuarios as $item) {
            $comunes = $this->contarTokensSimilares($buscados, $item['tokens']);
            $minLen = min(count($buscados), count($item['tokens']));
            if ($comunes >= 3 || ($comunes === 2 && count($buscados) === 2 && $comunes === $minLen)) {
                if ($comunes > $mejorPuntaje) {
                    $mejorPuntaje = $comunes;
                    $ganadores = [$item['user']];
                } elseif ($comunes === $mejorPuntaje) {
                    $ganadores[] = $item['user'];
                }
            }
        }

        return count($ganadores) === 1 ? $ganadores[0] : null;
    }

    /** @return array{0: ?int, 1: ?int} */
    private function resolverAsesorCompleto(string $asesorTxt, array $indiceAsesoresExternos): array
    {
        $docId = ResolverDocente::resolver($asesorTxt);
        if ($docId) {
            return [$docId, null];
        }

        if (empty($indiceAsesoresExternos)) {
            return [null, null];
        }

        $primero = preg_split('#\s*[/\n]\s*|\s+-\s+|\s+y\s+|\s*co-?asesora?\s*:#iu', trim($asesorTxt))[0] ?? '';
        $buscados = array_values(array_filter(
            explode(' ', $this->normalizarTexto($primero)),
            static fn ($x) => strlen($x) > 1
        ));
        if (count($buscados) < 2) {
            return [null, null];
        }

        $mejor = 0;
        $ganadores = [];
        foreach ($indiceAsesoresExternos as $item) {
            $comunes = $this->contarTokensSimilares($buscados, $item['tokens']);
            $cubre = $comunes === count($buscados) || $comunes === count($item['tokens']);
            if ($comunes >= 3 || ($comunes >= 2 && $cubre)) {
                if ($comunes > $mejor) {
                    $mejor = $comunes;
                    $ganadores = [$item['id']];
                } elseif ($comunes === $mejor) {
                    $ganadores[] = $item['id'];
                }
            }
        }

        return count($ganadores) === 1 ? [null, $ganadores[0]] : [null, null];
    }

    private function contarTokensSimilares(array $buscados, array $candidatos): int
    {
        $comunes = 0;
        $disponibles = $candidatos;
        foreach ($buscados as $b) {
            foreach ($disponibles as $i => $c) {
                if ($b === $c || (strlen($b) >= 4 && strlen($c) >= 4 && levenshtein($b, $c) <= 1)) {
                    $comunes++;
                    unset($disponibles[$i]);
                    break;
                }
            }
        }

        return $comunes;
    }

    /** @return string[] */
    private function dividirNombresEstudiantes(string $raw): array
    {
        $limpio = trim((string) preg_replace('/\s+/', ' ', $raw));
        if ($limpio === '') {
            return [];
        }

        $partes = preg_split('/\s+(?:y|e)\s+|\s*\/\s*/iu', $limpio) ?: [];
        $resultado = [];
        foreach ($partes as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            if (str_contains($p, ',')) {
                $sub = array_map('trim', explode(',', $p));
                $todosMulti = count($sub) > 1 && collect($sub)->every(fn ($s) => str_word_count($s) >= 3);
                if ($todosMulti) {
                    foreach ($sub as $s) {
                        $resultado[] = $s;
                    }
                    continue;
                }
            }
            $resultado[] = $p;
        }

        return $resultado;
    }

    private function normalizarTexto(?string $txt): string
    {
        $t = mb_strtolower(trim((string) $txt), 'UTF-8');
        $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', '¡' => 'i']);
        $t = (string) preg_replace('/[^a-z0-9 ]+/u', ' ', $t);

        return trim((string) preg_replace('/\s+/', ' ', $t));
    }

    private function mapearPeriodoPorIngreso(string $anioIngreso, string $modalidad): ?string
    {
        $limpio = trim($anioIngreso);
        if ($limpio === '') {
            return null;
        }

        if ($modalidad === 'PPD' && preg_match('/^(20\d{2})/', $limpio, $m)) {
            return (string) ((int) $m[1] + 1);
        }

        return match (true) {
            str_starts_with($limpio, '2016') => '2016-I al 2021-II',
            str_starts_with($limpio, '2017') => '2017-I al 2022-II',
            str_starts_with($limpio, '2018') => '2018-I al 2023-II',
            str_starts_with($limpio, '2019') => '2019-I al 2024-I',
            str_starts_with($limpio, '2020') => '2020-I al 2025-I',
            default => null,
        };
    }

    private function limpiarTelefono(string $raw): string
    {
        $raw = trim((string) preg_replace('/\s+/', ' ', $raw));
        if ($raw === '') {
            return '';
        }

        if (preg_match('/9[\d\s\-]{7,12}/', $raw, $m)) {
            $soloDigitos = preg_replace('/\D+/', '', $m[0]);
            if (strlen($soloDigitos) >= 9) {
                return substr($soloDigitos, 0, 15);
            }
        }

        return mb_substr($raw, 0, 15, 'UTF-8');
    }

    private function esUrlValida(string $valor): bool
    {
        $v = trim($valor);

        return $v !== '' && (str_starts_with($v, 'http://') || str_starts_with($v, 'https://'));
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
        $meses = [
            'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6,
            'julio' => 7, 'agosto' => 8, 'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12,
        ];
        if (preg_match('/(\d{1,2})\s+de\s+([a-záéíóú]+)\s+(?:del?\s+)?(\d{4})/iu', $txt, $m)) {
            $mes = $meses[mb_strtolower($m[2], 'UTF-8')] ?? null;
            if ($mes) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], $mes, (int) $m[1]);
            }
        }
        try {
            return Carbon::parse($txt)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Sincroniza fechas de PTI, exposición, sustentación y resoluciones desde
     * "Cuadro de exposiciones - Titulacion.xlsx" (hojas EXP (FID), EXP. (PPD) 1 y EXPO-SUST).
     *
     * @return array{actualizados: int, sin_cambios: int, campos: array<string, int>}
     */
    public function importarCuadroExposiciones(string $rutaExcel): array
    {
        $spreadsheet = IOFactory::load($rutaExcel);
        $indiceUsuarios = $this->construirIndiceUsuarios();
        $indiceAsesoresExternos = $this->construirIndiceAsesoresExternos();

        $usersPorDni = [];
        foreach (User::with(['seguimientoTitulacion.pti', 'seguimientoTitulacion.tesis'])->get() as $u) {
            $dni = preg_replace('/\D+/', '', (string) $u->dni);
            if ($dni !== '') {
                $normDni = strlen($dni) <= 8 ? str_pad($dni, 8, '0', STR_PAD_LEFT) : $dni;
                $usersPorDni[$normDni] = $u;
            }
        }

        $resumen = ['actualizados' => [], 'sin_cambios' => [], 'campos' => []];
        $contar = static function (string $campo) use (&$resumen): void {
            $resumen['campos'][$campo] = ($resumen['campos'][$campo] ?? 0) + 1;
        };

        // 1. Hojas EXP (FID) y EXP. (PPD) 1 (por DNI)
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $tituloHoja = $sheet->getTitle();
            if (stripos($tituloHoja, 'EXP') !== 0 || stripos($tituloHoja, 'EXPO') === 0) {
                continue;
            }
            $highestRow = $sheet->getHighestDataRow();
            $rows = $sheet->rangeToArray("A2:M{$highestRow}", null, true, false);
            foreach ($rows as $idx => $row) {
                $r = $idx + 2;
                $dniRaw = preg_replace('/\D+/', '', (string) ($row[2] ?? ''));
                if ($dniRaw === '') {
                    continue;
                }
                $dni = strlen($dniRaw) <= 8 ? str_pad($dniRaw, 8, '0', STR_PAD_LEFT) : $dniRaw;
                $user = $usersPorDni[$dni] ?? null;
                if (! $user) {
                    continue;
                }

                $seg = $user->seguimientoTitulacion ?: SeguimientoTitulacion::create([
                    'user_id' => $user->id,
                    'estado_titulacion_id' => 1,
                ]);
                $huboCambio = false;

                $periodo = trim((string) ($row[0] ?? ''));
                $expNum = trim((string) ($row[4] ?? ''));
                $fechaPti = $this->parsearFechaCelda($sheet->getCell("G{$r}"));
                $rdPti = trim((string) ($row[7] ?? ''));
                $rdTi = trim((string) ($row[8] ?? ''));
                $rdExt = trim((string) ($row[10] ?? ''));
                $rdTesis = trim((string) ($row[11] ?? ''));

                $segUpd = [];
                if (blank($seg->periodo_estudios) && $periodo !== '' && $periodo !== '-') {
                    $segUpd['periodo_estudios'] = $periodo;
                    $contar('periodo_estudios');
                }
                if (blank($seg->numero_expediente) && $expNum !== '' && $expNum !== '-') {
                    $segUpd['numero_expediente'] = $expNum;
                    $contar('numero_expediente');
                }
                if (! $seg->fecha_inicio && $fechaPti) {
                    $segUpd['fecha_inicio'] = $fechaPti;
                }
                if ($segUpd) {
                    $seg->update($segUpd);
                    $huboCambio = true;
                }

                if ($fechaPti || ($rdPti !== '' && $rdPti !== '-')) {
                    $pti = $seg->pti ?: Pti::firstOrCreate(['seguimiento_id' => $seg->id], ['numero' => 1, 'etapa' => 'bachiller']);
                    $ptiUpd = [];
                    if (! $pti->fecha_pti && $fechaPti) {
                        $ptiUpd['fecha_pti'] = $fechaPti;
                        $contar('fecha_pti');
                        if (! $pti->fecha_vencimiento) {
                            $ptiUpd['fecha_vencimiento'] = Carbon::parse($fechaPti)->addYears(VigenciaPti::ANIOS_VIGENCIA)->format('Y-m-d');
                        }
                    }
                    if (blank($pti->rd_pti) && $rdPti !== '' && $rdPti !== '-') {
                        $ptiUpd['rd_pti'] = $rdPti;
                        $contar('rd_pti');
                    }
                    if ($ptiUpd) {
                        $pti->update($ptiUpd);
                        $huboCambio = true;
                    }
                }

                $hayTesisRd = ($rdTi !== '' && $rdTi !== '-') || ($rdExt !== '' && $rdExt !== '-') || ($rdTesis !== '' && $rdTesis !== '-');
                if ($hayTesisRd) {
                    $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
                    $tUpd = [];
                    if (blank($tesis->rd_ti) && $rdTi !== '' && $rdTi !== '-') {
                        $tUpd['rd_ti'] = $rdTi;
                        $contar('rd_ti');
                    }
                    if (blank($tesis->rd_extension) && $rdExt !== '' && $rdExt !== '-' && ! str_contains(mb_strtoupper($rdExt, 'UTF-8'), 'SUNEDU')) {
                        $tUpd['rd_extension'] = $rdExt;
                        $contar('rd_extension');
                    }
                    if (blank($tesis->rd_tesis) && $rdTesis !== '' && $rdTesis !== '-') {
                        $tUpd['rd_tesis'] = $rdTesis;
                        $contar('rd_tesis');
                    }
                    if ($tUpd) {
                        $tesis->update($tUpd);
                        $huboCambio = true;
                    }
                }

                if ($huboCambio) {
                    $resumen['actualizados'][$seg->id] = true;
                } else {
                    $resumen['sin_cambios'][$seg->id] = true;
                }
            }
        }

        // 2. Hoja EXPO-SUST (fechas de exposición / sustentación, título, asesor)
        if ($expo = $spreadsheet->getSheetByName('EXPO-SUST')) {
            $highestRow = $expo->getHighestDataRow();
            $rows = $expo->rangeToArray("A2:J{$highestRow}", null, true, false);
            foreach ($rows as $idx => $row) {
                $r = $idx + 2;
                $prog = mb_strtoupper(trim((string) ($row[0] ?? '')), 'UTF-8');
                if ($prog === '' || str_contains($prog, 'ANULAD') || str_contains($prog, 'BLANCO')) {
                    continue;
                }
                $esExpo = str_contains($prog, 'EXPO');
                $esTesis = str_contains($prog, 'TESIS');
                if (! $esExpo && ! $esTesis) {
                    continue;
                }

                $fecha = $this->parsearFechaCelda($expo->getCell("C{$r}"));
                $titulo = trim((string) ($row[7] ?? ''));
                $asesorTxt = trim((string) ($row[9] ?? ''));
                $estRaw = trim((string) ($row[5] ?? ''));
                if ($estRaw === '') {
                    continue;
                }

                foreach (preg_split('/\r?\n+/', $estRaw) as $est) {
                    $est = trim($est);
                    if ($est === '') {
                        continue;
                    }
                    $user = $this->buscarUsuarioPorNombre($est, $indiceUsuarios);
                    if (! $user) {
                        continue;
                    }
                    $seg = $user->seguimientoTitulacion ?: SeguimientoTitulacion::create([
                        'user_id' => $user->id,
                        'estado_titulacion_id' => 1,
                    ]);
                    $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
                    $tUpd = [];
                    if ($esExpo && $fecha && ! $tesis->fecha_exposicion) {
                        $tUpd['fecha_exposicion'] = $fecha;
                        $contar('fecha_exposicion');
                    }
                    if ($esTesis && $fecha && ! $tesis->fecha_sustentacion) {
                        $tUpd['fecha_sustentacion'] = $fecha;
                        $contar('fecha_sustentacion');
                    }
                    if (blank($tesis->titulo) && $titulo !== '' && $titulo !== '-') {
                        $tUpd['titulo'] = $titulo;
                        $contar('tesis_titulo');
                    }
                    if (blank($tesis->asesor_id) && blank($tesis->asesor_externo_id) && $asesorTxt !== '') {
                        [$asesorId, $asesorExtId] = $this->resolverAsesorCompleto($asesorTxt, $indiceAsesoresExternos);
                        if ($asesorId) {
                            $tUpd['asesor_id'] = $asesorId;
                            $contar('tesis_asesor');
                        } elseif ($asesorExtId) {
                            $tUpd['asesor_externo_id'] = $asesorExtId;
                            $contar('tesis_asesor');
                        }
                    }
                    if ($tUpd) {
                        $tesis->update($tUpd);
                        $resumen['actualizados'][$seg->id] = true;
                    }
                }
            }
        }

        return [
            'actualizados' => count($resumen['actualizados']),
            'sin_cambios' => count(array_diff_key($resumen['sin_cambios'], $resumen['actualizados'])),
            'campos' => $resumen['campos'],
        ];
    }
}
