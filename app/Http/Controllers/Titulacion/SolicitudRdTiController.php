<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionRdTiAtendida;
use App\Services\Titulacion\AreasTitulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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

        return view('titulacion.solicitudes-rd-ti.index', [
            'registros' => $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-rd-ti.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
        ]);
    }

    public function atender(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate([
            'numero_rd' => 'nullable|string|max:100',
            'mensaje' => 'nullable|string|max:1500',
        ], [], [
            'numero_rd' => 'número de R.D.',
        ]);

        $volver = redirect()->route('titulacion.solicitudes-rd-ti.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::RD_TI || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $numeroRd = filled($data['numero_rd'] ?? null) ? trim($data['numero_rd']) : null;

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

        return $volver->with('success', 'Solicitud de R.D. de aprobación de TI atendida'
            .($actualizados ? ' y registrada en el expediente de '.$actualizados.' integrante(s).' : '.'));
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = redirect()->route('titulacion.solicitudes-rd-ti.index', ['resaltar' => $solicitud->id]);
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
}
