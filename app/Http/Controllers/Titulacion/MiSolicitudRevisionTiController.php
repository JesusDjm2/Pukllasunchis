<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Mail\Titulacion\Remitente;
use App\Mail\Titulacion\RevisionTiAsesorMail;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionRevisionTiSolicitada;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Support\PanelDeUsuario;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitud de revisión del Trabajo de Investigación por el asesor/a (cód. 15) desde la intranet del tesista. Mismas
 * preguntas que el formulario de Google, sin el «Anexo 2: Tesis» (era un error del formulario); los tesistas son el
 * grupo que conoce el sistema y cada uno adjunta su foto. Llega a la bandeja de Investigación
 * (SolicitudRevisionTiController), que responde con el Informe de TI apto o las observaciones del asesor/a.
 * Sin publicar mientras config('titulacion.revision_ti_alumnos') esté apagado: la página existe, pero no se enlaza.
 */
class MiSolicitudRevisionTiController extends Controller
{
    public function crear(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::REVISION_TI, $user)->get();
        $ultima = $historial->first();
        $comprobantePrimeraRevision = $historial->first(fn (Solicitud $s) => ($s->datos['revision'] ?? 'primera') === 'primera' && filled($s->comprobante))
            ?? $historial->first(fn (Solicitud $s) => filled($s->comprobante));
        $valores = [
            'titulo' => (string) $seguimiento->pti?->titulo,
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'domicilio' => '',
            'enlace_ti' => '',
            // Tras unas observaciones del asesor, lo que toca es la segunda revisión.
            'revision' => $ultima?->resultadoTi() === 'observado' ? 'segunda' : 'primera',
        ];
        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, [
                'titulo' => $ultima->titulo,
                'celulares' => $ultima->celulares,
                'domicilio' => $ultima->datos['domicilio'] ?? '',
                'enlace_ti' => str_starts_with((string) $ultima->archivo, 'http') ? $ultima->archivo : '',
                'revision' => $ultima->datos['revision'] ?? $valores['revision'],
            ]);
        }

        $tesistas = $this->tesistas($user, $seguimiento);

        return view('titulacion.solicitud-revision-ti.solicitar', [
            'user' => $user, 'seguimiento' => $seguimiento, 'ultima' => $ultima, 'historial' => $historial, 'valores' => $valores,
            'comprobantePrimeraRevision' => $comprobantePrimeraRevision,
            'tesistas' => $tesistas,
            'exoneradoBeca' => \App\Models\Titulacion\Solicitud::grupoExoneradoBeca($tesistas),
            'tiAbierto' => $seguimiento->avance()->hitos['pti_carta']['logrado'],
            'layout' => MiSolicitudPtiController::layout($user), 'alumno' => $user->alumno ?? $user->alumnoB, 'volver' => PanelDeUsuario::url($user),
        ]);
    }

    public function enviar(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }
        $seguimiento = $this->seguimiento($user);
        if (! $seguimiento->avance()->hitos['pti_carta']['logrado']) {
            return redirect()->route('mi-titulacion.revision-ti')->with('error', 'Primero debe estar aprobada tu Carta de presentación para la Institución Educativa: con ella se abre el Trabajo de Investigación.');
        }
        $historial = Solicitud::dePersona(Solicitud::REVISION_TI, $user)->get();
        $ultima = $historial->first();
        if ($ultima && $ultima->estado === 'recibida') {
            return redirect()->route('mi-titulacion.revision-ti')->with('error', 'Ya tienes una revisión en curso: espera la respuesta de tu asesor/a.');
        }
        $comprobantePrimeraRevision = $historial->first(fn (Solicitud $s) => ($s->datos['revision'] ?? 'primera') === 'primera' && filled($s->comprobante))
            ?? $historial->first(fn (Solicitud $s) => filled($s->comprobante));
        $reutilizaComprobante = $request->input('revision') === 'segunda' && $comprobantePrimeraRevision && filled($comprobantePrimeraRevision->comprobante);
        $tesistas = $this->tesistas($user, $seguimiento);
        $exoneradoBeca = Solicitud::grupoExoneradoBeca($tesistas);
        $comprobanteOpcional = $exoneradoBeca || $reutilizaComprobante;

        $data = $request->validate([
            'titulo' => 'required|string|min:10|max:1000',
            'celulares' => 'required|string|min:9|max:200',
            'domicilio' => 'required|string|min:5|max:300',
            'revision' => 'required|in:'.implode(',', array_keys(Solicitud::REVISIONES)),
            'enlace_ti' => 'required|url|max:1000',
            'originalidad' => 'required|file|mimes:pdf|max:10240',
            'reporte_ia' => 'required|file|mimes:pdf|max:10240',
            'comprobantes' => ($comprobanteOpcional ? 'nullable' : 'required').'|array|'.($comprobanteOpcional ? '' : 'min:1|').'max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'fotos' => 'required|array',
            'fotos.*' => 'file|mimes:jpg,jpeg,png|max:5120',
            'declaracion' => 'accepted',
        ], [
            'enlace_ti.required' => 'Ingresa el enlace de tu Trabajo de Investigación.',
            'enlace_ti.url' => 'El enlace del Trabajo de Investigación debe ser una URL válida (con acceso habilitado para editar/comentar).',
            'enlace_ti.max' => 'El enlace del Trabajo de Investigación es demasiado largo.',
            'originalidad.required' => 'Adjunta el reporte de originalidad (Turnitin) en PDF.',
            'originalidad.mimes' => 'El reporte de originalidad debe ser PDF.',
            'reporte_ia.required' => 'Adjunta el reporte de IA en PDF.',
            'reporte_ia.mimes' => 'El reporte de IA debe ser PDF.',
            'reporte_ia.max' => 'El reporte de IA no debe pesar más de 10 MB.',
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
            return back()->withInput()->withErrors(['fotos' => 'Falta la fotografía de: '.$faltan->map(fn ($t) => MiSolicitudPtiController::nombre($t))->implode(', ').'.']);
        }

        $guardar = function (UploadedFile $f) {
            $ext = strtolower($f->getClientOriginalExtension() ?: 'pdf');
            $nombre = Str::uuid().'.'.($ext === 'jpeg' ? 'jpg' : $ext);
            $f->storeAs(Solicitud::CARPETA, $nombre, 'local');

            return 'local:'.$nombre;
        };
        $ppd = InicioProcesoController::esPpd($user);

        $nuevosComprobantes = $exoneradoBeca ? null : ($request->hasFile('comprobantes')
            ? collect($request->file('comprobantes'))->map($guardar)->implode(',')
            : null);
        $comprobanteFinal = $exoneradoBeca ? null : ($nuevosComprobantes ?: ($reutilizaComprobante ? $comprobantePrimeraRevision->comprobante : ''));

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
                'originalidad' => $guardar($request->file('originalidad')),
                'reporte_ia' => $guardar($request->file('reporte_ia')),
                'comprobante_reutilizado' => ! $exoneradoBeca && ! $nuevosComprobantes && $reutilizaComprobante,
                'exonerado_beca' => $exoneradoBeca,
                'fotos' => $fotos->map($guardar)->implode(','),
                'fotos_de' => $fotos->keys()->map(fn ($id) => (int) $id)->values()->all(),
            ],
            'archivo' => trim($data['enlace_ti']),
            'comprobante' => $comprobanteFinal,
            'declaracion' => true, 'estado' => 'recibida', 'origen' => 'sistema',
        ]);
        \App\Services\Titulacion\ReenvioSolicitud::deshabilitarSolicitud($ultima);

        $resultadoEnvio = $this->enviarCorreoAsesorEInvestigacion($solicitud, $seguimiento);
        $solicitud->update([
            'datos' => array_merge($solicitud->datos ?? [], ['envio_asesor' => $resultadoEnvio]),
        ]);

        try {
            Notification::send(
                AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
                new TitulacionRevisionTiSolicitada($solicitud, $user, $resultadoEnvio)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo notificar la solicitud de revisión del TI', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('mi-titulacion.revision-ti')->with('success', \App\Services\Titulacion\AtencionTitulacion::mensajeEnvio('Tu solicitud fue enviada. Recibirás la respuesta de tu asesor/a aquí y en tu campanita en un plazo de hasta '
            .Solicitud::DIAS_REVISION_TI.' días hábiles (a más tardar el '.$solicitud->fechaLimite()->format('d/m/Y').').'));
    }

    // ── Auxiliares ──────────────────────────────────────────────────────

    /** El personal ve la página para estudiantes; quien no tiene proceso todavía, un aviso de que primero va el PTI. */
    private function noCorresponde(User $user)
    {
        if (PanelDeUsuario::esPersonal($user)) {
            return view('titulacion.carta.solo-estudiantes', [
                'user' => $user, 'panel' => PanelDeUsuario::url($user), 'tramite' => 'revision-ti',
                'puedeRegistros' => $user->hasAnyRole(['super-admin', 'secretaria', 'gestor-titulacion']),
            ]);
        }
        if (! $user->seguimientoTitulacion()->exists()) {
            return redirect()->route('mi-titulacion.solicitud-pti')->with('error', 'La revisión del Trabajo de Investigación se pide con tu proceso de titulación iniciado: primero solicita la aprobación de tu PTI.');
        }

        return \App\Services\Titulacion\VigenciaPti::bloqueoParaTramite($user);
    }

    private function seguimiento(User $user): SeguimientoTitulacion
    {
        return $user->seguimientoTitulacion()->with([
            'pti.asesor', 'pti.asesorExterno', 'tesis', 'actas', 'resoluciones', 'cartasAceptacion',
            'participantes.docente', 'participantes.asesorExterno',
        ])->firstOrFail();
    }

    /**
     * Envía el correo formal de solicitud de revisión del TI a cada asesor/a asignado y en copia a Investigación.
     * Devuelve el detalle del resultado para informarlo en la notificación y en la bandeja.
     */
    private function enviarCorreoAsesorEInvestigacion(Solicitud $solicitud, SeguimientoTitulacion $seguimiento): array
    {
        $correoInvestigacion = trim((string) Remitente::direccion('investigacion'));
        $asesores = collect();

        if ($pti = $seguimiento->pti) {
            if ($pti->asesor) {
                $asesores->push([
                    'email' => trim((string) $pti->asesor->email),
                    'nombre' => $pti->asesorNombre() ?: trim($pti->asesor->name.' '.$pti->asesor->apellidos),
                ]);
            } elseif ($pti->asesorExterno) {
                $asesores->push([
                    'email' => trim((string) $pti->asesorExterno->email),
                    'nombre' => $pti->asesorNombre() ?: $pti->asesorExterno->nombreCompleto(),
                ]);
            }
        }

        foreach ($seguimiento->participantes->where('funcion', 'asesor') as $part) {
            $persona = $part->docente ?? $part->asesorExterno;
            if (! $persona) {
                continue;
            }
            $nombre = $part->docente
                ? trim($part->docente->name.' '.$part->docente->apellidos)
                : $part->asesorExterno->nombreCompleto();
            $asesores->push([
                'email' => trim((string) ($persona->email ?? '')),
                'nombre' => $nombre ?: 'Asesor(a)',
            ]);
        }

        $asesores = $asesores->unique(fn ($a) => mb_strtolower($a['nombre']).'|'.mb_strtolower($a['email']))->values();
        $mailer = Remitente::mailer('investigacion');
        $envio = $mailer ? Mail::mailer($mailer) : Mail::getFacadeRoot();

        $enviados = [];
        $sinCorreo = [];
        $correoInvalido = [];
        $fallidos = [];
        $investigacionCcEnviado = false;

        foreach ($asesores as $asesor) {
            $nombre = $asesor['nombre'] ?: 'Asesor(a)';
            $email = $asesor['email'];

            if ($email === '') {
                $sinCorreo[] = $nombre;
                continue;
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $correoInvalido[] = "{$nombre} ({$email})";
                continue;
            }

            try {
                $mailable = new RevisionTiAsesorMail($solicitud, $nombre);
                $pending = $envio->to($email);
                if (! $investigacionCcEnviado && $correoInvestigacion !== '' && filter_var($correoInvestigacion, FILTER_VALIDATE_EMAIL)) {
                    $pending->cc($correoInvestigacion);
                }
                $pending->send($mailable);
                $enviados[] = "{$nombre} ({$email})";
                if ($correoInvestigacion !== '' && filter_var($correoInvestigacion, FILTER_VALIDATE_EMAIL)) {
                    $investigacionCcEnviado = true;
                }
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar correo de revisión del TI al asesor', [
                    'solicitud' => $solicitud->id,
                    'asesor' => $nombre,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
                $fallidos[] = "{$nombre} ({$email})";
            }
        }

        // Si ningún asesor recibió el correo con CC a Investigación, enviamos copia directa a Investigación.
        if (! $investigacionCcEnviado && $correoInvestigacion !== '' && filter_var($correoInvestigacion, FILTER_VALIDATE_EMAIL)) {
            try {
                $asesorRef = $asesores->pluck('nombre')->filter()->implode(', ') ?: 'Asesor(a) por asignar';
                $envio->to($correoInvestigacion)->send(new RevisionTiAsesorMail($solicitud, $asesorRef));
                $investigacionCcEnviado = true;
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar copia de revisión del TI a Investigación', [
                    'solicitud' => $solicitud->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $problemas = count($sinCorreo) + count($correoInvalido) + count($fallidos);
        $estado = match (true) {
            $asesores->isEmpty() => 'sin_asesor',
            ! empty($enviados) && $problemas === 0 => 'ok',
            ! empty($enviados) && $problemas > 0 => 'parcial',
            ! empty($fallidos) => 'error',
            default => 'sin_correo',
        };

        $partes = [];
        if (! empty($enviados)) {
            $partes[] = 'Enviado a: '.implode(', ', $enviados);
        }
        if ($asesores->isEmpty()) {
            $partes[] = 'No hay asesor/a asignado en el sistema';
        }
        if (! empty($sinCorreo)) {
            $partes[] = 'Sin correo registrado: '.implode(', ', $sinCorreo);
        }
        if (! empty($correoInvalido)) {
            $partes[] = 'Correo inválido: '.implode(', ', $correoInvalido);
        }
        if (! empty($fallidos)) {
            $partes[] = 'No se pudo entregar (rebote/error SMTP) a: '.implode(', ', $fallidos);
        }

        return [
            'estado' => $estado,
            'enviados' => $enviados,
            'sin_correo' => $sinCorreo,
            'correo_invalido' => $correoInvalido,
            'fallidos' => $fallidos,
            'investigacion_ok' => $investigacionCcEnviado,
            'resumen' => implode(' · ', $partes),
        ];
    }

    /** Quien pide y sus compañeros de grupo según el sistema. */
    private function tesistas(User $user, SeguimientoTitulacion $s)
    {
        return collect([$user])->concat(GrupoTitulacion::companeros($s))->unique('id')->values();
    }
}
