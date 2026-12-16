<?php

namespace App\Http\Controllers\Admision;

use App\Http\Controllers\Controller;
use App\Enums\Modalidad;
use App\Enums\NivelPrograma;
use App\Mail\ConfirmacionInscripcionPpdMail;
use App\Models\AdminPpd;
use App\Models\Ciclo;
use App\Models\Departamento;
use App\Models\PostulantesPpd;
use App\Models\ppd;
use App\Models\Programa;
use Spatie\Permission\Models\Role; 
use App\Models\User;
use Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostulantesPpdController extends Controller
{
    /**
     * Las fotos de postulantes PPD se guardan como 'img/admin/ppd/archivo.jpg' (ruta relativa),
     * pero users.foto se espera como solo el nombre de archivo dentro de img/estudiantes/.
     * Mueve el archivo físico y devuelve el nombre para mantener esa convención.
     */
    private function moverFotoAEstudiantes(?string $rutaRelativa): ?string
    {
        if (! $rutaRelativa) {
            return null;
        }

        $origen = str_starts_with($rutaRelativa, 'local:')
            ? Storage::disk('local')->path(substr($rutaRelativa, 6))
            : public_path($rutaRelativa);
        if (! file_exists($origen)) {
            return null;
        }

        $destinoDir = public_path('img/estudiantes');
        if (! file_exists($destinoDir)) {
            mkdir($destinoDir, 0755, true);
        }

        $nombre = basename($origen);
        copy($origen, $destinoDir.DIRECTORY_SEPARATOR.$nombre);

        return $nombre;
    }

    public function index(Request $request)
    {
        $periodos = AdminPpd::withCount('postulantes')->orderByDesc('anio')->orderByDesc('id')->get();
        $sinPeriodoCount = PostulantesPpd::whereNull('admin_ppds_id')->count();
        $periodoParam = $request->input('periodo_id');

        $baseQuery = PostulantesPpd::query();
        if ($periodoParam === 'sin_periodo') {
            $admision = null;
            $periodoSeleccionado = 'sin_periodo';
            $baseQuery->whereNull('admin_ppds_id');
        } elseif ($periodoParam && ($encontrado = $periodos->firstWhere('id', (int) $periodoParam))) {
            $admision = $encontrado;
            $periodoSeleccionado = (string) $admision->id;
            $baseQuery->where('admin_ppds_id', $admision->id);
        } else {
            $admision = $periodos->firstWhere('estado', true) ?? $periodos->first();
            if ($admision) {
                $periodoSeleccionado = (string) $admision->id;
                $baseQuery->where('admin_ppds_id', $admision->id);
            } else {
                $periodoSeleccionado = 'sin_periodo';
                $baseQuery->whereNull('admin_ppds_id');
            }
        }

        $postulantes = (clone $baseQuery)->masRecientes()->get();
        $postulantesPorPrograma = (clone $baseQuery)
            ->selectRaw('programa, COUNT(*) as total')
            ->groupBy('programa')
            ->orderBy('programa')
            ->get();
        $totalPostulantes = $postulantesPorPrograma->sum('total');

        return view('alumnos.postulantes.admision.ppd.postulantes.index', compact(
            'postulantes',
            'postulantesPorPrograma',
            'totalPostulantes',
            'admision',
            'periodos',
            'periodoSeleccionado',
            'sinPeriodoCount'
        ));
    }

    public function create()
    {
        $admin_ppd = AdminPpd::abiertos()->first();
        if (! $admin_ppd) {
            $mensaje = 'Este año hemos terminado con nuestros procesos de Admisión para el programa de Profesionalización Docente, publicaremos nueva fechas por nuestras redes sociales! '.
                      'Facebook: eesp.pukllasunchis | Instagram: eesp.pukllasunchis | TikTok: @eesp.pukllasunchis';

            return redirect()->route('index')->with('success', $mensaje);
        }
        $departamentos = Departamento::orderBy('nombre')->get();

        return view('alumnos.postulantes.admision.ppd.postulantes.create',
            compact('admin_ppd', 'departamentos')
        );
    }

    public function store(Request $request)
    {
        $admin_ppd = AdminPpd::abiertos()->first();
        if (! $admin_ppd) {
            return redirect()->route('index')
                ->with('success', 'El proceso de admisión PPD se encuentra cerrado actualmente.');
        }

        $data = $request->validate([
            'email' => [
                'required',
                'email',
                Rule::unique('postulantes_ppds', 'email')->where('admin_ppds_id', $admin_ppd->id),
            ],
            'programa' => 'required|string|max:255',
            'apellidos' => 'required|string|max:255',
            'nombres' => 'required|string|max:255',
            'dni' => [
                'required',
                'string',
                'max:15',
                Rule::unique('postulantes_ppds', 'dni')->where('admin_ppds_id', $admin_ppd->id),
            ],
            'genero' => 'nullable|string',

            'estadoCivil' => 'required|string',
            'vecesPostulo' => 'required|string',
            'fecha_nacimiento' => 'required|string',
            'lugar_nacimiento' => 'required|string',
            'departamento_nacimiento' => 'required|string',
            'provincia_nacimiento' => 'required|string',
            'distrito_nacimiento' => 'required|string',
            'edad' => 'required|string',
            'hijos' => 'required|string',
            'lengua_1' => 'required|string',
            'lengua_2' => 'nullable|string',
            'trabaja' => 'nullable|string',
            'lugar_trabajo' => 'nullable|string',
            'cargo' => 'nullable|string',
            'opinionEespp' => 'nullable|string',
            'carrera' => 'required|string',

            'domicilio' => 'nullable|string',
            'telefono' => 'required|string',

            'tipo_institucion' => 'nullable|string',
            'nombre_institucion' => 'nullable|string',
            'gestion_institucion' => 'nullable|string',
            'direccion_institucion' => 'nullable|string',
            'departamento_institucion' => 'nullable|string',
            'provincia_institucion' => 'nullable|string',
            'distrito_institucion' => 'nullable|string',

            'anio_conclusion' => 'nullable|integer',
            'medio_conocimiento' => 'nullable|string',

            // Archivos
            'dni_adjunto' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'certificado' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'foto' => 'nullable|file|mimes:jpg,jpeg,png|max:4096',
            'titulo' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'voucher' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        // =========================
        // SUBIDA DE ARCHIVOS (PRIVADO)
        // =========================
        $fileFields = PostulantesPpd::CAMPOS_ARCHIVO;

        $dniSlug = preg_replace('/[^a-zA-Z0-9]/', '', $data['dni'] ?? 'sin_dni');

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                $filename = "{$dniSlug}_{$field}_".Str::uuid().".{$ext}";
                Storage::disk('local')->putFileAs('admision/ppd', $file, $filename);

                $data[$field] = 'local:admision/ppd/'.$filename;
            }
        }
        $data['admin_ppds_id'] = $admin_ppd->id;
        PostulantesPpd::create($data);

        return redirect()->route('index')->with('success', 'Inscripcion creada con éxito, pronto recibirás un correo de respuesta hacia el correo registrado.');
    }

    public function show($id)
    {
        $postulante = PostulantesPpd::findOrFail($id);

        return view('alumnos.postulantes.admision.ppd.postulantes.show', compact('postulante'));
    }

    public function edit(PostulantesPpd $postulante)
    {
        $admin_ppd = $postulante->adminPpd ?? AdminPpd::activos()->first();
        $departamentos = Departamento::all();

        return view(
            'alumnos.postulantes.admision.ppd.postulantes.edit',
            compact('admin_ppd', 'postulante', 'departamentos')
        );
    }

    public function update(Request $request, PostulantesPpd $postulante)
    {
        $data = $request->validate([
            'email' => [
                'required',
                'email',
                Rule::unique('postulantes_ppds', 'email')
                    ->where('admin_ppds_id', $postulante->admin_ppds_id)
                    ->ignore($postulante->id),
            ],
            'programa' => 'required|string|max:255',
            'apellidos' => 'required|string|max:255',
            'nombres' => 'required|string|max:255',
            'dni' => [
                'required',
                'string',
                'max:15',
                Rule::unique('postulantes_ppds', 'dni')
                    ->where('admin_ppds_id', $postulante->admin_ppds_id)
                    ->ignore($postulante->id),
            ],
            'genero' => 'nullable|string',

            'estadoCivil' => 'required|string',
            'vecesPostulo' => 'required|string',
            'fecha_nacimiento' => 'required|string',
            'lugar_nacimiento' => 'required|string',
            'departamento_nacimiento' => 'required|string',
            'provincia_nacimiento' => 'required|string',
            'distrito_nacimiento' => 'required|string',
            'edad' => 'required|string',
            'hijos' => 'required|string',
            'lengua_1' => 'required|string',
            'lengua_2' => 'nullable|string',
            'trabaja' => 'nullable|string',
            'lugar_trabajo' => 'nullable|string',
            'cargo' => 'nullable|string',
            'opinionEespp' => 'nullable|string',
            'carrera' => 'required|string',

            'domicilio' => 'nullable|string',
            'telefono' => 'required|string',

            'tipo_institucion' => 'nullable|string',
            'nombre_institucion' => 'nullable|string',
            'gestion_institucion' => 'nullable|string',
            'direccion_institucion' => 'nullable|string',
            'departamento_institucion' => 'nullable|string',
            'provincia_institucion' => 'nullable|string',
            'distrito_institucion' => 'nullable|string',

            'anio_conclusion' => 'nullable|integer',
            'medio_conocimiento' => 'nullable|string',

            // Archivos (ahora opcionales en update)
            'dni_adjunto' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'certificado' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'foto' => 'nullable|file|mimes:jpg,jpeg,png|max:4096',
            'titulo' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'voucher' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096', // Cambiado a nullable
        ]);

        $fileFields = PostulantesPpd::CAMPOS_ARCHIVO;

        $dniSlug = preg_replace('/[^a-zA-Z0-9]/', '', $data['dni'] ?? $postulante->dni ?? 'sin_dni');

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                // Eliminar archivo anterior solo si ningún otro postulante lo referencia
                $anterior = $postulante->$field;
                if ($anterior
                    && ! PostulantesPpd::where('id', '!=', $postulante->id)->where($field, $anterior)->exists()
                ) {
                    if (str_starts_with($anterior, 'local:')) {
                        Storage::disk('local')->delete(substr($anterior, 6));
                    } elseif (file_exists(public_path($anterior))) {
                        unlink(public_path($anterior));
                    }
                }

                $file = $request->file($field);
                $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                $filename = "{$dniSlug}_{$field}_".Str::uuid().".{$ext}";
                Storage::disk('local')->putFileAs('admision/ppd', $file, $filename);

                $data[$field] = 'local:admision/ppd/'.$filename;
            }
        }

        // Actualizar el postulante
        $postulante->update($data);

        return redirect()
            ->route('postulantes.ppd.index', ['periodo_id' => $postulante->admin_ppds_id])
            ->with('success', 'Postulante actualizado correctamente.');
    }

    public function destroy(PostulantesPpd $postulante)
    {
        $periodoId = $postulante->admin_ppds_id;
        $postulante->delete();

        return redirect()
            ->route('postulantes.ppd.index', ['periodo_id' => $periodoId])
            ->with('success', 'Postulante eliminado correctamente.');
    }

    public function updateApto(Request $request, $id)
    {
        $postulante = PostulantesPpd::findOrFail($id);

        $request->validate([
            'apto' => 'nullable|boolean',
            'apto2' => 'nullable|boolean',
        ]);

        // Actualizar solo el campo que se envió
        if ($request->has('apto')) {
            $postulante->apto = $request->apto;
        }

        if ($request->has('apto2')) {
            $postulante->apto2 = $request->apto2;
        }

        $postulante->save();

        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado',
            'apto' => $postulante->apto,
            'apto2' => $postulante->apto2,
            'apto_completo' => $postulante->apto && $postulante->apto2,
        ]);
    }

    public function enviarCorreo($postulanteId)
    {
        $postulante = PostulantesPpd::findOrFail($postulanteId);
        $adminPpd = $postulante->adminPpd
            ?? AdminPpd::activos()->first()
            ?? AdminPpd::orderByDesc('anio')->first();

        if (! $adminPpd) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'error' => 'No hay un periodo de admisión PPD configurado.',
                ], 400);
            }

            return back()->with('error', 'No hay un periodo de admisión PPD configurado.');
        }

        // Validar que esté apto
        if (! $postulante->apto || ! $postulante->apto2) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'error' => 'El postulante no está verificado en ambos campos',
                ], 400);
            }

            return back()->with('error', 'El postulante no está verificado en ambos campos');
        }

        if (! $postulante->constancia) {
            $postulante->constancia = PostulantesPpd::generarConstancia();
            $postulante->save();
        }

        try {
            Mail::to($postulante->email)
                ->cc('davidmiranda.puk@gmail.com')
                ->send(new ConfirmacionInscripcionPpdMail($postulante, $adminPpd));

            $postulante->enviado = true;
            $postulante->save();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => 'Correo enviado correctamente a '.$postulante->email,
                    'enviado' => true,
                ]);
            }

            return back()->with(
                'success', 'Correo enviado correctamente a '.$postulante->email
            );

        } catch (\Exception $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'error' => 'Error al enviar el correo: '.$e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Error al enviar el correo: '.$e->getMessage());
        }
    }

    public function seleccionMasiva(Request $request)
    {
        $admision = $request->filled('periodo_id')
            ? AdminPpd::find($request->input('periodo_id'))
            : (AdminPpd::activos()->first() ?? AdminPpd::orderByDesc('anio')->orderByDesc('id')->first());

        $baseQuery = PostulantesPpd::query()
            ->when($admision, fn ($q) => $q->where('admin_ppds_id', $admision->id));

        $postulantes = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('convertido', false)
                    ->orWhereNull('convertido');
            })
            ->orderBy('apellidos')
            ->get();

        // Contar por programa para el resumen
        $postulantesPorPrograma = (clone $baseQuery)
            ->select('programa', DB::raw('count(*) as total'))
            ->groupBy('programa')
            ->get();

        $totalPostulantes = $postulantes->count();

        return view('alumnos.postulantes.admision.ppd.postulantes.seleccionar', compact('postulantes', 'postulantesPorPrograma', 'totalPostulantes', 'admision'));
    }

    public function convertirMasivo(Request $request)
    {
        $request->validate([
            'postulantes' => 'required|array',
            'postulantes.*' => 'exists:postulantes_ppds,id',
        ]);

        $resultados = [
            'exitos' => [],
            'errores' => [],
        ];

        DB::beginTransaction();

        try {
            $programaInicial = Programa::buscar(Modalidad::PPD, NivelPrograma::INICIAL, false);

            $programaPrimaria = Programa::buscar(Modalidad::PPD, NivelPrograma::PRIMARIA, false);

            if (! $programaInicial || ! $programaPrimaria) {
                throw new \Exception('No se encontraron los programas Inicial PPD o Primaria PPD en el sistema');
            }

            foreach ($request->postulantes as $postulanteId) {
                $postulante = PostulantesPpd::find($postulanteId);
                $usuarioExistente = User::where('dni', $postulante->dni)->first();
                if ($usuarioExistente) {
                    $resultados['errores'][] = "{$postulante->apellidos}, {$postulante->nombres} - Ya existe usuario con ese DNI";

                    continue;
                }
                $programaAsignado = null;
                $sufijoPrograma = '';
                $textoPrograma = strtoupper($postulante->programa);
                if (str_contains($textoPrograma, 'INICIAL')) {
                    $programaAsignado = $programaInicial;
                    $sufijoPrograma = 'ini';
                } elseif (str_contains($textoPrograma, 'PRIMARIA')) {
                    $programaAsignado = $programaPrimaria;
                    $sufijoPrograma = 'pri';
                }
                if ($programaAsignado === null) {
                    $resultados['errores'][] = "{$postulante->apellidos}, {$postulante->nombres} - No se pudo determinar el programa (texto: '{$postulante->programa}')";

                    continue;
                }

                $primerCiclo = Ciclo::where('programa_id', $programaAsignado->id)
                    ->orderBy('id', 'asc')
                    ->first();

                if ($primerCiclo === null) {
                    $resultados['errores'][] = "{$postulante->apellidos}, {$postulante->nombres} - No se encontró un ciclo para el programa {$programaAsignado->nombre}";

                    continue;
                }

                $emailGenerado = $this->generarEmailPostulante($postulante, $sufijoPrograma);

                $emailExistente = User::where('email', $emailGenerado)->first();
                if ($emailExistente) {
                    $resultados['errores'][] = "{$postulante->apellidos}, {$postulante->nombres} - El email generado {$emailGenerado} ya existe en el sistema";

                    continue;
                }

                $usuario = User::create([
                    'name' => $postulante->nombres,
                    'apellidos' => $postulante->apellidos,
                    'dni' => $postulante->dni,
                    'email' => $emailGenerado, // Usar el email generado
                    'password' => Hash::make($postulante->dni),
                    'estadoCivil' => $postulante->estadoCivil,
                    'fecha_nacimiento' => $postulante->fecha_nacimiento,
                    'edad' => $postulante->edad,
                    'hijos' => $postulante->hijos,
                    'lengua_1' => $postulante->lengua_1,
                    'lengua_2' => $postulante->lengua_2,
                    'domicilio' => $postulante->domicilio,
                    'telefono' => $postulante->telefono,
                    'foto' => $this->moverFotoAEstudiantes($postulante->foto),
                    'dni_adjunto' => $postulante->dni_adjunto,
                    'condicion' => 'activo',
                    'perfil' => 'postulante',
                    'beca' => false,
                    'programa_id' => $programaAsignado->id,
                    'ciclo_id' => $primerCiclo->id,
                ]);

                // Asignar rol
                $usuario->assignRole('alumnob');
                $postulante->convertido = true;
                $postulante->save();

                $resultados['exitos'][] = "{$postulante->apellidos}, {$postulante->nombres} - Usuario creado exitosamente en {$programaAsignado->nombre} (Email: {$emailGenerado})";
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Proceso completado',
                'resultados' => $resultados,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error en el proceso: '.$e->getMessage(),
            ], 500);
        }
    }

    private function generarEmailPostulante($postulante, $sufijoPrograma)
    {
        $primerApellido = trim(explode(' ', $postulante->apellidos)[0]);
        $primerApellido = $this->limpiarTexto($primerApellido);
        $nombres = explode(' ', trim($postulante->nombres));
        $primerNombre = $this->limpiarTexto($nombres[0]);
        $email = strtolower($primerApellido.$primerNombre).'.ppd'.$sufijoPrograma.'@pukllavirtual.edu.pe';

        return $email;
    }

    private function limpiarTexto($texto)
    {
        $texto = strtolower($texto);
        $reemplazos = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
            'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u',
            'ñ' => 'n',
            'ç' => 'c',
        ];

        $texto = strtr($texto, $reemplazos);
        $texto = preg_replace('/[^a-z]/', '', $texto);

        return $texto;
    }

    public function archivo(Request $request, PostulantesPpd $postulante, string $campo)
    {
        abort_unless(in_array($campo, PostulantesPpd::CAMPOS_ARCHIVO, true), 404);
        $valor = $postulante->$campo;
        abort_if(empty($valor), 404);

        $descargar = $request->boolean('download');

        if (str_starts_with($valor, 'local:')) {
            $rel = substr($valor, 6);
            abort_unless(Storage::disk('local')->exists($rel), 404);

            return $descargar
                ? Storage::disk('local')->download($rel)
                : Storage::disk('local')->response($rel);
        }

        $rutaPublica = public_path($valor);
        abort_unless(file_exists($rutaPublica), 404);

        return $descargar
            ? response()->download($rutaPublica)
            : response()->file($rutaPublica);
    }

    public function observar(Request $request, $id)
    {
        $request->validate([
            'motivo_observacion' => 'required|string|max:1000',
            'notificar' => 'nullable|boolean',
        ]);

        $postulante = PostulantesPpd::findOrFail($id);
        $postulante->observaciones = true;
        $postulante->motivo_observacion = $request->motivo_observacion;
        $postulante->observado_at = now();
        $postulante->save();

        if ($request->boolean('notificar') && $postulante->email) {
            try {
                $nombreCompleto = trim("{$postulante->nombres} {$postulante->apellidos}");
                $motivo = e($request->motivo_observacion);
                Mail::html(
                    "<p>Estimado/a <strong>{$nombreCompleto}</strong>,</p>".
                    "<p>Tu inscripción al proceso de Admisión PPD presenta una observación que requiere atención:</p>".
                    "<blockquote style='border-left:4px solid #cd9244;padding:8px 12px;background:#f8f9fa;'>{$motivo}</blockquote>".
                    "<p>Por favor responde o regulariza la documentación a la brevedad.</p>".
                    "<p>Atentamente,<br>Área de Admisión — EESP Pukllasunchis</p>",
                    fn ($m) => $m->to($postulante->email)->subject('Observación en tu inscripción — Admisión PPD')
                );
            } catch (\Throwable $e) {
                \Log::warning("No se pudo enviar correo de observación PPD #{$postulante->id}: {$e->getMessage()}");
            }
        }

        return back()->with('success', "Observación registrada para {$postulante->nombres} {$postulante->apellidos}.");
    }

    /* public function convertirMasivo(Request $request)
    {
        $request->validate([
            'postulantes' => 'required|array',
            'postulantes.*' => 'exists:postulantes_ppds,id',
        ]);

        $resultados = [
            'exitos' => [],
            'errores' => [],
        ];

        DB::beginTransaction();

        try {
            $programaInicial = Programa::buscar(Modalidad::PPD, NivelPrograma::INICIAL, false);

            $programaPrimaria = Programa::buscar(Modalidad::PPD, NivelPrograma::PRIMARIA, false);

            if (! $programaInicial || ! $programaPrimaria) {
                throw new \Exception('No se encontraron los programas Inicial PPD o Primaria PPD en el sistema');
            }

            foreach ($request->postulantes as $postulanteId) {
                $postulante = PostulantesPpd::find($postulanteId);
                $usuarioExistente = User::where('email', $postulante->email)
                    ->orWhere('dni', $postulante->dni)
                    ->first();

                if ($usuarioExistente) {
                    $resultados['errores'][] = "{$postulante->apellidos}, {$postulante->nombres} - Ya existe usuario con ese email o DNI";

                    continue;
                }
                $programaAsignado = null;
                $textoPrograma = strtoupper($postulante->programa);

                if (str_contains($textoPrograma, 'INICIAL')) {
                    $programaAsignado = $programaInicial;
                } elseif (str_contains($textoPrograma, 'PRIMARIA')) {
                    $programaAsignado = $programaPrimaria;
                }

                if ($programaAsignado === null) {
                    $resultados['errores'][] = "{$postulante->apellidos}, {$postulante->nombres} - No se pudo determinar el programa (texto: '{$postulante->programa}')";

                    continue;
                }
                $primerCiclo = Ciclo::where('programa_id', $programaAsignado->id)
                    ->orderBy('id', 'asc')
                    ->first();

                if ($primerCiclo === null) {
                    $resultados['errores'][] = "{$postulante->apellidos}, {$postulante->nombres} - No se encontró un ciclo para el programa {$programaAsignado->nombre}";

                    continue;
                }

                $usuario = User::create([
                    'name' => $postulante->nombres,
                    'apellidos' => $postulante->apellidos,
                    'dni' => $postulante->dni,
                    'email' => $postulante->email,
                    'password' => Hash::make($postulante->dni),
                    'estadoCivil' => $postulante->estadoCivil,
                    'fecha_nacimiento' => $postulante->fecha_nacimiento,
                    'edad' => $postulante->edad,
                    'hijos' => $postulante->hijos,
                    'lengua_1' => $postulante->lengua_1,
                    'lengua_2' => $postulante->lengua_2,
                    'domicilio' => $postulante->domicilio,
                    'telefono' => $postulante->telefono,
                    'foto' => $this->moverFotoAEstudiantes($postulante->foto),
                    'dni_adjunto' => $postulante->dni_adjunto,
                    'condicion' => 'activo',
                    'perfil' => 'postulante',
                    'beca' => false,
                    'programa_id' => $programaAsignado->id,
                    'ciclo_id' => $primerCiclo->id,
                ]);

                // Asignar rol
                $usuario->assignRole('alumnob');
                $postulante->convertido = true;
                $postulante->save();

                $resultados['exitos'][] = "{$postulante->apellidos}, {$postulante->nombres} - Usuario creado exitosamente en {$programaAsignado->nombre}";
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Proceso completado',
                'resultados' => $resultados,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error en el proceso: '.$e->getMessage(),
            ], 500);
        }
    } */
}
