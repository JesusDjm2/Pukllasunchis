<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Titulacion\Concerns\ImportaFormularioGoogle;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionFechaExposicionAtendida;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\ImportarSolicitudesFechaExposicion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Bandeja de solicitudes de asignación de fecha de exposición pública del TI (cód. 55).
 * Al atender, registra la fecha de exposición en el seguimiento (Tesis) de cada integrante
 * y notifica a los tesistas en su campanita.
 */
class SolicitudFechaExposicionController extends Controller
{
    use ImportaFormularioGoogle;

    protected function importador(): string
    {
        return ImportarSolicitudesFechaExposicion::class;
    }

    protected function importacion(): array
    {
        return [
            'kicker' => 'Titulación · Fecha de exposición de TI',
            'titulo' => 'Fecha de exposición de TI',
            'sub' => 'Las solicitudes de exposición del Trabajo de Investigación hechas con el formulario de Google (pestaña «Solicitud de Exposición de TI», cód. 55) se registran con su fecha original. Quedan <strong>atendidas fuera del sistema</strong> si el grupo ya tiene fecha de exposición registrada o avanzó a un paso posterior, o si tienen más de '.ImportarSolicitudesFechaExposicion::DIAS_ANTIGUA.' días; las recientes quedan <strong>por atender</strong>.',
            'bandeja' => 'titulacion.solicitudes-fecha-exposicion.index',
            'ruta' => 'titulacion.solicitudes-fecha-exposicion.importar',
            'estados' => ['atendida' => 'Atendidas fuera del sistema', 'recibida' => 'Quedan por atender'],
        ];
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => 'nullable|in:'.implode(',', array_keys(Solicitud::ESTADOS)),
            'idioma' => 'nullable|in:'.implode(',', array_keys(Solicitud::IDIOMAS_SUSTENTACION)),
            'origen' => 'nullable|in:'.implode(',', array_keys(Solicitud::ORIGENES)),
            'anio' => 'nullable|integer|min:2000|max:2100',
            'resaltar' => 'nullable|integer',
        ]);

        $q = Solicitud::deTipo(Solicitud::FECHA_EXPOSICION)->with(['solicitante', 'seguimiento.tesis', 'atendidoPor']);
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
            ->when($filtros['idioma'] ?? null, fn ($w, $i) => $w->where('datos->idioma', $i))
            ->when($filtros['origen'] ?? null, fn ($w, $o) => $w->where('origen', $o))
            ->when($filtros['anio'] ?? null, fn ($w, $a) => $w->whereYear('created_at', $a));

        $base = Solicitud::deTipo(Solicitud::FECHA_EXPOSICION);

        return view('titulacion.solicitudes-fecha-exposicion.index', [
            'registros' => $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-fecha-exposicion.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
        ]);
    }

    public function atender(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate([
            'fecha_exposicion' => 'required|date',
            'hora_exposicion' => 'nullable|string|max:20',
            'mensaje' => 'nullable|string|max:1500',
        ], [
            'fecha_exposicion.required' => 'Indique la fecha asignada para la exposición.',
        ], [
            'fecha_exposicion' => 'fecha de exposición',
            'hora_exposicion' => 'hora de exposición',
        ]);

        $volver = redirect()->route('titulacion.solicitudes-fecha-exposicion.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::FECHA_EXPOSICION || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $solicitud->update([
            'estado' => 'atendida',
            'datos' => array_merge($solicitud->datos ?? [], array_filter([
                'fecha_exposicion' => $data['fecha_exposicion'],
                'hora_exposicion' => filled($data['hora_exposicion'] ?? null) ? trim($data['hora_exposicion']) : null,
            ])),
            'observacion' => filled($data['mensaje'] ?? null) ? trim($data['mensaje']) : null,
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);

        $actualizados = $this->registrarFechaExposicion($solicitud, $data['fecha_exposicion']);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Fecha de exposición asignada'
            .($actualizados ? ' y registrada en el expediente de '.$actualizados.' integrante(s).' : '.'));
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = redirect()->route('titulacion.solicitudes-fecha-exposicion.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::FECHA_EXPOSICION || $solicitud->estado !== 'recibida') {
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

    private function registrarFechaExposicion(Solicitud $s, string $fecha): int
    {
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        $n = 0;
        foreach (SeguimientoTitulacion::with('tesis')->whereIn('user_id', $ids)->get() as $seg) {
            $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
            $update = ['fecha_exposicion' => $fecha];
            if (blank($tesis->titulo) && filled($s->titulo)) {
                $update['titulo'] = $s->titulo;
            }
            if (blank($tesis->link_ti) && filled($s->datos['link_ti'] ?? null)) {
                $update['link_ti'] = $s->datos['link_ti'];
            }
            $tesis->update($update);
            $n++;
        }

        return $n;
    }

    private function avisarTesistas(Solicitud $s): void
    {
        if (! config('titulacion.fecha_exposicion_alumnos')) {
            return;
        }
        foreach (User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get() as $u) {
            try {
                $u->notify(new TitulacionFechaExposicionAtendida($s));
            } catch (\Throwable $e) {
                Log::warning('No se pudo avisar la respuesta de fecha de exposición', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
            }
        }
    }
}
