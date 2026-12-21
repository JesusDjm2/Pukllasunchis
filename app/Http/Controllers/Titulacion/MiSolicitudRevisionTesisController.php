<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionRevisionTesisSolicitada;
use App\Services\PanelDeUsuario;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Services\Titulacion\VigenciaPti;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Solicitud de Revisión de Tesis por Docentes Dictaminantes (cód. 32, S/ 100.00) desde la intranet.
 * Notifica a Secretaría y al Área de Investigación (la atiende Investigación en SolicitudRevisionTesisController).
 */
class MiSolicitudRevisionTesisController extends Controller
{
    public function crear(Request $request)
    {
        $user = $request->user();
        if ($otra = $this->noCorresponde($user)) {
            return $otra;
        }

        $seguimiento = $this->seguimiento($user);
        $tesistas = $this->tesistas($user, $seguimiento);
        $historial = Solicitud::dePersona(Solicitud::REVISION_TESIS, $user)->get();
        $ultima = $historial->first();
        $ppd = InicioProcesoController::esPpd($user);

        $valores = [
            'celulares' => (string) (($user->alumno ?? $user->alumnoB)?->numero ?: $user->telefono),
            'programa_estudios' => (string) MiSolicitudPtiController::programaDe($user),
            'dictaminante_solicitado' => $ultima?->estado === 'atendida' ? 'segundo' : 'primero',
            'titulo' => (string) ($seguimiento->tesis?->titulo ?: $seguimiento->pti?->titulo),
            'resumen_cambios' => '',
            'link_tesis' => (string) ($seguimiento->tesis?->link_tesis ?: ($ultima?->archivo ?? '')),
            'numero_boleta' => '',
        ];

        if ($ultima?->estado === 'observada') {
            $valores = array_merge($valores, [
                'celulares' => $ultima->celulares ?: $valores['celulares'],
                'programa_estudios' => $ultima->programa_estudios ?: $valores['programa_estudios'],
                'dictaminante_solicitado' => $ultima->datos['dictaminante_solicitado'] ?? $valores['dictaminante_solicitado'],
                'titulo' => $ultima->titulo ?: $valores['titulo'],
                'resumen_cambios' => $ultima->datos['resumen_cambios'] ?? '',
                'link_tesis' => $ultima->archivo ?: $valores['link_tesis'],
                'numero_boleta' => $ultima->numero_boleta ?: '',
            ]);
        }

        return view('titulacion.solicitud-revision-tesis.solicitar', [
            'layout' => MiSolicitudPtiController::layout($user),
            'volver' => PanelDeUsuario::url($user),
            'user' => $user,
            'seguimiento' => $seguimiento,
            'tesistas' => $tesistas,
            'exoneradoBeca' => Solicitud::grupoExoneradoBeca($tesistas),
            'historial' => $historial,
            'ultima' => $ultima,
            'valores' => $valores,
            'fotosExistentes' => $this->fotosExistentes($tesistas),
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
        $ultima = Solicitud::dePersona(Solicitud::REVISION_TESIS, $user)->first();
        if ($ultima?->estado === 'recibida') {
            return redirect()->route('mi-titulacion.revision-tesis')
                ->with('error', 'Ya tienes una solicitud de revisión de Tesis en curso: espera la respuesta del Área de Investigación.');
        }

        $exoneradoBeca = Solicitud::grupoExoneradoBeca($tesistas);

        $data = $request->validate([
            'celulares' => 'required|string|min:9|max:200',
            'programa_estudios' => 'required|in:'.implode(',', Solicitud::PROGRAMAS_ESTUDIOS),
            'dictaminante_solicitado' => 'required|in:'.implode(',', array_keys(Solicitud::DICTAMINANTES_SOLICITADOS)),
            'titulo' => 'required|string|min:10|max:1000',
            'resumen_cambios' => 'required|string|min:10|max:4000',
            'observaciones_exposicion' => 'nullable|array|max:3',
            'observaciones_exposicion.*' => 'file|mimes:pdf,doc,docx,mp3,wav,m4a,ogg|max:15360',
            'link_tesis' => 'required|url|max:1000',
            'tesis_word' => 'required|file|mimes:doc,docx|max:25600',
            'tesis_pdf' => 'required|file|mimes:pdf|max:25600',
            'numero_boleta' => ($exoneradoBeca ? 'nullable' : 'required').'|string|min:4|max:60',
            'comprobantes' => ($exoneradoBeca ? 'nullable' : 'required').'|array|'.($exoneradoBeca ? '' : 'min:1|').'max:5',
            'comprobantes.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'productos_pedagogicos' => 'nullable|array|max:5',
            'productos_pedagogicos.*' => 'file|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,mp3,wav,m4a,ogg,mp4|max:30720',
            'fotos' => 'nullable|array',
            'fotos.*' => 'file|mimes:jpg,jpeg,png|max:5120',
            'declaracion' => 'accepted',
        ], [
            'link_tesis.required' => 'Ingresa el enlace de Google Docs de tu Tesis final.',
            'link_tesis.url' => 'El enlace de la Tesis debe ser una URL válida (https://...).',
            'tesis_word.required' => 'Adjunta tu Tesis en formato Word (.doc o .docx).',
            'tesis_word.mimes' => 'La Tesis en Word debe ser .doc o .docx.',
            'tesis_pdf.required' => 'Adjunta tu Tesis en formato PDF.',
            'tesis_pdf.mimes' => 'La Tesis en PDF debe ser un archivo PDF.',
            'numero_boleta.required' => 'Ingresa el número de tu boleta electrónica oficial.',
            'comprobantes.required' => 'Adjunta tu boleta electrónica oficial emitida por la EESPP.',
            'comprobantes.*.mimes' => 'El comprobante debe ser PDF o imagen (JPG o PNG).',
            'fotos.*.mimes' => 'Cada fotografía debe ser JPG o PNG.',
            'fotos.*.max' => 'Cada fotografía debe pesar como máximo 5 MB.',
            'declaracion.accepted' => 'Debes aceptar la declaración de veracidad.',
        ], [
            'celulares' => 'números de celular',
            'programa_estudios' => 'programa de estudios',
            'dictaminante_solicitado' => 'dictaminante solicitado',
            'titulo' => 'título de la Tesis',
            'resumen_cambios' => 'resumen de modificaciones',
            'link_tesis' => 'enlace de la Tesis',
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

        $fotosExistentes = $this->fotosExistentes($tesistas);
        $fotosSubidas = collect($request->file('fotos', []))->only($tesistas->pluck('id')->all());
        $faltanFotos = $tesistas->reject(fn ($t) => $fotosSubidas->has($t->id) || isset($fotosExistentes[$t->id]));
        if ($faltanFotos->isNotEmpty()) {
            return back()->withInput()->withErrors([
                'fotos' => 'Falta la fotografía de: '.$faltanFotos->map(fn ($t) => MiSolicitudPtiController::nombre($t))->implode(', ').'.',
            ]);
        }

        $guardar = function (UploadedFile $f) {
            $ext = strtolower($f->getClientOriginalExtension() ?: 'pdf');
            $nombre = Str::uuid().'.'.($ext === 'jpeg' ? 'jpg' : $ext);
            $f->storeAs(Solicitud::CARPETA, $nombre, 'local');

            return 'local:'.$nombre;
        };

        $fotosLocales = [];
        $fotosDe = [];
        foreach ($tesistas as $t) {
            if ($fotosSubidas->has($t->id)) {
                $fotosLocales[] = $guardar($fotosSubidas->get($t->id));
                $fotosDe[] = (int) $t->id;
            } elseif (! empty($fotosExistentes[$t->id]['raw'])) {
                $fotosLocales[] = $fotosExistentes[$t->id]['raw'];
                $fotosDe[] = (int) $t->id;
            }
        }

        $ppd = InicioProcesoController::esPpd($user);
        $datos = [
            'modalidad' => $ppd ? 'PPD' : 'FID',
            'dictaminante_solicitado' => $data['dictaminante_solicitado'],
            'resumen_cambios' => trim($data['resumen_cambios']),
            'tesis_word' => $guardar($request->file('tesis_word')),
            'tesis_pdf' => $guardar($request->file('tesis_pdf')),
            'exonerado_beca' => $exoneradoBeca,
        ];
        if ($request->hasFile('observaciones_exposicion')) {
            $datos['observaciones_exposicion'] = collect($request->file('observaciones_exposicion'))->map($guardar)->implode(',');
        }
        if ($request->hasFile('productos_pedagogicos')) {
            $datos['productos_pedagogicos'] = collect($request->file('productos_pedagogicos'))->map($guardar)->implode(',');
        }
        if ($fotosLocales) {
            $datos['fotos'] = implode(',', $fotosLocales);
            $datos['fotos_de'] = $fotosDe;
        }

        $solicitud = Solicitud::create([
            'tipo' => Solicitud::REVISION_TESIS,
            'solicitante_id' => $user->id,
            'seguimiento_id' => $seguimiento->id,
            'correo' => (string) $user->email,
            'integrantes' => $tesistas->map(fn ($u) => ['nombre' => MiSolicitudPtiController::nombre($u), 'user_id' => $u->id])->values()->all(),
            'celulares' => trim($data['celulares']),
            'programa_estudios' => $data['programa_estudios'],
            'ciclo' => $ppd ? 'PPD' : ($user->condicion === 'Egresado' ? 'Egresado' : (string) $user->ciclo?->nombre),
            'titulo' => trim($data['titulo'], " \"“”"),
            'numero_boleta' => $numeroBoleta,
            'datos' => $datos,
            'archivo' => trim($data['link_tesis']),
            'comprobante' => $exoneradoBeca ? null : collect($request->file('comprobantes'))->map($guardar)->implode(','),
            'declaracion' => true,
            'estado' => 'recibida',
            'origen' => 'sistema',
        ]);
        \App\Services\Titulacion\ReenvioSolicitud::deshabilitarSolicitud($ultima);

        try {
            Notification::send(
                AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION]),
                new TitulacionRevisionTesisSolicitada($solicitud, $user)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo avisar la solicitud de revisión de Tesis', ['solicitud' => $solicitud->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('mi-titulacion.revision-tesis')
            ->with('success', \App\Services\Titulacion\AtencionTitulacion::mensajeEnvio('Tu solicitud de revisión de Tesis por dictaminantes fue enviada. Recibirás respuesta en hasta '.Solicitud::DIAS_REVISION_TESIS.' días hábiles.'));
    }

    private function noCorresponde(User $user)
    {
        if (! config('titulacion.revision_tesis_alumnos')) {
            return redirect(PanelDeUsuario::url($user).'#titulacion');
        }
        if (PanelDeUsuario::esPersonal($user)) {
            return view('titulacion.carta.solo-estudiantes', [
                'user' => $user,
                'panel' => PanelDeUsuario::url($user),
                'tramite' => 'revision-tesis',
                'puedeRegistros' => $user->hasAnyRole(['super-admin', 'secretaria', 'gestor-titulacion']),
            ]);
        }
        if (! $user->seguimientoTitulacion()->exists()) {
            return redirect()->route('mi-titulacion.solicitud-pti')
                ->with('error', 'La revisión de Tesis por dictaminantes se solicita con tu proceso de titulación iniciado.');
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

    /**
     * Fotos ya registradas en el perfil del estudiante o en solicitudes previas (Revisión de TI / Tesis).
     *
     * @param  Collection<int, User>  $tesistas
     * @return array<int, array{url: string, raw: ?string, origen: string}>
     */
    private function fotosExistentes(Collection $tesistas): array
    {
        $mapa = [];
        foreach ($tesistas as $t) {
            if (filled($t->foto)) {
                $mapa[$t->id] = ['url' => asset($t->foto), 'raw' => null, 'origen' => 'perfil'];
            }
        }

        $faltantes = $tesistas->pluck('id')->reject(fn ($id) => isset($mapa[$id]))->values();
        if ($faltantes->isEmpty()) {
            return $mapa;
        }

        $previas = Solicitud::whereIn('tipo', [Solicitud::REVISION_TESIS, Solicitud::REVISION_TI])
            ->where(function ($q) use ($faltantes) {
                $q->whereIn('solicitante_id', $faltantes);
                foreach ($faltantes as $id) {
                    $q->orWhereJsonContains('integrantes', ['user_id' => $id]);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        foreach ($previas as $sol) {
            $fotosDe = $sol->datos['fotos_de'] ?? [];
            $locales = Solicitud::locales($sol->valorArchivo('fotos'));
            if (! $fotosDe || ! $locales) {
                continue;
            }
            foreach ($fotosDe as $idx => $uid) {
                $uid = (int) $uid;
                if (! isset($mapa[$uid]) && isset($locales[$idx])) {
                    $mapa[$uid] = [
                        'url' => route('mi-titulacion.solicitud-pti.archivo', [$sol->id, 'fotos', $idx]),
                        'raw' => 'local:'.$locales[$idx],
                        'origen' => 'solicitud',
                    ];
                }
            }
        }

        return $mapa;
    }
}
