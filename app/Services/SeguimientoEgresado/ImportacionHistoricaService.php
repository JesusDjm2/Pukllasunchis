<?php

namespace App\Services\SeguimientoEgresado;

use App\Models\SeguimientoEgresado\Campana;
use App\Models\SeguimientoEgresado\EpisodioLaboral;
use App\Models\SeguimientoEgresado\ServicioPeru;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;

/**
 * Importa al sistema los datos de egresados que Coordinación juntó fuera de él (Excel). Siempre en dos pasos:
 * vista previa (qué se encontró, con quién coincide y qué queda para revisar) y aplicar. Volver a importar el
 * mismo tipo REEMPLAZA lo importado antes (no duplica).
 *
 * 1 · Encuesta de Google Forms («Formulario egresados 2026»): sin DNI, se empareja por NOMBRE con los egresados.
 *     Queda como una campaña CERRADA («histórica») con una respuesta por persona en su perfil, con la fecha original:
 *     sale en Resultados y precarga el próximo formulario, pero no tapa una respuesta más nueva
 *     (PerfilTerritorialService::masReciente ordena por fecha). Las respuestas originales quedan como preguntas
 *     propias de esa campaña.
 * 2 · Registro «Servicio al Perú» (becas PRONABEC): por DNI, una fila por egresado en egresado_servicio_peru.
 */
class ImportacionHistoricaService
{
    /** Preguntas propias de la campaña histórica (respuestas originales, tal cual). */
    private const EXTRAS_FORMULARIO = [
        'p_h26tra' => '¿Dónde estás trabajando? (respuesta original)',
        'p_h26lug' => 'Lugar donde se encuentra tu trabajo (respuesta original)',
        'p_h26edu' => '¿Tiene algo que ver con educación? (respuesta original)',
        'p_h26est' => '¿Cómo estás? (respuesta original)',
    ];

    private const DEPARTAMENTOS = ['amazonas' => 'Amazonas', 'ancash' => 'Áncash', 'apurimac' => 'Apurímac', 'apurimaq' => 'Apurímac',
        'arequipa' => 'Arequipa', 'ayacucho' => 'Ayacucho', 'cajamarca' => 'Cajamarca', 'callao' => 'Callao', 'cusco' => 'Cusco',
        'cuzco' => 'Cusco', 'huancavelica' => 'Huancavelica', 'huanuco' => 'Huánuco', 'ica' => 'Ica', 'junin' => 'Junín',
        'la libertad' => 'La Libertad', 'lambayeque' => 'Lambayeque', 'lima' => 'Lima', 'loreto' => 'Loreto',
        'madre de dios' => 'Madre de Dios', 'moquegua' => 'Moquegua', 'pasco' => 'Pasco', 'piura' => 'Piura', 'puno' => 'Puno',
        'san martin' => 'San Martín', 'tacna' => 'Tacna', 'tumbes' => 'Tumbes', 'ucayali' => 'Ucayali'];

    public function __construct(private PerfilTerritorialService $perfiles) {}

    // ══ 1 · Encuesta de Google Forms ════════════════════════════════════════════════════════

    /** Vista previa: filas leídas, emparejadas por nombre y las que quedan para revisar (sin escribir nada). */
    public function previaFormulario(string $archivo): array
    {
        $filas = $this->leerFormulario($archivo);
        $emp = $this->emparejarPorNombre($filas);
        $campana = Campana::where('codigo', $this->codigoFormulario($filas))->first();

        return $emp + [
            'tipo' => 'formulario',
            'total' => $filas->count(),
            'periodo' => $this->periodo($filas),
            'campana_existente' => $campana ? ['nombre' => $campana->nombre, 'respuestas' => $this->historicasDe($campana)->count()] : null,
        ];
    }

