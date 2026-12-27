<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Titulacion\Concerns\ImportaFormularioGoogle;
use App\Mail\Titulacion\Remitente;
use App\Mail\Titulacion\RevisionTiAtendidaMail;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Notifications\TitulacionRevisionTiAtendida;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\ImportarSolicitudesRevisionTi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

        $q = Solicitud::deTipo(Solicitud::REVISION_TI)->with(['solicitante', 'seguimiento.pti', 'atendidoPor']);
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
     * Aviso en la campanita y correo electrónico de Investigación a cada integrante reconocido
     * para que continúen con el siguiente paso (fecha de exposición) o levanten observaciones.
     */
    private function avisarTesistas(Solicitud $s): void
    {
        $integrantes = User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get();
        $mailer = Remitente::mailer('investigacion');
        $enviados = [];

        foreach ($integrantes as $u) {
            if (config('titulacion.revision_ti_alumnos')) {
                try {
                    $u->notify(new TitulacionRevisionTiAtendida($s));
                } catch (\Throwable $e) {
                    Log::warning('No se pudo avisar el resultado de la revisión del TI', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
                }
            }

            if (filled($u->email) && ! in_array($u->email, $enviados, true)) {
                try {
                    $mailable = new RevisionTiAtendidaMail($s, $u);
                    $mailer
                        ? Mail::mailer($mailer)->to($u->email)->send($mailable)
                        : Mail::to($u->email)->send($mailable);
                    $enviados[] = $u->email;
                } catch (\Throwable $e) {
                    Log::warning('No se pudo enviar correo de resultado de revisión del TI', ['solicitud' => $s->id, 'email' => $u->email, 'error' => $e->getMessage()]);
                }
            }
        }
    }
}
