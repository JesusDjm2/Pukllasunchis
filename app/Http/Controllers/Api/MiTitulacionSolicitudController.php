<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Titulacion\InicioProcesoController;
use App\Http\Controllers\Titulacion\MiSolicitudAmpliacionPtiController;
use App\Http\Controllers\Titulacion\MiSolicitudPtiController;
use App\Mail\Titulacion\CartaRecibidaMail;
use App\Mail\Titulacion\Remitente;
use App\Models\Titulacion\CartaAceptacion;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionAmpliacionSolicitada;
use App\Notifications\TitulacionCartaAtendida;
use App\Notifications\TitulacionCartaSolicitada;
use App\Notifications\TitulacionFechaExposicionSolicitada;
use App\Notifications\TitulacionOriginalidadSolicitada;
use App\Notifications\TitulacionPtiSolicitada;
use App\Notifications\TitulacionRevisionTiSolicitada;
use App\Services\GoogleDriveService;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Services\Titulacion\ReconocerPersonas;
use App\Services\Titulacion\VigenciaPti;
use App\Support\PanelDeUsuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitudes de titulación del estudiante desde la app: aprobación del PTI, carta de aceptación de la IE,
 * revisión de originalidad (Turnitin), revisión del TI por asesor/a, fecha de exposición del TI y ampliación
 * del plazo del PTI. Cada una con un GET (lo que necesita el formulario) y un POST multipart (el envío).
 *
 * ESPEJO de los controladores web — mismas reglas, mismos datos guardados, mismos avisos:
 *   - PTI              → Titulacion\MiSolicitudPtiController@enviar
 *   - Carta            → Titulacion\CartaAceptacionController@enviar
 *   - Originalidad     → Titulacion\MiSolicitudOriginalidadController@enviar
 *   - Revisión del TI  → Titulacion\MiSolicitudRevisionTiController@enviar
 *   - Fecha exposición → Titulacion\MiSolicitudFechaExposicionController@enviar
 *   - Ampliación PTI   → Titulacion\MiSolicitudAmpliacionPtiController@enviar
 * La API es aditiva (no se tocan los controladores web), así que si cambian las reglas allá hay que
 * cambiarlas aquí también. tests/Feature/Api/MiTitulacionSolicitudTest cubre los casos principales.
 *
 * shortcut: reglas de validación y "cuándo no se puede enviar" duplicadas de los 6 controladores web,
 * unificarlas en un servicio compartido (app/Services/Titulacion) cuando se coordine con el equipo de la web.
 */
class MiTitulacionSolicitudController extends Controller
{
    // ── Aprobación del PTI (primer paso, antes de tener proceso) ─────────

    public function ptiFormulario(Request $request): JsonResponse
    {
        $user = $request->user();
        $ultima = $this->ultimaPti($user);
        $fijos = $this->fijosPti($user);
        $ficha = $user->alumno ?? $user->alumnoB;
        $valores = array_merge([
            'integrante2' => '', 'integrante3' => '', 'titulo' => '', 'area' => '', 'linea' => '',
            'celulares' => (string) ($ficha?->numero ?: $user->telefono),
            'programa_estudios' => '', 'ciclo' => '',
        ], $fijos);
        // Al corregir una observada, se parte de lo que ya escribió (como en la web).
        if ($ultima?->estado === 'observada') {
            $nombres = $ultima->nombresIntegrantes();
            $valores = array_merge($valores, [
                'integrante2' => $nombres[1] ?? '', 'integrante3' => $nombres[2] ?? '',
                'celulares' => $ultima->celulares, 'titulo' => $ultima->titulo,
                'area' => $ultima->datos['area'] ?? '', 'linea' => $ultima->datos['linea'] ?? '',
            ], array_filter(['programa_estudios' => $ultima->programa_estudios, 'ciclo' => $ultima->ciclo]), $fijos);
        }

        return response()->json(['data' => [
            'motivo_no_puede' => $this->motivoNoPuedePti($user, $ultima),
            'ultima' => $this->resumenSolicitud($ultima),
            'solicitante' => MiSolicitudPtiController::nombre($user),
            'valores' => $valores,
            'fijos' => array_keys($fijos),
            'opciones' => [
                'programas_estudios' => Solicitud::PROGRAMAS_ESTUDIOS,
                'ciclos' => Solicitud::CICLOS,
                'areas' => $this->opciones(Solicitud::AREAS),
                'lineas' => $this->opciones(Solicitud::LINEAS),
            ],
            'archivos' => [
                'pti' => ['extensiones' => ['pdf', 'doc', 'docx'], 'max_mb' => 10],
                'comprobantes' => ['extensiones' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_mb' => 10, 'max_archivos' => 5],
            ],
            'pago' => config('titulacion.tramites.pti_aprobacion.pago'),
        ]]);
    }

    public function ptiEnviar(Request $request): JsonResponse
    {
        $user = $request->user();
        $ultima = $this->ultimaPti($user);
        if ($motivo = $this->motivoNoPuedePti($user, $ultima)) {
            return response()->json(['message' => $motivo], 409);
        }

        // Lo que se sabe de la ficha no lo decide el formulario.
        $request->merge($this->fijosPti($user));
        $data = $request->validate([
            'integrante2' => 'nullable|string|min:5|max:200',
            'integrante3' => 'nullable|string|min:5|max:200',
            'celulares' => 'required|string|min:9|max:200',
            'programa_estudios' => 'required|in:'.implode(',', Solicitud::PROGRAMAS_ESTUDIOS),
            'ciclo' => 'required|in:'.implode(',', Solicitud::CICLOS),
            'area' => 'required|in:'.implode(',', array_keys(Solicitud::AREAS)),
            'linea' => 'required|in:'.implode(',', array_keys(Solicitud::LINEAS)),
            'titulo' => 'required|string|min:10|max:1000',
            'pti' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'comprobantes' => 'required|array|min:1|max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'linea.in' => 'Elige una línea de investigación.',
            'pti.required' => 'Adjunta tu Plan de Trabajo de Investigación.',
            'pti.mimes' => 'El PTI debe ser PDF o Word.',
            'pti.max' => 'El PTI no debe pesar más de 10 MB.',
            'comprobantes.required' => 'Adjunta el comprobante de pago emitido por la EESPP.',
            'comprobantes.max' => 'Puedes adjuntar hasta 5 archivos de comprobante.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'comprobantes.*.max' => 'Cada comprobante debe pesar hasta 10 MB.',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'integrante2' => 'integrante 2', 'integrante3' => 'integrante 3', 'celulares' => 'números de contacto',
            'programa_estudios' => 'programa de estudios', 'ciclo' => 'ciclo o programa', 'area' => 'área de investigación',
            'linea' => 'línea de investigación', 'titulo' => 'título del PTI',
        ]);
        if (! str_starts_with($data['linea'], $data['area'].'-')) {
            return response()->json([
                'message' => 'La línea elegida no pertenece al área de investigación elegida.',
                'errors' => ['linea' => ['La línea elegida no pertenece al área de investigación elegida.']],
            ], 422);
        }

        // Integrantes: quien envía (de su ficha) y los que escribió, reconocidos por nombre cuando se puede.
        $personas = new ReconocerPersonas;
        $integrantes = [['nombre' => MiSolicitudPtiController::nombre($user), 'user_id' => $user->id]];
        foreach (['integrante2', 'integrante3'] as $k) {
            if (filled($data[$k] ?? null)) {
                $nombre = trim(preg_replace('/\s+/', ' ', $data[$k]));
                [$u] = $personas->porNombre($nombre);
                $integrantes[] = ['nombre' => $nombre, 'user_id' => $u && $u->id !== $user->id ? $u->id : null];
            }
        }

        $solicitud = Solicitud::create([
            'tipo' => Solicitud::PTI, 'solicitante_id' => $user->id, 'correo' => (string) $user->email,
            'integrantes' => $integrantes, 'celulares' => trim($data['celulares']),
            'programa_estudios' => $data['programa_estudios'], 'ciclo' => $data['ciclo'],
            'titulo' => trim($data['titulo'], " \"“”"),
            'datos' => ['area' => $data['area'], 'linea' => $data['linea']],
            'archivo' => $this->guardarLocal($request->file('pti')),
            'comprobante' => collect($request->file('comprobantes'))->map(fn ($f) => $this->guardarLocal($f))->implode(','),
            'declaracion' => true, 'estado' => 'recibida', 'origen' => 'sistema',
        ]);
        $this->notificar(
            AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
            new TitulacionPtiSolicitada($solicitud, $user), 'PTI', $solicitud->id
        );

        return response()->json([
            'message' => 'Tu solicitud fue enviada. El Área de Investigación revisará tu PTI y tu comprobante; verás en tu proceso de titulación cuando se inicie.',
            'data' => $this->resumenSolicitud($solicitud),
        ], 201);
    }

    // ── Carta de aceptación de la Institución Educativa (con el PTI aprobado) ──

    public function cartaFormulario(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $ultima = $seguimiento?->cartasAceptacion()->first();
        $oficial = $this->programaOficialCarta($user);

        $valores = [
            'grupo' => $seguimiento
                ? collect([$user])->concat(GrupoTitulacion::companeros($seguimiento))
                    ->map(fn ($u) => trim(mb_convert_case(trim($u->name.' '.$u->apellidos), MB_CASE_TITLE)))->implode(', ')
                : '',
            'celular' => (string) ($user->alumno?->numero ?: ($user->alumnoB?->numero ?: $user->telefono)),
            'programa_estudios' => '', 'programa_formacion' => '',
            'institucion' => '', 'director' => '',
            'titulo' => (string) $seguimiento?->pti?->titulo,
        ];
        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, $ultima->only(['grupo', 'celular', 'programa_estudios', 'programa_formacion', 'institucion', 'director', 'titulo']));
        }
        $valores = array_merge($valores, array_filter($oficial));

