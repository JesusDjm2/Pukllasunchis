<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Mail\Titulacion\AvisoVencimientoPtiMail;
use App\Mail\Titulacion\RdEstudianteMail;
use App\Mail\Titulacion\Remitente;
use App\Models\Titulacion\Resolucion;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionRdTiAtendida;
use App\Services\Titulacion\ArchivosRd;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\GrupoTitulacion;
use App\Services\Titulacion\MensajesRd;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Bandeja de solicitudes de Resolución Directoral (R.D.) de aprobación del TI (cód. 17).
 * Al atender, opcionalmente registra el N° de R.D. en el seguimiento (Tesis) de cada integrante
 * y notifica a los tesistas en su campanita.
 */
class SolicitudRdTiController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => 'nullable|in:'.implode(',', array_keys(Solicitud::ESTADOS)),
            'origen' => 'nullable|in:'.implode(',', array_keys(Solicitud::ORIGENES)),
            'anio' => 'nullable|integer|min:2000|max:2100',
            'resaltar' => 'nullable|integer',
        ]);

        $q = Solicitud::deTipo(Solicitud::RD_TI)->with(['solicitante', 'seguimiento.tesis', 'atendidoPor']);
        if (filled($filtros['q'] ?? null)) {
            $t = '%'.trim($filtros['q']).'%';
            $q->where(fn ($w) => $w->where('titulo', 'like', $t)
                ->orWhere('correo', 'like', $t)
                ->orWhere('celulares', 'like', $t)
                ->orWhere('numero_boleta', 'like', $t)
                ->orWhere('integrantes', 'like', $t)
                ->orWhereHas('solicitante', fn ($s) => $s->where('dni', 'like', $t)->orWhere('apellidos', 'like', $t)->orWhere('name', 'like', $t))
                ->orWhereHas('seguimiento', fn ($s) => $s->where('numero_expediente', 'like', $t)));
        }

        $q->when($filtros['estado'] ?? null, fn ($w, $e) => $w->where('estado', $e))
            ->when($filtros['origen'] ?? null, fn ($w, $o) => $w->where('origen', $o))
            ->when($filtros['anio'] ?? null, fn ($w, $a) => $w->whereYear('created_at', $a));

        $base = Solicitud::deTipo(Solicitud::RD_TI);
        $registros = $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();
        [$rdsPorSolicitud, $destinatariosPorSolicitud] = self::datosCorreoParaSolicitudes($registros->getCollection());

        return view('titulacion.solicitudes-rd-ti.index', [
            'registros' => $registros,
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-rd-ti.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
            'puedeCorreo' => AreasTitulacion::puedeRuta('titulacion.solicitudes-rd-ti.correo'),
            'rdsPorSolicitud' => $rdsPorSolicitud,
            'destinatariosPorSolicitud' => $destinatariosPorSolicitud,
        ]);
    }

    /**
     * Prepara las RDs previas y los destinatarios para una colección de solicitudes de RD de TI.
     *
     * @param  Collection<int, Solicitud>  $solicitudes
     * @return array{0: array<int, Collection<int, array<string, mixed>>>, 1: array<int, array<int, array{email: string, nombre: string, user: ?User}>>}
     */
    public static function datosCorreoParaSolicitudes(Collection $solicitudes): array
    {
        if ($solicitudes->isEmpty()) {
            return [[], []];
        }

        $userIds = $solicitudes
            ->flatMap(fn (Solicitud $s) => array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]))
            ->unique()
            ->values();

        $seguimientos = SeguimientoTitulacion::with(['user', 'resoluciones'])
            ->whereIn('user_id', $userIds)
            ->get()
            ->keyBy('user_id');

        $usuarios = User::whereIn('id', $userIds)->get()->keyBy('id');

        $rdsPorSolicitud = [];
        $destinatariosPorSolicitud = [];
        foreach ($solicitudes as $r) {
            $rdsPorSolicitud[$r->id] = self::resolucionesParaSolicitud($r, $seguimientos);
            $destinatariosPorSolicitud[$r->id] = self::destinatariosParaSolicitud($r, $usuarios);
        }

        return [$rdsPorSolicitud, $destinatariosPorSolicitud];
    }

    public function atender(Request $request, Solicitud $solicitud)
    {
        $enviarCorreo = $request->boolean('enviar_correo');
        $rules = [
            'numero_rd' => 'nullable|string|max:255',
            'mensaje' => 'nullable|string|max:1500',
            'enviar_correo' => 'nullable|boolean',
        ];
        if ($enviarCorreo) {
            abort_unless(AreasTitulacion::puedeRuta('titulacion.solicitudes-rd-ti.correo'), 403);
            $rules += $this->reglasCorreo();
        }

        $data = $request->validate($rules, $this->mensajesValidacionCorreo(), [
            'numero_rd' => 'número de R.D.',
            'asunto' => 'asunto del correo',
            'mensaje_correo' => 'mensaje del correo',
        ]);

        $volver = $this->rutaRetorno($request, $solicitud);
        if ($solicitud->tipo !== Solicitud::RD_TI || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $res = $enviarCorreo ? $this->resolverResolucion($solicitud, $data['resolucion_id'] ?? null) : null;
        if ($enviarCorreo && ! $request->hasFile('pdf') && (! $res || ! MensajesRd::documentoDisponible($res))) {
            return back()->withErrors(['resolucion_id' => 'Seleccione una RD generada con PDF/enlace o suba el archivo PDF.'])->withInput();
        }

        $numeroRd = filled($data['numero_rd'] ?? null)
            ? trim($data['numero_rd'])
            : ($res && filled($res->numero_rd) ? trim($res->numero_rd) : null);

        $solicitud->update([
            'estado' => 'atendida',
            'datos' => array_merge($solicitud->datos ?? [], array_filter([
                'numero_rd' => $numeroRd,
            ])),
            'observacion' => filled($data['mensaje'] ?? null) ? trim($data['mensaje']) : null,
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);

        $actualizados = $this->registrarRdTi($solicitud, $numeroRd);
        $this->avisarTesistas($solicitud);

        $aviso = 'Solicitud de R.D. de aprobación de TI atendida'
            .($actualizados ? ' y registrada en el expediente de '.$actualizados.' integrante(s).' : '.');

        if ($enviarCorreo) {
            [$tipoFlash, $detalleCorreo] = $this->enviarCorreoRd($request, $solicitud, $data, $res);

            return $volver->with($tipoFlash === 'error' ? 'warning' : $tipoFlash, $aviso.' '.$detalleCorreo);
        }

        return $volver->with('success', $aviso);
    }

    public function enviarCorreo(Request $request, Solicitud $solicitud)
    {
        abort_unless($solicitud->tipo === Solicitud::RD_TI, 404);
        $volver = $this->rutaRetorno($request, $solicitud);

        $data = $request->validate($this->reglasCorreo(), $this->mensajesValidacionCorreo(), [
            'asunto' => 'asunto del correo',
            'mensaje_correo' => 'mensaje del correo',
        ]);

        $res = $this->resolverResolucion($solicitud, $data['resolucion_id'] ?? null);
        if (! $request->hasFile('pdf') && (! $res || ! MensajesRd::documentoDisponible($res))) {
            return back()->withErrors(['resolucion_id' => 'Seleccione una RD generada con PDF/enlace o suba el archivo PDF.'])->withInput();
        }

        if ($res && filled($res->numero_rd) && blank($solicitud->datos['numero_rd'] ?? null)) {
            $solicitud->update(['datos' => array_merge($solicitud->datos ?? [], ['numero_rd' => trim($res->numero_rd)])]);
            $this->registrarRdTi($solicitud, trim($res->numero_rd));
        }

        [$tipoFlash, $detalleCorreo] = $this->enviarCorreoRd($request, $solicitud, $data, $res);

        return $volver->with($tipoFlash, $detalleCorreo);
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = $this->rutaRetorno($request, $solicitud);
        if ($solicitud->tipo !== Solicitud::RD_TI || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $solicitud->update([
            'estado' => 'observada',
            'observacion' => trim($data['observacion']),
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Solicitud observada: el grupo verá el comentario en su intranet y podrá corregirla y reenviarla.');
    }

    private function registrarRdTi(Solicitud $s, ?string $numeroRd): int
    {
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        $n = 0;
        foreach (SeguimientoTitulacion::with('tesis')->whereIn('user_id', $ids)->get() as $seg) {
            $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
            $update = [];
            if ($numeroRd && blank($tesis->rd_ti)) {
                $update['rd_ti'] = $numeroRd;
            }
            if (blank($tesis->titulo) && filled($s->titulo)) {
                $update['titulo'] = $s->titulo;
            }
            if ($update) {
                $tesis->update($update);
                $n++;
            }
        }

        return $n;
    }

    private function avisarTesistas(Solicitud $s): void
    {
        if (! config('titulacion.rd_ti_alumnos')) {
            return;
        }
        foreach (User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get() as $u) {
            try {
                $u->notify(new TitulacionRdTiAtendida($s));
            } catch (\Throwable $e) {
                Log::warning('No se pudo avisar la respuesta de R.D. de TI', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
            }
        }
    }

    /** @return array<string, string> */
    private function reglasCorreo(): array
    {
        return [
            'resolucion_id' => 'nullable|integer',
            'destinatarios' => 'required|array|min:1',
            'destinatarios.*' => 'email',
            'asunto' => 'required|string|max:255',
            'mensaje_correo' => 'required|string|max:5000',
            'pdf' => 'nullable|file|mimes:pdf|max:10240',
        ];
    }

    /** @return array<string, string> */
    private function mensajesValidacionCorreo(): array
    {
        return [
            'destinatarios.required' => 'Seleccione al menos un correo destinatario.',
            'asunto.required' => 'Escriba el asunto del correo.',
            'mensaje_correo.required' => 'Escriba el mensaje del correo.',
            'pdf.mimes' => 'El documento adjunto debe ser un archivo PDF.',
            'pdf.max' => 'El PDF no debe pesar más de 10 MB.',
        ];
    }

    private function rutaRetorno(Request $request, Solicitud $solicitud)
    {
        return $request->input('volver_a') === 'general'
            ? redirect()->route('titulacion.solicitudes.index')
            : redirect()->route('titulacion.solicitudes-rd-ti.index', ['resaltar' => $solicitud->id]);
    }

    /**
     * RDs del seguimiento de los integrantes (prioriza RD de Exposición de TI con documento).
     *
     * @param  Collection<int, SeguimientoTitulacion>  $seguimientos
     * @return Collection<int, array<string, mixed>>
     */
    private static function resolucionesParaSolicitud(Solicitud $s, Collection $seguimientos): Collection
    {
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));

        return collect($ids)
            ->flatMap(fn ($id) => $seguimientos->get($id)?->resoluciones ?? collect())
            ->sortBy(fn (Resolucion $res) => [
                $res->tipo === 'Exposicion' ? 0 : 1,
                MensajesRd::documentoDisponible($res) ? 0 : 1,
                -($res->fecha?->timestamp ?? $res->id),
            ])
            ->unique(function (Resolucion $res) {
                $clave = GrupoTitulacion::claveRd($res->numero_rd);

                return $clave !== '' ? $res->tipo.'|'.$clave : 'id|'.$res->id;
            })
            ->values()
            ->map(function (Resolucion $res) {
                $disponible = MensajesRd::documentoDisponible($res);
                $esLocal = $disponible && (bool) ArchivosRd::nombreDesdeUrl($res->archivo);

                return [
                    'id' => $res->id,
                    'tipo' => $res->tipo,
                    'tipo_nombre' => Resolucion::nombreTipo($res->tipo),
                    'numero_rd' => $res->numero_rd,
                    'numero_limpio' => MensajesRd::numero($res->numero_rd),
                    'fecha' => $res->fecha?->format('d/m/Y'),
                    'disponible' => $disponible,
                    'es_pdf' => $esLocal,
                    'es_enlace' => $disponible && ! $esLocal,
                    'archivo' => $res->archivo,
                    'nombre_pdf' => MensajesRd::nombreArchivo($res),
                ];
            });
    }

    /**
     * Destinatarios posibles (correos de integrantes reconocidos + correo ingresado en la solicitud).
     *
     * @param  Collection<int, User>  $usuarios
     * @return array<int, array{email: string, nombre: string, user: ?User}>
     */
    private static function destinatariosParaSolicitud(Solicitud $s, Collection $usuarios): array
    {
        $lista = [];
        $agregar = function (?string $email, string $nombre, ?User $u = null) use (&$lista): void {
            $correo = trim((string) $email);
            if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $clave = mb_strtolower($correo);
            if (! isset($lista[$clave])) {
                $lista[$clave] = ['email' => $correo, 'nombre' => $nombre, 'user' => $u];
            }
        };

        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        foreach ($ids as $id) {
            if ($u = $usuarios->get($id)) {
                $nombre = trim(mb_convert_case(trim((string) $u->name), MB_CASE_TITLE).' '.mb_convert_case(trim((string) $u->apellidos), MB_CASE_TITLE));
                $agregar($u->email, $nombre ?: 'Estudiante', $u);
            }
        }

        if (filled($s->correo)) {
            $agregar($s->correo, 'Correo registrado en la solicitud');
        }

        return array_values($lista);
    }

    private function resolverResolucion(Solicitud $s, mixed $resolucionId): ?Resolucion
    {
        if (! $resolucionId) {
            return null;
        }
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        $segIds = SeguimientoTitulacion::whereIn('user_id', $ids)->pluck('id');

        return Resolucion::whereIn('seguimiento_id', $segIds)->find((int) $resolucionId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string}
     */
    private function enviarCorreoRd(Request $request, Solicitud $s, array $data, ?Resolucion $res): array
    {
        $subido = $request->hasFile('pdf') ? ArchivosRd::guardarSubido($request->file('pdf')) : null;
        $documento = $subido ?: $res?->archivo;
        $archivo = ArchivosRd::nombreDesdeUrl($documento);
        $ruta = $archivo ? ArchivosRd::ruta($archivo) : null;

        if (! $documento || ($archivo && ! $ruta)) {
            return ['error', 'No se pudo adjuntar el PDF de la RD seleccionada.'];
        }

        $nombrePdf = $res ? MensajesRd::nombreArchivo($res) : 'RD de aprobacion de TI.pdf';
        $enlaceRd = $archivo ? null : $documento;

        $parrafos = collect(preg_split('/\R{2,}/', trim((string) $data['mensaje_correo'])))
            ->filter(fn ($p) => trim($p) !== '')
            ->map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>')
            ->implode('');
        $mensajeHtml = MensajesRd::limpiar($parrafos);

        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        $usuarios = User::whereIn('id', $ids)->get();
        $destinatarios = collect(self::destinatariosParaSolicitud($s, $usuarios->keyBy('id')))
            ->keyBy(fn ($d) => mb_strtolower($d['email']));

        $mailer = Remitente::mailer('secretaria');
        [$enviados, $fallidos] = [[], []];

        foreach (collect($data['destinatarios'])->unique(fn ($e) => mb_strtolower($e)) as $correo) {
            $clave = mb_strtolower(trim((string) $correo));
            $info = $destinatarios->get($clave);
            if (! $info) {
                continue;
            }
            $saludo = $info['user'] ? AvisoVencimientoPtiMail::saludo($info['user']) : 'Estimado(a) estudiante';
            try {
                $mailable = new RdEstudianteMail($data['asunto'], $mensajeHtml, $saludo, $ruta, $enlaceRd, $nombrePdf);
                $mailer
                    ? Mail::mailer($mailer)->to($info['email'])->send($mailable)
                    : Mail::to($info['email'])->send($mailable);
                $enviados[] = $info['email'];
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar correo de RD de aprobación de TI', ['solicitud' => $s->id, 'email' => $info['email'], 'error' => $e->getMessage()]);
                $fallidos[] = $info['email'];
            }
        }

        if ($enviados) {
            if ($res) {
                $actualizados = MensajesRd::destinatarios($res);
                foreach ($actualizados as $rdU) {
                    $rdU->update(['correo_enviado_en' => now()] + ($subido && blank($rdU->archivo) ? ['archivo' => $subido] : []));
                }
            }
            $s->update([
                'datos' => array_merge($s->datos ?? [], [
                    'correo_rd_enviado_en' => now()->toIso8601String(),
                    'correo_rd_destinatarios' => $enviados,
                ]),
            ]);
        }

        if (! $enviados) {
            return ['error', 'No se pudo enviar el correo a los destinatarios seleccionados.'];
        }
        $texto = 'Correo con RD enviado a '.implode(', ', $enviados).'.';
        if ($fallidos) {
            $texto .= ' Falló el envío a: '.implode(', ', $fallidos).'.';

            return ['warning', $texto];
        }

        return ['success', $texto];
    }

    /** @return array{asunto: string, mensaje: string} */
    public static function sugerenciaCorreo(Solicitud $s, ?string $numeroRd = null): array
    {
        $num = MensajesRd::numero($numeroRd);
        $titulo = trim((string) ($s->titulo ?: 'su Trabajo de Investigación'));
        $asunto = 'Aprobación de Trabajo de Investigación'.($num !== '' ? " — RD N° {$num}" : '');
        $conNumero = $num !== '' ? " N.° {$num}" : '';
        $mensaje = "Por medio del presente, le comunicamos formalmente que se ha aprobado su Trabajo de Investigación titulado «{$titulo}».\n\n"
            ."Adjuntamos a este correo la Resolución Directoral{$conNumero} que formaliza dicha aprobación, para su conocimiento y fines correspondientes.";

        return ['asunto' => $asunto, 'mensaje' => $mensaje];
    }
}
