<?php

namespace App\Http\Controllers;

use App\Mail\NotificacionRegistro;
use App\Models\Calificacionesppd;
use App\Models\Ciclo;
use App\Models\Competencia;
use App\Models\Curso;
use App\Models\Departamento;
use App\Models\Docente;
use App\Models\MatriculaPpd;
use App\Models\PeriodoActual;
use App\Models\PeriodoActualPpd;
use App\Models\ppd;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PpdController extends Controller
{
    /* public function index(Request $request)
    {
        $alumno = auth()->user()->alumnoB;
        if ($alumno) {
            $alumno->load([
                'user.programa.ciclos.cursos',
                'ciclo.cursos.docentes' => fn ($q) => $q->orderBy('nombre', 'asc'),
            ]);
            $cursos = $alumno->user
                ->programa
                ->ciclos
                ->flatMap->cursos
                ->sortBy('nombre')
                ->values();
        } else {
            $cursos = collect();
        }

        return view('alumnos.ppd.index', compact('alumno', 'cursos'));
    }
 */
    public function index(Request $request)
    {
        $usuario = auth()->user();
        if ($usuario?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet');
        }

        $alumno = $usuario?->alumnoB;

        if ($alumno) {
            // Obtener todos los cursos del programa a través de los ciclos
            $programa = $this->resolverProgramaPpd($alumno);

            $cursos = $programa
                ? Curso::whereHas('ciclo', function ($query) use ($programa) {
                    $query->where('programa_id', $programa->id);
                })
                    ->with(['ciclo', 'docentes' => fn ($q) => $q->orderBy('nombre'), 'silabos', 'silabosPdf'])
                    ->orderBy('ciclo_id')
                    ->orderBy('nombre')
                    ->get()
                : collect();
        } else {
            $cursos = collect();
        }

        $periodoActualPpd = PeriodoActualPpd::where('actual', true)->first();
        $matriculaActual = ($alumno && $periodoActualPpd)
            ? $alumno->matriculaEnPeriodo($periodoActualPpd->id)
            : null;
        $formularioHabilitado = $periodoActualPpd?->formulario_habilitado ?? false;

        // Los sílabos (de FID y PPD) siempre se rigen por el periodo FID: es el
        // único "periodo actual" que usa el sistema de sílabos.
        $periodoActual = PeriodoActual::where('actual', true)->first();

        // Titulación: PPD puede iniciar desde el Ciclo I (programa de un año). Con proceso → su avance;
        // sin proceso pero habilitado → la guía de pasos.
        $usuario = auth()->user();
        $seguimientoTitulacion = $usuario->seguimientoTitulacion()
            ->with('estadoTitulacion', 'pti.asesor', 'tesis.asesor', 'actas', 'resoluciones')->first();
        $guiaTitulacion = ! $seguimientoTitulacion && \App\Http\Controllers\Titulacion\TitulacionController::puedeIniciar($usuario);

        return view('alumnos.ppd.index', compact(
            'alumno', 'cursos', 'periodoActualPpd', 'matriculaActual', 'formularioHabilitado', 'periodoActual',
            'seguimientoTitulacion', 'guiaTitulacion'
        ));
    }

    public function form()
    {
        $programas = Programa::all();
        $ciclos = Ciclo::all();
        $user = auth()->user();
        if ($user) {
            return view('alumnos.vistasAlumnos.formulario', compact('programas', 'ciclos', 'user'));
        }

        return view('alumnos.vistasAlumnos.postulantes');
    }

    public function create()
    {
        $programas = Programa::all();
        $ciclos = Ciclo::all();
        $user = auth()->user();

        return view('alumnos.vistasAlumnos.formulario', compact('user', 'programas', 'ciclos'));
    }

    public function calificacionesppd()
    {
        $alumno = auth()->user()->alumnoB;
        if (! $alumno) {
            return view('alumnos.ppd.calificaciones')->with('mensaje', 'No tienes ciclo asignado.');
        }

        $programa = $this->resolverProgramaPpd($alumno);
        if (! $programa) {
            return view('alumnos.ppd.calificaciones')->with('mensaje', 'No tienes un programa asignado.');
        }

        $ciclosConCursos = Ciclo::where('programa_id', $programa->id)
            ->with([
                'cursos' => function ($query) use ($alumno) {
                    $query->with([
                        'competencias',
                        'docentes',
                        'calificacionesppd' => function ($q) use ($alumno) {
                            $q->where('ppd_id', $alumno->id);
                        },
                    ])->orderBy('nombre');
                },
            ])
            ->get()
            ->sortBy(fn ($ciclo) => $ciclo->ordenCiclo())
            ->values();

        // Notas del período actual: el alumno solo las ve desde la fecha de publicación de su semestre
        // (Ciclo I / Ciclo II). Antes de esa fecha no se envían a la vista. Sin caché: la del período
        // actual puede ser de antes de que existieran las columnas de publicación.
        $periodo = PeriodoActualPpd::where('actual', true)->first();
        foreach ($ciclosConCursos as $ciclo) {
            $semestre = PeriodoActualPpd::semestreDeCiclo($ciclo);
            $ciclo->notasPublicadas = ! $periodo || $periodo->notasPublicadas($semestre);
            $ciclo->fechaPublicacion = $periodo?->fechaPublicacion($semestre);
            if (! $ciclo->notasPublicadas) {
                $ciclo->cursos->each(fn ($curso) => $curso->setRelation('calificacionesppd', collect()));
            }
        }

        return view('alumnos.ppd.calificaciones', compact('alumno', 'ciclosConCursos', 'programa'));
    }

    /**
     * Programa PPD real de un alumno de profesionalización docente.
     *
     * En registros antiguos el propio `programa_id` del alumno PPD quedó
     * desalineado (apuntando a un programa de FID, p.ej. 1 = "Programa
     * Inicial") mientras que el `programa_id` de su usuario sí conserva el
     * programa PPD correcto. Como consecuencia, pantallas que confiaban
     * ciegamente en `$alumno->programa` (o en `$alumno->ciclo->programa`)
     * terminaban listando cursos de FID en vez de los de PPD. Aquí se usa
     * el programa del alumno solo si es efectivamente de PPD; si no, se cae
     * al del usuario.
     */
    private function resolverProgramaPpd(ppd $alumno): ?Programa
    {
        $programa = $alumno->programa;
        if ($programa?->esPpd()) {
            return $programa;
        }

        $programaUsuario = $alumno->user?->programa;
        if ($programaUsuario?->esPpd()) {
            return $programaUsuario;
        }

        return $programa ?: $programaUsuario;
    }

    public function store(Request $request)
    {
        // 1. VALIDACIÓN PRINCIPAL (usando las reglas del modelo)
        $validator = \Validator::make($request->all(), ppd::getValidationRules());

        if ($validator->fails()) {
            \Log::info('Errores de validación principal:', $validator->errors()->toArray());

            return back()->withErrors($validator)->withInput();
        }

        // 2. VALIDACIONES ADICIONALES (las que no están en las reglas)
        $erroresExtra = [];

        // Verificar que número y referencia sean diferentes
        if ($request->numero === $request->numero_referencia) {
            $erroresExtra['numero'] = 'El campo Número y Número de referencia deben ser diferentes.';
        }

        // Verificar arrays vacíos - CORRECCIÓN IMPORTANTE
        // Verificar si el campo existe Y está vacío
        if (! $request->has('bienes_vivienda') || empty($request->bienes_vivienda)) {
            $erroresExtra['bienes_vivienda'] = 'Debe seleccionar al menos un bien de vivienda.';
        }

        if (! $request->has('otros_servicios') || empty($request->otros_servicios)) {
            $erroresExtra['otros_servicios'] = 'Debe seleccionar al menos un Servicio Adicional en Vivienda.';
        }

        if (! $request->has('habilidades') || empty($request->habilidades)) {
            $erroresExtra['habilidades'] = 'Debe seleccionar al menos una opción en Habilidades.';
        }

        // Si hay errores extra, devolver
        if (! empty($erroresExtra)) {
            \Log::info('Errores extra:', $erroresExtra);

            return back()->withInput()->withErrors($erroresExtra);
        }

        // 3. PROCESAR DATOS ESPECIALES
        try {
            // Procesar número de comprobante
            $userInput = $request->input('num_comprobante');

            if ($userInput) { // Verificar que no sea null
                if (stripos($userInput, 'Beca') !== false) {
                    $counter = ppd::where('num_comprobante', 'like', 'Beca%')->count() + 1;
                    $request->merge(['num_comprobante' => 'Beca_'.$counter]);
                } elseif (stripos($userInput, 'AMANTANI') !== false) {
                    $counter = ppd::where('num_comprobante', 'like', 'AMANTANI%')->count() + 1;
                    $request->merge(['num_comprobante' => 'AMANTANI_'.$counter]);
                } elseif (stripos($userInput, 'deuda') !== false) {
                    $counter = ppd::where('num_comprobante', 'like', 'Deudor%')->count() + 1;
                    $request->merge(['num_comprobante' => 'Deudor_'.$counter]);
                }
            }

            // Procesar arrays a strings - Verificar que existan antes de implode
            $bienes = $request->has('bienes_vivienda') ? implode(',', $request->bienes_vivienda) : '';
            $otrosServicios = $request->has('otros_servicios') ? implode(',', $request->otros_servicios) : '';
            $talentos = $request->has('habilidades') ? implode('-', $request->habilidades) : '';

            // 4. PREPARAR DATOS PARA CREACIÓN
            $camposPermitidos = (new ppd)->getFillable();
            $datosCreacion = $request->only($camposPermitidos);

            // Agregar los arrays procesados
            $datosCreacion['bienes_vivienda'] = $bienes;
            $datosCreacion['otros_servicios'] = $otrosServicios;
            $datosCreacion['habilidades'] = $talentos;

            // Log para depuración
            \Log::info('Datos a crear:', $datosCreacion);

            // 5. CREAR REGISTRO
            $nuevoAlumno = ppd::create($datosCreacion);

            // 6. REDIRECCIONAR
            if (auth()->check()) {
                if (method_exists(ppd::class, 'asociarPorEmail')) {
                    ppd::asociarPorEmail($nuevoAlumno->email);
                }

                return redirect()->route('ppd.index')->with('success', 'Alumno registrado exitosamente!');
            } else {
                return redirect()->route('index')->with('success', 'Has sido registrado exitosamente. Te enviaremos un correo con tus credenciales de acceso.');
            }

        } catch (\Exception $e) {
            // Log del error para debugging
            \Log::error('Error al registrar alumno PPD: '.$e->getMessage());
            \Log::error('Stack trace: '.$e->getTraceAsString());
            \Log::error('Datos que causaron error:', $request->all());

            // Mensaje amigable para el usuario
            return back()
                ->withInput()
                ->with('error', 'Ocurrió un error al procesar el formulario: '.$e->getMessage());
        }
    }

    /* public function store(Request $request)
    {
        $validator = \Validator::make($request->all(), ppd::getValidationRules());
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }
        $numero = $request->input('numero');
        $numero_referencia = $request->input('numero_referencia');
        $lengua_1 = $request->input('lengua_1');
        $lengua_2 = $request->input('lengua_2');

        $userInput = $request->input('num_comprobante');

        if (stripos($userInput, 'Beca') !== false) {
            $counter = ppd::where('num_comprobante', 'like', 'Beca%')->count() + 1;
            $request->merge(['num_comprobante' => 'Beca_'.$counter]);
        }

        if (stripos($userInput, 'AMANTANI') !== false) {
            $counter = ppd::where('num_comprobante', 'like', 'AMANTANI%')->count() + 1;
            $request->merge(['num_comprobante' => 'AMANTANI_'.$counter]);
        }

        if (stripos($userInput, 'deuda') !== false) {
            $counter = ppd::where('num_comprobante', 'like', 'Deudor%')->count() + 1;
            $request->merge(['num_comprobante' => 'Deudor_'.$counter]);
        }

        $bienes_vivienda = $request->input('bienes_vivienda', []);
        if (empty($bienes_vivienda)) {
            return redirect()->back()->withInput()->withErrors(['bienes_vivienda' => 'Debe seleccionar al menos un bien de vivienda.']);
        }

        $bienes = implode(',', $bienes_vivienda);

        $otros_servicios = $request->input('otros_servicios', []);
        if (empty($otros_servicios)) {
            return redirect()->back()->withInput()->withErrors(['otros_servicios' => 'Debe seleccionar al menos un Servicio Adicionales en Vivienda.']);
        }
        $otrosServicios = implode(',', $otros_servicios);

        $habilidades = $request->input('habilidades', []);
        if (empty($habilidades)) {
            return redirect()->back()->withInput()->withErrors(['habilidades' => 'Debe seleccionar al menos una opción en Habilidades.']);
        }
        $talentos = implode('-', $habilidades);

        if ($numero === $numero_referencia) {
            return redirect()->back()->withInput()->withErrors(['numero' => 'El campo Número y Número de referencia deben ser diferentes.']);
        }

        if ($lengua_1 === $lengua_2) {
            return redirect()->back()->withInput()->withErrors(['lengua_1' => 'La Lengua 1 y Lengua 2 deben ser diferentes.']);
        }

        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }

        $nuevoAlumno = ppd::create(
            $request->only([
                'email',
                'dni',
                'nombres',
                'apellidos',
                'numero',
                'numero_referencia',
                'user_id',
                'programa_id',
                'ciclo_id',

                'procedencia_familiar',
                'sector_laboral',
                'lugar_nacimiento',
                'permanencia_vivienda',
                'direccion',
                'te_consideras',
                'lengua_1',
                'lengua_2',
                'estado_civil',
                'p_m_soltero',
                'num_hijos',
                'sector_socioeconomico',
                'num_comprobante',

                'convivientes',
                'quien_mantiene',
                'cant_dependientes_child',
                'cant_dependientes_old',
                'cant_dependientes_otros',
                'carrera_procedencia',
                'ano_culminaste',
                'institucion_procedencia',
                'gestion_institucion',
                'direccion_institucion',
                'dep_dist_prov_institucion',

                'estudio_beca',
                'origen_beca',
                'postulaciones_eesp',
                'postulaciones_inst_uni',
                'postulaciones_otros',
                'tipo_preparacion',
                'motivo_estudio_eesp',
                'motivo_docencia',
                'motivo_especialidad',
                'internet',
                'internet_lugar',
                'servicio_internet',
                'dispositivo_internet',
                'propio_compartido',
                'correo',
                'num_hrs_estudio',
                'forma_estudio',
                'trabajas',
                'donde_trabajas',
                'ingreso_mensual',
                'egreso',
                'hrs_laboradas_sem',
                'ayuda_economica',
                'tiempo_ayuda',
                'tipo_apoyo_formacion',
                'tipo_vivienda',
                'situacion_vivienda',
                'dormitorios_vivienda',
                'banos_vivienda',
                'material_vivienda',
                'hrs_disponibles_agua',
                'hrs_disponibles_desague',
                'hrs_disponibles_luz',
                'problemas_salud',
                'ultima_consulta',
                'motivo_consulta',
                'tipo_seguro',
                'familiar_salud',
                'frecuencia_lectura',
                'acceso_lectura',
                'visitas_museos',
                'actividades_internet',
                'tiempo_libre',
            ]) + [
                'bienes_vivienda' => $bienes,
                'otros_servicios' => $otrosServicios,
                'habilidades' => $talentos,
            ]
        );

        if (auth()->check()) {
            ppd::asociarPorEmail($nuevoAlumno->email);

            return redirect()->route('ppd.index')->with('success', 'Alumno registrado exitosamente!');
        } else {
            return redirect()->route('index')->with('success', 'Has sido registrado exitosamente, le enviaremos un correo con sus credenciales de acceso.');
        }
    } */

    public function show($id)
    {
        /* $alumno = ppd::with(['user', 'ciclo.cursos'])->findOrFail($id); */
        $alumno = ppd::with('programa.ciclos.cursos')->findOrFail($id);

        $procedencia = [
            'vivo_en_comunidad' => 'Yo aún vivo en la comunidad',
            'padres_viven_en_comunidad' => 'Mis padres aún viven en la comunidad',
            'abuelos_viven_en_comunidad' => 'Mis abuelos aún viven en la comunidad',
            'no_vivimos_en_comunidad' => 'Ya no vivimos en la comunidad',
            'familia_de_zona_urbana' => 'Procedemos de una zona urbana',
            'otra' => 'Otra',
        ];
        $consideras = [
            'quechua' => 'Quechua',
            'aymara' => 'Aymara',
            'nativo_amazonia' => 'Nativo o indígena de la Amazonía',
            'negro_moreno_zambo' => 'Negro/Moreno/Zambo mulato/Pueblo afroperuano o afrodescendiente',
            'blanco' => 'Blanco',
            'mestizo' => 'Mestizo',
            'otro_pueblo_indigena' => 'Perteneciente o parte de otro pueblo indígena u originario',
            'no_sabe_no_responde' => 'No sabe/No responde',
            'otro' => 'Otro',
        ];
        $sector = [
            'popular' => 'Popular',
            'medio' => 'Medio',
            'medio_alto' => 'Medio Alto',
            'alto' => 'Alto',
        ];

        return view('alumnos.ppd.show', [
            'alumno' => $alumno,
            'procedencia' => $procedencia,
            'consideras' => $consideras,
            'sector' => $sector,
        ]);
    }

    public function calificar(Request $request)
    {
        \App\Services\AccesoCalificaciones::autorizar($request->input('docente_id'), $request->input('curso_id'));

        if ($request->filled('alumnos_json')) {
            $decoded = json_decode((string) $request->input('alumnos_json'), true);
            if (is_array($decoded)) {
                $request->merge(['alumnos' => $decoded]);
            }
        }

        $request->validate([
            'curso_id' => 'required|exists:cursos,id',
            'docente_id' => 'required|exists:docentes,id',
            'alumnos' => 'required|array',

            'alumnos.*.proceso.*.indicador_1' => 'nullable|integer|min:0|max:20',
            'alumnos.*.proceso.*.indicador_2' => 'nullable|integer|min:0|max:20',
            'alumnos.*.proceso.*.indicador_3' => 'nullable|integer|min:0|max:20',
            'alumnos.*.proceso.*.indicador_4' => 'nullable|integer|min:0|max:20',

            'alumnos.*.final.*.indicador_1' => 'nullable|integer|min:0|max:20',
            'alumnos.*.final.*.indicador_2' => 'nullable|integer|min:0|max:20',
            'alumnos.*.final.*.indicador_3' => 'nullable|integer|min:0|max:20',

            'alumnos.*.nivel_desempeno' => 'nullable|string',
            'alumnos.*.calificacion_curso' => 'nullable|string',
            'alumnos.*.calificacion_sistema' => 'nullable|string',

            'alumnos.*.observaciones' => 'nullable|string|max:1000',
        ]);

        try {
        $curso = Curso::findOrFail($request->curso_id);
        $docente = Docente::findOrFail($request->docente_id);
        $primerNombre = explode(' ', trim($docente->nombre))[0];

        // Guardado / actualización atómica de calificaciones
        DB::transaction(function () use ($request, $curso) {
            foreach ($request->input('alumnos', []) as $alumnoId => $data) {
                $ppdId = !empty($data['ppd_id']) ? $data['ppd_id'] : null;

                // Si no llega ppd_id (inhabilitados sin alumnoB vinculado),
                // intentamos encontrar el registro PPD por user_id o por email.
                if (empty($ppdId)) {
                    // 1º intento: buscar ppd cuyo user_id coincide con el usuario
                    $ppdRecord = ppd::where('user_id', $alumnoId)->first();

                    // 2º intento: buscar ppd por el email del usuario y vincular
                    if (! $ppdRecord) {
                        $usuario = User::find($alumnoId);
                        if ($usuario) {
                            $ppdRecord = ppd::where('email', $usuario->email)->first();
                            if ($ppdRecord) {
                                // Vincular automáticamente para que próximas consultas funcionen
                                $ppdRecord->user_id = $alumnoId;
                                $ppdRecord->save();
                            }
                        }
                    }

                    $ppdId = $ppdRecord?->id;
                }

                $proceso = $data['proceso'] ?? [];
                $final   = $data['final']   ?? [];
                $pp = $pf = [];

                // Competencias 1 a 3
                foreach ([1, 2, 3] as $c) {
                    $pp["pp_c{$c}_1"] = $proceso["c{$c}"]['indicador_1'] ?? null;
                    $pp["pp_c{$c}_2"] = $proceso["c{$c}"]['indicador_2'] ?? null;
                    $pp["pp_c{$c}_3"] = $proceso["c{$c}"]['indicador_3'] ?? null;
                    $pp["pp_c{$c}_4"] = $proceso["c{$c}"]['indicador_4'] ?? null;

                    $pf["pf_c{$c}_1"] = $final["c{$c}"]['indicador_1'] ?? null;
                    $pf["pf_c{$c}_2"] = $final["c{$c}"]['indicador_2'] ?? null;
                    $pf["pf_c{$c}_3"] = $final["c{$c}"]['indicador_3'] ?? null;
                }

                $observaciones = $data['observaciones'] ?? null;
                $tieneAlgunaNotaEditable = filled($observaciones)
                    || collect([1, 2, 3])->contains(function ($c) use ($pp, $pf) {
                        return filled($pp["pp_c{$c}_1"]) || filled($pp["pp_c{$c}_2"])
                            || filled($pf["pf_c{$c}_1"]) || filled($pf["pf_c{$c}_2"]);
                    });

                $existente = $ppdId
                    ? Calificacionesppd::where('ppd_id', $ppdId)->where('curso_id', $curso->id)->first()
                    : Calificacionesppd::where('user_id', $alumnoId)->where('curso_id', $curso->id)->first();

                // No crear filas vacías en BD para alumnos que aún no tienen ninguna nota ni observación.
                if (! $existente && ! $tieneAlgunaNotaEditable) {
                    continue;
                }

                $datosExtra = [
                    'nombre'               => $data['nombre']               ?? 'Periodo 1',
                    'fecha'                => $data['fecha']                ?? now(),
                    'nivel_desempeno'      => $data['nivel_desempeno']      ?? null,
                    'calificacion_curso'   => $data['calificacion_curso']   ?? null,
                    'calificacion_sistema' => $data['calificacion_sistema'] ?? null,
                    'observaciones'        => $observaciones,
                ];

                if ($ppdId) {
                    // Alumno con registro PPD: guardar por ppd_id + curso_id
                    Calificacionesppd::updateOrCreate(
                        ['ppd_id'  => $ppdId,     'curso_id' => $curso->id],
                        array_merge($datosExtra, $pp, $pf)
                    );
                } else {
                    // Inhabilitado sin registro PPD: guardar por user_id + curso_id
                    Calificacionesppd::updateOrCreate(
                        ['user_id' => $alumnoId,  'curso_id' => $curso->id],
                        array_merge($datosExtra, $pp, $pf, ['ppd_id' => null])
                    );
                }
            }
        });

        // Volver a la pantalla de calificar (GET): misma lista que al entrar, con las notas
        // recién guardadas, y recargar la página ya no reenvía el formulario.
        return redirect()->route('competencias.calificar.ppd', [
            'docente' => $docente->id,
            'curso' => $curso->id,
            'competencias' => $request->input('competencias'),
        ])->with('success', "¡Felicidades $primerNombre! Las calificaciones se guardaron exitosamente.");
        } catch (\Throwable $e) {
            Log::error('Error al guardar calificaciones PPD', [
                'curso_id' => $request->input('curso_id'),
                'docente_id' => $request->input('docente_id'),
                'message' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'No se pudieron guardar las notas por un problema técnico. Tus datos no se perdieron: corrige e inténtalo de nuevo, o contacta a soporte si el problema continúa.');
        }
    }

    public function edit($id)
    {
        if (auth()->user()?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet')->with('info', 'Como egresado(a), no requieres realizar matrícula académica.');
        }

        $alumno = ppd::findOrFail($id);

        if (auth()->user()->hasRole('alumnoB') && auth()->user()->alumnoB?->id !== $alumno->id) {
            abort(403);
        }

        $departamentos = Departamento::with('provincias.distritos')->get();
        $departamentosData = [];
        foreach ($departamentos as $dep) {
            $departamentosData[$dep->nombre] = [
                'provincia' => [],
            ];

            foreach ($dep->provincias as $prov) {
                $departamentosData[$dep->nombre]['provincia'][$prov->nombre] =
                    $prov->distritos->pluck('nombre')->toArray();
            }
        }

        $provinciasData = [];
        $distritosData = [];
        if ($alumno->departamento && isset($departamentosData[$alumno->departamento])) {
            $provinciasData = array_keys($departamentosData[$alumno->departamento]['provincia']);

            if ($alumno->provincia && isset($departamentosData[$alumno->departamento]['provincia'][$alumno->provincia])) {
                $distritosData = $departamentosData[$alumno->departamento]['provincia'][$alumno->provincia];
            }
        }

        $periodoActualPpd = PeriodoActualPpd::where('actual', true)->first();
        $matriculaActual = $periodoActualPpd ? $alumno->matriculaEnPeriodo($periodoActualPpd->id) : null;
        $formularioHabilitado = $periodoActualPpd?->formulario_habilitado ?? false;

        $programas = Programa::all();
        $ciclos = Ciclo::all();
        $usuarioEstudiante = $alumno->user;
        $condiciones = ['Regular', 'Beca Continua', 'Beca 18', 'Beca Puklla', 'Reincorporación', 'Egresado'];

        return view('alumnos.ppd.edit', compact(
            'alumno', 'departamentosData', 'provinciasData', 'distritosData',
            'periodoActualPpd', 'matriculaActual', 'formularioHabilitado',
            'programas', 'ciclos', 'usuarioEstudiante', 'condiciones'
        ));
    }

    public function update(Request $request, ppd $profesionalización_docente)
    {
        $esPersonal = $request->user()?->hasAnyRole(['super-admin', 'admin', 'adminB', 'secretaria']);

        if (! $esPersonal && auth()->user()?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet')->with('info', 'Como egresado(a), no requieres realizar matrícula académica.');
        }

        $alumno = $profesionalización_docente;

        if (! $esPersonal && auth()->user()->hasRole('alumnoB') && auth()->user()->alumnoB?->id !== $alumno->id) {
            abort(403);
        }

        if ($esPersonal) {
            $user = $alumno->user;
            $validated = $request->validate([
                'nombres' => 'nullable|string|max:255',
                'apellidos' => 'nullable|string|max:255',
                'dni' => ['nullable', 'string', 'max:20', \Illuminate\Validation\Rule::unique('users', 'dni')->ignore($user?->id ?? 0)],
                'email' => ['nullable', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user?->id ?? 0)],
                'condicion' => 'nullable|string|max:40',
                'beca' => 'nullable|boolean',
                'programa_id' => 'nullable|exists:programas,id',
                'ciclo_id' => 'nullable|exists:ciclos,id',
                'password' => 'nullable|string|min:7',
                'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'genero' => 'nullable|string',
                'numero' => 'nullable|string|max:20',
                'numero_referencia' => 'nullable|string|max:20',
                'fecha_nacimiento' => 'nullable|date',
                'num_hijos' => 'nullable|integer|min:0',
                'num_comprobante' => 'nullable|string|max:50',
                'trabajas' => 'nullable|string',
                'departamento' => 'nullable|string|max:255',
                'provincia' => 'nullable|string|max:255',
                'distrito' => 'nullable|string|max:255',
                'direccion' => 'nullable|string|max:255',
            ]);
        } else {
            $validated = $request->validate([
                'genero' => 'required|string',
                'numero' => 'required|string|max:20',
                'numero_referencia' => 'required|string|max:20',
                'fecha_nacimiento' => 'required|date',
                'num_hijos' => 'nullable|integer|min:0',
                'num_comprobante' => 'required|string|max:50',
                'trabajas' => 'required|string',
                'departamento' => 'required|string|max:255',
                'provincia' => 'required|string|max:255',
                'distrito' => 'required|string|max:255',
                'direccion' => 'required|string|max:255',
            ]);
        }

        $periodoActualPpd = PeriodoActualPpd::where('actual', true)->first();
        $matriculaActual = $periodoActualPpd
            ? $alumno->matriculaEnPeriodo($periodoActualPpd->id)
            : null;

        if ($esPersonal) {
            // 1. Actualizar cuenta de usuario (User)
            if ($user = $alumno->user) {
                if ($request->filled('nombres')) $user->name = $request->input('nombres');
                if ($request->filled('apellidos')) $user->apellidos = $request->input('apellidos');
                if ($request->filled('dni')) $user->dni = $request->input('dni');
                if ($request->filled('email')) $user->email = $request->input('email');
                if ($request->filled('condicion')) $user->condicion = $request->input('condicion');
                if ($request->has('beca')) $user->beca = (int) $request->input('beca');
                if ($request->filled('programa_id')) $user->programa_id = (int) $request->input('programa_id');
                if ($request->filled('ciclo_id')) $user->ciclo_id = (int) $request->input('ciclo_id');
                if ($request->filled('password')) $user->password = Hash::make($request->input('password'));
                if ($request->hasFile('foto')) {
                    $foto = $request->file('foto');
                    $nombreFoto = time().'_'.$foto->getClientOriginalName();
                    $foto->move(public_path('img/estudiantes'), $nombreFoto);
                    $user->foto = $nombreFoto;
                }
                $user->save();
            }

            // 2. Actualizar modelo ppd (las columnas NOT NULL de ppds no aceptan null cuando llegan vacías)
            $campos = [
                'numero', 'numero_referencia', 'fecha_nacimiento', 'genero',
                'trabajas', 'departamento', 'provincia', 'distrito', 'direccion',
            ];
            $noNulos = ['numero', 'numero_referencia', 'fecha_nacimiento', 'trabajas', 'direccion'];
            $alumnoData = [];
            foreach ($campos as $c) {
                if ($request->has($c)) {
                    $val = $request->input($c);
                    $alumnoData[$c] = in_array($c, $noNulos, true) ? ($val ?? $alumno->{$c} ?? '') : $val;
                }
            }
            if ($request->has('num_hijos')) {
                $alumnoData['num_hijos'] = $request->filled('num_hijos') ? (int) $request->input('num_hijos') : ($alumno->num_hijos ?? 0);
            }
            if ($request->filled('nombres')) $alumnoData['nombres'] = $request->input('nombres');
            if ($request->filled('apellidos')) $alumnoData['apellidos'] = $request->input('apellidos');
            if ($request->filled('dni')) $alumnoData['dni'] = $request->input('dni');
            if ($request->filled('email')) $alumnoData['email'] = $request->input('email');
            if ($request->filled('programa_id')) $alumnoData['programa_id'] = (int) $request->input('programa_id');
            if ($request->filled('ciclo_id')) $alumnoData['ciclo_id'] = (int) $request->input('ciclo_id');
            if ($request->has('num_comprobante')) {
                $alumnoData['num_comprobante'] = $request->input('num_comprobante') ?? $alumno->num_comprobante ?? '';
            }
            $alumno->update($alumnoData);

            // 3. Actualizar datos y comprobante en la matrícula activa
            if ($matriculaActual) {
                $matUpdates = [];
                if ($request->has('num_comprobante')) {
                    $matUpdates['comprobante'] = $request->input('num_comprobante');
                }
                if ($request->filled('condicion')) {
                    $matUpdates['condicion'] = $request->input('condicion');
                }
                if ($request->filled('programa_id')) {
                    $matUpdates['programa_id'] = (int) $request->input('programa_id');
                }
                if ($request->filled('ciclo_id')) {
                    $matUpdates['ciclo_id'] = (int) $request->input('ciclo_id');
                }
                if (! empty($matUpdates)) {
                    $matriculaActual->update($matUpdates);
                }
            }

            return redirect()->route('admin')->with('success', 'Ficha técnica y datos de usuario actualizados correctamente.');
        }

        $alumno->update($validated);

        $mensajeExito = 'Datos registrados correctamente.';
        $mostrarPopupMatricula = false;

        if ($periodoActualPpd && $periodoActualPpd->formulario_habilitado) {
            $yaEstabaMatriculado = $matriculaActual !== null;

            $datosMatricula = ['fecha_completado' => now(), 'estado' => 'matriculado', 'comprobante' => $validated['num_comprobante']];

            // PPD es anual pero se matricula por semestre: cada semestre es su propia matrícula
            // (antes la del 2.º sobrescribía a la del 1.º y heredaba "voucher verificado").
            $matricula = MatriculaPpd::updateOrCreate(
                ['ppd_id' => $alumno->id, 'periodo_actual_ppd_id' => $periodoActualPpd->id, 'semestre' => $periodoActualPpd->semestre_matricula ?? 1],
                $datosMatricula
            );
            $nombrePeriodo = $periodoActualPpd->nombre.' · '.$matricula->semestre_etiqueta;

            // El correo institucional (a cobranzas/admin) sí se sigue enviando automáticamente:
            // es la señal para que verifiquen el voucher. El correo con la ficha AL ALUMNO ya no
            // se envía aquí — solo cuando cobranzas lo marque como verificado y presione "Enviar
            // ficha" desde el listado de Matriculados PPD.
            if (! $yaEstabaMatriculado) {
                try {
                    Mail::to(config('services.notificaciones.emails'))
                        ->send(new NotificacionRegistro($alumno, $periodoActualPpd));
                } catch (\Exception $e) {
                    Log::error('Error enviando email de matrícula PPD (update): '.$e->getMessage());
                }
            }

            if ($matricula->ficha_enviada_at) {
                $mensajeExito = "Ya estás matriculado para el periodo actual: {$nombrePeriodo}. Tu ficha de matrícula ya fue enviada a tu correo.";
            } else {
                $mensajeExito = $yaEstabaMatriculado
                    ? "Ya estás matriculado para el periodo actual: {$nombrePeriodo}."
                    : "¡Matrícula completada! Ya estás matriculado para el periodo actual: {$nombrePeriodo}. Se ha notificado a la institución.";
                $mostrarPopupMatricula = true;
            }
        }

        return redirect()->route('ppd.index')
            ->with('success', $mensajeExito)
            ->with('mostrar_popup_matricula', $mostrarPopupMatricula);
    }

    public function formatos()
    {
        return view('alumnos.formatos.formato-ppd');
    }
}