    /** Aplica: crea (o reemplaza) la campaña histórica y una respuesta por persona emparejada. */
    public function aplicarFormulario(string $archivo, int $actorId): array
    {
        $filas = $this->leerFormulario($archivo);
        $emp = $this->emparejarPorNombre($filas);
        [$desde, $hasta] = $this->periodo($filas);
        $codigo = $this->codigoFormulario($filas);

        return DB::transaction(function () use ($emp, $desde, $hasta, $codigo, $actorId) {
            $anio = (int) substr($desde, 0, 4);
            $campana = Campana::firstOrNew(['codigo' => $codigo]);
            $campana->fill([
                'nombre' => Str::limit("Encuesta egresados {$anio} (formulario de Google)", 100, ''),
                'anio' => $anio, 'semestre' => (int) substr($desde, 5, 2) <= 6 ? 'I' : 'II',
                'fecha_inicio' => $desde, 'fecha_fin' => $hasta, 'estado' => 'cerrada', 'es_ensayo' => false,
                'descripcion' => 'Histórica: respuestas del formulario de Google importadas desde Excel. Los datos de trabajo son aproximados (texto libre); las respuestas originales están en sus preguntas propias.',
            ])->save();

            // Su formulario: las respuestas originales como preguntas propias (texto libre).
            $extras = collect(self::EXTRAS_FORMULARIO)->map(fn ($etiqueta, $clave) => ['clave' => $clave, 'etiqueta' => $etiqueta,
                'tipo' => 'parrafo', 'opciones' => [], 'obligatoria' => false, 'ayuda' => ''])->values()->all();
            $estructura = json_encode(['textos' => [], 'ayudas' => [], 'ocultas' => [], 'extras' => $extras], JSON_UNESCAPED_UNICODE);
            $form = DB::table('egresado_formularios')->where('campana_id', $campana->id)->first();
            if ($form) {
                DB::table('egresado_formularios')->where('id', $form->id)->update(['estructura' => $estructura, 'actualizado_por' => $actorId, 'updated_at' => now()]);
                $formId = $form->id;
                $formVersion = $form->version;
            } else {
                $formId = DB::table('egresado_formularios')->insertGetId(['campana_id' => $campana->id, 'estructura' => $estructura, 'version' => 1,
                    'actualizado_por' => $actorId, 'created_at' => now(), 'updated_at' => now()]);
                $formVersion = 1;
            }

            // Reemplazar lo importado antes (empleos solo si nadie los actualizó después: siguen como «historico»).
            $reemplazadas = $this->historicasDe($campana)->delete();
            EpisodioLaboral::where('identificador_temporal', $codigo)->where('canal_registro', 'historico')->delete();

            $creadas = 0;
            foreach ($emp['emparejadas'] as $f) {
                $uid = $f['user_id'];
                $datos = $this->perfiles->oficiales($uid, $this->datosFormulario($f));
                if (($datos['trabaja'] ?? null) === 'si' && ! empty($datos['trabajos'][0])) {
                    $j = $datos['trabajos'][0];
                    $ep = EpisodioLaboral::create(['user_id' => $uid, 'identificador_temporal' => $codigo,
                        'institucion' => $j['institucion'], 'cargo' => null, 'es_actual' => true,
                        'es_empleo_educativo' => (bool) $j['educativo'], 'es_docencia_directa' => (bool) $j['docencia'],
                        'trab_departamento' => $j['lugar']['departamento'] ?? null, 'canal_registro' => 'historico',
                        'registrado_por' => 'Importación ' . $codigo, 'fecha_captura' => $f['fecha'],
                        'notas' => 'Importado del formulario de Google: texto libre, sin verificar.']);
                    $datos['trabajos'][0]['episodio_id'] = $ep->id;
                }
                DB::table('egresado_perfil_versiones')->insert([
                    'user_id' => $uid, 'registrado_por' => $actorId, 'canal' => 'historico',
                    'campana_id' => $campana->id, 'formulario_id' => $formId, 'formulario_version' => $formVersion,
                    'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
                    'confirmado_at' => $f['fecha'], 'created_at' => $f['fecha'], 'updated_at' => now(),
                ]);
                $creadas++;
            }

            return ['campana_id' => $campana->id, 'campana' => $campana->nombre, 'creadas' => $creadas, 'reemplazadas' => $reemplazadas,
                'para_revisar' => count($emp['sin_coincidencia']) + count($emp['ambiguas'])];
        });
    }

