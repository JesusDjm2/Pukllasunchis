<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Titulacion\Concerns\ImportaFormularioGoogle;
use App\Mail\Titulacion\CorreoJuradoMail;
use App\Mail\Titulacion\Remitente;
use App\Models\Docente;
use App\Models\Titulacion\Asesor;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionRevisionTiAtendida;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\ImportarSolicitudesRevisionTi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Bandeja de solicitudes de revisión del Trabajo de Investigación por el asesor/a (cód. 15). La atiende el Área de
 * Investigación con el resultado del asesor:
 *  - Apto: sube el Informe de TI apto (PDF). Queda también como «Informe ITI del asesor» en el PTI de cada
 *    integrante que aún no lo tenía, así el proceso avanza a la fecha de exposición.
 *  - Con observaciones: sube las observaciones del asesor; el grupo corrige y envía una «segunda revisión».
 * «Observar» es otra cosa: devolver la solicitud porque algo de ella está mal (comprobante, archivo…), para que la
 * corrijan y la envíen de nuevo. Las del formulario de Google se importan (super-admin).
 */
class SolicitudRevisionTiController extends Controller
{
    use ImportaFormularioGoogle;

    protected function importador(): string
    {
        return ImportarSolicitudesRevisionTi::class;
    }

    protected function importacion(): array
    {
        return [
            'kicker' => 'Investigación · Revisión del TI por asesor/a',
            'titulo' => 'Revisión del TI por asesor/a',
            'sub' => 'Las solicitudes de revisión del Trabajo de Investigación hechas con el formulario de Google (pestaña «Revisión TI») se registran con su fecha original. El informe del asesor se enviaba por correo, así que no está en el Excel: quedan <strong>atendidas fuera del sistema</strong> si la persona ya tiene su informe ITI o avanzó a un paso posterior, o si tienen más de '.ImportarSolicitudesRevisionTi::DIAS_ANTIGUA.' días; las recientes quedan <strong>por atender</strong>.',
            'bandeja' => 'titulacion.solicitudes-revision-ti.index',
            'ruta' => 'titulacion.solicitudes-revision-ti.importar',
            'estados' => ['atendida' => 'Atendidas fuera del sistema', 'recibida' => 'Quedan por atender'],
        ];
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => 'nullable|in:'.implode(',', array_keys(Solicitud::ESTADOS)),
            'resultado' => 'nullable|in:apto,observado,fuera',
            'revision' => 'nullable|in:'.implode(',', array_keys(Solicitud::REVISIONES)),
            'origen' => 'nullable|in:'.implode(',', array_keys(Solicitud::ORIGENES)),
            'anio' => 'nullable|integer|min:2000|max:2100',
            'resaltar' => 'nullable|integer',
        ]);

        $q = Solicitud::deTipo(Solicitud::REVISION_TI)->with([
            'solicitante',
            'seguimiento.pti.asesor',
            'seguimiento.pti.asesorExterno',
            'seguimiento.participantes.docente',
            'seguimiento.participantes.asesorExterno',
            'atendidoPor',
        ]);
        if (filled($filtros['q'] ?? null)) {
            $t = '%'.trim($filtros['q']).'%';
            $q->where(fn ($w) => $w->where('titulo', 'like', $t)->orWhere('correo', 'like', $t)->orWhere('celulares', 'like', $t)
                ->orWhere('integrantes', 'like', $t)
                ->orWhereHas('solicitante', fn ($s) => $s->where('dni', 'like', $t)->orWhere('apellidos', 'like', $t)->orWhere('name', 'like', $t))
                ->orWhereHas('seguimiento', fn ($s) => $s->where('numero_expediente', 'like', $t)));
        }
        $q->when($filtros['estado'] ?? null, fn ($w, $e) => $w->where('estado', $e))
            ->when($filtros['revision'] ?? null, fn ($w, $r) => $w->where('datos->revision', $r))
            ->when($filtros['origen'] ?? null, fn ($w, $o) => $w->where('origen', $o))
            ->when($filtros['anio'] ?? null, fn ($w, $a) => $w->whereYear('created_at', $a))
            ->when($filtros['resultado'] ?? null, fn ($w, $r) => $r === 'fuera'
                ? $w->where('estado', 'atendida')->whereNull('datos->resultado')
                : $w->where('datos->resultado', $r));

        $base = Solicitud::deTipo(Solicitud::REVISION_TI);

        return view('titulacion.solicitudes-revision-ti.index', [
            'registros' => $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-revision-ti.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
            'docentesCorreo' => Docente::orderBy('apellidos')->orderBy('nombres')->get(['id', 'nombres', 'apellidos', 'email']),
            'asesoresCorreo' => Asesor::activos()->orderBy('apellidos')->orderBy('nombres')->get(['id', 'nombres', 'apellidos', 'email']),
        ]);
    }

    /** Resultado del asesor: Apto (Informe de TI apto) o con observaciones. Se avisa a los tesistas. */
    public function atender(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate([
            'resultado' => 'required|in:'.implode(',', array_keys(Solicitud::RESULTADOS_TI)),
            'informe' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'asesor' => 'nullable|string|max:200',
            'mensaje' => 'nullable|string|max:1500',
        ], [
            'informe.required' => 'Adjunte el informe del asesor/a (el Informe de TI apto o las observaciones).',
            'informe.mimes' => 'El informe debe ser PDF o Word.',
            'informe.max' => 'El informe no debe pesar más de 10 MB.',
        ], ['resultado' => 'resultado de la revisión', 'asesor' => 'asesor/a que revisó']);
        $volver = redirect()->route('titulacion.solicitudes-revision-ti.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::REVISION_TI || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $ext = strtolower($request->file('informe')->getClientOriginalExtension() ?: 'pdf');
        $nombre = Str::uuid().'.'.$ext;
        $request->file('informe')->storeAs(Solicitud::CARPETA, $nombre, 'local');
        $apto = $data['resultado'] === 'apto';
        $solicitud->update([
            'estado' => 'atendida',
            'datos' => array_merge($solicitud->datos ?? [], array_filter([
                'resultado' => $data['resultado'],
                'informe' => 'local:'.$nombre,
                'asesor' => filled($data['asesor'] ?? null) ? trim($data['asesor']) : null,
            ])),
            'observacion' => filled($data['mensaje'] ?? null) ? trim($data['mensaje']) : null,
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);

        $iti = $apto ? $this->registrarInformeIti($solicitud) : 0;
        $this->avisarTesistas($solicitud);

        return $volver->with('success', $apto
            ? 'Informe de TI apto registrado.'.($iti ? ' Quedó como «Informe ITI del asesor» de '.$iti.' integrante(s): el proceso pasa a la fecha de exposición.' : ' Los integrantes ya tenían su informe ITI registrado: no se cambió.')
            : 'Observaciones del asesor/a registradas: el grupo debe corregir y enviar una segunda revisión.');
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = redirect()->route('titulacion.solicitudes-revision-ti.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::REVISION_TI || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }
        $solicitud->update(['estado' => 'observada', 'observacion' => trim($data['observacion']), 'atendido_por' => $request->user()->id, 'atendido_en' => now()]);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Solicitud observada: el grupo verá la observación en su intranet y podrá corregirla y enviarla de nuevo.');
    }

    /** Investigación envía un correo a los dictaminantes/revisores con el formato de informe y los adjuntos del TI. */
    public function correoDictaminantes(Request $request, Solicitud $solicitud)
    {
        $volver = redirect()->route('titulacion.solicitudes-revision-ti.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::REVISION_TI) {
            return $volver->with('error', 'Solicitud no válida.');
        }

        $data = $request->validate([
            'destinatarios' => 'nullable|array',
            'destinatarios.*' => 'string|max:60',
            'correo_manual' => 'nullable|email|max:150',
            'asunto' => 'required|string|max:200',
            'mensaje' => 'required|string|max:5000',
            'formato_informe' => 'nullable|file|mimes:doc,docx,pdf|max:10240',
            'adjuntar_ti' => 'nullable|boolean',
        ], [
            'asunto.required' => 'Escriba el asunto del correo.',
            'mensaje.required' => 'Escriba el mensaje para los dictaminantes.',
            'formato_informe.mimes' => 'El formato de informe debe ser Word (.doc, .docx) o PDF.',
            'formato_informe.max' => 'El formato de informe no debe pesar más de 10 MB.',
        ]);

        $lista = [];
        foreach ($data['destinatarios'] ?? [] as $clave) {
            if (preg_match('/^(docente|asesor):(\d+)$/', $clave, $m)) {
                $modelo = $m[1] === 'docente' ? Docente::find((int) $m[2]) : Asesor::find((int) $m[2]);
                if ($modelo) {
                    $nombre = trim(($modelo->apellidos ?? '').' '.($modelo->nombres ?? ($modelo->nombre ?? '')));
                    $correo = filled($modelo->email) && filter_var($modelo->email, FILTER_VALIDATE_EMAIL) ? trim($modelo->email) : null;
                    $lista[] = ['nombre' => $nombre ?: 'Dictaminante', 'correo' => $correo];
                }
            }
        }
        if (filled($data['correo_manual'] ?? null)) {
            $lista[] = ['nombre' => 'Dictaminante', 'correo' => trim($data['correo_manual'])];
        }
        if (empty($lista)) {
            return $volver->with('error', 'Seleccione al menos un dictaminante o ingrese un correo destinatario.');
        }

        $adjuntos = [];
        if ($request->hasFile('formato_informe')) {
            $f = $request->file('formato_informe');
            $adjuntos[] = [
                'path' => $f->getRealPath(),
                'name' => $f->getClientOriginalName(),
                'mime' => $f->getMimeType(),
            ];
        }
        if ($request->boolean('adjuntar_ti')) {
            foreach (['archivo' => 'Trabajo_Investigacion', 'originalidad' => 'Reporte_Originalidad', 'reporte_ia' => 'Reporte_IA'] as $campo => $prefijo) {
                foreach (Solicitud::locales($solicitud->valorArchivo($campo)) as $idx => $nombreArchivo) {
                    $ruta = Storage::disk('local')->path(Solicitud::CARPETA.'/'.$nombreArchivo);
                    if (is_file($ruta)) {
                        $ext = pathinfo($nombreArchivo, PATHINFO_EXTENSION) ?: 'pdf';
                        $adjuntos[] = ['path' => $ruta, 'name' => $prefijo.($idx > 0 ? '_'.($idx + 1) : '').'.'.$ext];
                    }
                }
            }
        }

        [$enviados, $fallidos] = [[], []];
        foreach (collect($lista)->unique(fn ($d) => mb_strtolower($d['correo'] ?? $d['nombre'])) as $d) {
            if (! $d['correo']) {
                $fallidos[] = $d['nombre'].' (sin correo registrado)';
                continue;
            }
            try {
                Mail::mailer(Remitente::mailer('investigacion'))
                    ->to($d['correo'])
                    ->send(new CorreoJuradoMail($data['asunto'], $data['mensaje'], $d['nombre'], $adjuntos));
                $enviados[] = $d['nombre'].' <'.$d['correo'].'>';
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar correo a dictaminantes en revisión del TI', ['solicitud' => $solicitud->id, 'correo' => $d['correo'], 'error' => $e->getMessage()]);
                $fallidos[] = $d['nombre'].' (error al enviar)';
            }
        }

        if ($enviados) {
            $datos = $solicitud->datos ?? [];
            $historial = $datos['correos_dictaminantes'] ?? [];
            $historial[] = [
                'fecha' => now()->format('d/m/Y H:i'),
                'destinatarios' => $enviados,
                'asunto' => $data['asunto'],
                'por' => $request->user()->name,
            ];
            $datos['correos_dictaminantes'] = $historial;
            $solicitud->update(['datos' => $datos]);
        }

        $msg = $enviados ? 'Correo enviado a: '.implode(', ', $enviados).'.' : 'No se envió ningún correo.';
        if ($fallidos) {
            $msg .= ' Sin enviar: '.implode('; ', $fallidos).'.';
        }

        return $volver->with($enviados ? 'success' : 'error', $msg);
    }

    /**
     * El Informe de TI apto es el «Informe ITI del asesor» del proceso: se registra en el PTI de cada integrante
     * reconocido que todavía no tenga uno (no se pisa uno ya registrado). El enlace abre el archivo de la solicitud,
     * que pueden ver el personal de titulación y los integrantes. Devuelve en cuántos PTI se registró.
     */
    private function registrarInformeIti(Solicitud $s): int
    {
        $enlace = route('mi-titulacion.solicitud-pti.archivo', [$s->id, 'informe', 0]);
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        $n = 0;
        foreach (SeguimientoTitulacion::with('pti')->whereIn('user_id', $ids)->get() as $seg) {
            if ($seg->pti && blank($seg->pti->link_iti)) {
                $seg->pti->update(['link_iti' => $enlace, 'fecha_iti' => now()->toDateString()]);
                $n++;
            }
        }

        return $n;
    }

    /**
     * Aviso en la campanita de cada integrante reconocido (sin correo), solo con el formulario abierto en la intranet
     * (config titulacion.revision_ti_alumnos): si no, el aviso llevaría a una página que el alumno aún no usa.
     */
    private function avisarTesistas(Solicitud $s): void
    {
        if (! config('titulacion.revision_ti_alumnos')) {
            return;
        }
        foreach (User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get() as $u) {
            try {
                $u->notify(new TitulacionRevisionTiAtendida($s));
            } catch (\Throwable $e) {
                Log::warning('No se pudo avisar el resultado de la revisión del TI', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
            }
        }
    }
}
