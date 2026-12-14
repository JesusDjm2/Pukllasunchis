<?php

namespace App\Services\SeguimientoEgresado;

use App\Models\SeguimientoEgresado\Campana;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Formulario de seguimiento de egresados: plantilla base y una copia por campaña.
 *
 * Las preguntas del núcleo (las que leen el padrón, los informes de corte y el mapa) no se borran ni cambian de tipo:
 * Coordinación edita su texto y su ayuda, y oculta las opcionales. Además agrega preguntas propias de la campaña, que se
 * guardan en la respuesta bajo «extra.<clave>». La copia de una campaña queda fija desde su primera respuesta, para que
 * todas las respuestas de la campaña sean comparables; los cambios se hacen entonces en la plantilla base.
 *
 * Estructura guardada (JSON): {textos: {clave: texto}, ayudas: {clave: texto}, ocultas: [clave], extras: [pregunta]}.
 * Solo guarda lo que difiere del catálogo: los textos por defecto viven aquí y en public/js/perfil-egresado.js.
 */
class FormularioSeguimientoService
{
    public const TIPOS_EXTRA = [
        'texto' => 'Respuesta corta',
        'parrafo' => 'Párrafo',
        'opcion' => 'Una opción de una lista',
        'si_no' => 'Sí / No',
        'numero' => 'Número',
        'fecha' => 'Fecha',
    ];

    private const MAX_EXTRAS = 30;

    /**
     * Preguntas del núcleo por sección: clave => [texto por defecto, ¿se puede ocultar?].
     * Las claves usan «*» por cada empleo (trabajos.*.cargo). No se pueden ocultar las que sostienen el padrón,
     * los informes, el mapa, la clasificación MINEDU/EIB ni los flujos de apoyo y discrepancia.
     */
    public function catalogo(): array
    {
        return [
            '1 · Contacto y residencia' => [
                'contacto.nombre_preferido' => ['¿Cómo prefieres que te llamemos? (opcional)', true],
                'contacto.programa' => ['¿De qué programa egresaste?', false], // solo si la escuela no tiene el dato
                'contacto.egreso' => ['¿En qué año egresaste?', false], // solo si la escuela no tiene el dato
                'contacto.correo' => ['Confirma tu correo electrónico (coloca el correo que usas más seguido)', false],
                'contacto.telefono' => ['Número de contacto actual', false],
                'contacto.medio' => ['¿Qué medio prefieres para que nos comuniquemos contigo?', true],
                'residencia' => ['¿Dónde vives actualmente?', false],
                'discrepancia.reportar' => ['Solicitar revisión de discrepancia en mi programa, egreso o titulación oficial', false],
                'discrepancia.detalle' => ['Describe el dato oficial que requiere verificación por Secretaría Académica o Coordinación', false],
            ],
            '2 · Trabajo y trayectoria laboral' => [
                'trabaja' => ['¿Actualmente realizas algún trabajo remunerado, por cuenta propia o para una institución?', false],
                'busqueda' => ['¿Estás buscando trabajo o nuevas oportunidades laborales?', true],
                'trabajos.*.institucion' => ['Institución, organización o trabajo independiente', false],
                'trabajos.*.cargo' => ['¿Qué función realizas?', false],
                'trabajos.*.inicio' => ['Fecha de inicio (opcional)', true],
                'trabajos.*.fin' => ['Fecha de fin (solo si concluyó)', false],
                'trabajos.*.educativo' => ['Trabajo en el sector educativo', false],
                'trabajos.*.docencia' => ['Realizo docencia', false],
                'trabajos.*.codigo_modular' => ['Código modular del servicio educativo (7 dígitos)', false],
                'trabajos.*.modalidad' => ['Modalidad educativa', false],
                'trabajos.*.nivel' => ['Nivel o ciclo educativo', false],
                'trabajos.*.caracteristica' => ['Característica de la institución', false],
                'trabajos.*.aula' => ['Organización del aula que atiendes', false],
                'trabajos.*.area' => ['Área geográfica del servicio', false],
                'trabajos.*.eib' => ['¿Tu institución está registrada como prestadora del servicio EIB?', false],
                'trabajos.*.forma_eib' => ['Forma de atención EIB', false],
                'trabajos.*.escenario' => ['Escenario sociocultural y lingüístico', false],
                'trabajos.*.lenguas' => ['¿Qué lengua o lenguas utilizas para enseñar?', false],
                'trabajos.*.lugar' => ['Lugar de trabajo', false],
            ],
            '3 · Formación y acompañamiento' => [
                'formacion.estudios' => ['¿Actualmente realizas otros estudios o alguna formación?', true],
                'formacion.temas' => ['¿Qué te gustaría aprender o fortalecer? Puedes indicar varios temas', true],
                'formacion.prioridad' => ['¿Qué tema sería prioritario para ti?', true],
                'formacion.compartir' => ['¿Qué saber, experiencia o recurso te gustaría compartir?', true],
                'apoyo.solicitar' => ['Quiero que una persona del equipo se comunique conmigo', false],
                'apoyo.tema' => ['¿Sobre qué tema?', false],
                'apoyo.detalle' => ['Cuéntanos lo que consideres necesario (opcional)', false],
            ],
            '4 · Vínculo con las comunidades (opcional)' => [
                'comunidad.desde' => ['¿Desde cuándo mantienes este vínculo? (opcional)', true],
                'comunidad.actividades' => ['¿Qué actividades realizas o compartes con la comunidad?', true],
                'comunidad.influencia' => ['¿Tu formación en Pukllasunchis influyó en tu decisión de trabajar o contribuir en una comunidad?', true],
                'comunidad.relato' => ['¿De qué manera? (opcional)', true],
                'comunidad.apoyo' => ['¿Qué apoyo te ayudaría a continuar ese trabajo o participación?', true],
            ],
            '5 · Encuentros y talleres (opcional)' => [
                'encuentros.lugar' => ['¿Qué lugar te queda más cómodo para las reuniones de egresados? Puedes proponer varias localidades', true],
                'encuentros.laborales' => ['¿Qué días y horarios tienes disponibles en días laborales?', true],
                'encuentros.fin_semana' => ['¿Qué días y horarios tienes disponibles los fines de semana?', true],
                'encuentros.variable' => ['Mi disponibilidad varía', true],
            ],
        ];
    }

