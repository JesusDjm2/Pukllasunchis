<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Mail\Titulacion\FechaSustentacionAtendidaMail;
use App\Mail\Titulacion\Remitente;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionFechaSustentacionAtendida;
use App\Services\Titulacion\AreasTitulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Bandeja de solicitudes de asignación de fecha y hora de sustentación de Tesis (cód. 21).
 * Al atender, registra `fecha_sustentacion` en el seguimiento (Tesis) de cada integrante
 * y notifica a los tesistas en su campanita.
 */
class SolicitudFechaSustentacionController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => 'nullable|in:'.implode(',', array_keys(Solicitud::ESTADOS)),
            'anio' => 'nullable|integer|min:2000|max:2100',
            'resaltar' => 'nullable|integer',
        ]);

        $q = Solicitud::deTipo(Solicitud::FECHA_SUSTENTACION)->with(['solicitante', 'seguimiento.tesis', 'atendidoPor']);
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
            ->when($filtros['anio'] ?? null, fn ($w, $a) => $w->whereYear('created_at', $a));

        $base = Solicitud::deTipo(Solicitud::FECHA_SUSTENTACION);

        return view('titulacion.solicitudes-fecha-sustentacion.index', [
            'registros' => $q->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'conteo' => (clone $base)->selectRaw('estado, COUNT(*) total')->groupBy('estado')->pluck('total', 'estado'),
            'anios' => (clone $base)->selectRaw('DISTINCT YEAR(created_at) a')->orderByDesc('a')->pluck('a'),
            'filtros' => $filtros,
            'resaltar' => isset($filtros['resaltar']) ? (int) $filtros['resaltar'] : null,
            'puedeAtender' => AreasTitulacion::puedeRuta('titulacion.solicitudes-fecha-sustentacion.atender'),
            'puedeEditar' => AreasTitulacion::puedeRuta('titulacion.solicitudes.editar'),
        ]);
    }

    public function atender(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate([
            'fecha_sustentacion' => 'required|date',
            'hora_sustentacion' => 'nullable|string|max:20',
            'carta_respuesta' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'mensaje' => 'nullable|string|max:1500',
        ], [
            'fecha_sustentacion.required' => 'Indique la fecha asignada para la sustentación.',
            'carta_respuesta.mimes' => 'La carta de respuesta debe ser PDF o Word (.doc, .docx).',
            'carta_respuesta.max' => 'La carta de respuesta no debe pesar más de 10 MB.',
        ], [
            'fecha_sustentacion' => 'fecha de sustentación',
            'hora_sustentacion' => 'hora de sustentación',
        ]);

        $volver = redirect()->route('titulacion.solicitudes-fecha-sustentacion.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::FECHA_SUSTENTACION || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $cartaPath = null;
        if ($request->hasFile('carta_respuesta')) {
            $ext = strtolower($request->file('carta_respuesta')->getClientOriginalExtension() ?: 'pdf');
            $nombre = Str::uuid().'.'.$ext;
            $request->file('carta_respuesta')->storeAs(Solicitud::CARPETA, $nombre, 'local');
            $cartaPath = 'local:'.$nombre;
        }

        $solicitud->update([
            'estado' => 'atendida',
            'datos' => array_merge($solicitud->datos ?? [], array_filter([
                'fecha_sustentacion' => $data['fecha_sustentacion'],
                'hora_sustentacion' => filled($data['hora_sustentacion'] ?? null) ? trim($data['hora_sustentacion']) : null,
                'carta_respuesta' => $cartaPath,
            ])),
            'observacion' => filled($data['mensaje'] ?? null) ? trim($data['mensaje']) : null,
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);

        $actualizados = $this->registrarFechaSustentacion($solicitud, $data['fecha_sustentacion']);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Fecha de sustentación asignada'
            .($actualizados ? ' y registrada en el expediente de '.$actualizados.' integrante(s).' : '.'));
    }

    public function observar(Request $request, Solicitud $solicitud)
    {
        $data = $request->validate(['observacion' => 'required|string|min:5|max:1500'], [], ['observacion' => 'observación']);
        $volver = redirect()->route('titulacion.solicitudes-fecha-sustentacion.index', ['resaltar' => $solicitud->id]);
        if ($solicitud->tipo !== Solicitud::FECHA_SUSTENTACION || $solicitud->estado !== 'recibida') {
            return $volver->with('error', 'Esta solicitud ya fue atendida.');
        }

        $solicitud->update([
            'estado' => 'observada',
            'observacion' => trim($data['observacion']),
            'atendido_por' => $request->user()->id,
            'atendido_en' => now(),
        ]);
        $this->avisarTesistas($solicitud);

        return $volver->with('success', 'Solicitud observada: el grupo verá la observación en su intranet y podrá corregirla y enviarla de nuevo.');
    }

    private function registrarFechaSustentacion(Solicitud $s, string $fecha): int
    {
        $ids = array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()]));
        if (empty($ids)) {
            return 0;
        }
        $n = 0;
        foreach (SeguimientoTitulacion::whereIn('user_id', $ids)->get() as $seg) {
            Tesis::updateOrCreate(['seguimiento_id' => $seg->id], ['fecha_sustentacion' => $fecha]);
            $n++;
        }

        return $n;
    }

    private function avisarTesistas(Solicitud $s): void
    {
        $integrantes = User::whereIn('id', array_unique(array_filter([$s->solicitante_id, ...$s->idsIntegrantes()])))->get();
        $mailer = Remitente::mailer('investigacion');
        $enviados = [];

        foreach ($integrantes as $u) {
            try {
                $u->notify(new TitulacionFechaSustentacionAtendida($s));
            } catch (\Throwable $e) {
                Log::warning('No se pudo avisar la asignación de fecha de sustentación', ['solicitud' => $s->id, 'user' => $u->id, 'error' => $e->getMessage()]);
            }

            if (filled($u->email) && ! in_array($u->email, $enviados, true)) {
                try {
                    $mailable = new FechaSustentacionAtendidaMail($s, $u);
                    $mailer
                        ? Mail::mailer($mailer)->to($u->email)->send($mailable)
                        : Mail::to($u->email)->send($mailable);
                    $enviados[] = $u->email;
                } catch (\Throwable $e) {
                    Log::warning('No se pudo enviar correo de fecha de sustentación', ['solicitud' => $s->id, 'email' => $u->email, 'error' => $e->getMessage()]);
                }
            }
        }
    }
}
