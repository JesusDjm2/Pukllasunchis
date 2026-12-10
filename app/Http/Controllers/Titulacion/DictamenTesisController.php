<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Mail\Titulacion\DictamenTesisMail;
use App\Mail\Titulacion\Remitente;
use App\Models\Titulacion\Participante;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use App\Notifications\TitulacionDictamenObservacionesLevantadas;
use App\Notifications\TitulacionDictamenResultado;
use App\Services\Titulacion\AreasTitulacion;
use App\Services\Titulacion\DiasHabiles;
use App\Services\Titulacion\FlujoDictamenTesis;
use App\Services\Titulacion\GrupoTitulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

class DictamenTesisController extends Controller
{
    /** Asigna el Dictaminante 2 (docente de FID) antes de enviar a revisión. */
    public function asignarD2(Request $request, User $egresado)
    {
        $data = $request->validate([
            'docente_id' => 'required|exists:users,id',
        ], ['docente_id.required' => 'Seleccione un docente de FID para Dictaminante 2.']);

        $seg = SeguimientoTitulacion::with('tesis')->where('user_id', $egresado->id)->firstOrFail();
        $docente = User::findOrFail($data['docente_id']);
        $flujo = $seg->tesis?->flujo_dictamen ?? [];

        if (($flujo['d1']['estado'] ?? null) !== 'aprobado') {
            return $this->volver($egresado->id, 'Primero debe aprobarse el Dictamen 1 (Asesor) antes de asignar el Dictaminante 2.', 'warning');
        }

        $actualD2 = $flujo['d2'] ?? [];
        $flujo['d2'] = array_merge($actualD2, [
            'estado' => $actualD2['estado'] ?? 'pendiente',
            'docente_id' => $docente->id,
            'nombre' => trim($docente->name.' '.$docente->apellidos),
            'email' => trim((string) $docente->email),
        ]);

        FlujoDictamenTesis::sincronizarGrupo($seg, $flujo);

        // Registrar también en Participante (Dictaminante 2) para mantener consistencia en el expediente.
        foreach (FlujoDictamenTesis::seguimientosGrupo($seg) as $miembro) {
            Participante::updateOrCreate(
                ['seguimiento_id' => $miembro->id, 'etapa' => 'tesis', 'funcion' => 'jurado', 'cargo' => 'Dictaminante 2'],
                ['docente_id' => $docente->id, 'asesor_externo_id' => null]
            );
        }

        return $this->volver($egresado->id, 'Dictaminante 2 asignado: '.trim($docente->name.' '.$docente->apellidos).'.');
    }

