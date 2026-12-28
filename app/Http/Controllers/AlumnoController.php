<?php

namespace App\Http\Controllers;

use App\Mail\NotificacionRegistro;
use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\Departamento;
use App\Models\Distrito;
use App\Models\Matricula;
use App\Models\PeriodoActual;
use App\Models\PeriodoActualPpd;
use App\Models\ppd;
use App\Models\Programa;
use App\Models\Provincia;
use App\Models\Sugerencia;
use App\Models\Tutoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AlumnoController extends Controller
{
    public function index(Request $request)
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $usuario = auth()->user();
        if ($usuario?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet');
        }

        $alumno = $usuario?->alumno;

        if ($alumno) {
            $usuario = $alumno->user;
            $alumno->load('programa', 'ciclo.cursos.docentes');
            $periodoActual = PeriodoActual::where('actual', true)->first();
            $yaMatriculado = $periodoActual
                ? $alumno->matriculas()->where('periodo_actual_id', $periodoActual->id)->exists()
                : false;

            // Fuente primaria: asignaciones explícitas en alumno_cursos para el período actual.
            // Fallback: todos los cursos del ciclo propio si no hay asignaciones.
            $cursosAsignados = $periodoActual
                ? $alumno->cursosDelPeriodo($periodoActual->id)->with('ciclo', 'docentes:id,nombre')->get()
                : collect();

            $cursosDelAlumno = $cursosAsignados->isNotEmpty()
                ? $cursosAsignados
                : ($alumno->ciclo ? $alumno->ciclo->cursos : collect());

            // "Mis solicitudes": tutorías y sugerencias que el propio alumno envió
            // por el formulario público (QR), para que quede registro de su estado
            // en su perfil y no dependa solo de la notificación (que es pasajera).
            $misTutorias = Tutoria::where('alumno_id', $alumno->id)->latest()->get();
            $misSugerencias = Sugerencia::where('alumno_id', $alumno->id)->latest()->get();

            // Avance de titulación: solo existe si a este alumno (FID, Ciclo
            // IX+) ya se le inició el proceso desde el panel de gestores.
            $seguimientoTitulacion = $usuario?->seguimientoTitulacion()
                ->with('estadoTitulacion', 'pti.asesor', 'tesis.asesor', 'actas', 'resoluciones')
                ->first();
            // Sin proceso todavía pero ya en edad de iniciarlo (Ciclo IX+): se le muestra la guía.
            $guiaTitulacion = ! $seguimientoTitulacion && $usuario && \App\Http\Controllers\Titulacion\TitulacionController::puedeIniciar($usuario);

            $progresoLenguaIndigena = \App\Services\Alumno\ProgresoLenguaIndigena::para($alumno, $periodoActual, $cursosDelAlumno);

            return view('alumnos.vistasAlumnos.index', compact(
                'alumno', 'usuario', 'periodoActual', 'yaMatriculado', 'cursosDelAlumno',
                'misTutorias', 'misSugerencias', 'seguimientoTitulacion', 'guiaTitulacion',
                'progresoLenguaIndigena'
            ));
        } else {
            return view('alumnos.vistasAlumnos.index');
        }
    }

    public function ficha(Alumno $alumno)
    {
        $periodoActual = PeriodoActual::where('actual', true)->first();
        $cursosAsignados = $periodoActual
            ? $alumno->cursosDelPeriodo($periodoActual->id)->with('ciclo')->get()
            : collect();

        return view('alumnos.ficha', compact('alumno', 'periodoActual', 'cursosAsignados'));
    }

    public function create()
    {
        $programas = Programa::all();
        $ciclos = Ciclo::all();
        $user = auth()->user();

        return view('alumnos.vistasAlumnos.formulario', compact('user', 'programas', 'ciclos'));
    }

    public function store(Request $request)
    {
        // Validar los datos del formulario
        $validator = Validator::make($request->all(), Alumno::getValidationRules());

        // Realizar verificación adicional antes de almacenar en la base de datos
        $numero = $request->input('numero');
        $numero_referencia = $request->input('numero_referencia');
        $lengua_1 = $request->input('lengua_1');
        $lengua_2 = $request->input('lengua_2');

        $userInput = $request->input('num_comprobante');

        if (stripos($userInput, 'Beca') !== false) {
            $counter = Alumno::where('num_comprobante', 'like', 'Beca%')->count() + 1;
            $request->merge(['num_comprobante' => 'Beca_'.$counter]);
        }

        if (stripos($userInput, 'AMANTANI') !== false) {
            $counter = Alumno::where('num_comprobante', 'like', 'AMANTANI%')->count() + 1;
            $request->merge(['num_comprobante' => 'AMANTANI_'.$counter]);
        }

        /* if (strtolower($userInput) === 'con deuda') */
        if (stripos($userInput, 'deuda') !== false) {
            $counter = Alumno::where('num_comprobante', 'like', 'Deudor%')->count() + 1;
            $request->merge(['num_comprobante' => 'Deudor_'.$counter]);
        }

        $bienes_vivienda = $request->input('bienes_vivienda', []);
        if (empty($bienes_vivienda)) {
            return redirect()->back()->withInput()->withErrors(['bienes_vivienda' => 'Debe seleccionar al menos un bien de vivienda.']);
        }

        $otros_servicios = $request->input('otros_servicios', []);
        if (empty($otros_servicios)) {
            return redirect()->back()->withInput()->withErrors(['otros_servicios' => 'Debe seleccionar al menos un Servicio Adicionales en Vivienda.']);
        }

        $habilidades = $request->input('habilidades', []);
        if (empty($habilidades)) {
            return redirect()->back()->withInput()->withErrors(['habilidades' => 'Debe seleccionar al menos una opción en Habilidades.']);
        }

        // Verificar que los valores de 'numero' y 'numero_referencia' sean diferentes
        if ($numero === $numero_referencia) {
            return redirect()->back()->withInput()->withErrors(['numero' => 'El campo Número y Número de referencia deben ser diferentes.']);
        }

        // Verificar que los valores de 'lengua_1' y 'lengua_2' sean diferentes
        if ($lengua_1 === $lengua_2) {
            return redirect()->back()->withInput()->withErrors(['lengua_1' => 'La Lengua 1 y Lengua 2 deben ser diferentes.']);
        }

        // Comprobar si hay errores en la validación
        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }

        // Crear el nuevo registro en la base de datos
        $nuevoAlumno = Alumno::create(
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
                'permanencia_vivienda',
                'lugar_nacimiento',
                'direccion',
                'te_consideras',
                'lengua_1',
                'lengua_2',
                'estado_civil',
                'p_m_soltero',
                'num_hijos',
                'sector_socioeconomico',
                'num_comprobante',
                // Características Familiares
                'convivientes',
                'quien_mantiene',
                'cant_dependientes_child',
                'cant_dependientes_old',
                'cant_dependientes_otros',
                //Aspectos Educativos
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
                //Aspectos Socieconómicos
                'trabajas',
                'donde_trabajas',
                'ingreso_mensual',
                'egreso',
                'hrs_laboradas_sem',
                'ayuda_economica',
                'tiempo_ayuda',
                'tipo_apoyo_formacion',
                //Aspectos Vivienda
                'tipo_vivienda',
                'situacion_vivienda',
                'dormitorios_vivienda',
                'banos_vivienda',
                'material_vivienda',
                'hrs_disponibles_agua',
                'hrs_disponibles_desague',
                'hrs_disponibles_luz',
                //Aspectos Salud
                'problemas_salud',
                'ultima_consulta',
                'motivo_consulta',
                'tipo_seguro',
                'familiar_salud',
                //Aspectos Culturales
                'frecuencia_lectura',
                'acceso_lectura',
                'visitas_museos',
                //Adicionales
                'actividades_internet',
                'tiempo_libre',
            ]) + [
                'bienes_vivienda' => $bienes_vivienda,
                'otros_servicios' => $otros_servicios,
                'habilidades' => $habilidades,
            ]
        );

        // Manejo de la imagen
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            $nombreFoto = Str::uuid() . '.' . $foto->getClientOriginalExtension();
            $foto->move(public_path('img/estudiantes'), $nombreFoto);

            if (auth()->check()) {
                $user = auth()->user();
                $user->foto = $nombreFoto;
                $user->save();
            }
        }

        // Asociar por email si el usuario está autenticado
        if (auth()->check()) {
            Alumno::asociarPorEmail($nuevoAlumno->email);

            // Crear registro de matrícula vinculado al periodo actual
            $periodoActual = PeriodoActual::where('actual', true)->first();
            if ($periodoActual) {
                Matricula::updateOrCreate(
                    ['alumno_id' => $nuevoAlumno->id, 'periodo_actual_id' => $periodoActual->id],
                    ['fecha_completado' => now(), 'estado' => 'matriculado']
                );
            }

            // Enviar email de notificación automáticamente al completar el formulario
            try {
                Mail::to(config('services.notificaciones.emails'))
                    ->send(new NotificacionRegistro($nuevoAlumno, $periodoActual));
            } catch (\Exception $e) {
                Log::error('Error enviando email de matrícula (store): ' . $e->getMessage());
            }

            // El correo con la ficha de matrícula al alumno YA NO se envía automáticamente aquí:
            // cobranzas debe verificar el voucher primero desde el listado de Matriculados
            // (botón "Enviar ficha", habilitado tras marcar "Verificado").

            return redirect()->route('alumnos.index')->with('success', '¡Matrícula completada exitosamente! Se ha enviado una notificación al administrador.');
        } else {
            return redirect()->route('index')->with('success', 'Has sido registrado exitosamente, le enviaremos un correo con sus credenciales de acceso.');
        }
    }

    public function show($id)
    {
        $alumno = Alumno::with([
            'user',
            'programa',
            'ciclo.cursos',
            'cursos.ciclo',
            'periodo.curso',
            'periodo.periodoActual',
        ])->find($id);

        // Traduce códigos cortos usados en registros antiguos; los registros nuevos ya
        // guardan la oración completa (ver alumnos/datos-personales.blade.php) y no coinciden
        // con ninguna de estas claves, por lo que se muestran tal cual llegan de la BD.
        $procedencia = [
            'vivo_en_comunidad' => 'Sí, yo aún vivo en la comunidad',
            'padres_viven_en_comunidad' => 'Sí, mis padres aún viven en la comunidad',
            'abuelos_viven_en_comunidad' => 'Sí, mis abuelos aún viven en la comunidad',
            'no_vivimos_en_comunidad' => 'Sí, pero ya no vivimos en la comunidad',
            'familia_de_zona_urbana' => 'No, mi familia procede de una zona urbana',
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

        return view('alumnos.show', [
            'alumno' => $alumno,
            'procedencia' => $procedencia,
            'consideras' => $consideras,
            'sector' => $sector,
        ]);
    }

    public function edit(Request $request, Alumno $alumno)
    {
        $esPersonal = $request->user()?->hasAnyRole(['super-admin', 'admin', 'adminB', 'secretaria']);

        if (! $esPersonal && auth()->user()?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet')->with('info', 'Como egresado(a), no requieres realizar matrícula académica.');
        }

        if (! $esPersonal && auth()->user()->hasRole('alumno') && (int) auth()->user()->alumno?->id !== (int) $alumno->id) {
            abort(403);
        }

        $programas = Programa::all();
        $ciclos = Ciclo::all();
        $user = auth()->user();
        $usuarioEstudiante = $alumno->user;
        $condiciones = ['Regular', 'Beca Continua', 'Beca 18', 'Beca Puklla', 'Reincorporación', 'Egresado'];

        $periodoActual = PeriodoActual::where('actual', true)->first();
        $matriculaActual = $periodoActual ? $alumno->matriculas()->where('periodo_actual_id', $periodoActual->id)->first() : null;

        // Los casts automáticamente convierten JSON a array, no necesitamos explode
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
        // 3. Para autoselección en edición
        $provinciasData = Provincia::where('departamento_id', $alumno->departamento_id)->pluck('nombre')->toArray();
        $distritosData = Distrito::where('provincia_id', $alumno->provincia_id)->pluck('nombre')->toArray();
        $opcionesBienesVivienda = [
            'Cocina a gas',
            'Cocina eléctrica',
            'Aspiradora',
            'Televisor',
            'DVD',
            'Mini componente',
            'Cámara de video',
            'Computadora',
            'Horno microondas',
            'Lavadora',
            'Secadora de ropa',
            'Automóvil',
            'Bicicleta',
            'Motocicleta',
            'Juego de video',
            'Refrigeradora',
            'Ninguna de las anteriores',
        ];
        // Los casts automáticamente convierten JSON a array
        $opcionesServicios = [
            'Empleado(a) doméstico',
            'Servicio de teléfono',
            'Servicio de cable',
            'Servicio de Internet',
            'Ninguna de las anteriores',
        ];
        // Los casts automáticamente convierten JSON a array
        $opcionesHabilidades = [
            'Música (Instrumentos, canto)',
            'Artes pláticas (Pintura, Escultura, etc)',
            'Danzas (Danzas folklóricas, Ballet, Etc)',
            'Literatura (Poesía, Cuentos, etc)',
            'Otros',
        ];

        // 🔹 Ubicación de ejemplo (solo algunos departamentos con provincias y distritos reales para demo)

        $programaIdParaCiclos = (int) $request->old('programa_id', $alumno->programa_id);
        $ciclosPorPrograma = $programaIdParaCiclos
            ? Ciclo::where('programa_id', $programaIdParaCiclos)->orderBy('id')->get()
            : collect();

        return view('alumnos.edit', compact('alumno',
            'programas',
            'ciclosPorPrograma',
            'ciclos',
            'user', 'usuarioEstudiante', 'condiciones', 'periodoActual', 'matriculaActual',
            'opcionesBienesVivienda', 'opcionesServicios', 'opcionesHabilidades', 'departamentosData', 'provinciasData', 'distritosData'));
    }

    public function update(Request $request, Alumno $alumno)
    {
        $alumno = Alumno::findOrFail($alumno->id);
        $esPersonal = $request->user()?->hasAnyRole(['super-admin', 'admin', 'adminB', 'secretaria']);

        if (! $esPersonal && auth()->user()?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet')->with('info', 'Como egresado(a), no requieres realizar matrícula académica.');
        }

        if (! $esPersonal && auth()->user()->hasRole('alumno') && (int) auth()->user()->alumno?->id !== (int) $alumno->id) {
            abort(403);
        }

        if ($esPersonal) {
            $user = $alumno->user;
            $rules = [
                'nombres' => 'nullable|string|max:255',
                'apellidos' => 'nullable|string|max:255',
                'dni' => ['nullable', 'string', 'max:20', \Illuminate\Validation\Rule::unique('users', 'dni')->ignore($user?->id ?? 0)],
                'email' => ['nullable', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user?->id ?? 0)],
                'condicion' => 'nullable|string|max:40',
                'beca' => 'nullable|boolean',
                'exonerado_pago' => 'nullable|boolean',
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
            ];
        } else {
            $rules = [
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
            ];
        }
        $request->validate($rules);

        if ($esPersonal && $request->filled('ciclo_id') && $request->filled('programa_id')) {
            $ciclo = Ciclo::findOrFail($request->input('ciclo_id'));
            if ((int) $ciclo->programa_id !== (int) $request->input('programa_id')) {
                return redirect()->back()->withInput()->withErrors([
                    'ciclo_id' => 'El ciclo seleccionado no pertenece al programa indicado.',
                ]);
            }
        }

        $periodoActual = PeriodoActual::where('actual', true)->first();
        $matriculaActual = $periodoActual ? $alumno->matriculas()->where('periodo_actual_id', $periodoActual->id)->first() : null;

        if ($esPersonal) {
            // 1. Actualizar cuenta de usuario (User)
            if ($user = $alumno->user) {
                if ($request->filled('nombres')) $user->name = $request->input('nombres');
                if ($request->filled('apellidos')) $user->apellidos = $request->input('apellidos');
                if ($request->filled('dni')) $user->dni = $request->input('dni');
                if ($request->filled('email')) $user->email = $request->input('email');
                if ($request->has('condicion')) $user->condicion = $request->input('condicion');
                if ($request->has('beca')) $user->beca = (int) $request->input('beca');
                if (auth()->user()?->hasRole('super-admin') && $request->has('exonerado_pago')) {
                    $user->exonerado_pago = (bool) $request->input('exonerado_pago');
                }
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

            // 2. Actualizar ficha Alumno (las columnas NOT NULL de alumnos no aceptan null cuando llegan vacías)
            $campos = [
                'numero', 'numero_referencia', 'fecha_nacimiento', 'genero',
                'trabajas', 'departamento', 'provincia', 'distrito', 'direccion',
            ];
            $noNulos = ['numero', 'numero_referencia', 'trabajas', 'direccion'];
            $alumnoData = [];
            foreach ($campos as $c) {
                if ($request->has($c)) {
                    $val = $request->input($c);
                    $alumnoData[$c] = in_array($c, $noNulos, true) ? ($val ?? '') : $val;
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

            // 3. Actualizar matrícula en periodo actual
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

        $data = $request->except(['programa_id', 'ciclo_id']);
        $alumno->update($data);

        return redirect()->route('alumnos.index', $alumno)->with('success', 'Datos registrados correctamente.');
    }

    public function destroy(Alumno $alumno)
    {
        $alumno->delete();

        return redirect()->route('adminAlumnos')->with('success', 'El alumno ha sido eliminado correctamente.');
    }

    public function calificaciones($id)
    {
        $alumno = Alumno::with(['ciclo.cursos'])->findOrFail($id);

        // Un alumno solo ve sus propias notas; el personal puede ver las de cualquiera.
        $usuario = auth()->user();
        abort_if(! $usuario->hasAnyRole(['admin', 'super-admin', 'docente', 'tutor', 'gestor-titulacion'])
            && (int) $alumno->user_id !== (int) $usuario->id, 403);

        // Traemos todos los periodos del alumno, con curso y periodoActual
        $periodos = $alumno->periodo()
            ->with(['curso.ciclo.programa', 'periodoActual'])
            ->get();

        // Agrupamos por el nombre del PeriodoActual (ej. 2024-I, 2024-II, etc.)
        $periodosAgrupados = $periodos->groupBy(function ($p) {
            return optional($p->periodoActual)->nombre ?? 'Sin periodo';
        })->sortKeys();

        $periodoActual = PeriodoActual::where('actual', true)->first();

        $cursosAsignados = $periodoActual
            ? $alumno->cursosDelPeriodo($periodoActual->id)->with('ciclo')->get()
            : collect();

        $cursosDelAlumno = $cursosAsignados->isNotEmpty()
            ? $cursosAsignados
            : ($alumno->ciclo ? $alumno->ciclo->cursos : collect());

        return view(
            'alumnos.vistasAlumnos.calificaciones',
            compact('alumno', 'periodosAgrupados', 'cursosDelAlumno', 'periodoActual')
        );
    }

    /**
     * Datos demográficos de FID y PPD. El servicio normaliza las fichas y la vista filtra,
     * cruza y grafica en el navegador; los enlaces antiguos (?tab=fid_periodo&periodo_id=…)
     * los traduce la propia vista a sus filtros nuevos.
     */
    public function estadisticas(\Illuminate\Http\Request $request)
    {
        $datos = (new \App\Services\DatosDemograficos)->construir();

        return view('admin.demograficos.alumnos', compact('datos'));
    }

    //Fortmatos de video para Ti y Tesis
    public function formatos()
    {
        return view('alumnos.formatos.formato');
    }

    public function editarDatos()
    {
        if (auth()->user()?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet')->with('info', 'Como egresado(a), no requieres realizar matrícula académica.');
        }

        $alumno = auth()->user()->alumno;
        if (! $alumno) {
            return redirect()->route('alumnos.index');
        }

        $periodoActual = PeriodoActual::where('actual', true)->first();
        $matriculaActual = $periodoActual
            ? $alumno->matriculas()->where('periodo_actual_id', $periodoActual->id)->first()
            : null;
        $formularioHabilitado = $periodoActual?->formulario_habilitado ?? false;

        return view('alumnos.vistasAlumnos.actualizar-datos', compact('alumno', 'periodoActual', 'matriculaActual', 'formularioHabilitado'));
    }

    public function actualizarDatos(Request $request)
    {
        if (auth()->user()?->condicion === 'Egresado') {
            return redirect()->route('egresado.intranet')->with('info', 'Como egresado(a), no requieres realizar matrícula académica.');
        }

        $alumno = auth()->user()->alumno;
        if (! $alumno) {
            return redirect()->route('alumnos.index');
        }

        $periodoActual = PeriodoActual::where('actual', true)->first();
        $matriculaActual = $periodoActual
            ? $alumno->matriculas()->where('periodo_actual_id', $periodoActual->id)->first()
            : null;

        $esBecado = (bool) (auth()->user()->beca || auth()->user()->exonerado_pago);

        $rules = [
            'foto'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3048',
            'numero'             => 'required|string|max:20',
            'numero_referencia'  => 'required|string|max:20',
            'direccion'          => 'required|string|max:255',
            'departamento'       => 'nullable|string|max:100',
            'provincia'          => 'nullable|string|max:100',
            'distrito'           => 'nullable|string|max:100',
            'estado_civil'       => 'required|string',
            'p_m_soltero'        => 'required|boolean',
            'num_hijos'          => 'required|integer|min:0',
            'sector_socioeconomico' => 'required|string',
            'trabajas'           => 'required|string',
            'donde_trabajas'     => 'nullable|string|max:255',
            'ingreso_mensual'    => 'nullable|string|max:100',
            'egreso'             => 'required|string|max:100',
            'hrs_laboradas_sem'  => 'required|integer|min:0',
            'sector_laboral'     => 'nullable|string|max:100',
            'ayuda_economica'    => 'required|boolean',
            'tiempo_ayuda'       => 'required|string|max:100',
            'tipo_apoyo_formacion' => 'required|string|max:100',
            'convivientes'       => 'required|string|max:255',
            'quien_mantiene'     => 'required|string|max:255',
            'cant_dependientes_child' => 'required|string|max:50',
            'cant_dependientes_old'   => 'required|string|max:50',
            'cant_dependientes_otros' => 'required|string|max:50',
            'tipo_vivienda'      => 'required|string',
            'situacion_vivienda' => 'required|string',
            'dormitorios_vivienda' => 'required|integer|min:0',
            'banos_vivienda'     => 'required|integer|min:0',
            'material_vivienda'  => 'required|string',
            'hrs_disponibles_agua'    => 'required|integer|min:0',
            'hrs_disponibles_desague' => 'required|integer|min:0',
            'hrs_disponibles_luz'     => 'required|integer|min:0',
            'tipo_seguro'        => 'required|string',
            'bienes_vivienda'    => 'required|array|min:1',
            'otros_servicios'    => 'nullable|array',
            'estudio_beca'       => 'required',
            'permanencia_vivienda' => 'required|string',
        ];

        if (! $alumno->alumnoTieneFechaNacimientoCapturada()) {
            $rules['fecha_nacimiento'] = 'required|date';
        }
        if (! $alumno->genero) {
            $rules['genero'] = 'required|string';
        }

        $formularioHabilitado = $periodoActual?->formulario_habilitado ?? false;
        $requiereVoucher = $formularioHabilitado && ! $esBecado;
        if ($requiereVoucher) {
            $rules['comprobante'] = 'required|string|max:100';
        }

        $request->validate($rules);

        if ($request->numero === $request->numero_referencia) {
            return redirect()->back()->withInput()->withErrors(['numero' => 'El celular y el celular de emergencia deben ser diferentes.']);
        }

        $campos = [
            'numero', 'numero_referencia', 'direccion', 'departamento', 'provincia', 'distrito',
            'estado_civil', 'p_m_soltero', 'num_hijos', 'sector_socioeconomico',
            'trabajas', 'donde_trabajas', 'ingreso_mensual', 'egreso', 'hrs_laboradas_sem',
            'sector_laboral', 'ayuda_economica', 'tiempo_ayuda', 'tipo_apoyo_formacion',
            'convivientes', 'quien_mantiene', 'cant_dependientes_child', 'cant_dependientes_old', 'cant_dependientes_otros',
            'tipo_vivienda', 'situacion_vivienda', 'dormitorios_vivienda', 'banos_vivienda', 'material_vivienda',
            'hrs_disponibles_agua', 'hrs_disponibles_desague', 'hrs_disponibles_luz',
            'tipo_seguro', 'estudio_beca', 'permanencia_vivienda',
        ];

        if (! $alumno->alumnoTieneFechaNacimientoCapturada() && $request->filled('fecha_nacimiento')) {
            $campos[] = 'fecha_nacimiento';
        }
        if (! $alumno->genero && $request->filled('genero')) {
            $campos[] = 'genero';
        }

        $datos = $request->only($campos);
        $datos['bienes_vivienda'] = $request->input('bienes_vivienda', []);
        $datos['otros_servicios'] = $request->input('otros_servicios', []);

        $alumno->update($datos);

        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            $nombreFoto = Str::uuid() . '.' . $foto->getClientOriginalExtension();
            $foto->move(public_path('img/estudiantes'), $nombreFoto);
            auth()->user()->update(['foto' => $nombreFoto]);
        }

        $mensajeExito = '¡Ficha de matrícula completada correctamente!';
        $mostrarPopupMatricula = false;

        if ($periodoActual && $formularioHabilitado) {
            $yaEstabaMatriculado = $matriculaActual !== null;

            $comprobante = $request->filled('comprobante') ? $request->comprobante : null;
            $matricula = Matricula::updateOrCreate(
                ['alumno_id' => $alumno->id, 'periodo_actual_id' => $periodoActual->id],
                array_filter(['fecha_completado' => now(), 'estado' => 'matriculado', 'comprobante' => $comprobante])
            );

            // El correo institucional (a cobranzas/admin) sí se sigue enviando automáticamente:
            // es la señal para que verifiquen el voucher. El correo con la ficha AL ALUMNO ya no
            // se envía aquí — solo cuando cobranzas lo marque como verificado y presione "Enviar
            // ficha" desde el listado de Matriculados.
            if (! $yaEstabaMatriculado) {
                try {
                    Mail::to(config('services.notificaciones.emails'))
                        ->send(new NotificacionRegistro($alumno, $periodoActual));
                } catch (\Exception $e) {
                    Log::error('Error enviando email de matrícula (actualizarDatos): ' . $e->getMessage());
                }
            }

            if ($matricula->ficha_enviada_at) {
                $mensajeExito = "Ya estás matriculado para el periodo actual: {$periodoActual->nombre}. Tu ficha de matrícula ya fue enviada a tu correo.";
            } else {
                $mensajeExito = $yaEstabaMatriculado
                    ? "Ya estás matriculado para el periodo actual: {$periodoActual->nombre}."
                    : "¡Matrícula completada! Ya estás matriculado para el periodo actual: {$periodoActual->nombre}. Se ha notificado a la institución.";
                $mostrarPopupMatricula = true;
            }
        } elseif ($matriculaActual && $request->filled('comprobante')) {
            $matriculaActual->update(['comprobante' => $request->comprobante]);
        }

        return redirect()->route('alumnos.index')
            ->with('success', $mensajeExito)
            ->with('mostrar_popup_matricula', $mostrarPopupMatricula);
    }
}