    /** Catálogo plano: clave => [texto, ocultable]. */
    private function nucleo(): array
    {
        return array_merge(...array_values($this->catalogo()));
    }

    public function disponible(): bool
    {
        return Schema::hasTable('egresado_formularios');
    }

    /** Plantilla base (se crea vacía la primera vez: usa todos los textos del catálogo). */
    public function plantilla(): object
    {
        $fila = DB::table('egresado_formularios')->whereNull('campana_id')->first();
        if (! $fila) {
            DB::table('egresado_formularios')->insert(['campana_id' => null, 'estructura' => json_encode($this->vacia()),
                'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $fila = DB::table('egresado_formularios')->whereNull('campana_id')->first();
        }

        return $fila;
    }

    /**
     * Formulario de una campaña (o la plantilla si no hay campaña). La copia de la campaña se crea desde la plantilla
     * la primera vez que se pide, así cubre campañas creadas desde cualquier pantalla.
     */
    public function deCampana(?int $campanaId): object
    {
        if (! $campanaId) return $this->plantilla();
        $fila = DB::table('egresado_formularios')->where('campana_id', $campanaId)->first();
        if ($fila) return $fila;
        abort_unless(Campana::whereKey($campanaId)->exists(), 404, 'La campaña no existe.');
        $base = $this->plantilla();
        DB::table('egresado_formularios')->insertOrIgnore(['campana_id' => $campanaId, 'estructura' => $base->estructura,
            'version' => 1, 'actualizado_por' => $base->actualizado_por, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('egresado_formularios')->where('campana_id', $campanaId)->first();
    }

    /** Respuestas ya recibidas con este formulario (perfiles confirmados + formularios sin sesión). */
    public function respuestas(object $formulario): int
    {
        if (! $formulario->campana_id) return 0;
        $n = Schema::hasColumn('egresado_perfil_versiones', 'campana_id')
            ? DB::table('egresado_perfil_versiones')->where('campana_id', $formulario->campana_id)->count() : 0;

        return $n + DB::table('egresado_respuestas_publicas')->where('campana_id', $formulario->campana_id)->count();
    }

    /** La copia de una campaña queda fija desde su primera respuesta; la plantilla base siempre se puede editar. */
    public function bloqueado(object $formulario): bool
    {
        return $formulario->campana_id && $this->respuestas($formulario) > 0;
    }

    /** Estructura guardada, completada con los valores por defecto. */
    public function estructura(object $formulario): array
    {
        return array_replace($this->vacia(), json_decode($formulario->estructura, true) ?: []);
    }

    /** Configuración que recibe public/js/perfil-egresado.js (textos completos, ayudas, ocultas y extras). */
    public function paraFormulario(?int $campanaId): array
    {
        if (! $this->disponible()) return ['id' => null, 'version' => null, 'campana_id' => null, 'textos' => [], 'ayudas' => [], 'ocultas' => [], 'extras' => []];
        $f = $this->deCampana($campanaId);
        $e = $this->estructura($f);
        $textos = array_map(fn ($p) => $p[0], $this->nucleo());

        return [
            'id' => (int) $f->id, 'version' => (int) $f->version, 'campana_id' => $f->campana_id ? (int) $f->campana_id : null,
            'textos' => array_replace($textos, $e['textos']),
            'ayudas' => $e['ayudas'], 'ocultas' => $e['ocultas'], 'extras' => $e['extras'],
        ];
    }

    /**
     * Guarda los cambios de Coordinación. $input viene del editor: textos[clave], ayudas[clave], visibles[clave],
     * extras[i][clave|etiqueta|tipo|opciones|obligatoria|ayuda].
     */
    public function actualizar(object $formulario, array $input, int $userId): void
    {
        if ($this->bloqueado($formulario)) {
            throw ValidationException::withMessages(['formulario' => 'Esta campaña ya tiene respuestas: su formulario quedó fijo. Haz los cambios en la plantilla base para la próxima campaña.']);
        }
        $nucleo = $this->nucleo();
        $textos = $ayudas = [];
        $ocultas = [];
        foreach ($nucleo as $clave => [$porDefecto, $ocultable]) {
            $t = trim((string) ($input['textos'][$clave] ?? ''));
            if ($t !== '' && $t !== $porDefecto) $textos[$clave] = Str::limit($t, 300, '');
            $a = trim((string) ($input['ayudas'][$clave] ?? ''));
            if ($a !== '') $ayudas[$clave] = Str::limit($a, 300, '');
            if ($ocultable && empty($input['visibles'][$clave])) $ocultas[] = $clave;
        }

        $extras = [];
        $usadas = [];
        foreach (array_values($input['extras'] ?? []) as $i => $p) {
            $etiqueta = trim((string) ($p['etiqueta'] ?? ''));
            if ($etiqueta === '') continue;
            $tipo = $p['tipo'] ?? 'texto';
            if (! isset(self::TIPOS_EXTRA[$tipo])) {
                throw ValidationException::withMessages(["extras.$i.tipo" => 'Tipo de pregunta no válido.']);
            }
            $opciones = [];
            if ($tipo === 'opcion') {
                $opciones = collect(preg_split('/\r\n|\r|\n/', (string) ($p['opciones'] ?? '')))
                    ->map(fn ($o) => Str::limit(trim($o), 150, ''))->filter()->unique()->values()->all();
                if (count($opciones) < 2) {
                    throw ValidationException::withMessages(["extras.$i.opciones" => "«{$etiqueta}»: escribe al menos dos opciones, una por línea."]);
                }
            }
            $clave = preg_match('/^p_[a-z0-9]{6}$/', (string) ($p['clave'] ?? '')) ? $p['clave'] : 'p_'.Str::lower(Str::random(6));
            while (isset($usadas[$clave])) $clave = 'p_'.Str::lower(Str::random(6));
            $usadas[$clave] = true;
            $extras[] = ['clave' => $clave, 'etiqueta' => Str::limit($etiqueta, 300, ''), 'tipo' => $tipo, 'opciones' => $opciones,
                'obligatoria' => ! empty($p['obligatoria']), 'ayuda' => Str::limit(trim((string) ($p['ayuda'] ?? '')), 300, '')];
        }
        if (count($extras) > self::MAX_EXTRAS) {
            throw ValidationException::withMessages(['extras' => 'Máximo '.self::MAX_EXTRAS.' preguntas propias por formulario.']);
        }

        DB::transaction(function () use ($formulario, $textos, $ayudas, $ocultas, $extras, $userId) {
            $actual = DB::table('egresado_formularios')->where('id', $formulario->id)->lockForUpdate()->first();
            if ($this->bloqueado($actual)) {
                throw ValidationException::withMessages(['formulario' => 'La campaña recibió su primera respuesta mientras editabas: el formulario quedó fijo.']);
            }
            DB::table('egresado_formularios')->where('id', $actual->id)->update([
                'estructura' => json_encode(compact('textos', 'ayudas', 'ocultas', 'extras'), JSON_UNESCAPED_UNICODE),
                'version' => $actual->version + 1, 'actualizado_por' => $userId, 'updated_at' => now(),
            ]);
        });
    }

    /**
     * Valida las respuestas a las preguntas propias contra el formulario con que se respondió. Descarta claves que no
     * pertenecen al formulario. Con $exigirObligatorias (envío definitivo) exige las marcadas como obligatorias.
     */
    public function validarExtras(array $config, array $respuestas, bool $exigirObligatorias = true): array
    {
        $limpio = [];
        $errores = [];
        foreach ($config['extras'] ?? [] as $p) {
            $v = $respuestas[$p['clave']] ?? null;
            $v = is_string($v) ? trim($v) : $v;
            if ($v === null || $v === '') {
                if ($exigirObligatorias && $p['obligatoria']) $errores['extra.'.$p['clave']] = "Responde: «{$p['etiqueta']}».";
                continue;
            }
            if (! is_scalar($v)) { $errores['extra.'.$p['clave']] = "Respuesta no válida en «{$p['etiqueta']}»."; continue; }
            $v = (string) $v;
            $ok = match ($p['tipo']) {
                'opcion' => in_array($v, $p['opciones'], true),
                'si_no' => in_array($v, ['si', 'no'], true),
                'numero' => is_numeric($v),
                'fecha' => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false,
                'texto' => mb_strlen($v) <= 300,
                default => mb_strlen($v) <= 2000,
            };
            if (! $ok) { $errores['extra.'.$p['clave']] = "Respuesta no válida en «{$p['etiqueta']}»."; continue; }
            $limpio[$p['clave']] = $p['tipo'] === 'numero' ? $v + 0 : $v;
        }
        if ($errores) throw ValidationException::withMessages($errores);

        return $limpio;
    }

    /**
     * Campaña a la que se atribuye la respuesta del propio egresado: una campaña en curso en la que está asignado o
     * cuyo público lo incluye (primero donde está asignado; luego la que vence antes). Null si no hay ninguna.
     */
    public function campanaParaEgresado(int $userId): ?int
    {
        return app(CampanaFlujoService::class)->campanasEnCursoDe($userId)->first()?->id;
    }

    /**
     * Crea el formulario de una campaña nueva copiando el de otra campaña (o la plantilla base si no se indica).
     * La copia parte en versión 1 y se puede editar hasta su primera respuesta.
     */
    public function copiarDe(int $campanaId, ?int $origenCampanaId): object
    {
        $origen = $origenCampanaId
            ? DB::table('egresado_formularios')->where('campana_id', $origenCampanaId)->first() ?? $this->plantilla()
            : $this->plantilla();
        DB::table('egresado_formularios')->updateOrInsert(['campana_id' => $campanaId], [
            'estructura' => $origen->estructura, 'version' => 1, 'actualizado_por' => auth()->id(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('egresado_formularios')->where('campana_id', $campanaId)->first();
    }

    private function vacia(): array
    {
        return ['textos' => [], 'ayudas' => [], 'ocultas' => [], 'extras' => []];
    }
}