        return response()->json(['data' => [
            'motivo_no_puede' => $this->motivoNoPuedeCarta($user, $seguimiento, $ultima),
            'ultima' => $ultima ? [
                'estado' => $ultima->estado,
                'estado_nombre' => CartaAceptacion::ESTADOS[$ultima->estado] ?? $ultima->estado,
                'fecha' => $ultima->created_at?->toDateString(),
                'observacion' => $ultima->observacion,
                'institucion' => $ultima->institucion,
                'fecha_limite' => $ultima->estado === 'enviada' ? $ultima->fechaLimite()->toDateString() : null,
            ] : null,
            'valores' => $valores,
            'fijos' => array_keys(array_filter($oficial)),
            'opciones' => [
                'programas_estudios' => CartaAceptacion::PROGRAMAS_ESTUDIOS,
                'programas_formacion' => $this->opciones(CartaAceptacion::PROGRAMAS_FORMACION),
            ],
            'archivos' => ['comprobante' => ['extensiones' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_mb' => 5]],
            'pago' => config('titulacion.tramites.carta_aplicacion.pago'),
        ]]);
    }

    public function cartaEnviar(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $ultima = $seguimiento?->cartasAceptacion()->first();
        if ($motivo = $this->motivoNoPuedeCarta($user, $seguimiento, $ultima)) {
            return response()->json(['message' => $motivo], 409);
        }

        // El programa no lo decide el formulario: el de la ficha manda.
        $request->merge(array_filter($this->programaOficialCarta($user)));
        $data = $request->validate([
            'grupo' => 'required|string|min:5|max:1000',
            'celular' => ['required', 'regex:/^\+?[\d\s]{9,15}$/'],
            'programa_estudios' => 'required|in:'.implode(',', CartaAceptacion::PROGRAMAS_ESTUDIOS),
            'programa_formacion' => 'required|in:'.implode(',', array_keys(CartaAceptacion::PROGRAMAS_FORMACION)),
            'institucion' => 'required|string|min:5|max:300',
            'director' => 'required|string|min:5|max:200',
            'titulo' => 'required|string|min:10|max:1000',
            'comprobante' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'declaracion' => 'accepted',
        ], [
            'celular.regex' => 'Escribe un número de celular válido (9 dígitos).',
            'comprobante.required' => 'Adjunta el comprobante de pago del derecho de trámite.',
            'comprobante.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'comprobante.max' => 'El comprobante no debe pesar más de 5 MB.',
            'comprobante.uploaded' => 'No se pudo subir el comprobante: puede ser muy pesado (máximo 5 MB). Prueba con una foto más liviana o un PDF.',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'grupo' => 'grupo de investigación', 'programa_estudios' => 'programa de estudios', 'programa_formacion' => 'programa de formación',
            'institucion' => 'denominación de la institución educativa', 'director' => 'nombre del director(a)', 'titulo' => 'título del trabajo de investigación',
        ]);

        $comprobante = $this->guardarComprobanteCarta($request->file('comprobante'), $user);

        // Una fila por integrante (el grupo que el sistema conoce), con el mismo lote.
        $seguimientos = collect([$seguimiento])->concat(
            GrupoTitulacion::companeros($seguimiento)->map(fn ($u) => $u->seguimientoTitulacion)->filter()
        )->unique('id');
        $lote = (string) Str::uuid();
        $principal = null;
        DB::transaction(function () use ($seguimientos, $lote, $user, $data, $comprobante, &$principal) {
            foreach ($seguimientos as $s) {
                $fila = CartaAceptacion::create([
                    'lote' => $lote, 'seguimiento_id' => $s->id, 'solicitante_id' => $user->id, 'correo' => $user->email,
                    'grupo' => trim($data['grupo']), 'celular' => trim($data['celular']),
                    'programa_estudios' => $data['programa_estudios'], 'programa_formacion' => $data['programa_formacion'],
                    'institucion' => trim($data['institucion']), 'director' => trim($data['director']), 'titulo' => trim($data['titulo'], " \"“”"),
                    'comprobante' => $comprobante, 'declaracion' => true, 'estado' => 'enviada',
                ]);
                $principal ??= $fila;
            }
        });

        // Aviso SOLO en el sistema a Secretaría (o super-admin si no hay), y respuesta automática a quien envió.
        $secretaria = User::role('secretaria')->get();
        $this->notificar($secretaria->isEmpty() ? User::role('super-admin')->get() : $secretaria,
            new TitulacionCartaSolicitada($principal, $user), 'carta', $principal->id);
        $this->notificar(collect([$user]), new TitulacionCartaAtendida($principal), 'recepción de carta', $principal->id);
        try {
            Mail::mailer(Remitente::mailer('secretaria'))->to($principal->correo)->send(new CartaRecibidaMail($principal, $user));
        } catch (\Throwable $e) {
            Log::warning('API: no se pudo enviar la respuesta automática de la carta de aceptación', ['carta' => $principal->id, 'error' => $e->getMessage()]);
        }

        return response()->json([
            'message' => $principal->mensajeRecepcion(),
            'data' => ['estado' => $principal->estado, 'fecha_limite' => $principal->fechaLimite()->toDateString()],
        ], 201);
    }

    // ── Revisión de originalidad (Turnitin) del TI o de la Tesis ─────────

    public function originalidadFormulario(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::ORIGINALIDAD, $user)->get();
        $ultima = $historial->first();
        $etapa = $seguimiento && $seguimiento->avance()->hitos['ti_aprobado']['logrado'] ? 'tesis' : 'ti';
        $tituloDe = fn (string $e) => (string) ($e === 'tesis' ? ($seguimiento?->tesis?->titulo ?: $seguimiento?->pti?->titulo) : $seguimiento?->pti?->titulo);

        $valores = [
            'etapa' => $etapa, 'titulo' => $tituloDe($etapa),
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'domicilio' => '', 'fecha_pago' => '',
        ];
        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, ['etapa' => $ultima->etapa() ?? $etapa, 'titulo' => $ultima->titulo, 'celulares' => $ultima->celulares,
                'domicilio' => $ultima->datos['domicilio'] ?? '', 'fecha_pago' => $ultima->datos['fecha_pago'] ?? '']);
        }

        return response()->json(['data' => [
            'habilitada' => (bool) config('titulacion.originalidad_alumnos'),
            // Mientras esté apagada, la web manda al formulario de Google.
            'formulario_externo' => config('titulacion.originalidad_alumnos') ? null : (config('titulacion.tramites.turnitin.formulario')[1] ?? null),
            'motivo_no_puede' => $this->motivoNoPuedeOriginalidad($user, $seguimiento, $ultima),
            'ultima' => $this->resumenSolicitud($ultima),
            'historial' => $historial->map(fn ($s) => $this->resumenSolicitud($s))->values(),
            'tesistas' => $seguimiento ? $this->tesistas($user, $seguimiento)->map(fn ($u) => MiSolicitudPtiController::nombre($u))->values() : [],
            'titulos' => ['ti' => $tituloDe('ti'), 'tesis' => $tituloDe('tesis')],
            'valores' => $valores,
            'opciones' => ['etapas' => $this->opciones(Solicitud::ETAPAS)],
            'pagos' => collect(Solicitud::PAGO_ORIGINALIDAD)->map(fn ($p) => ['codigo' => (string) $p[0], 'monto' => number_format($p[1], 2), 'concepto' => $p[2]]),
            'archivos' => [
                'documento' => ['extensiones' => ['doc', 'docx'], 'max_mb' => 10],
                'comprobantes' => ['extensiones' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_mb' => 10, 'max_archivos' => 5],
            ],
            'similitud_maxima' => Solicitud::SIMILITUD_MAXIMA,
            'dias_respuesta' => Solicitud::DIAS_ORIGINALIDAD,
        ]]);
    }

    public function originalidadEnviar(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $ultima = Solicitud::dePersona(Solicitud::ORIGINALIDAD, $user)->first();
        if ($motivo = $this->motivoNoPuedeOriginalidad($user, $seguimiento, $ultima)) {
            return response()->json(['message' => $motivo], 409);
        }

        $data = $request->validate([
            'etapa' => 'required|in:'.implode(',', array_keys(Solicitud::ETAPAS)),
            'titulo' => 'required|string|min:10|max:1000',
            'celulares' => 'required|string|min:9|max:200',
            'domicilio' => 'nullable|string|max:300',
            'fecha_pago' => 'required|date|before_or_equal:today',
            'documento' => 'required|file|mimes:doc,docx|max:10240',
            'comprobantes' => 'required|array|min:1|max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'documento.required' => 'Adjunta la versión final de tu documento en Word.',
            'documento.mimes' => 'El documento debe estar en Word (.doc o .docx): Turnitin lo revisa en ese formato.',
            'documento.max' => 'El documento no debe pesar más de 10 MB.',
            'comprobantes.required' => 'Adjunta el comprobante de pago emitido por la EESPP.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'fecha_pago.before_or_equal' => 'La fecha de pago no puede ser posterior a hoy.',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], ['etapa' => 'documento a revisar', 'titulo' => 'título del documento', 'celulares' => 'números de celular', 'fecha_pago' => 'fecha de pago']);

        $esPpd = InicioProcesoController::esPpd($user);
        $solicitud = Solicitud::create([
            'tipo' => Solicitud::ORIGINALIDAD, 'solicitante_id' => $user->id, 'seguimiento_id' => $seguimiento->id,
            'correo' => (string) $user->email,
            'integrantes' => $this->tesistas($user, $seguimiento)->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']), 'programa_estudios' => (string) MiSolicitudPtiController::programaDe($user),
            'ciclo' => $esPpd ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'datos' => array_filter(['etapa' => $data['etapa'], 'modalidad' => $esPpd ? 'PPD' : 'FID',
                'domicilio' => filled($data['domicilio'] ?? null) ? trim($data['domicilio']) : null, 'fecha_pago' => $data['fecha_pago']]),
            'archivo' => $this->guardarLocal($request->file('documento')),
            'comprobante' => collect($request->file('comprobantes'))->map(fn ($f) => $this->guardarLocal($f))->implode(','),
            'declaracion' => true, 'estado' => 'recibida', 'origen' => 'sistema',
        ]);
        $this->notificar(
            AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
            new TitulacionOriginalidadSolicitada($solicitud, $user), 'originalidad', $solicitud->id
        );

        return response()->json([
            'message' => 'Tu solicitud fue enviada. Recibirás el reporte de originalidad en tu proceso de titulación y en tus notificaciones en un plazo de hasta '
                .Solicitud::DIAS_ORIGINALIDAD.' días hábiles (a más tardar el '.$solicitud->fechaLimite()->format('d/m/Y').').',
            'data' => $this->resumenSolicitud($solicitud),
        ], 201);
    }

    // ── Revisión del TI por asesor/a (cód. 15) ─────────────────────────

    public function revisionTiFormulario(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::REVISION_TI, $user)->get();
        $ultima = $historial->first();
        $valores = [
            'titulo' => (string) $seguimiento?->pti?->titulo,
            'celulares' => $this->celular($user),
            'domicilio' => '',
            // Tras unas observaciones del asesor, lo que toca es la segunda revisión.
            'revision' => $ultima?->resultadoTi() === 'observado' ? 'segunda' : 'primera',
        ];
        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, ['titulo' => $ultima->titulo, 'celulares' => $ultima->celulares,
                'domicilio' => $ultima->datos['domicilio'] ?? '', 'revision' => $ultima->datos['revision'] ?? $valores['revision']]);
        }

        return response()->json(['data' => [
            'habilitada' => (bool) config('titulacion.revision_ti_alumnos'),
            'motivo_no_puede' => $this->motivoNoPuedeRevisionTi($user, $seguimiento, $ultima),
            'ultima' => $this->resumenSolicitud($ultima),
            'historial' => $historial->map(fn ($x) => $this->resumenSolicitud($x))->values(),
            // Cada integrante adjunta su foto: se envían como fotos[<id del integrante>].
            'tesistas' => $seguimiento ? $this->tesistas($user, $seguimiento)->map(fn ($u) => ['id' => $u->id, 'nombre' => MiSolicitudPtiController::nombre($u)])->values() : [],
            'valores' => $valores,
            'opciones' => ['revisiones' => $this->opciones(Solicitud::REVISIONES)],
            'archivos' => [
                'documento' => ['extensiones' => ['doc', 'docx'], 'max_mb' => 10],
                'originalidad' => ['extensiones' => ['pdf'], 'max_mb' => 10],
                'comprobantes' => ['extensiones' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_mb' => 10, 'max_archivos' => 5],
                'fotos' => ['extensiones' => ['jpg', 'jpeg', 'png'], 'max_mb' => 5],
            ],
            'pago' => config('titulacion.tramites.revision_asesor.pago'),
            'dias_respuesta' => Solicitud::DIAS_REVISION_TI,
        ]]);
    }

    public function revisionTiEnviar(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $ultima = Solicitud::dePersona(Solicitud::REVISION_TI, $user)->first();
        if ($motivo = $this->motivoNoPuedeRevisionTi($user, $seguimiento, $ultima)) {
            return response()->json(['message' => $motivo], 409);
        }
        $tesistas = $this->tesistas($user, $seguimiento);

        $data = $request->validate([
            'titulo' => 'required|string|min:10|max:1000',
            'celulares' => 'required|string|min:9|max:200',
            'domicilio' => 'required|string|min:5|max:300',
            'revision' => 'required|in:'.implode(',', array_keys(Solicitud::REVISIONES)),
            'documento' => 'required|file|mimes:doc,docx|max:10240',
            'originalidad' => 'required|file|mimes:pdf|max:10240',
            'comprobantes' => 'required|array|min:1|max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'fotos' => 'required|array',
            'fotos.*' => 'file|mimes:jpg,jpeg,png|max:5120',
            'declaracion' => 'accepted',
        ], [
            'documento.required' => 'Adjunta tu Trabajo de Investigación en Word.',
            'documento.mimes' => 'El Trabajo de Investigación debe estar en Word (.doc o .docx).',
            'documento.max' => 'El Trabajo de Investigación no debe pesar más de 10 MB.',
            'originalidad.required' => 'Adjunta el reporte de originalidad (Turnitin) en PDF.',
            'originalidad.mimes' => 'El reporte de originalidad debe ser PDF.',
            'comprobantes.required' => 'Adjunta el comprobante de pago emitido por la EESPP.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'fotos.required' => 'Adjunta la fotografía de cada integrante.',
            'fotos.*.mimes' => 'Cada fotografía debe ser JPG o PNG.',
            'fotos.*.max' => 'Cada fotografía debe pesar como máximo 5 MB.',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], ['titulo' => 'título del Trabajo de Investigación', 'celulares' => 'números de celular', 'domicilio' => 'domicilio actual', 'revision' => 'revisión que solicitas']);

        // Una foto por integrante, y solo de los integrantes del grupo.
        $fotos = collect($request->file('fotos', []))->only($tesistas->pluck('id')->all());
        $faltan = $tesistas->reject(fn ($t) => $fotos->has($t->id));
        if ($faltan->isNotEmpty()) {
            $msg = 'Falta la fotografía de: '.$faltan->map(fn ($t) => MiSolicitudPtiController::nombre($t))->implode(', ').'.';

            return response()->json(['message' => $msg, 'errors' => ['fotos' => [$msg]]], 422);
        }

        $ppd = InicioProcesoController::esPpd($user);
        $solicitud = Solicitud::create([
            'tipo' => Solicitud::REVISION_TI, 'solicitante_id' => $user->id, 'seguimiento_id' => $seguimiento->id,
            'correo' => (string) $user->email,
            'integrantes' => $tesistas->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']), 'programa_estudios' => (string) MiSolicitudPtiController::programaDe($user),
            'ciclo' => $ppd ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'datos' => [
                'revision' => $data['revision'],
                'modalidad' => $ppd ? 'PPD' : 'FID',
                'domicilio' => trim($data['domicilio']),
                'originalidad' => $this->guardarLocal($request->file('originalidad')),
                'fotos' => $fotos->map(fn ($f) => $this->guardarLocal($f))->implode(','),
                'fotos_de' => $fotos->keys()->map(fn ($id) => (int) $id)->values()->all(),
            ],
            'archivo' => $this->guardarLocal($request->file('documento')),
            'comprobante' => collect($request->file('comprobantes'))->map(fn ($f) => $this->guardarLocal($f))->implode(','),
            'declaracion' => true, 'estado' => 'recibida', 'origen' => 'sistema',
        ]);
        $this->notificar(
            AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
            new TitulacionRevisionTiSolicitada($solicitud, $user), 'revisión del TI', $solicitud->id
        );

        return response()->json([
            'message' => 'Tu solicitud fue enviada. Recibirás la respuesta de tu asesor/a en tu proceso de titulación y en tus notificaciones en un plazo de hasta '
                .Solicitud::DIAS_REVISION_TI.' días hábiles (a más tardar el '.$solicitud->fechaLimite()->format('d/m/Y').').',
            'data' => $this->resumenSolicitud($solicitud),
        ], 201);
    }

    // ── Fecha de exposición del TI (cód. 55) ───────────────────────────

    public function fechaExposicionFormulario(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::FECHA_EXPOSICION, $user)->get();
        $ultima = $historial->first();

        $programa = (string) MiSolicitudPtiController::programaDe($user);
        $valores = [
            'celulares' => $this->celular($user),
            'programa_estudios' => in_array($programa, Solicitud::PROGRAMAS_ESTUDIOS, true) ? $programa : '',
            'modalidad' => InicioProcesoController::esPpd($user) ? 'PPD' : 'FID',
            'titulo' => (string) ($seguimiento?->tesis?->titulo ?: $seguimiento?->pti?->titulo),
            'grado' => in_array('Bachiller en '.$programa, Solicitud::GRADOS_BACHILLER, true) ? 'Bachiller en '.$programa : '',
            'idioma' => 'castellano',
            'link_ti' => (string) $seguimiento?->tesis?->link_ti,
            'link_tesis' => (string) $seguimiento?->tesis?->link_tesis,
            'link_anexo5' => '', 'actividad' => '', 'numero_boleta' => '',
        ];
        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, [
                'celulares' => $ultima->celulares,
                'programa_estudios' => $ultima->programa_estudios ?: $valores['programa_estudios'],
                'modalidad' => $ultima->datos['modalidad'] ?? $valores['modalidad'],
                'titulo' => $ultima->titulo ?: $valores['titulo'],
                'grado' => $ultima->datos['grado'] ?? $valores['grado'],
                'idioma' => $ultima->datos['idioma'] ?? $valores['idioma'],
                'link_ti' => $ultima->datos['link_ti'] ?? $valores['link_ti'],
                'link_tesis' => $ultima->datos['link_tesis'] ?? $valores['link_tesis'],
                'link_anexo5' => $ultima->datos['link_anexo5'] ?? '',
                'actividad' => $ultima->datos['actividad'] ?? '',
                'numero_boleta' => (string) $ultima->numero_boleta,
            ]);
        }

        return response()->json(['data' => [
            'habilitada' => (bool) config('titulacion.fecha_exposicion_alumnos'),
            'motivo_no_puede' => $this->motivoNoPuedeFechaExposicion($user, $seguimiento, $ultima),
            'ultima' => $this->resumenSolicitud($ultima),
            'historial' => $historial->map(fn ($x) => $this->resumenSolicitud($x))->values(),
            'tesistas' => $seguimiento ? $this->tesistas($user, $seguimiento)->map(fn ($u) => MiSolicitudPtiController::nombre($u))->values() : [],
            'valores' => $valores,
            'opciones' => [
                'programas_estudios' => Solicitud::PROGRAMAS_ESTUDIOS,
                'modalidades' => $this->opciones(Solicitud::MODALIDADES_FORMACION),
                'grados' => Solicitud::GRADOS_BACHILLER,
                'idiomas' => $this->opciones(Solicitud::IDIOMAS_SUSTENTACION),
            ],
            'archivos' => [
                'informe_ti' => ['extensiones' => ['pdf'], 'max_mb' => 2],
                'diapositivas' => ['extensiones' => ['pdf', 'ppt', 'pptx'], 'max_mb' => 50],
                'comprobantes' => ['extensiones' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_mb' => 10, 'max_archivos' => 5],
            ],
            'pago' => config('titulacion.tramites.fecha_exposicion.pago'),
        ]]);
    }

    public function fechaExposicionEnviar(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $ultima = Solicitud::dePersona(Solicitud::FECHA_EXPOSICION, $user)->first();
        if ($motivo = $this->motivoNoPuedeFechaExposicion($user, $seguimiento, $ultima)) {
            return response()->json(['message' => $motivo], 409);
        }

        $data = $request->validate([
            'celulares' => 'required|string|min:9|max:200',
            'programa_estudios' => 'required|in:'.implode(',', Solicitud::PROGRAMAS_ESTUDIOS),
            'modalidad' => 'required|in:'.implode(',', array_keys(Solicitud::MODALIDADES_FORMACION)),
            'titulo' => 'required|string|min:10|max:1000',
            'grado' => 'required|in:'.implode(',', Solicitud::GRADOS_BACHILLER),
            'idioma' => 'required|in:'.implode(',', array_keys(Solicitud::IDIOMAS_SUSTENTACION)),
            'informe_ti' => 'required|file|mimes:pdf|max:2048',
            'diapositivas' => 'required|file|mimes:pdf,ppt,pptx|max:51200',
            'link_ti' => 'required|url|max:1000',
            'link_tesis' => 'required|url|max:1000',
            'link_anexo5' => 'required|url|max:1000',
            'actividad' => 'required|string|min:15|max:3000',
            'numero_boleta' => 'required|string|min:4|max:60',
            'comprobantes' => 'required|array|min:1|max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'informe_ti.required' => 'Adjunta el Anexo 1: Informe de TI apto en formato PDF.',
            'informe_ti.mimes' => 'El Informe de TI apto debe estar en formato PDF.',
            'informe_ti.max' => 'El Informe de TI apto no debe pesar más de 2 MB.',
            'diapositivas.required' => 'Adjunta el Anexo 2: Diapositivas para exposición de TI.',
            'diapositivas.mimes' => 'Las diapositivas deben estar en formato PPT, PPTX o PDF.',
            'diapositivas.max' => 'Las diapositivas no deben pesar más de 50 MB.',
            'link_ti.required' => 'Ingresa el enlace del TI en Google Docs (Anexo 3).',
            'link_ti.url' => 'El Anexo 3 debe ser un enlace válido (https://...).',
            'link_tesis.required' => 'Ingresa el enlace de la Tesis en Google Docs (Anexo 4).',
            'link_tesis.url' => 'El Anexo 4 debe ser un enlace válido (https://...).',
            'link_anexo5.required' => 'Ingresa el enlace de tu carpeta en Google Drive (Anexo 5).',
            'link_anexo5.url' => 'El Anexo 5 debe ser un enlace válido de Google Drive (https://...).',
            'actividad.required' => 'Describe la actividad inicial de tu exposición y su propósito.',
            'numero_boleta.required' => 'Ingresa el número de tu boleta electrónica oficial.',
            'comprobantes.required' => 'Adjunta tu boleta electrónica oficial emitida por la EESPP.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'celulares' => 'número de celular', 'programa_estudios' => 'programa de estudios', 'modalidad' => 'modalidad de formación',
            'titulo' => 'título del Trabajo de Investigación', 'grado' => 'grado académico a optar', 'idioma' => 'idioma de sustentación',
            'numero_boleta' => 'número de boleta electrónica', 'actividad' => 'actividad inicial de exposición',
        ]);

        // La boleta es única en todo el sistema (salvo la de la propia solicitud observada que se corrige).
        $numeroBoleta = Solicitud::normalizarBoleta($data['numero_boleta']);
        if (Solicitud::boletaYaUsada((string) $numeroBoleta, $ultima?->estado === 'observada' ? $ultima->id : null)) {
            $msg = 'El número de boleta '.$numeroBoleta.' ya fue registrado en otra solicitud del sistema. Verifica tu boleta electrónica oficial.';

            return response()->json(['message' => $msg, 'errors' => ['numero_boleta' => [$msg]]], 422);
        }

        $solicitud = Solicitud::create([
            'tipo' => Solicitud::FECHA_EXPOSICION, 'solicitante_id' => $user->id, 'seguimiento_id' => $seguimiento->id,
            'correo' => (string) $user->email,
            'integrantes' => $this->tesistas($user, $seguimiento)->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']),
            'programa_estudios' => $data['programa_estudios'],
            'ciclo' => $data['modalidad'] === 'PPD' ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'datos' => [
                'modalidad' => $data['modalidad'], 'grado' => $data['grado'], 'idioma' => $data['idioma'],
                'diapositivas' => $this->guardarLocal($request->file('diapositivas')),
                'link_ti' => trim($data['link_ti']), 'link_tesis' => trim($data['link_tesis']), 'link_anexo5' => trim($data['link_anexo5']),
                'actividad' => trim($data['actividad']),
            ],
            'archivo' => $this->guardarLocal($request->file('informe_ti')),
            'comprobante' => collect($request->file('comprobantes'))->map(fn ($f) => $this->guardarLocal($f))->implode(','),
            'numero_boleta' => $numeroBoleta,
            'declaracion' => true, 'estado' => 'recibida', 'origen' => 'sistema',
        ]);
        $this->notificar(
            AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
            new TitulacionFechaExposicionSolicitada($solicitud, $user), 'fecha de exposición', $solicitud->id
        );

        return response()->json([
            'message' => 'Tu solicitud de fecha de exposición fue enviada. Secretaría y el Área de Investigación la revisarán y te avisarán por este medio.',
            'data' => $this->resumenSolicitud($solicitud),
        ], 201);
    }

    // ── Ampliación del plazo del PTI ──────────────────────────────────

    public function ampliacionFormulario(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $vigencia = new VigenciaPti($seguimiento?->pti);
        $historial = Solicitud::dePersona(Solicitud::AMPLIACION_PTI, $user)->get();
        $ultima = $historial->first();
        $previas = $this->ampliacionesPrevias($user, $seguimiento);
        $fechaSistema = $this->fechaRdPti($seguimiento);

        $valores = [
            'vez' => (string) min($previas + 1, MiSolicitudAmpliacionPtiController::MAXIMO),
            'ciclo' => MiSolicitudPtiController::segunFicha($user)['ciclo'] ?? '',
            'domicilio' => '', 'titulo' => (string) $seguimiento?->pti?->titulo,
            'fecha_pti' => $fechaSistema, 'motivo' => '',
        ];
        if ($ultima?->estado === 'observada') {
            $valores = [
                'vez' => (string) ($ultima->datos['vez'] ?? $valores['vez']),
                'ciclo' => $ultima->ciclo ?: $valores['ciclo'],
                'domicilio' => $ultima->datos['domicilio'] ?? '',
                'titulo' => $ultima->titulo ?: $valores['titulo'],
                'fecha_pti' => $ultima->datos['fecha_aprobacion_pti'] ?? $valores['fecha_pti'],
                'motivo' => $ultima->datos['motivo'] ?? '',
            ];
        }

        return response()->json(['data' => [
            'motivo_no_puede' => $this->motivoNoPuedeAmpliacion($user, $seguimiento, $ultima, $previas),
            'ultima' => $this->resumenSolicitud($ultima),
            'historial' => $historial->map(fn ($x) => $this->resumenSolicitud($x))->values(),
            'vigencia' => [
                'vence_el' => $vigencia->vencimiento?->toDateString(),
                'vencido' => $vigencia->vencido(),
                'limite_ampliacion' => $vigencia->limiteSolicitarAmpliacion()?->toDateString(),
            ],
            'previas' => $previas,
            'maximo' => MiSolicitudAmpliacionPtiController::MAXIMO,
            // Si el sistema conoce la fecha de aprobación del PTI, va fija y no se pregunta.
            'fecha_pti_fija' => $fechaSistema !== '',
            'companeros' => $seguimiento ? GrupoTitulacion::companeros($seguimiento)->map(fn ($u) => MiSolicitudPtiController::nombre($u))->values() : [],
            'valores' => $valores,
            'opciones' => ['ciclos' => Solicitud::CICLOS],
            'archivos' => [
                'rd_pti' => ['extensiones' => ['pdf'], 'max_mb' => 10],
                'comprobante' => ['extensiones' => ['pdf', 'jpg', 'jpeg', 'png'], 'max_mb' => 10],
            ],
            'pago' => ['50.00', '11', 'Derecho de extensión de plazo de investigación'],
        ]]);
    }

    public function ampliacionEnviar(Request $request): JsonResponse
    {
        $user = $request->user();
        $seguimiento = $this->seguimiento($user);
        $ultima = Solicitud::dePersona(Solicitud::AMPLIACION_PTI, $user)->first();
        $previas = $this->ampliacionesPrevias($user, $seguimiento);
        if ($motivo = $this->motivoNoPuedeAmpliacion($user, $seguimiento, $ultima, $previas)) {
            return response()->json(['message' => $motivo], 409);
        }
        // La fecha de aprobación del PTI que conoce el sistema no se cambia desde el formulario.
        if ($fechaSistema = $this->fechaRdPti($seguimiento)) {
            $request->merge(['fecha_pti' => $fechaSistema]);
        }

        $data = $request->validate([
            'vez' => 'required|in:1,2',
            'ciclo' => 'required|in:'.implode(',', Solicitud::CICLOS),
            'domicilio' => 'required|string|min:5|max:300',
            'titulo' => 'required|string|max:1000',
            'fecha_pti' => 'required|date|before_or_equal:today',
            'motivo' => 'required|string|min:15|max:2000',
            'rd_pti' => 'required|file|mimes:pdf|max:10240',
            'comprobante' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'vez.required' => 'Indique si es la 1.ª o la 2.ª vez que solicita la ampliación.',
            'vez.in' => 'Indique si es la 1.ª o la 2.ª vez que solicita la ampliación.',
            'ciclo.required' => 'Indique su ciclo o si es egresado(a).',
            'domicilio.required' => 'Escriba su domicilio actual.',
            'titulo.required' => 'Escriba el título con el que se aprobó su investigación.',
            'fecha_pti.required' => 'Escriba la fecha de la RD de aprobación del PTI.',
            'fecha_pti.before_or_equal' => 'La fecha de aprobación del PTI no puede ser posterior a hoy.',
            'motivo.required' => 'Detalle las razones por las que solicita la extensión de plazo.',
            'motivo.min' => 'Las razones deben tener al menos 15 caracteres.',
            'rd_pti.required' => 'Adjunte la RD de aprobación del PTI y asignación de asesor (PDF).',
            'rd_pti.mimes' => 'La RD de aprobación del PTI debe estar en PDF.',
            'comprobante.required' => 'Adjunte el comprobante de pago por derecho de extensión de plazo (Cód. 11 · S/ 50.00).',
            'declaracion.accepted' => 'Debe aceptar la declaración de veracidad.',
        ]);
        if ((int) $data['vez'] <= $previas) {
            $msg = 'Ya tienes '.$previas.' ampliación aprobada en el sistema: esta sería la '.($previas + 1).'.ª vez.';

            return response()->json(['message' => $msg, 'errors' => ['vez' => [$msg]]], 422);
        }

        $vigencia = new VigenciaPti($seguimiento->pti);
        $integrantes = [['id' => $user->id, 'nombre' => trim($user->name.' '.$user->apellidos), 'dni' => $user->dni]];
        foreach (GrupoTitulacion::companeros($seguimiento) as $c) {
            $integrantes[] = ['id' => $c->id, 'nombre' => trim($c->name.' '.$c->apellidos), 'dni' => $c->dni];
        }

        $solicitud = Solicitud::create([
            'tipo' => Solicitud::AMPLIACION_PTI, 'solicitante_id' => $user->id, 'seguimiento_id' => $seguimiento->id,
            'correo' => $user->email,
            'integrantes' => $integrantes,
            // El formulario oficial no pide teléfono: va el de la ficha, para que Secretaría pueda contactar.
            'celulares' => $this->celular($user),
            'programa_estudios' => MiSolicitudPtiController::programaDe($user) ?: ($user->programa?->nombre ?? 'Educación'),
            'ciclo' => $data['ciclo'],
            'titulo' => trim($data['titulo']),
            'archivo' => $this->guardarLocal($request->file('rd_pti')),
            'comprobante' => $this->guardarLocal($request->file('comprobante')),
            'declaracion' => true, 'estado' => 'recibida', 'origen' => 'sistema',
            'datos' => [
                'vez' => (int) $data['vez'],
                'motivo' => $data['motivo'],
                'domicilio' => trim($data['domicilio']),
                'fecha_aprobacion_pti' => $data['fecha_pti'],
                'fecha_vencimiento_actual' => $vigencia->vencimiento?->format('Y-m-d'),
                'rd_pti_actual' => $seguimiento->pti?->rd_pti,
            ],
        ]);
        $this->notificar(
            AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA]),
            new TitulacionAmpliacionSolicitada($solicitud, $user), 'ampliación de PTI', $solicitud->id
        );

        return response()->json([
            'message' => 'Tu solicitud de ampliación de plazo fue enviada con éxito. Secretaría General evaluará tu justificativo y pago; recibirás la R.D. de prórroga en tu proceso de titulación y en tu correo institucional.',
            'data' => $this->resumenSolicitud($solicitud),
        ], 201);
    }

    // ── Cuándo NO se puede enviar (mismos casos que la web; null = sí puede) ──

    private function motivoNoPuedePti(User $user, ?Solicitud $ultima): ?string
    {
        // Con el PTI vencido se inicia de nuevo con un nuevo PTI (MiSolicitudPtiController@noCorresponde).
        $ptiActual = $user->seguimientoTitulacion?->pti;
        if ($ptiActual && ! $ptiActual->estaVencido()) {
            return 'Tu proceso de titulación ya está iniciado: tu PTI está registrado.';
        }
        if (PanelDeUsuario::esPersonal($user)) {
            return 'Esta solicitud es para estudiantes y egresados.';
        }
        if ($motivo = InicioProcesoController::motivoNoPuede($user)) {
            return 'Todavía no puedes solicitar la aprobación del PTI: '.$motivo.'.';
        }
        if ($ultima?->estado === 'recibida') {
            return 'Ya tienes una solicitud en revisión: espera la respuesta del Área de Investigación.';
        }
        if ($ultima?->estado === 'atendida') {
            return 'Tu solicitud de PTI ya fue atendida: no necesitas volver a enviarla.';
        }

        return null;
    }

    /**
     * Última solicitud de PTI que cuenta: con el PTI vencido, la atendida era la del PTI anterior y se parte de
     * una nueva (MiSolicitudPtiController@crear).
     */
    private function ultimaPti(User $user): ?Solicitud
    {
        $ultima = Solicitud::ptiDe($user)->first();
        $ptiActual = $user->seguimientoTitulacion?->pti;

        return ($ultima?->estado === 'atendida' && $ptiActual?->estaVencido()) ? null : $ultima;
    }

    private function motivoNoPuedeCarta(User $user, ?SeguimientoTitulacion $seguimiento, ?CartaAceptacion $ultima): ?string
    {
        if (PanelDeUsuario::esPersonal($user)) {
            return 'Esta solicitud es para estudiantes y egresados.';
        }
        if (! $seguimiento) {
            return 'Todavía no tienes un proceso de titulación iniciado: primero solicita la aprobación de tu PTI.';
        }
        if (! CartaAceptacion::esCorreoInstitucional($user->email)) {
            return 'Solo se puede solicitar con el correo institucional (@'.CartaAceptacion::DOMINIO.').';
        }
        if (! $seguimiento->avance()->hitos['pti_aprobado']['logrado']) {
            return 'Primero debe estar aprobado tu PTI (RD).';
        }
        if ($ultima && $ultima->estado !== 'observada') {
            return 'Tu grupo ya tiene una solicitud '.($ultima->estado === 'emitida' ? 'con la carta emitida.' : 'en revisión.');
        }

        return null;
    }

    private function motivoNoPuedeOriginalidad(User $user, ?SeguimientoTitulacion $seguimiento, ?Solicitud $ultima): ?string
    {
        if (! config('titulacion.originalidad_alumnos')) {
            return 'Por ahora la revisión de originalidad se solicita con el formulario de Google.';
        }
        if (PanelDeUsuario::esPersonal($user)) {
            return 'Esta solicitud es para estudiantes y egresados.';
        }
        if (! $seguimiento) {
            return 'La revisión de originalidad se pide cuando ya tienes tu proceso de titulación iniciado: primero solicita la aprobación de tu PTI.';
        }
        if ($ultima?->estado === 'recibida') {
            return 'Ya tienes una revisión en curso: espera el reporte del Área de Investigación.';
        }

        return null;
    }

    private function motivoNoPuedeRevisionTi(User $user, ?SeguimientoTitulacion $seguimiento, ?Solicitud $ultima): ?string
    {
        if (! config('titulacion.revision_ti_alumnos')) {
            return 'Por ahora la revisión del Trabajo de Investigación se solicita con el formulario de Google.';
        }
        if (PanelDeUsuario::esPersonal($user)) {
            return 'Esta solicitud es para estudiantes y egresados.';
        }
        if (! $seguimiento) {
            return 'La revisión del Trabajo de Investigación se pide con tu proceso de titulación iniciado: primero solicita la aprobación de tu PTI.';
        }
        if (! $seguimiento->avance()->hitos['pti_carta']['logrado']) {
            return 'Primero debe estar aprobada tu Carta de aceptación de la Institución Educativa: con ella se abre el Trabajo de Investigación.';
        }
        if ($ultima?->estado === 'recibida') {
            return 'Ya tienes una revisión en curso: espera la respuesta de tu asesor/a.';
        }

        return null;
    }

    private function motivoNoPuedeFechaExposicion(User $user, ?SeguimientoTitulacion $seguimiento, ?Solicitud $ultima): ?string
    {
        if (! config('titulacion.fecha_exposicion_alumnos')) {
            return 'Por ahora la fecha de exposición se solicita con el formulario de Google.';
        }
        if (PanelDeUsuario::esPersonal($user)) {
            return 'Esta solicitud es para estudiantes y egresados.';
        }
        if (! $seguimiento) {
            return 'La fecha de exposición del Trabajo de Investigación se solicita con tu proceso de titulación iniciado.';
        }
        if (! $seguimiento->avance()->hitos['pti_carta']['logrado']) {
            return 'Primero debe estar aprobada tu Carta de aceptación de la Institución Educativa.';
        }
        if ($ultima?->estado === 'recibida') {
            return 'Ya tienes una solicitud de fecha de exposición en curso.';
        }

        return null;
    }

    private function motivoNoPuedeAmpliacion(User $user, ?SeguimientoTitulacion $seguimiento, ?Solicitud $ultima, int $previas): ?string
    {
        if (PanelDeUsuario::esPersonal($user)) {
            return 'Esta solicitud es para estudiantes y egresados.';
        }
        if (! $seguimiento) {
            return 'La extensión de plazo se pide cuando ya tienes tu proceso de titulación iniciado y tu PTI aprobado: primero solicita la aprobación de tu PTI.';
        }
        if (! $seguimiento->avance()->hitos['pti_aprobado']['logrado']) {
            return 'Solo puedes solicitar ampliación si tu Plan de Trabajo de Investigación ya fue aprobado (R.D.).';
        }
        $vigencia = new VigenciaPti($seguimiento->pti);
        if ($vigencia->debeReiniciarProceso()) {
            return 'El plazo reglamentario para solicitar ampliación finalizó el '.$vigencia->limiteSolicitarAmpliacion()?->format('d/m/Y')
                .' (máximo 2 días tras el vencimiento). Debes iniciar nuevamente el proceso desde cero con un nuevo PTI.';
        }
        if ($ultima?->estado === 'recibida') {
            return 'Ya tienes una solicitud de ampliación en curso: espera la respuesta de Secretaría General.';
        }
        if ($previas >= MiSolicitudAmpliacionPtiController::MAXIMO) {
            return 'Ya se aprobaron las '.MiSolicitudAmpliacionPtiController::MAXIMO.' ampliaciones permitidas para tu Plan de Trabajo de Investigación: no se puede solicitar otra.';
        }

        return null;
    }

    // ── Auxiliares ──────────────────────────────────────────────────────

    private function seguimiento(User $user): ?SeguimientoTitulacion
    {
        return $user->seguimientoTitulacion()->with(['pti', 'ptis', 'tesis', 'actas', 'resoluciones', 'cartasAceptacion'])->first();
    }

    /** Quien pide y sus compañeros de grupo según el sistema. */
    private function tesistas(User $user, SeguimientoTitulacion $s)
    {
        return collect([$user])->concat(GrupoTitulacion::companeros($s))->unique('id')->values();
    }

    /** Celular de la ficha (FID o PPD) o de la cuenta. */
    private function celular(User $user): string
    {
        return (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono);
    }

    /**
     * Ampliaciones ya concedidas al grupo: solicitudes atendidas de cualquier integrante o RD de ampliación
     * registradas, lo que sea mayor.
     *
     * shortcut: copia de MiSolicitudAmpliacionPtiController::ampliacionesPrevias (privado en la web).
     */
    private function ampliacionesPrevias(User $user, ?SeguimientoTitulacion $seguimiento): int
    {
        $ids = collect([$user->id]);
        if ($seguimiento) {
            $ids = $ids->merge(GrupoTitulacion::companeros($seguimiento)->pluck('id'));
        }
        $atendidas = Solicitud::deTipo(Solicitud::AMPLIACION_PTI)->where('estado', 'atendida')
            ->where(function ($q) use ($ids) {
                $q->whereIn('solicitante_id', $ids);
                foreach ($ids as $id) {
                    $q->orWhereJsonContains('integrantes', ['id' => $id])->orWhereJsonContains('integrantes', ['user_id' => $id]);
                }
            })
            ->count();
        $rds = $seguimiento
            ? $seguimiento->resoluciones->where('tipo', 'AmpliacionPti')->pluck('numero_rd')
                ->map(fn ($n) => GrupoTitulacion::claveRd($n))->filter()->unique()->count()
            : 0;

        return max($atendidas, $rds);
    }

    /**
     * Fecha (Y-m-d) de aprobación del PTI que conoce el sistema: la de su RD o la del PTI; '' si no se sabe.
     *
     * shortcut: copia de MiSolicitudAmpliacionPtiController::fechaRdPti (privado en la web).
     */
    private function fechaRdPti(?SeguimientoTitulacion $seguimiento): string
    {
        $deRd = $seguimiento?->resoluciones->where('tipo', 'PTI')->filter(fn ($r) => $r->fecha)
            ->sortByDesc(fn ($r) => $r->fecha->format('Y-m-d'))->first()?->fecha;

        return (string) ($deRd ?? $seguimiento?->pti?->fecha_pti)?->format('Y-m-d');
    }

    /** Programa de estudios y ciclo que se saben de la ficha (PTI). */
    private function fijosPti(User $user): array
    {
        $user->loadMissing(['programa', 'ciclo.programa']);
        $orden = $user->ciclo?->ordenCiclo();
        $ciclo = match (true) {
            InicioProcesoController::esPpd($user) => 'PPD',
            $user->condicion === 'Egresado' || $orden >= 999 => 'Egresado',
            $orden === 9 => 'IX Ciclo',
            $orden === 10 => 'X Ciclo',
            default => null,
        };

        return array_filter(['programa_estudios' => MiSolicitudPtiController::programaDe($user), 'ciclo' => $ciclo]);
    }

    /** Programa de estudios y de formación según la ficha (carta). */
    private function programaOficialCarta(User $user): array
    {
        return [
            'programa_estudios' => MiSolicitudPtiController::programaDe($user),
            'programa_formacion' => $user->programa ? ($user->programa->esPpd() ? 'PPD' : 'FID') : null,
        ];
    }

    private function resumenSolicitud(?Solicitud $s): ?array
    {
        if (! $s) {
            return null;
        }

        return [
            'id' => $s->id,
            'estado' => $s->estado,
            'estado_nombre' => Solicitud::ESTADOS[$s->estado] ?? $s->estado,
            'fecha' => $s->created_at?->toDateString(),
            'titulo' => $s->titulo,
            'observacion' => $s->observacion,
            'etapa' => $s->tipo === Solicitud::ORIGINALIDAD ? $s->etapa() : null,
            'similitud' => $s->tipo === Solicitud::ORIGINALIDAD ? $s->similitud() : null,
            'apto' => $s->tipo === Solicitud::ORIGINALIDAD ? $s->esApto() : null,
            'fecha_limite' => $s->fechaLimite()?->toDateString(),
            'resultado' => $s->tipo === Solicitud::REVISION_TI ? $s->resultadoTi() : null,
            'fecha_exposicion' => $s->tipo === Solicitud::FECHA_EXPOSICION ? ($s->datos['fecha_exposicion'] ?? null) : null,
            'hora_exposicion' => $s->tipo === Solicitud::FECHA_EXPOSICION ? ($s->datos['hora_exposicion'] ?? null) : null,
            'numero_boleta' => $s->numero_boleta,
            'vez' => $s->tipo === Solicitud::AMPLIACION_PTI ? ($s->datos['vez'] ?? null) : null,
        ];
    }

    /** ['clave' => 'texto'] → [{valor, texto}] (conserva el orden). */
    private function opciones(array $mapa): array
    {
        return collect($mapa)->map(fn ($texto, $valor) => ['valor' => (string) $valor, 'texto' => $texto])->values()->all();
    }

    /** Archivo de solicitud en el disco local, como en la web ('local:{uuid}.{ext}'). */
    private function guardarLocal(UploadedFile $f): string
    {
        $ext = strtolower($f->getClientOriginalExtension() ?: 'pdf');
        $nombre = Str::uuid().'.'.($ext === 'jpeg' ? 'jpg' : $ext);
        $f->storeAs(Solicitud::CARPETA, $nombre, 'local');

        return 'local:'.$nombre;
    }

    /** Comprobante de la carta → Drive de Secretaría; si Drive falla, al servidor (como en la web). */
    private function guardarComprobanteCarta(UploadedFile $archivo, User $user): string
    {
        $ext = strtolower($archivo->getClientOriginalExtension() === 'jpeg' ? 'jpg' : ($archivo->getClientOriginalExtension() ?: 'pdf'));
        try {
            $drive = app(GoogleDriveService::class);
            $carpeta = $drive->carpeta(config('services.google_drive.folders.cartas') ?: CartaAceptacion::CARPETA_DRIVE, CartaAceptacion::SUBCARPETA_DRIVE);
            $titulo = now()->format('Y-m-d H.i').' · '.trim($user->apellidos.', '.$user->name).($user->dni ? ' · DNI '.$user->dni : '').'.'.$ext;

            return 'drive:'.$drive->upload($carpeta, $archivo, str_replace(['/', '\\'], '-', $titulo)).':'.$ext;
        } catch (\Throwable $e) {
            Log::warning('API: comprobante de carta de aceptación no subió a Drive; se guarda en el servidor', ['user' => $user->id, 'error' => $e->getMessage()]);
            $nombre = Str::uuid().'.'.$ext;
            $archivo->storeAs(CartaAceptacion::CARPETA, $nombre, 'local');

            return $nombre;
        }
    }

    /** Un aviso que falla no debe tumbar la solicitud ya guardada (igual que en la web). */
    private function notificar($destinatarios, $aviso, string $que, int $id): void
    {
        try {
            Notification::send($destinatarios, $aviso);
        } catch (\Throwable $e) {
            Log::warning("API: no se pudo notificar la solicitud de {$que}", ['id' => $id, 'error' => $e->getMessage()]);
        }
    }
}
