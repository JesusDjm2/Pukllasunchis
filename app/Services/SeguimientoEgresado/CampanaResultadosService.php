<?php

namespace App\Services\SeguimientoEgresado;

use App\Models\SeguimientoEgresado\Campana;
use App\Services\DatosDemograficos;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resultados de una campaña para Coordinación: solo cifras agregadas (nunca respuestas con nombre).
 * - Respuestas del formulario de la campaña (situación laboral, empleo actual, apoyo, preguntas propias).
 * - Perfil de las personas según su ficha de matrícula (DatosDemograficos): describe su etapa de estudiante.
 */
class CampanaResultadosService
{
    /** Con menos casos, los porcentajes no son confiables: se muestran con aviso. */
    public const MINIMO_CONFIABLE = 5;

    private const ETIQUETAS = [
        'trabaja' => ['si' => 'Trabaja', 'no' => 'No trabaja', 'prefiero_no_responder' => 'Prefiere no responder'],
        'busqueda' => ['primer_empleo' => 'Busca su primer empleo', 'con_experiencia' => 'Busca empleo (con experiencia)',
            'otras_oportunidades' => 'Busca otras oportunidades', 'no_busco' => 'No busca', 'prefiero_no_responder' => 'Prefiere no responder'],
        'modalidad' => ['EBR' => 'Básica Regular (EBR)', 'EBA' => 'Básica Alternativa (EBA)', 'EBE' => 'Básica Especial (EBE)', 'Otra' => 'Otra'],
        'area' => ['rural' => 'Rural', 'urbana' => 'Urbana', 'no_se' => 'No sabe'],
        'eib' => ['si' => 'Registrada como EIB', 'no' => 'No es EIB', 'no_se' => 'No sabe'],
        'caracteristica' => ['unidocente' => 'Unidocente', 'polidocente_multigrado' => 'Polidocente multigrado',
            'polidocente_completa' => 'Polidocente completa', 'no_se' => 'No sabe'],
        'comunidad_tipo' => ['campesina' => 'Comunidad campesina', 'nativa' => 'Comunidad nativa', 'no' => 'No es comunidad', 'no_se' => 'No sabe'],
        'apoyo' => ['empleo' => 'Empleo', 'pedagogia' => 'Pedagogía', 'titulacion' => 'Titulación', 'formacion' => 'Formación',
            'bienestar' => 'Bienestar', 'otro' => 'Otro', 'privado' => 'Prefiere conversarlo en privado'],
    ];

    /** Variables de la ficha de matrícula que no aportan en egresados (todos son «Egresado», sin ciclo actual). */
    private const FICHA_OMITIR = ['situacion', 'ciclo'];

    public function __construct(private CampanaFlujoService $flujo, private FormularioSeguimientoService $formularios)
    {
    }

    /** Última respuesta de cada persona en la campaña (perfil completo guardado con esa respuesta). */
    public function respuestas(Campana $campana): Collection
    {
        if (! Schema::hasColumn('egresado_perfil_versiones', 'campana_id')) return collect();
        $ultimas = DB::table('egresado_perfil_versiones')->where('campana_id', $campana->id)
            ->groupBy('user_id')->selectRaw('MAX(id) as id')->pluck('id');

        return DB::table('egresado_perfil_versiones')->whereIn('id', $ultimas->all() ?: [0])->get(['user_id', 'canal', 'datos'])
            ->mapWithKeys(fn ($v) => [$v->user_id => json_decode($v->datos, true) ?: []]);
    }

