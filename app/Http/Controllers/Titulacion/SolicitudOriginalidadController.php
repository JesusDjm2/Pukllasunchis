<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Titulacion\Concerns\ImportaFormularioGoogle;
use App\Mail\Titulacion\OriginalidadAtendidaMail;
use App\Mail\Titulacion\Remitente;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionOriginalidadAtendida;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\ImportarSolicitudesOriginalidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Bandeja de solicitudes de revisión de originalidad (Turnitin), del TI o de la Tesis. La atiende el Área de
 * Investigación: sube el reporte de Turnitin (PDF) con el % de similitud (apto hasta Solicitud::SIMILITUD_MAXIMA)
 * y el resultado llega a los tesistas (campanita e intranet). También se puede observar. Por ahora la mayoría
 * llega del formulario de Google: se importa (super-admin).
 */
class SolicitudOriginalidadController extends Controller
{
    use ImportaFormularioGoogle;

    protected function importador(): string
    {
        return ImportarSolicitudesOriginalidad::class;
    }

    protected function importacion(): array
    {
        return [
            'kicker' => 'Investigación · Revisión de originalidad',
            'titulo' => 'Revisión de originalidad',
            'sub' => 'Las solicitudes de revisión de originalidad (Turnitin) del TI y de la Tesis hechas con el formulario de Google se registran con su fecha original. El reporte se enviaba por correo, así que no está en el Excel: quedan <strong>atendidas fuera del sistema</strong> si la persona ya avanzó a un paso posterior o tienen más de '.ImportarSolicitudesOriginalidad::DIAS_ANTIGUA.' días; las recientes quedan <strong>por atender</strong>.',
            'bandeja' => 'titulacion.solicitudes-originalidad.index',
            'ruta' => 'titulacion.solicitudes-originalidad.importar',
            'estados' => ['atendida' => 'Atendidas fuera del sistema', 'recibida' => 'Quedan por atender'],
        ];
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => 'nullable|in:'.implode(',', array_keys(Solicitud::ESTADOS)),
            'etapa' => 'nullable|in:'.implode(',', array_keys(Solicitud::ETAPAS)),
            'resultado' => 'nullable|in:apto,no_apto,sin_reporte',
            'origen' => 'nullable|in:'.implode(',', array_keys(Solicitud::ORIGENES)),
            'anio' => 'nullable|integer|min:2000|max:2100',
            'resaltar' => 'nullable|integer',
        ]);

        $q = Solicitud::deTipo(Solicitud::ORIGINALIDAD)->with(['solicitante', 'seguimiento', 'atendidoPor']);
        if (filled($filtros['q'] ?? null)) {
            $t = '%'.trim($filtros['q']).'%';
            $q->where(fn ($w) => $w->where('titulo', 'like', $t)->orWhere('correo', 'like', $t)->orWhere('celulares', 'like', $t)
                ->orWhere('integrantes', 'like', $t)
                ->orWhereHas('solicitante', fn ($s) => $s->where('dni', 'like', $t)->orWhere('apellidos', 'like', $t)->orWhere('name', 'like', $t))
                ->orWhereHas('seguimiento', fn ($s) => $s->where('numero_expediente', 'like', $t)));
        }
        $q->when($filtros['estado'] ?? null, fn ($w, $e) => $w->where('estado', $e))
            ->when($filtros['etapa'] ?? null, fn ($w, $e) => $w->where('datos->etapa', $e))
            ->when($filtros['origen'] ?? null, fn ($w, $o) => $w->where('origen', $o))
            ->when($filtros['anio'] ?? null, fn ($w, $a) => $w->whereYear('created_at', $a))
            ->when($filtros['resultado'] ?? null, fn ($w, $r) => match ($r) {
                'apto' => $w->whereNotNull('datos->similitud')->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(datos, '$.similitud')) AS DECIMAL(5,2)) <= ?", [Solicitud::SIMILITUD_MAXIMA]),
                'no_apto' => $w->whereNotNull('datos->similitud')->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(datos, '$.similitud')) AS DECIMAL(5,2)) > ?", [Solicitud::SIMILITUD_MAXIMA]),
                default => $w->where('estado', 'atendida')->whereNull('datos->similitud'),
            });

        $base = Solicitud::deTipo(Solicitud::ORIGINALIDAD);
        $registros = $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();
        $userIds = $registros->getCollection()
            ->flatMap(fn (Solicitud $s) => array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]))
            ->unique()
            ->values();
        $usuarios = $userIds->isNotEmpty()
            ? User::whereIn('id', $userIds)->get(['id', 'name', 'apellidos', 'email'])->keyBy('id')
            : collect();

        $intentosPorSolicitud = [];
        $correosPorSolicitud = [];
        foreach ($registros as $r) {
            $intentosPorSolicitud[$r->id] = self::numeroIntento($r);
            $ids = array_unique(array_filter([$r->solicitante_id, ...$r->idsIntegrantes()]));
            $dests = [];
            foreach ($ids as $uid) {
                if ($u = $usuarios->get($uid)) {
                    $dests[] = [
                        'nombre' => trim($u->apellidos.', '.$u->name),
                        'email' => filter_var($u->email, FILTER_VALIDATE_EMAIL) ? $u->email : null,
                    ];
                }
            }
            $correosPorSolicitud[$r->id] = $dests;
        }

        return view('titulacion.solicitudes-originalidad.index', [
            'registros' => $registros,
            'intentosPorSolicitud' => $intentosPorSolicitud,
            'correosPorSolicitud' => $correosPorSolicitud,
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-originalidad.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
        ]);
    }

    /** Calcula qué número de revisión es esta solicitud (1.ª, 2.ª, 3.ª...) para ese tesista y etapa. */
    public static function numeroIntento(Solicitud $s): int
    {
        $etapa = $s->etapa() ?: 'ti';
        $q = Solicitud::deTipo(Solicitud::ORIGINALIDAD)
            ->where('estado', '!=', 'observada')
            ->where('id', '<=', $s->id);

        if ($s->solicitante_id) {
            $q->where(fn ($w) => $w->where('solicitante_id', $s->solicitante_id)->orWhereJsonContains('integrantes', ['user_id' => $s->solicitante_id]));
        } elseif ($s->seguimiento_id) {
            $q->where('seguimiento_id', $s->seguimiento_id);
        } else {
            return 1;
        }

        $mismaEtapa = $q->get(['id', 'datos'])->filter(fn ($otra) => ($otra->etapa() ?: 'ti') === $etapa)->count();

        return max(1, $mismaEtapa);
    }

    /** Titulación sube el reporte de originalidad y el reporte de IA: la solicitud queda atendida y se envía correo. */
    public function atender(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate([
            'similitud' => 'required|numeric|min:0|max:100',
            'similitud_ia' => 'required|numeric|min:0|max:100',
            'ia_menos_de' => 'nullable|boolean',
            'reporte' => 'required|file|mimes:pdf|max:10240',
            'reporte_ia' => 'required|file|mimes:pdf|max:10240',
            'mensaje' => 'nullable|string|max:2000',
        ], [
            'reporte.required' => 'Adjunte el reporte de originalidad en PDF.',
            'reporte.mimes' => 'El reporte de originalidad debe ser PDF.',
            'reporte_ia.required' => 'Adjunte el reporte de escritura con IA en PDF.',
            'reporte_ia.mimes' => 'El reporte de IA debe ser PDF.',
        ], ['similitud' => '% de originalidad', 'similitud_ia' => '% de escritura con IA']);
        $volver = redirect()->route('titulacion.solicitudes-originalidad.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::ORIGINALIDAD || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $nombreOrig = Str::uuid().'.pdf';
        $request->file('reporte')->storeAs(Solicitud::CARPETA, $nombreOrig, 'local');
        $nombreIa = Str::uuid().'.pdf';
        $request->file('reporte_ia')->storeAs(Solicitud::CARPETA, $nombreIa, 'local');

        $solicitud->update([
            'estado' => 'atendida',
            'datos' => array_merge($solicitud->datos ?? [], [
                'similitud' => round((float) $data['similitud'], 2),
                'similitud_ia' => round((float) $data['similitud_ia'], 2),
                'ia_menos_de' => $request->boolean('ia_menos_de'),
                'reporte' => 'local:'.$nombreOrig,
                'reporte_ia' => 'local:'.$nombreIa,
            ]),
            'observacion' => filled($data['mensaje'] ?? null) ? trim($data['mensaje']) : null,
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);

        if ($solicitud->etapa() === 'tesis') {
            $this->actualizarPasoOriginalidadTesis($solicitud);
        }

        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Reportes enviados: '.$solicitud->similitud().' % originalidad · '.$solicitud->similitudIa().' % IA ('
            .($solicitud->esApto() ? 'apto' : 'no apto: debe corregir y solicitar otra revisión').').');
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = redirect()->route('titulacion.solicitudes-originalidad.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::ORIGINALIDAD || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }
        $solicitud->update(['estado' => 'observada', 'observacion' => trim($data['observacion']), 'atendido_por' => $request->user()->id, 'atendido_en' => now()]);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Solicitud observada: los tesistas verán la observación en su intranet y podrán corregirla y enviarla de nuevo.');
    }

    /**
     * En Licenciatura (Tesis), aprobar Turnitin (≤ 20%) completa automáticamente el Paso 1
     * («Revisión de originalidad»); si no es apto, queda pendiente para repetir el proceso.
     */
    private function actualizarPasoOriginalidadTesis(Solicitud $s): void
    {
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        $apto = (bool) $s->esApto();
        $enlaceDrive = filled($s->datos['enlace_drive'] ?? null) ? trim($s->datos['enlace_drive']) : null;

        foreach (SeguimientoTitulacion::with('tesis')->whereIn('user_id', $ids)->get() as $seg) {
            $tesis = $seg->tesis;
            if ($apto) {
                $datos = array_filter([
                    'link_tesis' => $enlaceDrive ?: $tesis?->link_tesis,
                    'link_tesis_estado' => 'aprobado',
                    'link_tesis_aprobado_en' => $tesis?->link_tesis_aprobado_en ?? now(),
                ]);
                Tesis::updateOrCreate(['seguimiento_id' => $seg->id], $datos);
            } elseif ($tesis && $tesis->link_tesis_estado !== 'aprobado') {
                $tesis->update(['link_tesis_estado' => 'observado']);
            }
        }
    }

    /**
     * Aviso en la campanita y por correo electrónico (con el reporte Turnitin PDF adjunto)
     * a cada integrante reconocido.
     */
    private function avisarTesistas(Solicitud $s): void
    {
        $integrantes = User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get();
        $mailer = Remitente::mailer('titulacion');
        $enviados = [];

        foreach ($integrantes as $u) {
            if (config('titulacion.originalidad_alumnos')) {
                try {
                    $u->notify(new TitulacionOriginalidadAtendida($s));
                } catch (\Throwable $e) {
                    Log::warning('No se pudo avisar el resultado de originalidad', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
                }
            }

            if (filled($u->email) && ! in_array($u->email, $enviados, true)) {
                try {
                    $mailable = new OriginalidadAtendidaMail($s, $u);
                    $mailer
                        ? Mail::mailer($mailer)->to($u->email)->send($mailable)
                        : Mail::to($u->email)->send($mailable);
                    $enviados[] = $u->email;
                } catch (\Throwable $e) {
                    Log::warning('No se pudo enviar correo de resultado de originalidad', ['solicitud' => $s->id, 'email' => $u->email, 'error' => $e->getMessage()]);
                }
            }
        }
    }
}