    private function historicasDe(Campana $campana)
    {
        return DB::table('egresado_perfil_versiones')->where('campana_id', $campana->id)->where('canal', 'historico');
    }

    /** Perfil (parcial) a partir de una fila del formulario. Los textos libres se interpretan de forma prudente. */
    private function datosFormulario(array $f): array
    {
        $trabajo = $f['trabajo'];
        $edu = $this->esEducacion($f['educacion'], $trabajo);
        $niega = (bool) preg_match('/^(no\b|ning[uú]n|desemplead|sin trabajo|actualmente no|por (el|ahora) (momento )?no|a[uú]n no|todav[ií]a no)/iu', $trabajo);
        // «No trabajo en educación» no dice si trabaja en otra cosa: queda sin dato.
        $trabaja = $trabajo === '' || ($niega && preg_match('/educa/iu', $trabajo)) ? null : ($niega ? 'no' : 'si');

        $d = ['extra' => array_filter([
            'p_h26tra' => Str::limit($trabajo, 2000, ''), 'p_h26lug' => Str::limit($f['lugar'], 2000, ''),
            'p_h26edu' => Str::limit($f['educacion'], 2000, ''), 'p_h26est' => Str::limit($f['como'], 2000, ''),
        ], fn ($v) => $v !== '')];
        if ($f['telefono']) $d['contacto'] = ['telefono' => $f['telefono']];
        if ($trabaja) $d['trabaja'] = $trabaja;
        if ($trabaja === 'si') {
            $d['trabajos'] = [[
                'institucion' => Str::limit($trabajo, 150, ''),
                'educativo' => $edu === true,
                'docencia' => $edu === true && (bool) preg_match('/docente|profesor|maestr|tutor|educadora?\b|de aula|de grado/iu', $trabajo . ' ' . $f['educacion']),
                'lugar' => array_filter(['departamento' => $this->departamento($f['lugar'] . ' ' . $trabajo)]),
            ]];
        }

        return $d;
    }

    private function esEducacion(string $respuesta, string $trabajo): ?bool
    {
        $r = mb_strtolower(trim($respuesta));
        if ($r !== '' && preg_match('/^(no\b|nada)/u', $r)) return false;
        if ($r !== '' && preg_match('/^(s[ií]+\b|s[ií],|bastante|claro)|educa|docente|profesor|institución educativa|inicial|primaria|cuna|colegio|escuela|niñ/u', $r)) return true;
        if (preg_match('/\bI\.?\s?E\.?\b|docente|profesor|colegio|escuela|cuna|jard[ií]n|inicial|primaria|ugel|educa/iu', $trabajo)) return true;

        return null;
    }

    private function departamento(string $texto): ?string
    {
        $t = ' ' . preg_replace('/[^a-z]+/', ' ', mb_strtolower(Str::ascii($texto))) . ' ';
        foreach (self::DEPARTAMENTOS as $clave => $nombre) {
            if (str_contains($t, ' ' . $clave . ' ')) return $nombre;
        }

        return null;
    }

