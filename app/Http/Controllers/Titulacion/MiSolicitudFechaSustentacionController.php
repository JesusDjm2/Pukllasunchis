<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionFechaSustentacionSolicitada;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Support\PanelDeUsuario;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitud de asignación de fecha y hora de sustentación de Tesis (cód. 21) desde la intranet
 * del tesista. Llega a la bandeja de solicitudes (SolicitudFechaSustentacionController) y notifica
 * a Secretaría y al Área de Investigación.
 */
class MiSolicitudFechaSustentacionController extends Controller
{
    public function crear(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }
        $seguimiento = $this->seguimiento($user);
        $historial = Solicitud::dePersona(Solicitud::FECHA_SUSTENTACION, $user)->get();
        $ultima = $historial->first();

        $programa = (string) MiSolicitudPtiController::programaDe($user);
        $tituloSugerido = in_array('Licenciado en '.$programa, Solicitud::TITULOS_LICENCIATURA, true)
            ? 'Licenciado en '.$programa
            : '';

        $origTesis = Solicitud::dePersona(Solicitud::ORIGINALIDAD, $user)
            ->get()
            ->first(fn (Solicitud $s) => $s->etapa() === 'tesis' && filled($s->datos['enlace_drive'] ?? null));
        $linkTesisTurnitin = (string) ($seguimiento->tesis?->link_tesis ?: ($origTesis?->datos['enlace_drive'] ?? ''));

        $tesistas = $this->tesistas($user, $seguimiento);
        $tesistasSinFoto = $tesistas->filter(fn (User $t) => blank($t->foto))->values();

        $valores = [
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'programa_estudios' => in_array($programa, Solicitud::PROGRAMAS_ESTUDIOS, true) ? $programa : '',
            'modalidad' => InicioProcesoController::esPpd($user) ? 'PPD' : 'FID',
            'titulo' => (string) ($seguimiento->tesis?->titulo ?: $seguimiento->pti?->titulo),
            'titulo_optar' => $tituloSugerido,
            'link_tesis' => $linkTesisTurnitin,
            'link_diapositivas' => '',
            'link_evidencias' => '',
            'link_producto' => '',
            'numero_boleta' => '',
        ];

        if ($ultima?->estado === 'observada') {
            $diapPrev = (string) ($ultima->datos['diapositivas'] ?? '');
            $valores = array_merge($valores, [
                'celulares' => $ultima->celulares,
                'programa_estudios' => $ultima->programa_estudios ?: $valores['programa_estudios'],
                'modalidad' => $ultima->datos['modalidad'] ?? $valores['modalidad'],
                'titulo' => $ultima->titulo ?: $valores['titulo'],
                'titulo_optar' => $ultima->datos['titulo_optar'] ?? $valores['titulo_optar'],
                'link_tesis' => $ultima->datos['link_tesis'] ?? $valores['link_tesis'],
                'link_diapositivas' => str_starts_with($diapPrev, 'http') ? $diapPrev : '',
                'link_evidencias' => $ultima->datos['link_evidencias'] ?? '',
                'link_producto' => $ultima->datos['link_producto'] ?? '',
                'numero_boleta' => (string) $ultima->numero_boleta,
            ]);
        }

