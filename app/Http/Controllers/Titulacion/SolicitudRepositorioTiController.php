<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionRepositorioTiAtendida;
use App\Services\Titulacion\AreasTitulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Bandeja de solicitudes de registro en el Repositorio Institucional Digital (cód. 19).
 * Al atender, registra la URL Handle en el seguimiento (Tesis::url_repositorio_ti) de cada integrante
 * y notifica a los tesistas en su campanita.
 */
class SolicitudRepositorioTiController extends Controller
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

        $q = Solicitud::deTipo(Solicitud::REPOSITORIO_TI)->with(['solicitante', 'seguimiento.tesis', 'atendidoPor']);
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

        $base = Solicitud::deTipo(Solicitud::REPOSITORIO_TI);

        return view('titulacion.solicitudes-repositorio-ti.index', [
            'registros' => $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-repositorio-ti.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
        ]);
    }

    public function atender(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate([
            'url_repositorio' => 'nullable|url|max:1000',
            'mensaje' => 'nullable|string|max:1500',
        ], [
            'url_repositorio.url' => 'Ingresa una URL válida para el enlace del Repositorio (https://...).',
        ], [
            'url_repositorio' => 'URL Handle del repositorio',
        ]);

        $volver = redirect()->route('titulacion.solicitudes-repositorio-ti.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::REPOSITORIO_TI || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $urlRepo = filled($data['url_repositorio'] ?? null) ? trim($data['url_repositorio']) : null;

        $solicitud->update([
            'estado' => 'atendida',
            'datos' => array_merge($solicitud->datos ?? [], array_filter([
                'url_repositorio' => $urlRepo,
            ])),
            'observacion' => filled($data['mensaje'] ?? null) ? trim($data['mensaje']) : null,
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);

        $actualizados = $this->registrarRepositorio($solicitud, $urlRepo);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Solicitud de Repositorio Institucional atendida'
            .($actualizados ? ' y registrada en el expediente de '.$actualizados.' integrante(s).' : '.'));
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = redirect()->route('titulacion.solicitudes-repositorio-ti.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::REPOSITORIO_TI || $solicitud->estado !== 'recibida') {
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

    private function registrarRepositorio(Solicitud $s, ?string $urlRepo): int
    {
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        $campo = ($s->datos['etapa'] ?? 'ti') === 'tesis' ? 'url_repositorio' : 'url_repositorio_ti';
        $n = 0;
        foreach (SeguimientoTitulacion::with('tesis')->whereIn('user_id', $ids)->get() as $seg) {
            $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
            $update = [];
            if ($urlRepo && blank($tesis->{$campo})) {
                $update[$campo] = $urlRepo;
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
        if (! config('titulacion.repositorio_ti_alumnos')) {
            return;
        }
        foreach (User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get() as $u) {
            try {
                $u->notify(new TitulacionRepositorioTiAtendida($s));
            } catch (\Throwable $e) {
                Log::warning('No se pudo avisar la respuesta de Repositorio TI', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
            }
        }
    }
}
