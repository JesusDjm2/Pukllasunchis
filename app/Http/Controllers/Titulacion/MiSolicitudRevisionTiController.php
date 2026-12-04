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

        return view('titulacion.solicitud-revision-ti.solicitar', [
            'user' => $user, 'seguimiento' => $seguimiento, 'ultima' => $ultima, 'historial' => $historial, 'valores' => $valores,
            'comprobantePrimeraRevision' => $comprobantePrimeraRevision,
            'tesistas' => $this->tesistas($user, $seguimiento),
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

        $data = $request->validate([
            'titulo' => 'required|string|min:10|max:1000',
            'celulares' => 'required|string|min:9|max:200',
            'domicilio' => 'required|string|min:5|max:300',
            'revision' => 'required|in:'.implode(',', array_keys(Solicitud::REVISIONES)),
            'enlace_ti' => 'required|url|max:1000',
            'originalidad' => 'required|file|mimes:pdf|max:10240',
            'reporte_ia' => 'required|file|mimes:pdf|max:10240',
            'comprobantes' => ($reutilizaComprobante ? 'nullable' : 'required').'|array|'.($reutilizaComprobante ? '' : 'min:1|').'max:5',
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

        $nuevosComprobantes = $request->hasFile('comprobantes')
            ? collect($request->file('comprobantes'))->map($guardar)->implode(',')
            : null;
        $comprobanteFinal = $nuevosComprobantes ?: ($reutilizaComprobante ? $comprobantePrimeraRevision->comprobante : '');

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
                'comprobante_reutilizado' => ! $nuevosComprobantes && $reutilizaComprobante,
                'fotos' => $fotos->map($guardar)->implode(','),
                'fotos_de' => $fotos->keys()->map(fn ($id) => (int) $id)->values()->all(),
            ],
            'archivo' => trim($data['enlace_ti']),
            'comprobante' => $comprobanteFinal,
            'declaracion' => true, 'estado' => 'recibida', 'origen' => 'sistema',
        ]);

        try {
            Notification::send(AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]), new TitulacionRevisionTiSolicitada($solicitud, $user));
        } catch (\Throwable $e) {
            Log::warning('No se pudo notificar la solicitud de revisión del TI', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        $this->enviarCorreoAsesorEInvestigacion($solicitud, $seguimiento);

        return redirect()->route('mi-titulacion.revision-ti')->with('success', 'Tu solicitud fue enviada. Recibirás la respuesta de tu asesor/a aquí y en tu campanita en un plazo de hasta '
            .Solicitud::DIAS_REVISION_TI.' días hábiles (a más tardar el '.$solicitud->fechaLimite()->format('d/m/Y').').');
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

        return null;
    }

    private function seguimiento(User $user): SeguimientoTitulacion
    {
        return $user->seguimientoTitulacion()->with([
            'pti.asesor', 'pti.asesorExterno', 'tesis', 'actas', 'resoluciones', 'cartasAceptacion',
            'participantes.docente', 'participantes.asesorExterno',
        ])->firstOrFail();
    }

    /**
     * Envía el correo formal de solicitud de revisión del TI al asesor/a asignado y en copia a Investigación.
     */
    private function enviarCorreoAsesorEInvestigacion(Solicitud $solicitud, SeguimientoTitulacion $seguimiento): void
    {
        $correoInvestigacion = Remitente::direccion('investigacion');
        $asesores = collect();

        if ($pti = $seguimiento->pti) {
            if ($pti->asesor && filled($pti->asesor->email)) {
                $asesores->push(['email' => $pti->asesor->email, 'nombre' => $pti->asesorNombre() ?: trim($pti->asesor->name.' '.$pti->asesor->apellidos)]);
            } elseif ($pti->asesorExterno && filled($pti->asesorExterno->email)) {
                $asesores->push(['email' => $pti->asesorExterno->email, 'nombre' => $pti->asesorNombre() ?: $pti->asesorExterno->nombreCompleto()]);
            }
        }

        foreach ($seguimiento->participantes->where('funcion', 'asesor') as $part) {
            $email = $part->docente?->email ?? $part->asesorExterno?->email;
            $nombre = $part->docente ? trim($part->docente->name.' '.$part->docente->apellidos) : $part->asesorExterno?->nombreCompleto();
            if (filled($email)) {
                $asesores->push(['email' => $email, 'nombre' => $nombre ?: 'Asesor(a)']);
            }
        }

        $asesores = $asesores->unique('email')->values();
        $mailer = Remitente::mailer('investigacion');

        try {
            $destinatarios = $asesores->pluck('email')->all();
            $asesorNombre = $asesores->pluck('nombre')->filter()->implode(', ') ?: 'Asesor(a)';

            $mailable = new RevisionTiAsesorMail($solicitud, $asesorNombre);
            $envio = $mailer ? Mail::mailer($mailer) : Mail::getFacadeRoot();

            if (! empty($destinatarios)) {
                $pending = $envio->to($destinatarios);
                if (filled($correoInvestigacion)) {
                    $pending->cc($correoInvestigacion);
                }
                $pending->send($mailable);
            } elseif (filled($correoInvestigacion)) {
                $envio->to($correoInvestigacion)->send($mailable);
            }
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo de revisión del TI al asesor/investigación', [
                'solicitud' => $solicitud->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** Quien pide y sus compañeros de grupo según el sistema. */
    private function tesistas(User $user, SeguimientoTitulacion $s)
    {
        return collect([$user])->concat(GrupoTitulacion::companeros($s))->unique('id')->values();
    }
}