        return view('titulacion.solicitud-fecha-sustentacion.solicitar', [
            'user' => $user,
            'seguimiento' => $seguimiento,
            'ultima' => $ultima,
            'historial' => $historial,
            'valores' => $valores,
            'tesistas' => $tesistas,
            'tesistasSinFoto' => $tesistasSinFoto,
            'exoneradoBeca' => Solicitud::grupoExoneradoBeca($tesistas),
            'habilitado' => $this->habilitado($seguimiento),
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
        if (! $this->habilitado($seguimiento)) {
            return redirect()->route('mi-titulacion.fecha-sustentacion')->with('error', 'Primero debes contar con tus dictámenes de Tesis aprobados (o la revisión de originalidad aprobada) para solicitar fecha de sustentación.');
        }

        $ultima = Solicitud::dePersona(Solicitud::FECHA_SUSTENTACION, $user)->first();
        if ($ultima && $ultima->estado === 'recibida') {
            return redirect()->route('mi-titulacion.fecha-sustentacion')->with('error', 'Ya tienes una solicitud de fecha de sustentación en curso.');
        }

        $boletaNorm = Solicitud::normalizarBoleta($request->input('numero_boleta'));
        if ($boletaNorm !== null) {
            $request->merge(['numero_boleta' => $boletaNorm]);
        }

        $tesistas = $this->tesistas($user, $seguimiento);
        $tesistasSinFoto = $tesistas->filter(fn (User $t) => blank($t->foto))->values();
        $exoneradoBeca = Solicitud::grupoExoneradoBeca($tesistas);

        $data = $request->validate([
            'celulares' => 'required|string|min:9|max:200',
            'programa_estudios' => 'required|in:'.implode(',', Solicitud::PROGRAMAS_ESTUDIOS),
            'modalidad' => 'required|in:'.implode(',', array_keys(Solicitud::MODALIDADES_FORMACION)),
            'titulo' => 'required|string|min:10|max:1000',
            'titulo_optar' => 'required|in:'.implode(',', Solicitud::TITULOS_LICENCIATURA),
            'dictamenes' => 'required|file|mimes:pdf|max:10240',
            'link_tesis' => 'required|url|max:1000',
            'diapositivas' => 'required_without:link_diapositivas|nullable|file|mimes:pdf,ppt,pptx|max:51200',
            'link_diapositivas' => 'required_without:diapositivas|nullable|url|max:1000',
            'link_evidencias' => 'required|url|max:1000',
            'link_producto' => 'required|url|max:1000',
            'constancia_sunedu' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'fotos' => ($tesistasSinFoto->isNotEmpty() ? 'required' : 'nullable').'|array',
            'fotos.*' => 'file|mimes:jpg,jpeg,png|max:5120',
            'numero_boleta' => ($exoneradoBeca ? 'nullable' : 'required').'|string|min:4|max:40',
            'comprobantes' => ($exoneradoBeca ? 'nullable' : 'required').'|array|'.($exoneradoBeca ? '' : 'min:1|').'max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'declaracion' => 'accepted',
        ], [
            'dictamenes.required' => 'Adjunta los Dictámenes de Tesis apta en PDF (Anexo 1).',
            'dictamenes.mimes' => 'Los Dictámenes de Tesis deben estar en PDF.',
            'link_tesis.required' => 'Ingresa el enlace de tu Tesis en Google Docs (Anexo 2).',
            'link_tesis.url' => 'El enlace de la Tesis debe ser una URL válida.',
            'diapositivas.required_without' => 'Sube tus diapositivas (.ppt, .pptx o .pdf) o pega el enlace de tu presentación (Anexo 3).',
            'diapositivas.mimes' => 'Las diapositivas deben estar en PowerPoint (.ppt, .pptx) o PDF.',
            'diapositivas.max' => 'Las diapositivas no deben pesar más de 50 MB.',
            'link_diapositivas.required_without' => 'Pega el enlace de tus diapositivas o sube el archivo (Anexo 3).',
            'link_diapositivas.url' => 'El enlace de las diapositivas debe ser una URL válida.',
            'link_evidencias.required' => 'Ingresa el enlace de tu carpeta de evidencias de campo en Drive (Anexo 4).',
            'link_evidencias.url' => 'El enlace de la carpeta de evidencias debe ser una URL válida.',
            'link_producto.required' => 'Ingresa el enlace de tu carpeta de producto final en Drive (Anexo 5).',
            'link_producto.url' => 'El enlace de la carpeta de producto final debe ser una URL válida.',
            'constancia_sunedu.required' => 'Adjunta la constancia de inscripción de Bachiller en SUNEDU (PDF o imagen).',
            'constancia_sunedu.mimes' => 'La constancia de SUNEDU debe ser PDF, JPG o PNG.',
            'fotos.required' => 'Adjunta la fotografía requerida de cada integrante que no tiene foto registrada.',
            'fotos.*.mimes' => 'Cada fotografía debe ser JPG o PNG.',
            'fotos.*.max' => 'Cada fotografía debe pesar como máximo 5 MB.',
            'numero_boleta.required' => 'Ingresa el número de tu boleta electrónica (ej. B001-0012345).',
            'comprobantes.required' => 'Adjunta el comprobante de pago por derecho de sustentación (Anexo 6).',
            'comprobantes.*.mimes' => 'Cada comprobante debe ser PDF o imagen (JPG o PNG).',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'celulares' => 'número de celular',
            'programa_estudios' => 'programa de estudios',
            'modalidad' => 'modalidad de formación',
            'titulo' => 'título de la tesis',
            'titulo_optar' => 'título a optar',
            'numero_boleta' => 'número de boleta electrónica',
        ]);

        if ($tesistasSinFoto->isNotEmpty()) {
            $fotosSubidas = collect($request->file('fotos', []))->only($tesistasSinFoto->pluck('id')->all());
            $faltan = $tesistasSinFoto->reject(fn ($t) => $fotosSubidas->has($t->id));
            if ($faltan->isNotEmpty()) {
                return back()->withInput()->withErrors([
                    'fotos' => 'Falta la fotografía de: '.$faltan->map(fn ($t) => MiSolicitudPtiController::nombre($t))->implode(', ').'.',
                ]);
            }
        }

        if (! $exoneradoBeca && Solicitud::boletaYaUsada($data['numero_boleta'], $ultima?->estado === 'observada' ? $ultima->id : null)) {
            return back()->withInput()->withErrors([
                'numero_boleta' => 'Esta boleta electrónica ya fue registrada en otra solicitud. Verifica el número o usa la boleta correspondiente a este trámite.',
            ]);
        }

        $guardar = function (UploadedFile $f) {
            $ext = strtolower($f->getClientOriginalExtension() ?: 'pdf');
            $nombre = Str::uuid().'.'.($ext === 'jpeg' ? 'jpg' : $ext);
            $f->storeAs(Solicitud::CARPETA, $nombre, 'local');

            return 'local:'.$nombre;
        };

        $diapositivasValor = $request->hasFile('diapositivas')
            ? $guardar($request->file('diapositivas'))
            : trim((string) $data['link_diapositivas']);

        $fotosGuardadas = $tesistasSinFoto->isNotEmpty()
            ? collect($request->file('fotos', []))->only($tesistasSinFoto->pluck('id')->all())->map($guardar)
            : collect();

        $solicitud = Solicitud::create([
            'tipo' => Solicitud::FECHA_SUSTENTACION,
            'solicitante_id' => $user->id,
            'seguimiento_id' => $seguimiento->id,
            'correo' => (string) $user->email,
            'integrantes' => $tesistas->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']),
            'programa_estudios' => $data['programa_estudios'],
            'ciclo' => $data['modalidad'] === 'PPD' ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'numero_boleta' => $exoneradoBeca ? null : $data['numero_boleta'],
            'datos' => array_filter([
                'modalidad' => $data['modalidad'],
                'titulo_optar' => $data['titulo_optar'],
                'link_tesis' => trim($data['link_tesis']),
                'diapositivas' => $diapositivasValor,
                'link_evidencias' => trim($data['link_evidencias']),
                'link_producto' => trim($data['link_producto']),
                'constancia_sunedu' => $guardar($request->file('constancia_sunedu')),
                'fotos' => $fotosGuardadas->isNotEmpty() ? $fotosGuardadas->implode(',') : null,
                'fotos_de' => $fotosGuardadas->isNotEmpty() ? $fotosGuardadas->keys()->map(fn ($id) => (int) $id)->values()->all() : null,
                'exonerado_beca' => $exoneradoBeca ?: null,
            ]),
            'archivo' => $guardar($request->file('dictamenes')),
            'comprobante' => $exoneradoBeca ? null : collect($request->file('comprobantes'))->map($guardar)->implode(','),
            'declaracion' => true,
            'estado' => 'recibida',
            'origen' => 'sistema',
        ]);
        \App\Services\Titulacion\ReenvioSolicitud::deshabilitarSolicitud($ultima);

        try {
            Notification::send(
                AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
                new TitulacionFechaSustentacionSolicitada($solicitud, $user)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo notificar la solicitud de fecha de sustentación', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('mi-titulacion.fecha-sustentacion')->with('success', \App\Services\Titulacion\AtencionTitulacion::mensajeEnvio('Tu solicitud de fecha y hora de sustentación fue enviada. Secretaría y el Área de Investigación la revisarán y te avisarán por tu campanita.'));
    }

    private function habilitado(SeguimientoTitulacion $s): bool
    {
        $hitos = $s->avance()->hitos;

        return ($s->tesis?->dictamenesCompletos() ?? false)
            || ! empty($s->tesis?->enlaces_dictamen)
            || ($hitos['tesis_enlace']['logrado'] ?? false)
            || ($hitos['bachiller']['logrado'] ?? false);
    }

    private function noCorresponde(User $user)
    {
        if (! config('titulacion.fecha_sustentacion_alumnos')) {
            return redirect(PanelDeUsuario::url($user).'#titulacion');
        }
        if (PanelDeUsuario::esPersonal($user)) {
            return view('titulacion.carta.solo-estudiantes', [
                'user' => $user,
                'panel' => PanelDeUsuario::url($user),
                'tramite' => 'fecha-sustentacion',
                'puedeRegistros' => $user->hasAnyRole(['super-admin', 'secretaria', 'gestor-titulacion']),
            ]);
        }
        if (! $user->seguimientoTitulacion()->exists()) {
            return redirect()->route('mi-titulacion.solicitud-pti')->with('error', 'La fecha de sustentación se solicita con tu proceso de titulación iniciado.');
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
