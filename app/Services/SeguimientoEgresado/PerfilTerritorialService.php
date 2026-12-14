<?php

namespace App\Services\SeguimientoEgresado;

use App\Models\User;
use App\Models\SeguimientoEgresado\Caso;
use App\Models\SeguimientoEgresado\Actualizacion;
use App\Models\SeguimientoEgresado\EpisodioLaboral;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PerfilTerritorialService
{
    public function validar(array $input, bool $borrador = false): array
    {
        $rules = [
            'contacto_alterno'=>'sometimes|array:autorizado,nombre,telefono,correo',
            'contacto_alterno.autorizado'=>'nullable|boolean',
            'contacto_alterno.nombre'=>'nullable|string|max:150',
            'contacto_alterno.telefono'=>'nullable|string|max:30',
            'contacto_alterno.correo'=>'nullable|email|max:150',
            'contacto' => 'sometimes|array:nombre_preferido,correo,telefono,medio,programa,egreso',
            'contacto.nombre_preferido' => 'nullable|string|max:100',
            'contacto.correo' => 'nullable|email|max:150',
            'contacto.telefono' => 'nullable|string|max:30',
            'contacto.medio' => 'nullable|in:WhatsApp,Llamada,Correo',
            'contacto.programa' => 'nullable|string|max:100',
            'contacto.egreso' => 'nullable|integer|min:1950|max:'.date('Y'),
            // Cómo quedó cada dato precargado: el egresado lo confirmó tal cual o lo actualizó.
            'verificacion' => 'sometimes|array:correo,telefono,residencia',
            'verificacion.*' => 'nullable|in:confirmado,actualizado',
            'trabaja' => 'nullable|in:si,no,prefiero_no_responder',
            'busqueda' => 'nullable|in:primer_empleo,con_experiencia,otras_oportunidades,no_busco,prefiero_no_responder',
            'trabajos' => 'sometimes|array|max:10',
            'trabajos.*' => 'array:episodio_id,institucion,cargo,inicio,fin,educativo,docencia,modalidad,nivel,caracteristica,aula,area,eib,forma_eib,escenario,lenguas,codigo_modular,lugar',
            'trabajos.*.episodio_id' => 'nullable|integer|min:1',
            'trabajos.*.institucion' => 'nullable|string|max:150',
            'trabajos.*.cargo' => 'nullable|string|max:150',
            'trabajos.*.inicio' => 'nullable|date_format:Y-m-d',
            'trabajos.*.fin' => 'nullable|date_format:Y-m-d',
            'trabajos.*.educativo' => 'nullable|boolean',
            'trabajos.*.docencia' => 'nullable|boolean',
            'trabajos.*.modalidad' => 'nullable|in:EBR,EBA,EBE,Otra',
            'trabajos.*.nivel' => 'nullable|string|max:100',
            'trabajos.*.caracteristica' => 'nullable|in:unidocente,polidocente_multigrado,polidocente_completa,no_se',
            'trabajos.*.aula' => 'nullable|in:uniedad,multiedad,un_grado,multigrado,no_corresponde',
            'trabajos.*.area' => 'nullable|in:rural,urbana,no_se',
            'trabajos.*.eib' => 'nullable|in:si,no,no_se',
            'trabajos.*.forma_eib' => 'nullable|in:fortalecimiento,revitalizacion,no_se',
            'trabajos.*.escenario' => 'nullable|integer|between:1,5',
            'trabajos.*.lenguas' => 'nullable|string|max:500',
            'trabajos.*.codigo_modular' => 'nullable|regex:/^[0-9]{7}$/',
            'encuentros' => 'sometimes|array:lugar,laborales,fin_semana,variable',
            'encuentros.lugar' => 'nullable|string|max:500',
            'encuentros.laborales' => 'nullable|string|max:500',
            'encuentros.fin_semana' => 'nullable|string|max:500',
            'encuentros.variable' => 'nullable|boolean',
            'comunidad' => 'sometimes|array:vinculos,actividades,desde,influencia,relato,apoyo',
            'comunidad.vinculos' => 'nullable|array|max:5',
            'comunidad.vinculos.*' => 'in:origen,resido,trabajo,colaboro,otro',
            'comunidad.actividades' => 'nullable|string|max:2000',
            'comunidad.desde' => 'nullable|date_format:Y-m-d',
            'comunidad.influencia' => 'nullable|in:mucho,algo,poco,nada,no_preciso',
            'comunidad.relato' => 'nullable|string|max:2000',
            'comunidad.apoyo' => 'nullable|string|max:2000',
            'formacion' => 'sometimes|array:temas,prioridad,estudios,compartir',
            'formacion.temas' => 'nullable|string|max:1000',
            'formacion.prioridad' => 'nullable|string|max:500',
            'formacion.estudios' => 'nullable|string|max:1000',
            'formacion.compartir' => 'nullable|string|max:2000',
            'apoyo' => 'sometimes|array:solicitar,tema,detalle',
            'apoyo.solicitar' => 'nullable|boolean',
            'apoyo.tema' => 'nullable|in:empleo,pedagogia,titulacion,formacion,bienestar,otro,privado',
            'apoyo.detalle' => 'nullable|string|max:2000',
            'discrepancia' => 'sometimes|array:reportar,detalle',
            'discrepancia.reportar' => 'nullable|boolean',
            'discrepancia.detalle' => 'nullable|string|max:2000',
            // Preguntas propias de la campaña: su contenido se valida contra el formulario (FormularioSeguimientoService).
            'extra' => 'sometimes|nullable|array|max:30',
            'extra.*' => 'nullable',
        ];
        foreach (['residencia', 'trabajos.*.lugar'] as $prefix) {
            $rules[$prefix] = 'sometimes|array:departamento,provincia,distrito,localidad,ubigeo,comunidad_tipo,comunidad_nombre,lugar_id,latitud,longitud';
            foreach (['departamento','provincia','distrito','localidad','comunidad_nombre'] as $field) {
                $rules["$prefix.$field"] = 'nullable|string|max:80';
            }
            $rules["$prefix.ubigeo"] = 'nullable|regex:/^[0-9]{6}$/';
            $rules["$prefix.comunidad_tipo"] = 'nullable|in:campesina,nativa,no,no_se';
            $rules["$prefix.lugar_id"] = 'nullable|integer|exists:seguimiento_lugares,id';
            $rules["$prefix.latitud"] = 'nullable|numeric|between:-90,90';
            $rules["$prefix.longitud"] = 'nullable|numeric|between:-180,180';
        }
        $data = Validator::make($input, $rules)->validate();
        foreach ($data['trabajos'] ?? [] as $i => $job) {
            if (!$borrador && empty($job['episodio_id']) && (empty($job['institucion']) || empty($job['cargo']))) {
                throw ValidationException::withMessages(["trabajos.$i.institucion" => 'Indica institución y función para registrar un empleo nuevo.']);
            }
            if (!empty($job['inicio']) && !empty($job['fin']) && $job['fin'] < $job['inicio']) {
                throw ValidationException::withMessages(["trabajos.$i.fin" => 'El fin debe ser posterior al inicio.']);
            }
            $scenario = $job['escenario'] ?? null;
            $form = $job['forma_eib'] ?? null;
            if ($scenario && (($form === 'fortalecimiento' && $scenario > 2) || ($form === 'revitalizacion' && $scenario < 3))) {
                throw ValidationException::withMessages(["trabajos.$i.escenario" => 'El escenario no corresponde a la forma de atención EIB (RM 389-2024-MINEDU).']);
            }
        }
        return $data;
    }

    public function actual(int $userId): array
    {
        $row = self::masReciente(DB::table('egresado_perfil_versiones')->where('user_id', $userId))->first();
        return $row ? json_decode($row->datos, true) : [];
    }

    /**
     * Orden de la versión vigente: la más reciente por FECHA y, a igual fecha, por id. Las versiones importadas de
     * encuestas anteriores (canal «historico») llevan su fecha original, así no tapan una respuesta más nueva
     * aunque se importen después.
     */
    public static function masReciente($query)
    {
        return $query->orderByRaw("COALESCE(created_at, '1970-01-01') DESC")->orderByDesc('id');
    }

    /** Id de la versión vigente de cada persona (mismo criterio que masReciente). */
    public static function idsVigentes(?array $userIds = null): \Illuminate\Support\Collection
    {
        $f = fn ($t) => "COALESCE($t.created_at, '1970-01-01')";

        return DB::table('egresado_perfil_versiones as v')
            ->when($userIds !== null, fn ($q) => $q->whereIn('v.user_id', $userIds ?: [0]))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('egresado_perfil_versiones as w')->whereColumn('w.user_id', 'v.user_id')
                ->whereRaw("({$f('w')} > {$f('v')} OR ({$f('w')} = {$f('v')} AND w.id > v.id))"))
            ->pluck('v.id');
    }

    public function lugar(array $place): array
    {
        $place['precision'] = 'sin_coordenadas';
        $place['fuente'] = 'declaracion_egresado';
        if (!empty($place['lugar_id'])) {
            $official = DB::table('seguimiento_lugares')->find($place['lugar_id']);
            if ($official) {
                foreach (['departamento','provincia','distrito','ubigeo','latitud','longitud','fuente','fecha_fuente'] as $key) {
                    $place[$key] = $official->$key;
                }
                if ($official->tipo === 'localidad') $place['localidad'] = $official->nombre;
                $place['precision'] = $official->tipo;
            }
        } elseif (isset($place['latitud'], $place['longitud'])) {
            $place['precision'] = 'declarada_pendiente';
        }
        if (!isset($place['latitud'], $place['longitud'])) {
            $place['latitud'] = $place['longitud'] = null;
            $place['precision'] = 'sin_coordenadas';
        }
        // La comunidad se declara por separado: una coordenada no acredita pertenencia.
        if (!in_array($place['comunidad_tipo'] ?? null, ['campesina','nativa'])) $place['comunidad_nombre'] = null;
        return $place;
    }

    /**
     * Programa y año de egreso son datos de la escuela (CampanaFlujoService::oficiales): si existen, prevalecen sobre lo
     * enviado (con $fijar) o se descartan (respuesta sin sesión, que pasa por guardar() al validarse). Solo se aceptan los
     * declarados cuando el sistema no los tiene.
     */
    public function oficiales(int $userId, array $data, bool $fijar = true): array
    {
        foreach (app(CampanaFlujoService::class)->oficiales($userId) as $clave => $valor) {
            if ($valor === null || ! in_array($clave, ['programa', 'egreso'], true)) continue;
            if ($fijar) $data['contacto'][$clave] = $valor;
            else unset($data['contacto'][$clave]);
        }
        if (isset($data['contacto']) && $data['contacto'] === []) unset($data['contacto']);

        return $data;
    }

    /** Canales de una versión del perfil: quién la registró. */
    public const CANALES = ['egresado' => 'El egresado (su cuenta)', 'entrevista' => 'Entrevista', 'formulario_publico' => 'Formulario sin sesión'];

    /**
     * Guarda una versión del perfil. $canal: egresado | entrevista | formulario_publico (por defecto se deduce:
     * el propio egresado o, si lo registra otra persona, una entrevista).
     */
    public function guardar(int $userId, array $input, ?int $campanaId = null, ?string $canal = null): array
    {
        $data = $this->oficiales($userId, $this->validar($input));
        $canal ??= (int) auth()->id() === $userId ? 'egresado' : 'entrevista';
        if (!$campanaId && (int)auth()->id()===$userId) {
            // La misma campaña cuyo formulario se le mostró (asignado o dentro del público de una campaña en curso).
            $campanaId = app(FormularioSeguimientoService::class)->campanaParaEgresado($userId);
        }
        // Preguntas propias: se validan contra el formulario de la campaña a la que se atribuye la respuesta.
        $formularios = app(FormularioSeguimientoService::class);
        $formulario = $formularios->paraFormulario($campanaId);
        // Las obligatorias ya se exigieron al enviar el formulario sin sesión; al validarlo no se vuelven a exigir.
        $data['extra'] = $formularios->validarExtras($formulario, (array) ($data['extra'] ?? []), $canal !== 'formulario_publico');
        $vinculo = \Illuminate\Support\Facades\Schema::hasColumn('egresado_perfil_versiones', 'campana_id')
            ? ['campana_id' => $campanaId, 'formulario_id' => $formulario['id'], 'formulario_version' => $formulario['version']] : [];
        return DB::transaction(function () use ($userId, $data, $campanaId, $canal, $vinculo) {
            if ($campanaId) {
                $c=\App\Models\SeguimientoEgresado\Campana::lockForUpdate()->findOrFail($campanaId);
                abort_unless(in_array(strtolower($c->estado),['activo','activa']) && (!$c->fecha_inicio || $c->fecha_inicio<=now()->toDateString()) && (!$c->fecha_fin || $c->fecha_fin>=now()->toDateString()),422,'La campaña ya no está vigente.');
            }
            User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $previous = $this->actual($userId);
            // Las preguntas propias pertenecen a cada campaña: no se arrastran de una respuesta anterior.
            unset($previous['extra']);
            $profile = array_replace_recursive($previous, $data);
            $profile['extra'] = $data['extra'];
            if (array_key_exists('trabajos', $data)) $profile['trabajos'] = $data['trabajos'];
            if (isset($data['comunidad']['vinculos'])) $profile['comunidad']['vinculos'] = $data['comunidad']['vinculos'];
            if (isset($data['residencia'])) $profile['residencia'] = $this->lugar($data['residencia']);
            foreach ($data['trabajos'] ?? [] as $i => $job) {
                $job['lugar'] = $this->lugar($job['lugar'] ?? []);
                if (($job['eib'] ?? null) !== 'si') { $job['forma_eib'] = null; $job['escenario'] = null; }
                if (!empty($job['episodio_id'])) {
                    $episode = EpisodioLaboral::where('user_id', $userId)->findOrFail($job['episodio_id']);
                } else {
                    $episode = new EpisodioLaboral(['user_id' => $userId]);
                }
                $episode->fill([
                    'institucion' => $job['institucion'] ?? $episode->institucion, 'cargo' => $job['cargo'] ?? $episode->cargo,
                    'fecha_inicio' => $job['inicio'] ?? null, 'fecha_fin' => $job['fin'] ?? null,
                    'es_actual' => (empty($job['fin']) || $job['fin'] >= now()->toDateString()) && (empty($job['inicio']) || $job['inicio'] <= now()->toDateString()),
                    'es_empleo_educativo' => (bool) ($job['educativo'] ?? false),
                    'es_docencia_directa' => (bool) ($job['docencia'] ?? false),
                    'trab_departamento' => $job['lugar']['departamento'] ?? null,
                    'trab_provincia' => $job['lugar']['provincia'] ?? null,
                    'trab_distrito' => $job['lugar']['distrito'] ?? null,
                    'fecha_captura' => now(), 'canal_registro' => $canal === 'egresado' ? 'mi_espacio' : $canal,
                ])->save();
                $job['episodio_id'] = $episode->id;
                $profile['trabajos'][$i] = $job;
            }
            // Mantener compatibilidad con padrón y analítica existentes sin duplicar personas.
            $last = Actualizacion::where('user_id', $userId)->where('estado_verificacion', 'verificado')->latest('id')->first();
            $legacy = $last ? $last->replicate() : new Actualizacion(['user_id' => $userId]);
            $legacy->fill([
                'user_id' => $userId, 'nombre_completo' => trim(User::findOrFail($userId)->name.' '.User::findOrFail($userId)->apellidos),
                'campana_id' => $campanaId, 'es_ensayo' => $campanaId ? $c->es_ensayo : false,
                'periodo_campana' => now()->year.'-'.(now()->month <= 6 ? 'I' : 'II'),
                'tipo_registro' => 'respuesta_campana', 'estado_verificacion' => 'verificado',
                'procedencia' => ['egresado' => 'intranet_autogestion', 'entrevista' => 'entrevista_docente', 'formulario_publico' => 'formulario_publico'][$canal],
                'canal' => ['egresado' => 'mi_espacio', 'entrevista' => 'llamada_docente', 'formulario_publico' => 'formulario_publico'][$canal],
                'fecha_ultima_confirmacion' => now(), 'es_confirmacion_sin_cambios' => false,
                'programa' => $profile['contacto']['programa'] ?? $last?->programa,
                'cohorte_egreso' => $profile['contacto']['egreso'] ?? $last?->cohorte_egreso,
                'correo' => $profile['contacto']['correo'] ?? null, 'telefono' => $profile['contacto']['telefono'] ?? null,
                'medio_preferido' => $profile['contacto']['medio'] ?? null,
                'res_departamento' => $profile['residencia']['departamento'] ?? null,
                'res_provincia' => $profile['residencia']['provincia'] ?? null,
                'res_distrito' => $profile['residencia']['distrito'] ?? null,
                'trabaja' => match ($profile['trabaja'] ?? null) { 'si' => 'Trabaja', 'no' => 'No trabaja', default => 'Prefiere no responder' },
                'temas_interes' => $profile['formacion']['temas'] ?? null,
                'puedo_compartir' => $profile['formacion']['compartir'] ?? null,
            ])->save();
            // Omitir un empleo en el formulario no lo cierra ni lo borra: requiere fecha de fin explícita.
            DB::table('egresado_perfil_versiones')->insert(array_filter([
                'user_id' => $userId, 'registrado_por' => auth()->id(),
                'canal' => \Illuminate\Support\Facades\Schema::hasColumn('egresado_perfil_versiones', 'canal') ? $canal : null,
                'datos' => json_encode($profile, JSON_UNESCAPED_UNICODE),
                'confirmado_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ] + $vinculo, fn ($v) => $v !== null));
            $support = $data['apoyo'] ?? [];
            if (!empty($support['solicitar']) && !empty($support['tema']) && $support !== ($previous['apoyo'] ?? [])) {
                $user = User::findOrFail($userId);
                Caso::create([
                    'codigo' => 'APOYO-'.bin2hex(random_bytes(8)), 'user_id' => $userId,
                    'nombre_egresado' => trim($user->name.' '.$user->apellidos),
                    'tema' => $support['tema'], 'responsable' => in_array($support['tema'], ['bienestar','privado']) ? 'Bienestar' : 'Coordinación de Empleabilidad',
                    'fecha_gestion' => now()->addDays(7)->toDateString(), 'estado' => 'Por revisar',
                    'proposito' => $support['detalle'] ?? 'Solicita conversar.',
                    'es_confidencial_bienestar' => in_array($support['tema'], ['bienestar','privado']),
                    'origen' => $canal === 'formulario_publico' ? 'Formulario sin sesión' : 'Mi espacio',
                ]);
            }
            $discrepancia = $data['discrepancia'] ?? [];
            if (!empty($discrepancia['reportar']) && !empty($discrepancia['detalle']) && $discrepancia !== ($previous['discrepancia'] ?? [])) {
                $user = User::findOrFail($userId);
                Caso::create([
                    'codigo' => 'REV-EXP-'.bin2hex(random_bytes(6)), 'user_id' => $userId,
                    'nombre_egresado' => trim($user->name.' '.$user->apellidos),
                    'tema' => 'Revisión de discrepancia en trayectoria oficial',
                    'responsable' => 'Coordinación de Empleabilidad',
                    'fecha_gestion' => now()->addDays(5)->toDateString(), 'estado' => 'Por revisar',
                    'proposito' => 'Diferencia reportada en ficha/entrevista (sin alterar expediente oficial): ' . $discrepancia['detalle'],
                    'es_confidencial_bienestar' => false,
                    'origen' => ['egresado' => 'Mi espacio (egresado)', 'entrevista' => 'Entrevista de campaña', 'formulario_publico' => 'Formulario sin sesión'][$canal],
                ]);
            }
            if ($campanaId) {
                \App\Models\SeguimientoEgresado\AsignacionCampana::activos()
                    ->where('campana_id', $campanaId)
                    ->where('egresado_user_id', $userId)
                    ->whereIn('estado', ['asignado', 'contactado'])
                    ->update(['estado' => 'completado']);
            }
            if ((int) auth()->id() === $userId) DB::table('egresado_perfil_borradores')->where('user_id', $userId)->delete();
            return $profile;
        });
    }

    /** Marca una respuesta sin sesión como confirmada (el egresado) o validada (el personal) tras guardarla en el perfil. */
    public function marcarRespuestaPublica(?int $respuestaId, int $userId, string $estado): void
    {
        if (! $respuestaId || ! \Illuminate\Support\Facades\Schema::hasTable('egresado_respuestas_publicas')) return;
        DB::table('egresado_respuestas_publicas')->where('id', $respuestaId)->where('user_id', $userId)->where('estado', 'por_verificar')
            ->update(['estado' => $estado, 'revisado_por' => auth()->id(), 'revisado_at' => now(), 'updated_at' => now()]);
    }

    /** Quita lo que no se respondió (vacíos, «no marcado» y listas vacías) para no borrar datos previos al aplicar. */
    public function soloRespondido(array $datos): array
    {
        $limpio = [];
        foreach ($datos as $k => $v) {
            if (is_array($v)) {
                $v = $this->soloRespondido($v);
                if ($v === []) continue;
                if (array_is_list($datos[$k])) $v = array_values($v);
            } elseif ($v === null || $v === '' || $v === false) {
                continue;
            }
            $limpio[$k] = $v;
        }

        return $limpio;
    }

    /** Campaña vigente si hay exactamente una (sin adivinar cuando concurren varias). */
    public function campanaVigenteUnica(): ?int
    {
        $ids = \App\Models\SeguimientoEgresado\Campana::query()
            ->whereIn('estado', ['activo', 'activa', 'Activo', 'Activa'])
            ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now()->toDateString()))
            ->pluck('id');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    /**
     * Respuesta del formulario sin sesión (identificado por DNI): se valida igual que el perfil y queda
     * «por verificar». No toca el perfil oficial hasta que Coordinación la valida o el egresado la confirma.
     */
    public function guardarRespuestaPublica(int $userId, array $input): int
    {
        // Sin sesión no se aceptan programa ni año de egreso si la escuela ya los tiene (se completan al validarla).
        $datos = $this->oficiales($userId, $this->validar($input), false);
        $formularios = app(FormularioSeguimientoService::class);
        // La campaña en curso que le corresponde (asignado o dentro de su público): la misma del formulario mostrado.
        $campanaId = $formularios->campanaParaEgresado($userId);
        $formulario = $formularios->paraFormulario($campanaId);
        $datos['extra'] = $formularios->validarExtras($formulario, (array) ($datos['extra'] ?? []));
        $datos = $this->soloRespondido($datos);
        if ($datos === []) {
            throw ValidationException::withMessages(['formulario' => 'Responde al menos una pregunta antes de enviar.']);
        }

        return DB::table('egresado_respuestas_publicas')->insertGetId([
            'user_id' => $userId, 'campana_id' => $campanaId,
            'formulario_id' => $formulario['id'], 'formulario_version' => $formulario['version'],
            'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE), 'estado' => 'por_verificar',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * Pasa una respuesta «por verificar» al perfil oficial (solo lo que respondió; lo demás se conserva).
     * $estado: «validada» (Coordinación) o «confirmada» (el propio egresado al entrar a su cuenta).
     */
    public function aplicarRespuestaPublica(int $respuestaId, string $estado = 'validada'): array
    {
        $r = DB::table('egresado_respuestas_publicas')->where('id', $respuestaId)->where('estado', 'por_verificar')->first();
        abort_unless($r, 404, 'La respuesta ya fue revisada.');
        $campana = $r->campana_id && \App\Models\SeguimientoEgresado\Campana::whereKey($r->campana_id)
            ->whereIn('estado', ['activo', 'activa', 'Activo', 'Activa'])
            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now()->toDateString()))->exists()
            ? (int) $r->campana_id : null;
        $datos = json_decode($r->datos, true);
        // Los empleos declarados sin sesión se suman a los que ya tenía (no reemplazan la lista).
        if (! empty($datos['trabajos'])) {
            $previos = array_map(function ($job) {
                // Campos internos del lugar que calcula el sistema (igual que hace el formulario antes de enviar).
                if (isset($job['lugar']) && is_array($job['lugar'])) unset($job['lugar']['precision'], $job['lugar']['fuente'], $job['lugar']['fecha_fuente']);
                return $job;
            }, $this->actual((int) $r->user_id)['trabajos'] ?? []);
            $datos['trabajos'] = array_merge($previos, $datos['trabajos']);
        }
        $perfil = $this->guardar((int) $r->user_id, $datos, $campana, 'formulario_publico');
        DB::table('egresado_respuestas_publicas')->where('id', $respuestaId)->update([
            'estado' => $estado, 'revisado_por' => auth()->id(), 'revisado_at' => now(), 'updated_at' => now(),
        ]);

        return $perfil;
    }

    public function desdeActualizacion(Actualizacion $actualizacion): void
    {
        if (!$actualizacion->user_id || $actualizacion->estado_verificacion !== 'verificado'
            || !\Illuminate\Support\Facades\Schema::hasTable('egresado_perfil_versiones')) return;
        $p = $this->actual((int) $actualizacion->user_id);
        foreach (['correo','telefono','programa'] as $key) if ($actualizacion->$key !== null) $p['contacto'][$key] = $actualizacion->$key;
        if ($actualizacion->cohorte_egreso) $p['contacto']['egreso'] = (int) $actualizacion->cohorte_egreso;
        foreach (['departamento','provincia','distrito'] as $key) {
            $value = $actualizacion->{'res_'.$key};
            if ($value !== null && $value !== ($p['residencia'][$key] ?? null)) {
                unset($p['residencia']['lugar_id'], $p['residencia']['latitud'], $p['residencia']['longitud']);
                $p['residencia']['precision'] = 'sin_coordenadas';
                $p['residencia'][$key] = $value;
            }
        }
        if ($actualizacion->trabaja) $p['trabaja'] = $actualizacion->trabaja === 'No trabaja' ? 'no' : (str_starts_with($actualizacion->trabaja, 'Trabaja') ? 'si' : 'prefiero_no_responder');
        DB::table('egresado_perfil_versiones')->insert([
            'user_id' => $actualizacion->user_id, 'registrado_por' => auth()->id(),
            'datos' => json_encode($p, JSON_UNESCAPED_UNICODE), 'confirmado_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function avance(array $p): array
    {
        // Solo núcleo pertinente. Comunidad, bienestar, disponibilidad y presentación son voluntarios.
        $fields = ['contacto.programa','contacto.egreso','contacto.correo','residencia.departamento','residencia.provincia','residencia.distrito','trabaja'];
        if (($p['trabaja'] ?? null) === 'si') $fields = array_merge($fields, ['trabajos.0.institucion','trabajos.0.cargo','trabajos.0.lugar.distrito']);
        $pending = array_values(array_filter($fields, fn ($f) => data_get($p, $f) === null || data_get($p, $f) === ''));
        return ['porcentaje' => (int) round(100 * (count($fields) - count($pending)) / count($fields)), 'pendientes' => $pending];
    }
}
