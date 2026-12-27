<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionRdTesisSolicitada;
use App\Services\PanelDeUsuario;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Services\Titulacion\VigenciaPti;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitud de emisión de Resolución Directoral (R.D.) de aprobación de sustentación de Tesis (cód. 33).
 * Notifica a Secretaría y al Área de Investigación (la atiende Secretaría en SolicitudRdTesisController).
 */
class MiSolicitudRdTesisController extends Controller
{
    public function crear(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }

        $seguimiento = $this->seguimiento($user);
        $tesistas = $this->tesistas($user, $seguimiento);
        $historial = Solicitud::dePersona(Solicitud::RD_TESIS, $user)->get();
        $ultima = $historial->first();
        $ppd = InicioProcesoController::esPpd($user);

        $prog = (string) MiSolicitudPtiController::programaDe($user);
        $tituloLicSugerido = collect(Solicitud::TITULOS_LICENCIATURA)->first(fn ($t) => $prog !== '' && str_contains($t, $prog))
            ?? Solicitud::TITULOS_LICENCIATURA[0];

        $valores = [
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'correo' => (string) $user->email,
            'programa_estudios' => $prog,
            'titulo' => (string) ($seguimiento->tesis?->titulo ?: $seguimiento->pti?->titulo),
            'titulo_licenciatura' => $tituloLicSugerido,
            'numero_boleta' => '',
        ];

        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, [
                'celulares' => $ultima->celulares ?: $valores['celulares'],
                'correo' => $ultima->correo ?: $valores['correo'],
                'programa_estudios' => $ultima->programa_estudios ?: $valores['programa_estudios'],
                'titulo' => $ultima->titulo ?: $valores['titulo'],
                'titulo_licenciatura' => $ultima->datos['titulo_licenciatura'] ?? $valores['titulo_licenciatura'],
                'numero_boleta' => $ultima->numero_boleta ?: '',
            ]);
        }

        return view('titulacion.solicitud-rd-tesis.solicitar', [
            'layout' => MiSolicitudPtiController::layout($user),
            'volver' => PanelDeUsuario::url($user),
            'user' => $user,
            'seguimiento' => $seguimiento,
            'tesistas' => $tesistas,
            'exoneradoBeca' => Solicitud::grupoExoneradoBeca($tesistas),
            'historial' => $historial,
            'ultima' => $ultima,
            'valores' => $valores,
            'modalidadTexto' => $ppd ? 'PPD' : 'FID',
        ]);
    }

    public function enviar(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }

        $seguimiento = $this->seguimiento($user);
        $tesistas = $this->tesistas($user, $seguimiento);
        $ultima = Solicitud::dePersona(Solicitud::RD_TESIS, $user)->first();
        if ($ultima?->estado === 'recibida') {
            return redirect()->route('mi-titulacion.rd-tesis')
                ->with('error', 'Ya tienes una solicitud de R.D. de sustentación de Tesis en curso: espera la respuesta de Secretaría.');
        }

        $exoneradoBeca = Solicitud::grupoExoneradoBeca($tesistas);

        $data = $request->validate([
            'celulares' => 'required|string|min:9|max:200',
            'correo' => 'required|email|max:150',
            'programa_estudios' => 'required|in:'.implode(',', Solicitud::PROGRAMAS_ESTUDIOS),
            'titulo' => 'required|string|min:10|max:1000',
            'titulo_licenciatura' => 'required|in:'.implode(',', Solicitud::TITULOS_LICENCIATURA),
            'acta_sustentacion' => 'required|file|mimes:pdf|max:10240',
            'numero_boleta' => ($exoneradoBeca ? 'nullable' : 'required').'|string|min:4|max:60',
            'comprobantes' => ($exoneradoBeca ? 'nullable' : 'required').'|array|'.($exoneradoBeca ? '' : 'min:1|').'max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'acta_sustentacion.required' => 'Adjunta el Acta de aprobación de sustentación de Tesis en PDF.',
            'acta_sustentacion.mimes' => 'El Acta de sustentación debe ser un archivo PDF.',
            'numero_boleta.required' => 'Ingresa el número de tu boleta electrónica oficial.',
            'comprobantes.required' => 'Adjunta tu boleta electrónica oficial emitida por la EESPP.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'celulares' => 'número de celular',
            'correo' => 'correo electrónico',
            'programa_estudios' => 'programa de estudios',
            'titulo' => 'título de la Tesis',
            'titulo_licenciatura' => 'título profesional a optar',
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

        $ppd = InicioProcesoController::esPpd($user);
        $solicitud = Solicitud::create([
            'tipo' => Solicitud::RD_TESIS,
            'solicitante_id' => $user->id,
            'seguimiento_id' => $seguimiento->id,
            'correo' => trim($data['correo']),
            'integrantes' => $tesistas->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']),
            'programa_estudios' => $data['programa_estudios'],
            'ciclo' => $ppd ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'numero_boleta' => $numeroBoleta,
            'datos' => [
                'modalidad' => $ppd ? 'PPD' : 'FID',
                'titulo_licenciatura' => $data['titulo_licenciatura'],
                'acta_sustentacion' => $guardar($request->file('acta_sustentacion')),
                'exonerado_beca' => $exoneradoBeca,
            ],
            'comprobante' => $exoneradoBeca ? null : collect($request->file('comprobantes'))->map($guardar)->implode(','),
            'declaracion' => true,
            'estado' => 'recibida',
            'origen' => 'sistema',
        ]);
        \App\Services\Titulacion\ReenvioSolicitud::deshabilitarSolicitud($ultima);

        try {
            Notification::send(
                AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
                new TitulacionRdTesisSolicitada($solicitud, $user)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo avisar la solicitud de R.D. de sustentación de Tesis', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('mi-titulacion.rd-tesis')
            ->with('success', \App\Services\Titulacion\AtencionTitulacion::mensajeEnvio('Tu solicitud de R.D. de aprobación de sustentación de Tesis fue enviada. Recibirás tu RD el lunes de la semana siguiente.'));
    }

    private function noCorresponde(User $user)
    {
        if (! config('titulacion.rd_tesis_alumnos')) {
            return redirect(PanelDeUsuario::url($user).'#titulacion');
        }
        if (PanelDeUsuario::esPersonal($user)) {
            return view('titulacion.carta.solo-estudiantes', [
                'user' => $user,
                'panel' => PanelDeUsuario::url($user),
                'tramite' => 'rd-tesis',
                'puedeRegistros' => $user->hasAnyRole(['super-admin', 'secretaria', 'gestor-titulacion']),
            ]);
        }
        if (! $user->seguimientoTitulacion()->exists()) {
            return redirect()->route('mi-titulacion.solicitud-pti')
                ->with('error', 'La R.D. de sustentación de Tesis se solicita con tu proceso de titulación iniciado.');
        }

        return VigenciaPti::bloqueoParaTramite($user);
    }

    private function seguimiento(User $user): SeguimientoTitulacion
    {
        return $user->seguimientoTitulacion()->with(['pti', 'tesis', 'actas', 'resoluciones'])->firstOrFail();
    }

    private function tesistas(User $user, SeguimientoTitulacion $s)
    {
        return collect([$user])->merge(GrupoTitulacion::companeros($s))->unique('id')->values();
    }
}
