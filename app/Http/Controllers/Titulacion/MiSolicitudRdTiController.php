<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionRdTiSolicitada;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Support\PanelDeUsuario;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitud de Resolución Directoral (R.D.) de aprobación del Trabajo de Investigación (cód. 17)
 * desde la intranet del tesista. Llega a la bandeja de Secretaría/Investigación (SolicitudRdTiController)
 * y notifica a ambas áreas.
 */
class MiSolicitudRdTiController extends Controller
{
    public function crear(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::RD_TI, $user)->get();
        $ultima = $historial->first();

        $programa = (string) MiSolicitudPtiController::programaDe($user);

        $valores = [
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'programa_estudios' => in_array($programa, Solicitud::PROGRAMAS_ESTUDIOS, true) ? $programa : '',
            'modalidad' => InicioProcesoController::esPpd($user) ? 'PPD' : 'FID',
            'titulo' => (string) ($seguimiento->tesis?->titulo ?: $seguimiento->pti?->titulo),
            'numero_boleta' => '',
        ];

        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, [
                'celulares' => $ultima->celulares,
                'programa_estudios' => $ultima->programa_estudios ?: $valores['programa_estudios'],
                'modalidad' => $ultima->datos['modalidad'] ?? $valores['modalidad'],
                'titulo' => $ultima->titulo ?: $valores['titulo'],
                'numero_boleta' => (string) $ultima->numero_boleta,
            ]);
        }

        $tesistas = $this->tesistas($user, $seguimiento);

        return view('titulacion.solicitud-rd-ti.solicitar', [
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
            return redirect()->route('mi-titulacion.rd-ti')
                ->with('error', 'Primero debe estar aprobada tu Carta de presentación de la Institución Educativa.');
        }

        $ultima = Solicitud::dePersona(Solicitud::RD_TI, $user)->first();
        if ($ultima && $ultima->estado === 'recibida') {
            return redirect()->route('mi-titulacion.rd-ti')
                ->with('error', 'Ya tienes una solicitud de R.D. de aprobación de TI en curso.');
        }

        $tesistas = $this->tesistas($user, $seguimiento);
        $exoneradoBeca = Solicitud::grupoExoneradoBeca($tesistas);

        $data = $request->validate([
            'celulares' => 'required|string|min:9|max:200',
            'programa_estudios' => 'required|in:'.implode(',', Solicitud::PROGRAMAS_ESTUDIOS),
            'modalidad' => 'required|in:'.implode(',', array_keys(Solicitud::MODALIDADES_FORMACION)),
            'titulo' => 'required|string|min:10|max:1000',
            'informe_ti' => 'required|file|mimes:pdf|max:10240',
            'acta_ti' => 'required|file|mimes:pdf|max:10240',
            'numero_boleta' => ($exoneradoBeca ? 'nullable' : 'required').'|string|min:4|max:60',
            'comprobantes' => ($exoneradoBeca ? 'nullable' : 'required').'|array|'.($exoneradoBeca ? '' : 'min:1|').'max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'informe_ti.required' => 'Adjunta el Anexo 1: Informe de TI apto en formato PDF.',
            'informe_ti.mimes' => 'El Informe de TI apto debe estar en formato PDF.',
            'informe_ti.max' => 'El Informe de TI apto no debe pesar más de 10 MB.',
            'acta_ti.required' => 'Adjunta el Anexo 2: Acta de aprobación de TI en formato PDF.',
            'acta_ti.mimes' => 'El Acta de aprobación de TI debe estar en formato PDF.',
            'acta_ti.max' => 'El Acta de aprobación de TI no debe pesar más de 10 MB.',
            'numero_boleta.required' => 'Ingresa el número de tu boleta electrónica oficial.',
            'comprobantes.required' => 'Adjunta tu boleta electrónica oficial emitida por la EESPP.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'celulares' => 'número de celular',
            'programa_estudios' => 'programa de estudios',
            'modalidad' => 'modalidad de formación',
            'titulo' => 'título del Trabajo de Investigación',
            'numero_boleta' => 'número de boleta electrónica',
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
            'tipo' => Solicitud::RD_TI,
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
                'acta_ti' => $guardar($request->file('acta_ti')),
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
                new TitulacionRdTiSolicitada($solicitud, $user)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo notificar la solicitud de RD de aprobación de TI', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('mi-titulacion.rd-ti')
            ->with('success', \App\Services\Titulacion\AtencionTitulacion::mensajeEnvio('Tu solicitud de R.D. de aprobación de TI fue enviada. Recibirás la R.D. en tu correo institucional el día lunes de la semana próxima.'));
    }

    private function noCorresponde(User $user)
    {
        if (PanelDeUsuario::esPersonal($user)) {
            return view('titulacion.carta.solo-estudiantes', [
                'user' => $user,
                'panel' => PanelDeUsuario::url($user),
                'tramite' => 'rd-ti',
                'puedeRegistros' => $user->hasAnyRole(['super-admin', 'secretaria', 'gestor-titulacion']),
            ]);
        }
        if (! $user->seguimientoTitulacion()->exists()) {
            return redirect()->route('mi-titulacion.solicitud-pti')
                ->with('error', 'La R.D. de aprobación del Trabajo de Investigación se solicita con tu proceso de titulación iniciado.');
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