    public function construir(Campana $campana, Collection $filas): array
    {
        $respuestas = $this->respuestas($campana);
        $n = $respuestas->count();

        // Empleos vigentes al responder (sin fecha de fin o con fin futuro).
        $hoy = now()->toDateString();
        $empleos = $respuestas->flatMap(fn ($p) => collect($p['trabajos'] ?? [])
            ->filter(fn ($j) => empty($j['fin']) || $j['fin'] >= $hoy)->values());
        $educativos = $empleos->filter(fn ($j) => ! empty($j['educativo']));

        return [
            'n' => $n,
            'laboral' => [
                'Situación laboral' => $this->contar($respuestas->pluck('trabaja'), 'trabaja', $n),
                'Búsqueda de empleo' => $this->contar($respuestas->pluck('busqueda'), 'busqueda', $n),
            ],
            'empleo' => [
                'n_empleos' => $empleos->count(),
                'n_educativos' => $educativos->count(),
                'docencia' => $educativos->filter(fn ($j) => ! empty($j['docencia']))->count(),
                'variables' => [
                    'Modalidad educativa' => $this->contar($educativos->pluck('modalidad'), 'modalidad', $educativos->count()),
                    'Área geográfica' => $this->contar($educativos->pluck('area'), 'area', $educativos->count()),
                    'Servicio EIB' => $this->contar($educativos->pluck('eib'), 'eib', $educativos->count()),
                    'Característica de la institución' => $this->contar($educativos->pluck('caracteristica'), 'caracteristica', $educativos->count()),
                    'Departamento donde trabaja' => $this->contar($empleos->pluck('lugar.departamento'), null, $empleos->count(), 8),
                ],
            ],
            'residencia' => [
                'Departamento donde vive' => $this->contar($respuestas->pluck('residencia.departamento'), null, $n, 8),
                'Vive en comunidad' => $this->contar($respuestas->pluck('residencia.comunidad_tipo'), 'comunidad_tipo', $n),
            ],
            'apoyo' => [
                'solicitan' => $respuestas->filter(fn ($p) => ! empty($p['apoyo']['solicitar']))->count(),
                'temas' => $this->contar($respuestas->pluck('apoyo.tema'), 'apoyo', $n),
            ],
            'extras' => $this->extras($campana, $respuestas),
            'grupos' => $this->porGrupo($filas),
            'no_contacto' => $this->contar($filas->where('estado', 'no_contactado')->pluck('no_contacto_motivo'), null, $filas->where('estado', 'no_contactado')->count(), null, CampanaFlujoService::MOTIVOS_NO_CONTACTO),
        ];
    }

    /**
     * Conteo de una variable: [[etiqueta, cantidad, %], …] ordenado de mayor a menor (sin datos al final).
     * $top limita las categorías (el resto se agrupa en «Otros»).
     */
    private function contar(Collection $valores, ?string $diccionario, int $total, ?int $top = null, ?array $etiquetas = null): array
    {
        $etiquetas ??= $diccionario ? self::ETIQUETAS[$diccionario] : [];
        $cuenta = $valores->map(fn ($v) => is_string($v) ? trim($v) : $v)->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => $etiquetas[$v] ?? (is_string($v) ? mb_convert_case($v, MB_CASE_TITLE, 'UTF-8') : (string) $v))
            ->countBy()->sortDesc();
        if ($top && $cuenta->count() > $top) {
            $cuenta = $cuenta->take($top - 1)->put('Otros', $cuenta->slice($top - 1)->sum());
        }
        $filas = $cuenta->map(fn ($c, $k) => [$k, $c, $total ? round($c * 100 / $total) : 0])->values()->all();
        $sinDato = $total - $cuenta->sum();
        if ($sinDato > 0) $filas[] = ['Sin dato', $sinDato, round($sinDato * 100 / max(1, $total))];