    /** Filas del formulario: columnas ubicadas por su encabezado (sirve si el orden cambia). */
    private function leerFormulario(string $archivo): Collection
    {
        $hoja = IOFactory::load($archivo)->getActiveSheet()->toArray(null, true, false, false);
        $cab = array_map(fn ($t) => mb_strtolower(Str::ascii((string) $t)), $hoja[0] ?? []);
        $col = function (array $claves) use ($cab) {
            foreach ($cab as $i => $t) foreach ($claves as $k) if (str_contains($t, $k)) return $i;

            return null;
        };
        $c = ['marca' => $col(['marca temporal']), 'nombre' => $col(['nombre']), 'trabajo' => $col(['trabajando']),
            'lugar' => $col(['lugar']), 'educacion' => $col(['que ver con educacion', 'educacion']), 'direccion' => $col(['telefon', 'direccion']),
            'como' => $col(['como estas'])];
        if ($c['nombre'] === null || $c['trabajo'] === null) {
            throw ValidationException::withMessages(['archivo' => 'No parece el formulario de egresados: faltan las columnas «Nombre y Apellido» y «¿Dónde estás trabajando?».']);
        }
        $txt = fn ($r, $k) => $c[$k] === null ? '' : trim(preg_replace('/\s+/u', ' ', (string) ($r[$c[$k]] ?? '')));

        return collect(array_slice($hoja, 1))->map(function ($r, $i) use ($c, $txt) {
            if ($txt($r, 'nombre') === '') return null;
            $m = $c['marca'] === null ? null : ($r[$c['marca']] ?? null);
            $fecha = is_numeric($m) ? FechaExcel::excelToDateTimeObject((float) $m)->format('Y-m-d H:i:s')
                : ($m ? rescue(fn () => \Carbon\Carbon::parse($m)->format('Y-m-d H:i:s'), null, false) : null);
            preg_match('/(?<!\d)(9\d{2})\s?(\d{3})\s?(\d{3})(?!\d)/', $txt($r, 'direccion'), $tel);

            return ['fila' => $i + 2, 'nombre' => $txt($r, 'nombre'), 'fecha' => $fecha, 'trabajo' => $txt($r, 'trabajo'),
                'lugar' => $txt($r, 'lugar'), 'educacion' => $txt($r, 'educacion'), 'como' => $txt($r, 'como'),
                'telefono' => $tel ? $tel[1] . $tel[2] . $tel[3] : null];
        })->filter()->values()
            // Filas sin fecha: toman la última fecha del archivo.
            ->pipe(function ($filas) {
                $ultima = $filas->pluck('fecha')->filter()->max() ?? now()->format('Y-m-d H:i:s');

                return $filas->map(fn ($f) => $f + ['fecha_original' => $f['fecha']])->map(fn ($f) => array_replace($f, ['fecha' => $f['fecha'] ?? $ultima]));
            });
    }

    private function periodo(Collection $filas): array
    {
        $fechas = $filas->pluck('fecha_original')->filter();

        return [substr($fechas->min() ?? now()->toDateString(), 0, 10), substr($fechas->max() ?? now()->toDateString(), 0, 10)];
    }

    private function codigoFormulario(Collection $filas): string
    {
        return 'HIST-GF-' . substr($this->periodo($filas)[0], 0, 4);
    }

    /**
     * Empareja por nombre con los EGRESADOS: coincide si comparten todas las palabras del nombre escrito (o al menos 3)
     * y hay un solo candidato. Si una persona respondió varias veces, cuenta su última respuesta.
     */
    private function emparejarPorNombre(Collection $filas): array
    {
        $tokens = function (string $s) {
            $t = preg_split('/[^a-z]+/', mb_strtolower(Str::ascii($s)), -1, PREG_SPLIT_NO_EMPTY);
            $t = array_values(array_unique(array_filter($t, fn ($x) => strlen($x) > 2 && ! in_array($x, ['del', 'las', 'los'], true))));
            sort($t);

            return $t;
        };
        $egresados = User::where('condicion', 'Egresado')->get(['id', 'name', 'apellidos'])
            ->map(fn ($u) => ['id' => $u->id, 'nombre' => trim($u->apellidos . ', ' . $u->name, ', '), 't' => $tokens($u->name . ' ' . $u->apellidos)]);

        $emparejadas = $sin = $ambiguas = [];
        foreach ($filas as $f) {
            $t = $tokens($f['nombre']);
            if (count($t) < 2) { $sin[] = $f + ['motivo' => 'Nombre incompleto']; continue; }
            $cand = $egresados->filter(fn ($e) => count(array_intersect($t, $e['t'])) >= min(3, count($t)));
            $exactos = $cand->filter(fn ($e) => ! array_diff($t, $e['t']));
            $elegido = $exactos->count() === 1 ? $exactos->first() : ($cand->count() === 1 ? $cand->first() : null);
            if ($elegido) {
                $emparejadas[] = $f + ['user_id' => $elegido['id'], 'egresado' => $elegido['nombre'], 'exacto' => $exactos->count() === 1];
            } elseif ($cand->count() > 1) {
                $ambiguas[] = $f + ['candidatos' => $cand->pluck('nombre')->take(4)->all()];
            } else {
                $sin[] = $f + ['motivo' => 'No se encontró entre los egresados'];
            }
        }
        // Varias respuestas de la misma persona: queda la última.
        $porPersona = collect($emparejadas)->sortBy('fecha')->groupBy('user_id');
        $duplicadas = $porPersona->sum(fn ($g) => $g->count() - 1);

        return [
            'emparejadas' => $porPersona->map(fn ($g) => $g->last())->sortBy('egresado')->values()->all(),
            'aproximadas' => $porPersona->map(fn ($g) => $g->last())->where('exacto', false)->count(),
            'duplicadas' => $duplicadas,
            'sin_coincidencia' => $sin,
            'ambiguas' => $ambiguas,
        ];
    }

