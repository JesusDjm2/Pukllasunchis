<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionRepositorioTiSolicitada;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Support\PanelDeUsuario;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitud de registro del Trabajo de Investigación en el Repositorio Institucional Digital (cód. 19)
 * desde la intranet del tesista. Llega a la bandeja de Investigación/Secretaría (SolicitudRepositorioTiController)
 * y notifica a ambas áreas.
 */
class MiSolicitudRepositorioTiController extends Controller
{
    public function crear(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::REPOSITORIO_TI, $user)->get();
        $ultima = $historial->first();

        $programa = (string) MiSolicitudPtiController::programaDe($user);
        $avance = $seguimiento->avance();
        $etapaSugerida = $avance->hitos['tesis_aprobada']['logrado'] || $avance->hitos['bachiller']['logrado'] ? 'tesis' : 'ti';

        $valores = [
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'programa_estudios' => in_array($programa, Solicitud::PROGRAMAS_ESTUDIOS, true) ? $programa : '',
            'modalidad' => InicioProcesoController::esPpd($user) ? 'PPD' : 'FID',
            'condicion' => $etapaSugerida === 'tesis' ? 'Bachiller' : 'Egresado',
            'etapa' => $etapaSugerida,
            'area' => (string) ($seguimiento->pti?->area ?? ''),
            'linea' => (string) ($seguimiento->pti?->linea ?? ''),
            'titulo' => (string) ($seguimiento->tesis?->titulo ?: $seguimiento->pti?->titulo),
            'link_ti_final' => (string) ($etapaSugerida === 'tesis' ? $seguimiento->tesis?->link_tesis : $seguimiento->tesis?->link_ti),
            'numero_boleta' => '',
        ];

        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, [
                'celulares' => $ultima->celulares,
                'programa_estudios' => $ultima->programa_estudios ?: $valores['programa_estudios'],
                'modalidad' => $ultima->datos['modalidad'] ?? $valores['modalidad'],
                'condicion' => $ultima->datos['condicion'] ?? $valores['condicion'],
                'etapa' => $ultima->datos['etapa'] ?? $valores['etapa'],
                'area' => $ultima->datos['area'] ?? $valores['area'],
                'linea' => $ultima->datos['linea'] ?? $valores['linea'],
                'titulo' => $ultima->titulo ?: $valores['titulo'],
                'link_ti_final' => $ultima->datos['link_ti_final'] ?? $valores['link_ti_final'],
                'numero_boleta' => (string) $ultima->numero_boleta,
            ]);
        }

        $tesistas = $this->tesistas($user, $seguimiento);

        return view('titulacion.solicitud-repositorio-ti.solicitar', [
            'user' => $user,
            'seguimiento' => $seguimiento,
            'ultima' => $ultima,
            'historial' => $historial,
            'valores' => $valores,
            'tesistas' => $tesistas,
            'exoneradoBeca' => Solicitud::grupoExoneradoBeca($tesistas),
            'tiAprobado' => $seguimiento->avance()->hitos['ti_aprobado']['logrado'],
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
        if (! $seguimiento->avance()->hitos['ti_aprobado']['logrado']) {
            return redirect()->route('mi-titulacion.repositorio-ti')
                ->with('error', 'Primero debes contar con la R.D. de aprobación de tu Trabajo de Investigación.');
        }

        $ultima = Solicitud::dePersona(Solicitud::REPOSITORIO_TI, $user)->first();
        if ($ultima && $ultima->estado === 'recibida') {
            return redirect()->route('mi-titulacion.repositorio-ti')
                ->with('error', 'Ya tienes una solicitud de registro en Repositorio Institucional en curso.');
        }

        $tesistas = $this->tesistas($user, $seguimiento);
        $exoneradoBeca = Solicitud::grupoExoneradoBeca($tesistas);

        $data = $request->validate([
            'celulares' => 'required|string|min:9|max:200',
            'programa_estudios' => 'required|in:'.implode(',', Solicitud::PROGRAMAS_ESTUDIOS),
            'modalidad' => 'required|in:'.implode(',', array_keys(Solicitud::MODALIDADES_FORMACION)),
            'condicion' => 'required|in:Egresado,Bachiller',
            'etapa' => 'required|in:ti,tesis',
            'area' => 'required|in:'.implode(',', array_keys(Solicitud::AREAS)),
            'linea' => 'required|in:'.implode(',', array_keys(Solicitud::LINEAS)),
            'titulo' => 'required|string|min:10|max:1000',
            'link_ti_final' => 'required|url|max:1000',
            'ti_word' => 'nullable|file|mimes:doc,docx|max:20480',
            'autorizaciones' => 'required|array|min:1|max:5',
            'autorizaciones.*' => 'file|mimes:pdf,doc,docx|max:10240',
            'declaracion_autenticidad' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'numero_boleta' => ($exoneradoBeca ? 'nullable' : 'required').'|string|min:4|max:60',
            'comprobantes' => ($exoneradoBeca ? 'nullable' : 'required').'|array|'.($exoneradoBeca ? '' : 'min:1|').'max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'link_ti_final.required' => 'Ingresa el enlace de Google Docs de la versión final de tu Trabajo de Investigación o Tesis.',
            'link_ti_final.url' => 'El enlace de la versión final debe ser una URL válida (https://...).',
            'ti_word.mimes' => 'El archivo opcional debe ser Word (.doc o .docx).',
            'ti_word.max' => 'El archivo Word no debe pesar más de 20 MB.',
            'autorizaciones.required' => 'Adjunta la Autorización de depósito en repositorio (una por cada tesista).',
            'autorizaciones.max' => 'Puedes adjuntar hasta 5 archivos de autorización.',
            'autorizaciones.*.mimes' => 'Cada autorización debe ser PDF o Word (.doc, .docx).',
            'declaracion_autenticidad.required' => 'Adjunta la Declaración jurada de autenticidad.',
            'declaracion_autenticidad.mimes' => 'La Declaración jurada debe ser PDF o Word (.doc, .docx).',
            'numero_boleta.required' => 'Ingresa el número de tu boleta electrónica oficial.',
            'comprobantes.required' => 'Adjunta tu boleta electrónica oficial emitida por la EESPP.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'celulares' => 'número de celular',
            'programa_estudios' => 'programa de estudios',
            'modalidad' => 'modalidad de formación',
            'condicion' => 'condición',
            'etapa' => 'tipo de trabajo',
            'area' => 'área de investigación',
            'linea' => 'línea de investigación',
            'titulo' => 'título del trabajo',
            'link_ti_final' => 'enlace de Google Docs',
            'numero_boleta' => 'número de boleta electrónica',
        ]);
        if (! str_starts_with($data['linea'], $data['area'].'-')) {
            return back()->withInput()->withErrors(['linea' => 'La línea elegida no pertenece al área de investigación elegida.']);
        }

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
            'tipo' => Solicitud::REPOSITORIO_TI,
            'solicitante_id' => $user->id,
            'seguimiento_id' => $seguimiento->id,
            'correo' => (string) $user->email,
            'integrantes' => $tesistas->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']),
            'programa_estudios' => $data['programa_estudios'],
            'ciclo' => $data['modalidad'] === 'PPD' ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'datos' => array_filter([
                'modalidad' => $data['modalidad'],
                'condicion' => $data['condicion'],
                'etapa' => $data['etapa'],
                'area' => $data['area'],
                'linea' => $data['linea'],
                'link_ti_final' => trim($data['link_ti_final']),
                'autorizacion' => collect($request->file('autorizaciones'))->map($guardar)->implode(','),
                'declaracion_autenticidad' => $guardar($request->file('declaracion_autenticidad')),
                'exonerado_beca' => $exoneradoBeca ?: null,
            ]),
            'archivo' => $request->hasFile('ti_word') ? $guardar($request->file('ti_word')) : null,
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
                new TitulacionRepositorioTiSolicitada($solicitud, $user)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo notificar la solicitud de Repositorio TI', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('mi-titulacion.repositorio-ti')
            ->with('success', \App\Services\Titulacion\AtencionTitulacion::mensajeEnvio('Tu solicitud de registro en el Repositorio Institucional fue enviada. Cuando se complete el depósito (hasta 30 días hábiles), recibirás el enlace Handle.'));
    }

    private function noCorresponde(User $user)
    {
        if (PanelDeUsuario::esPersonal($user)) {
            return view('titulacion.carta.solo-estudiantes', [
                'user' => $user,
                'panel' => PanelDeUsuario::url($user),
                'tramite' => 'repositorio-ti',
                'puedeRegistros' => $user->hasAnyRole(['super-admin', 'secretaria', 'gestor-titulacion']),
            ]);
        }
        if (! $user->seguimientoTitulacion()->exists()) {
            return redirect()->route('mi-titulacion.solicitud-pti')
                ->with('error', 'El registro en el Repositorio Institucional se solicita con tu proceso de titulación iniciado.');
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
