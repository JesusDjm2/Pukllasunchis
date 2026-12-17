<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionRevisionTesisAtendida;
use App\Services\Titulacion\AreasTitulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Bandeja de solicitudes de Revisión de Tesis por Docentes Dictaminantes (cód. 32).
 * La atiende el Área de Investigación: sube el Informe de Tesis apta o las observaciones del dictaminante,
 * registra enlace/título de la Tesis en el seguimiento del grupo y avisa a cada integrante.
 */
class SolicitudRevisionTesisController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => 'nullable|in:'.implode(',', array_keys(Solicitud::ESTADOS)),
            'resultado' => 'nullable|in:apto,observado',
            'dictaminante' => 'nullable|in:'.implode(',', array_keys(Solicitud::DICTAMINANTES_SOLICITADOS)),
            'anio' => 'nullable|integer|min:2000|max:2100',
            'resaltar' => 'nullable|integer',
        ]);

        $q = Solicitud::deTipo(Solicitud::REVISION_TESIS)->with(['solicitante', 'seguimiento.tesis', 'atendidoPor']);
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
            ->when($filtros['resultado'] ?? null, fn ($w, $r) => $w->where('datos->resultado', $r))
            ->when($filtros['dictaminante'] ?? null, fn ($w, $d) => $w->where('datos->dictaminante_solicitado', $d))
            ->when($filtros['anio'] ?? null, fn ($w, $a) => $w->whereYear('created_at', $a));

        $base = Solicitud::deTipo(Solicitud::REVISION_TESIS);

        return view('titulacion.solicitudes-revision-tesis.index', [
            'registros' => $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-revision-tesis.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
        ]);
    }

    public function atender(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate([
            'resultado' => 'required|in:apto,observado',
            'informe' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'mensaje' => 'nullable|string|max:1500',
        ], [
            'resultado.required' => 'Indica si la Tesis quedó apta o con observaciones.',
            'informe.mimes' => 'El informe debe ser PDF o Word (.doc, .docx).',
            'informe.max' => 'El informe no debe pesar más de 10 MB.',
        ]);

        $volver = redirect()->route('titulacion.solicitudes-revision-tesis.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::REVISION_TESIS || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $datos = $solicitud->datos ?? [];
        $datos['resultado'] = $data['resultado'];
        if ($request->hasFile('informe')) {
            $f = $request->file('informe');
            $ext = strtolower($f->getClientOriginalExtension() ?: 'pdf');
            $nombre = Str::uuid().'.'.($ext === 'jpeg' ? 'jpg' : $ext);
            $f->storeAs(Solicitud::CARPETA, $nombre, 'local');
            $datos['informe'] = 'local:'.$nombre;
        }

        $solicitud->update([
            'estado' => 'atendida',
            'datos' => $datos,
            'observacion' => filled($data['mensaje'] ?? null) ? trim($data['mensaje']) : null,
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);

        $this->actualizarTesisGrupo($solicitud);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Solicitud de revisión de Tesis atendida.');
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = redirect()->route('titulacion.solicitudes-revision-tesis.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::REVISION_TESIS || $solicitud->estado !== 'recibida') {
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

    private function actualizarTesisGrupo(Solicitud $s): void
    {
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        if (empty($ids)) {
            return;
        }
        foreach (SeguimientoTitulacion::whereIn('user_id', $ids)->get() as $seg) {
            $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
            $update = [];
            if (blank($tesis->titulo) && filled($s->titulo)) {
                $update['titulo'] = $s->titulo;
            }
            if (blank($tesis->link_tesis) && filled($s->archivo)) {
                $update['link_tesis'] = $s->archivo;
            }
            if ($update) {
                $tesis->update($update);
            }
        }
    }

    private function avisarTesistas(Solicitud $s): void
    {
        if (! config('titulacion.revision_tesis_alumnos')) {
            return;
        }
        foreach (User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get() as $u) {
            try {
                $u->notify(new TitulacionRevisionTesisAtendida($s));
            } catch (\Throwable $e) {
                Log::warning('No se pudo avisar la respuesta de revisión de Tesis', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
            }
        }
    }
}