    // ══ 2 · Registro Servicio al Perú ═══════════════════════════════════════════════════════

    public function previaServicio(string $archivo, ?string $nombreArchivo = null): array
    {
        $r = $this->leerServicio($archivo);

        return $r + [
            'tipo' => 'servicio',
            'existentes' => ServicioPeru::whereIn('user_id', collect($r['emparejadas'])->pluck('user_id'))->count(),
            'fecha_corte' => $this->fechaCorte($nombreArchivo),
        ];
    }

    public function aplicarServicio(string $archivo, int $actorId, ?string $nombreArchivo = null): array
    {
        $r = $this->leerServicio($archivo);
        $corte = $this->fechaCorte($nombreArchivo);

        return DB::transaction(function () use ($r, $actorId, $nombreArchivo, $corte) {
            $nuevos = $actualizados = 0;
            foreach ($r['emparejadas'] as $f) {
                $reg = ServicioPeru::firstOrNew(['user_id' => $f['user_id']]);
                $reg->exists ? $actualizados++ : $nuevos++;
                $reg->fill($f['datos'] + ['fuente' => Str::limit((string) $nombreArchivo, 150, ''), 'fecha_corte' => $corte, 'actualizado_por' => $actorId])->save();
            }

            return ['nuevos' => $nuevos, 'actualizados' => $actualizados, 'para_revisar' => count($r['sin_coincidencia'])];
        });
    }

