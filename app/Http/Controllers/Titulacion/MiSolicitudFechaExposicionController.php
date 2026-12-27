<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionFechaExposicionSolicitada;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Support\PanelDeUsuario;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitud de asignación de fecha de exposición pública del Trabajo de Investigación (cód. 55) desde la intranet
 * del tesista. Llega a la bandeja de solicitudes (SolicitudFechaExposicionController) y notifica a Secretaría y al
 * Área de Investigación.
 */
class MiSolicitudFechaExposicionController extends Controller
{
    public function crear(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::FECHA_EXPOSICION, $user)->get();
        $ultima = $historial->first();

        $programa = (string) MiSolicitudPtiController::programaDe($user);
        $gradoSugerido = in_array('Bachiller en '.$programa, Solicitud::GRADOS_BACHILLER, true)
            ? 'Bachiller en '.$programa
            : '';

        $valores = [
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'programa_estudios' => in_array($programa, Solicitud::PROGRAMAS_ESTUDIOS, true) ? $programa : '',
            'modalidad' => InicioProcesoController::esPpd($user) ? 'PPD' : 'FID',
            'titulo' => (string) ($seguimiento->tesis?->titulo ?: $seguimiento->pti?->titulo),
            'grado' => $gradoSugerido,
            'idioma' => 'castellano',
            'link_ti' => (string) $seguimiento->tesis?->link_ti,
            'link_tesis' => (string) $seguimiento->tesis?->link_tesis,
            'link_anexo5' => '',
            'actividad' => '',
            'numero_boleta' => '',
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

        $tesistas = $this->tesistas($user, $seguimiento);

        return view('titulacion.solicitud-fecha-exposicion.solicitar', [
            'user' => $user,
            'seguimiento' => $seguimiento,
            'ultima' => $ultima,
            'historial' => $historial,
            'valores' => $valores,
            'tesistas' => $tesistas,
            'exoneradoBeca' => Solicitud::grupoExoneradoBeca($tesistas),
            'tiAbierto' => $seguimiento->avance()->hitos['pti_carta']['logrado'],
            'layout' => MiSolicitudPtiController::layout($user),
            'alumno' => $user->alumno ?? $user->alumnoB,
            'volver' => PanelDeUsuario::url($user),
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
            return redirect()->route('mi-titulacion.fecha-exposicion')
                ->with('error', 'Primero debe estar aprobada tu Carta de presentación para la Institución Educativa.');
        }

        $ultima = Solicitud::dePersona(Solicitud::FECHA_EXPOSICION, $user)->first();
        if ($ultima && $ultima->estado === 'recibida') {
            return redirect()->route('mi-titulacion.fecha-exposicion')
                ->with('error', 'Ya tienes una solicitud de fecha de exposición en curso.');
        }

        $tesistas = $this->tesistas($user, $seguimiento);
        $exoneradoBeca = Solicitud::grupoExoneradoBeca($tesistas);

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
            'numero_boleta' => ($exoneradoBeca ? 'nullable' : 'required').'|string|min:4|max:60',
            'comprobantes' => ($exoneradoBeca ? 'nullable' : 'required').'|array|'.($exoneradoBeca ? '' : 'min:1|').'max:5',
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
            'celulares' => 'número de celular',
            'programa_estudios' => 'programa de estudios',
            'modalidad' => 'modalidad de formación',
            'titulo' => 'título del Trabajo de Investigación',
            'grado' => 'grado académico a optar',
            'idioma' => 'idioma de sustentación',
            'numero_boleta' => 'número de boleta electrónica',
            'actividad' => 'actividad inicial de exposición',
        ]);

        $numeroBoleta = null;
        if (! $exoneradoBeca) {
            $numeroBoleta = Solicitud::normalizarBoleta($data['numero_boleta']);
            $ignorarId = $ultima?->estado === 'observada' ? $ultima->id : null;
            if (Solicitud::boletaYaUsada((string) $numeroBoleta, $ignorarId)) {
                return back()->withInput()->withErrors([
                    'numero_boleta' => 'El número de boleta '.$numeroBoleta.' ya fue registrado en otra solicitud del sistema. Verifica tu boleta electrónica oficial.',
                ]);
            }
        }

        $guardar = function (UploadedFile $f) {
            $ext = strtolower($f->getClientOriginalExtension() ?: 'pdf');
            $nombre = Str::uuid().'.'.($ext === 'jpeg' ? 'jpg' : $ext);
            $f->storeAs(Solicitud::CARPETA, $nombre, 'local');

            return 'local:'.$nombre;
        };

        $solicitud = Solicitud::create([
            'tipo' => Solicitud::FECHA_EXPOSICION,
            'solicitante_id' => $user->id,
            'seguimiento_id' => $seguimiento->id,
            'correo' => (string) $user->email,
            'integrantes' => $tesistas->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']),
            'programa_estudios' => $data['programa_estudios'],
            'ciclo' => $data['modalidad'] === 'PPD' ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'datos' => [
                'modalidad' => $data['modalidad'],
                'grado' => $data['grado'],
                'idioma' => $data['idioma'],
                'diapositivas' => $guardar($request->file('diapositivas')),
                'link_ti' => trim($data['link_ti']),
                'link_tesis' => trim($data['link_tesis']),
                'link_anexo5' => trim($data['link_anexo5']),
                'actividad' => trim($data['actividad']),
                'exonerado_beca' => $exoneradoBeca,
            ],
            'archivo' => $guardar($request->file('informe_ti')),
            'comprobante' => $exoneradoBeca ? null : collect($request->file('comprobantes'))->map($guardar)->implode(','),
            'numero_boleta' => $numeroBoleta,
            'declaracion' => true,
            'estado' => 'recibida',
            'origen' => 'sistema',
        ]);
        \App\Services\Titulacion\ReenvioSolicitud::deshabilitarSolicitud($ultima);

        try {
            Notification::send(
                AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
                new TitulacionFechaExposicionSolicitada($solicitud, $user)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo notificar la solicitud de fecha de exposición', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('mi-titulacion.fecha-exposicion')
            ->with('success', \App\Services\Titulacion\AtencionTitulacion::mensajeEnvio('Tu solicitud de fecha de exposición fue enviada. Secretaría y el Área de Investigación la revisarán y te avisarán por este medio.'));
    }

    private function noCorresponde(User $user)
    {
        if (PanelDeUsuario::esPersonal($user)) {
            return view('titulacion.carta.solo-estudiantes', [
                'user' => $user,
                'panel' => PanelDeUsuario::url($user),
                'tramite' => 'fecha-exposicion',
                'puedeRegistros' => $user->hasAnyRole(['super-admin', 'secretaria', 'gestor-titulacion']),
            ]);
        }
        if (! $user->seguimientoTitulacion()->exists()) {
            return redirect()->route('mi-titulacion.solicitud-pti')
                ->with('error', 'La fecha de exposición del Trabajo de Investigación se solicita con tu proceso de titulación iniciado.');
        }

        return \App\Services\Titulacion\VigenciaPti::bloqueoParaTramite($user);
    }

    private function seguimiento(User $user): SeguimientoTitulacion
    {
        return $user->seguimientoTitulacion()->with(['pti', 'tesis', 'actas', 'resoluciones', 'cartasAceptacion'])->firstOrFail();
    }

    private function tesistas(User $user, SeguimientoTitulacion $s)
    {
        return collect([$user])->concat(GrupoTitulacion::companeros($s))->unique('id')->values();
    }
}