    /** Envía (o reenvía tras levantamiento de observaciones) al Dictaminante 1 o 2 con los 2 enlaces de Google. */
    public function enviar(Request $request, User $egresado)
    {
        $data = $request->validate([
            'cual' => 'required|in:d1,d2',
            'enlace_tesis' => 'required|url|max:1000',
            'formato_dictamen' => 'required|url|max:1000',
        ], [
            'enlace_tesis.required' => 'Ingrese el enlace de la Tesis en Google Drive.',
            'enlace_tesis.url' => 'El enlace de la Tesis debe ser una URL válida.',
            'formato_dictamen.required' => 'Ingrese el enlace del Formato de Dictamen en Google.',
            'formato_dictamen.url' => 'El enlace del Formato de Dictamen debe ser una URL válida.',
        ]);

        $cual = $data['cual'];
        $seg = SeguimientoTitulacion::with(['tesis', 'pti'])->where('user_id', $egresado->id)->firstOrFail();
        $flujo = $seg->tesis?->flujo_dictamen ?? [];

        if ($cual === 'd2' && ($flujo['d1']['estado'] ?? null) !== 'aprobado') {
            return $this->volver($egresado->id, 'Primero debe aprobarse el Dictamen 1 antes de enviar al Dictaminante 2.', 'warning');
        }

        $dest = $cual === 'd1'
            ? FlujoDictamenTesis::asesorParaD1($seg)
            : ($flujo['d2'] ?? null);

        if (! $dest || empty($dest['nombre'])) {
            return $this->volver($egresado->id, $cual === 'd1'
                ? 'Asigne primero un asesor al proyecto antes de enviar a Dictamen 1.'
                : 'Asigne primero un docente de FID como Dictaminante 2.', 'error');
        }
        if (empty($dest['email']) || ! filter_var($dest['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->volver($egresado->id, "El dictaminante {$dest['nombre']} no tiene un correo válido registrado.", 'error');
        }

        $anterior = $flujo[$cual] ?? [];
        $ronda = (int) ($anterior['ronda'] ?? 0) + 1;
        $fechaLimite = DiasHabiles::sumar(now(), FlujoDictamenTesis::DIAS_DICTAMINANTE);

        $tituloTesis = $seg->tesis?->titulo ?: $seg->pti?->titulo ?: 'Trabajo de Investigación / Tesis';
        $tesistas = collect([$egresado])->concat(GrupoTitulacion::companeros($seg))->unique('id')
            ->map(fn (User $u) => trim($u->apellidos.', '.$u->name))->implode('; ');
        $programa = $egresado->programa?->nombre ?: 'Educación';
        $etapaLabel = $cual === 'd1' ? 'Dictamen 1 (Asesor)' : 'Dictamen 2';

        try {
            $mailer = Remitente::mailer('investigacion');
            $mailable = new DictamenTesisMail(
                $dest['nombre'],
                $etapaLabel,
                $tituloTesis,
                $tesistas,
                $programa,
                trim($data['enlace_tesis']),
                trim($data['formato_dictamen']),
                $fechaLimite->format('d/m/Y'),
                $ronda
            );
            $mailer
                ? Mail::mailer($mailer)->to($dest['email'])->send($mailable)
                : Mail::to($dest['email'])->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo de dictamen de tesis', ['egresado' => $egresado->id, 'cual' => $cual, 'error' => $e->getMessage()]);

            return $this->volver($egresado->id, 'No se pudo enviar el correo a '.$dest['email'].': '.$e->getMessage(), 'error');
        }

        $flujo['formato_dictamen_url'] = trim($data['formato_dictamen']);
        $flujo[$cual] = array_merge($anterior, [
            'estado' => 'enviado',
            'docente_id' => $dest['docente_id'] ?? null,
            'asesor_externo_id' => $dest['asesor_externo_id'] ?? null,
            'nombre' => $dest['nombre'],
            'email' => $dest['email'],
            'formato_url' => trim($data['formato_dictamen']),
            'enviado_en' => now()->toDateString(),
            'fecha_limite_dictamen' => $fechaLimite->toDateString(),
            'ronda' => $ronda,
        ]);

        FlujoDictamenTesis::sincronizarGrupo($seg, $flujo, trim($data['enlace_tesis']));

        if ($cual === 'd1') {
            foreach (FlujoDictamenTesis::seguimientosGrupo($seg) as $miembro) {
                Participante::updateOrCreate(
                    ['seguimiento_id' => $miembro->id, 'etapa' => 'tesis', 'funcion' => 'jurado', 'cargo' => 'Dictaminante 1'],
                    ['docente_id' => $dest['docente_id'] ?? null, 'asesor_externo_id' => $dest['asesor_externo_id'] ?? null]
                );
            }
        }

        return $this->volver($egresado->id, "{$etapaLabel} enviado a {$dest['nombre']} ({$dest['email']}). Plazo hasta {$fechaLimite->format('d/m/Y')}.");
    }

    /** Registra la respuesta del Dictaminante 1 o 2 (Apto o Con observaciones). */
    public function resultado(Request $request, User $egresado)
    {
        $data = $request->validate([
            'cual' => 'required|in:d1,d2',
            'resultado' => 'required|in:aprobado,observado',
            'observacion' => 'nullable|string|max:1500',
        ]);

        $cual = $data['cual'];
        $seg = SeguimientoTitulacion::with('tesis')->where('user_id', $egresado->id)->firstOrFail();
        $flujo = $seg->tesis?->flujo_dictamen ?? [];
        $bloque = $flujo[$cual] ?? [];
        $etapaLabel = $cual === 'd1' ? 'Dictamen 1 (Asesor)' : 'Dictamen 2';

        $apto = $data['resultado'] === 'aprobado';
        $fechaLevantar = $apto ? null : DiasHabiles::sumar(now(), FlujoDictamenTesis::DIAS_ALUMNO_LEVANTAR);

        $flujo[$cual] = array_merge($bloque, [
            'estado' => $data['resultado'],
            'aprobado_en' => $apto ? now()->toDateString() : ($bloque['aprobado_en'] ?? null),
            'observado_en' => $apto ? ($bloque['observado_en'] ?? null) : now()->toDateString(),
            'fecha_limite_levantar' => $fechaLevantar?->toDateString(),
            'observacion' => filled($data['observacion'] ?? null) ? trim($data['observacion']) : null,
        ]);

        FlujoDictamenTesis::sincronizarGrupo($seg, $flujo);

        foreach (FlujoDictamenTesis::seguimientosGrupo($seg) as $miembro) {
            if ($u = User::find($miembro->user_id)) {
                try {
                    $u->notify(new TitulacionDictamenResultado(
                        $etapaLabel,
                        $data['resultado'],
                        $fechaLevantar?->format('d/m/Y'),
                        $flujo[$cual]['observacion'] ?? null
                    ));
                } catch (\Throwable $e) {
                    Log::warning('No se pudo notificar resultado de dictamen', ['user' => $u->id, 'error' => $e->getMessage()]);
                }
            }
        }

        return $this->volver(
            $egresado->id,
            $apto
                ? "{$etapaLabel} marcado como Aprobado (Apto)."
                : "{$etapaLabel} registrado con observaciones. Los tesistas tienen hasta el {$fechaLevantar->format('d/m/Y')} (4 días hábiles) para levantarlas."
        );
    }

    /** Botón simple en la intranet del alumno para notificar a Investigación que ya levantó observaciones. */
    public function levantarObservaciones(Request $request)
    {
        $user = $request->user();
        $seg = $user->seguimientoTitulacion()->with(['tesis', 'pti'])->first();
        if (! $seg || ! $seg->tesis) {
            return back()->with('error', 'No se encontró un proceso de tesis activo.');
        }

        $flujo = $seg->tesis->flujo_dictamen ?? [];
        $cual = null;
        foreach (['d1', 'd2'] as $cand) {
            if (($flujo[$cand]['estado'] ?? null) === 'observado') {
                $cual = $cand;
                break;
            }
        }

        if (! $cual) {
            return back()->with('info', 'No tienes observaciones pendientes de dictamen en este momento.');
        }

        $etapaLabel = $cual === 'd1' ? 'Dictamen 1 (Asesor)' : 'Dictamen 2';
        $flujo[$cual]['estado'] = 'levantado';
        $flujo[$cual]['levantado_en'] = now()->toDateString();

        FlujoDictamenTesis::sincronizarGrupo($seg, $flujo);

        $titulo = $seg->tesis->titulo ?: $seg->pti?->titulo ?: 'Tesis';
        try {
            Notification::send(
                AreasTitulacion::destinatarios([AreasTitulacion::INVESTIGACION]),
                new TitulacionDictamenObservacionesLevantadas($user, $etapaLabel, $titulo)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo notificar levantamiento de observaciones a Investigación', ['user' => $user->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', "Se notificó al Área de Investigación que levantaron las observaciones de {$etapaLabel}. Investigación reenviará tu tesis al dictaminante.");
    }

    private function volver(int $egresadoId, string $mensaje, string $tipo = 'success')
    {
        return redirect()
            ->route('titulacion.index', ['ver' => $egresadoId, 'tab' => 'proceso', 'paso' => 'tesis_dictaminantes'])
            ->with($tipo, $mensaje);
    }
}