    /** Fecha de corte del registro: la del nombre del archivo (dd.mm.aaaa) o hoy. */
    private function fechaCorte(?string $nombre): string
    {
        if ($nombre && preg_match('/(\d{1,2})[.\-_](\d{1,2})[.\-_](\d{4})/', $nombre, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return now()->toDateString();
    }

    private function leerServicio(string $archivo): array
    {
        $libro = IOFactory::load($archivo);
        // La hoja de trabajo es «seguimiento»; si no existe, la primera que tenga la columna DNI.
        $hojas = collect($libro->getWorksheetIterator())->sortBy(fn ($h) => trim(mb_strtolower($h->getTitle())) === 'seguimiento' ? 0 : 1);
        foreach ($hojas as $hoja) {
            $filas = $hoja->toArray(null, true, true, false);
            foreach ($filas as $i => $fila) {
                $norm = array_map(fn ($t) => trim(mb_strtolower(Str::ascii(preg_replace('/\s+/u', ' ', (string) $t)))), $fila);
                if (in_array('dni', $norm, true)) return $this->filasServicio($filas, $i, $norm, $hoja->getTitle());
            }
        }

        throw ValidationException::withMessages(['archivo' => 'No parece el registro de Servicio al Perú: no se encontró la columna «DNI».']);
    }

    private function filasServicio(array $filas, int $cab, array $t, string $hoja): array
    {
        $col = function ($que, $evitar = null) use ($t) {
            foreach ($t as $i => $x) if ($x !== '' && str_contains($x, $que) && (! $evitar || ! str_contains($x, $evitar))) return $i;

            return null;
        };
        $c = [
            'nombre' => $col('nombre'), 'dni' => array_search('dni', $t, true), 'no_ubicable' => $col('no es posible'),
            'ext_sol' => $col('solicito extension'), 'ext_ok' => $col('extension aceptada'), 'ext_2' => $col('segunda'),
            'servicio' => $col('hizo servicio'), 'ayuda' => $col('ayuda con tramite'), 'docs' => $col('presento documentos'),
            'tiene_res' => $col('cuenta con resolucion', 'cumplimiento'), 'res' => $col('resolucion de cumplimiento') ?? $col('resolucion nro'),
            'trabajo' => $col('trabajando'), 'obs25' => $col('observaciones 2025'), 'obs26' => $col('observaciones al 2026') ?? $col('2026'),
        ];
        $v = fn ($r, $k) => $c[$k] === null ? '' : trim(preg_replace('/\s+/u', ' ', (string) ($r[$c[$k]] ?? '')));
        $x = fn ($r, $k) => $v($r, $k) !== '' && $v($r, $k) !== '-';

        $porDni = User::where('condicion', 'Egresado')->whereNotNull('dni')->get(['id', 'dni', 'name', 'apellidos'])
            ->keyBy(fn ($u) => str_pad(preg_replace('/\D/', '', (string) $u->dni), 8, '0', STR_PAD_LEFT));

        $emparejadas = $sin = [];
        foreach (array_slice($filas, $cab + 1, null, true) as $i => $r) {
            $dni = preg_replace('/\D/', '', $v($r, 'dni'));
            if (strlen($dni) < 7) continue; // títulos, leyenda o filas vacías
            $dni = str_pad($dni, 8, '0', STR_PAD_LEFT);
            $u = $porDni->get($dni);
            if (! $u) { $sin[] = ['fila' => $i + 1, 'nombre' => $v($r, 'nombre'), 'motivo' => 'DNI no encontrado entre los egresados']; continue; }

            // «Hizo Servicio al Perú»: los códigos de la leyenda van en la columna y las 4 siguientes.
            $codigos = $c['servicio'] === null ? [] : collect(range($c['servicio'], $c['servicio'] + 4))
                ->map(fn ($j) => strtoupper(trim((string) ($r[$j] ?? ''))))->filter()->all();
            $estado = collect(['X', 'P', 'AC', 'I', 'N'])->first(fn ($k) => in_array($k, $codigos, true));
            $seg = strtoupper($v($r, 'ext_2'));

            $emparejadas[] = ['fila' => $i + 1, 'user_id' => $u->id, 'egresado' => trim($u->apellidos . ', ' . $u->name, ', '), 'datos' => [
                'no_ubicable' => $x($r, 'no_ubicable'), 'extension_solicitada' => $x($r, 'ext_sol'), 'extension_aceptada' => $x($r, 'ext_ok'),
                'segunda_extension' => in_array($seg, ['X', 'NC'], true) ? $seg : null,
                'estado_servicio' => $estado ? ServicioPeru::CODIGOS[$estado] : null,
                'ayuda_tramite' => Str::limit($v($r, 'ayuda'), 80, '') ?: null, 'documentos_pronabec' => Str::limit($v($r, 'docs'), 80, '') ?: null,
                'tiene_resolucion' => $x($r, 'tiene_res') || $v($r, 'res') !== '', 'resolucion' => Str::limit($v($r, 'res'), 200, '') ?: null,
                'trabajo' => $v($r, 'trabajo') ?: null, 'observaciones_2025' => $v($r, 'obs25') ?: null, 'observaciones_2026' => $v($r, 'obs26') ?: null,
            ]];
        }
        $porPersona = collect($emparejadas)->keyBy('user_id');

        return ['hoja' => trim($hoja), 'total' => count($emparejadas) + count($sin), 'emparejadas' => $porPersona->sortBy('egresado')->values()->all(),
            'duplicadas' => count($emparejadas) - $porPersona->count(), 'sin_coincidencia' => $sin, 'ambiguas' => [], 'aproximadas' => 0];
    }
}