        return $filas;
    }

    /** Preguntas propias de la campaña: conteos (opción, sí/no), promedio (número) o cantidad de respuestas (texto). */
    private function extras(Campana $campana, Collection $respuestas): array
    {
        $config = $this->formularios->paraFormulario($campana->id);

        return collect($config['extras'])->map(function ($p) use ($respuestas) {
            $valores = $respuestas->map(fn ($r) => $r['extra'][$p['clave']] ?? null)->filter(fn ($v) => $v !== null && $v !== '');
            $base = ['etiqueta' => $p['etiqueta'], 'tipo' => $p['tipo'], 'respondieron' => $valores->count()];

            return $base + match ($p['tipo']) {
                'opcion' => ['conteo' => $this->contar($valores, null, $valores->count(), null, array_combine($p['opciones'], $p['opciones']))],
                'si_no' => ['conteo' => $this->contar($valores, null, $valores->count(), null, ['si' => 'Sí', 'no' => 'No'])],
                'numero' => ['resumen' => $valores->isEmpty() ? null : [
                    'promedio' => round($valores->avg(), 1), 'minimo' => $valores->min(), 'maximo' => $valores->max()]],
                default => [],
            };
        })->all();
    }

    /** Personas y avance por modalidad y año de egreso. */
    private function porGrupo(Collection $filas): array
    {
        return $filas->groupBy(fn ($f) => $f['modalidad'] . '|' . ($f['anio'] ?? 'Sin año'))
            ->map(function ($g, $clave) {
                [$mod, $anio] = explode('|', $clave);
                $resp = $g->whereIn('estado', ['egresado', 'docente'])->count();

                return ['modalidad' => $mod, 'anio' => $anio, 'personas' => $g->count(), 'respondidos' => $resp,
                    'no_contactados' => $g->where('estado', 'no_contactado')->count(),
                    'porcentaje' => (int) round($resp * 100 / max(1, $g->count()))];
            })
            ->sortBy([['modalidad', 'asc'], ['anio', 'desc']])->values()->all();
    }

    /**
     * Perfil según la ficha de matrícula de las personas indicadas, en cifras agregadas por sección.
     * Reutiliza DatosDemograficos (la misma normalización de /admin/alumnos/demograficos) limitado a esas personas.
     *
     * @return array{n:int, secciones: array<int, array{titulo:string, icono:string, variables: array}>}
     */
    public function fichaMatricula(Collection $userIds): array
    {
        $ids = $userIds->unique()->values()->all();
        if (! $ids) return ['n' => 0, 'secciones' => []];
        // construirTitulacion limita a esas personas; su sección «titulacion» se descarta aquí.
        $datos = app(DatosDemograficos::class)->construirTitulacion(array_fill_keys($ids, []));
        $n = count($datos['filas']);

        $variables = [];
        foreach ($datos['dims'] as $i => $d) {
            if ($d['seccion'] === 'titulacion' || in_array($d['key'], self::FICHA_OMITIR, true)) continue;
            $cuenta = array_fill(0, count($d['cats']), 0);
            $conDato = 0;
            foreach ($datos['filas'] as $f) {
                $v = $f['v'][$i];
                if ($v === null || $v === []) continue;
                $conDato++;
                foreach ((array) $v as $idx) $cuenta[$idx]++;
            }
            if (! $conDato) continue;
            $orden = $d['ordinal'] ? array_keys($cuenta) : array_keys(collect($cuenta)->sortDesc()->all());
            $categorias = [];
            foreach (array_slice($orden, 0, 12) as $idx) {
                if ($cuenta[$idx]) $categorias[] = [$d['cats'][$idx], $cuenta[$idx], (int) round($cuenta[$idx] * 100 / $conDato)];
            }
            $variables[$d['seccion']][] = ['titulo' => $d['titulo'], 'pregunta' => $d['pregunta'], 'con_dato' => $conDato,
                'multiple' => $d['tipo'] === 'multi', 'categorias' => $categorias];
        }

        $secciones = [];
        foreach ($datos['secciones'] as $s) {
            if (! empty($variables[$s['key']])) {
                $secciones[] = ['titulo' => $s['titulo'], 'icono' => $s['icono'], 'variables' => $variables[$s['key']]];
            }
        }

        return ['n' => $n, 'secciones' => $secciones];
    }
}
