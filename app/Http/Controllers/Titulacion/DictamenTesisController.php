<?php

namespace App\Http\Controllers\Titulacion;

use App\Http\Controllers\Controller;
use App\Mail\Titulacion\Dictamen1AprobadoAlumnoMail;
use App\Mail\Titulacion\DictamenObservadoAlumnoMail;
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
    /** Asigna Dictaminante 2 (exclusivo Área de Investigación) tras aprobar Dictamen 1. */
    public function asignarD2(Request $request, User $egresado)
    {
        $docenteId = (int) $request->input('docente_id');
        if ($docenteId <= 0) {
            return $this->volver($egresado->id, 'Seleccione un docente de FID para Dictaminante 2.', 'error');
        }

        $principal = User::find($docenteId);
        if (! $principal) {
            return $this->volver($egresado->id, 'El docente seleccionado no es válido.', 'error');
        }

        $seg = SeguimientoTitulacion::with('tesis')->where('user_id', $egresado->id)->firstOrFail();
        $flujo = $seg->tesis?->flujo_dictamen ?? [];

        if (($flujo['d1']['estado'] ?? null) !== 'aprobado') {
            return $this->volver($egresado->id, 'Primero debe aprobarse el Dictamen 1 (Asesor) antes de asignar el Dictaminante 2.', 'warning');
        }

        $actualD2 = $flujo['d2'] ?? [];
        if (($actualD2['estado'] ?? null) === 'aprobado' && (int) ($actualD2['docente_id'] ?? 0) !== $principal->id) {
            return $this->volver($egresado->id, 'El Dictamen 2 ya fue aprobado: no se puede cambiar al Dictaminante 2.', 'warning');
        }
        // Si cambia el Dictaminante 2, su dictamen empieza de cero (el anterior ya no cuenta).
        if ((int) ($actualD2['docente_id'] ?? 0) !== $principal->id) {
            $actualD2 = [];
        }
        $flujo['d2'] = array_merge($actualD2, [
            'estado' => $actualD2['estado'] ?? 'pendiente',
            'docente_id' => $principal->id,
            'nombre' => trim($principal->name.' '.$principal->apellidos),
            'email' => trim((string) $principal->email),
        ]);

        FlujoDictamenTesis::sincronizarGrupo($seg, $flujo);

        // Registrar Dictaminante 2 en Participante (sin tocar Dictaminante 1 ni los adicionales de Secretaría).
        foreach (FlujoDictamenTesis::seguimientosGrupo($seg) as $miembro) {
            Participante::updateOrCreate(
                ['seguimiento_id' => $miembro->id, 'etapa' => 'tesis', 'funcion' => 'jurado', 'cargo' => 'Dictaminante 2'],
                ['docente_id' => $principal->id, 'asesor_externo_id' => null]
            );
        }

        return $this->volver($egresado->id, 'Dictaminante 2 asignado por el Área de Investigación: '.$flujo['d2']['nombre'].'.');
    }

    /** Asigna dictaminantes adicionales de FID para la RD de fecha de sustentación (exclusivo Secretaría). */
    public function asignarExtras(Request $request, User $egresado)
    {
        $ids = collect((array) $request->input('docentes_ids', []))
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values();

        $docentes = $ids->isNotEmpty() ? User::whereIn('id', $ids)->get()->keyBy('id') : collect();
        if ($docentes->count() !== $ids->count()) {
            return $this->volver($egresado->id, 'Alguno de los docentes seleccionados no es válido.', 'error');
        }

        $seg = SeguimientoTitulacion::with('tesis')->where('user_id', $egresado->id)->firstOrFail();
        $flujo = $seg->tesis?->flujo_dictamen ?? [];

        if (($flujo['d1']['estado'] ?? null) !== 'aprobado') {
            return $this->volver($egresado->id, 'Primero debe aprobarse el Dictamen 1 (Asesor).', 'warning');
        }

        $extras = $ids->map(function ($id) use ($docentes) {
            $u = $docentes->get($id);

            return [
                'docente_id' => $u->id,
                'nombre' => trim($u->name.' '.$u->apellidos),
                'email' => trim((string) $u->email),
            ];
        })->all();
        $flujo['dictaminantes_extra'] = $extras;

        FlujoDictamenTesis::sincronizarGrupo($seg, $flujo);

        foreach (FlujoDictamenTesis::seguimientosGrupo($seg) as $miembro) {
            Participante::where('seguimiento_id', $miembro->id)
                ->where('etapa', 'tesis')
                ->where('funcion', 'jurado')
                ->where('cargo', 'like', 'Dictaminante _%')
                ->whereNotIn('cargo', ['Dictaminante 1', 'Dictaminante 2'])
                ->delete();

            foreach ($ids as $idx => $docId) {
                Participante::create([
                    'seguimiento_id' => $miembro->id,
                    'etapa' => 'tesis',
                    'funcion' => 'jurado',
                    'cargo' => 'Dictaminante '.($idx + 3),
                    'docente_id' => $docId,
                ]);
            }
        }

        $nombres = $ids->map(fn ($id) => trim($docentes->get($id)->name.' '.$docentes->get($id)->apellidos))->implode(', ');

        return $this->volver(
            $egresado->id,
            $nombres !== ''
                ? 'Dictaminantes adicionales guardados por Secretaría (para RD): '.$nombres.'.'
                : 'Se quitaron los dictaminantes adicionales.'
        );
    }

    /** Envía (o reenvía tras levantamiento de observaciones) al Dictaminante 1 o 2 con los 2 enlaces de Google. */
    public function enviar(Request $request, User $egresado)
    {
        $data = $request->validate([
            'cual' => 'required|in:d1,d2',
            'enlace_tesis' => 'required|url|max:1000',
            'formato_dictamen' => 'nullable|url|max:1000',
        ], [
            'enlace_tesis.required' => 'Ingrese el enlace de la Tesis en Google Drive.',
            'enlace_tesis.url' => 'El enlace de la Tesis debe ser una URL válida.',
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
        $diasPlazo = $cual === 'd2' ? FlujoDictamenTesis::DIAS_DICTAMINANTE_2 : FlujoDictamenTesis::DIAS_DICTAMINANTE;
        $fechaLimite = DiasHabiles::sumar(now(), $diasPlazo);

        $tituloTesis = $seg->tesis?->titulo ?: $seg->pti?->titulo ?: 'Trabajo de Investigación / Tesis';
        $tesistas = collect([$egresado])->concat(GrupoTitulacion::companeros($seg))->unique('id')
            ->map(fn (User $u) => trim($u->apellidos.', '.$u->name))->implode('; ');
        $programa = $egresado->programa?->nombre ?: 'Educación';
        $etapaLabel = $cual === 'd1' ? 'Dictamen 1 (Asesor)' : 'Dictamen 2';
        $asesorNombre = $flujo['d1']['nombre'] ?? FlujoDictamenTesis::asesorParaD1($seg)['nombre'] ?? null;

        try {
            $mailer = Remitente::mailer('investigacion');
            $mailable = new DictamenTesisMail(
                $dest['nombre'],
                $etapaLabel,
                $tituloTesis,
                $tesistas,
                $programa,
                trim($data['enlace_tesis']),
                filled($data['formato_dictamen'] ?? null) ? trim($data['formato_dictamen']) : null,
                $fechaLimite->format('d/m/Y'),
                $ronda,
                $cual === 'd2',
                $asesorNombre
            );
            $mailer
                ? Mail::mailer($mailer)->to($dest['email'])->send($mailable)
                : Mail::to($dest['email'])->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo de dictamen de tesis', ['egresado' => $egresado->id, 'cual' => $cual, 'error' => $e->getMessage()]);

            return $this->volver($egresado->id, 'No se pudo enviar el correo a '.$dest['email'].': '.$e->getMessage(), 'error');
        }

        $formatoUrl = filled($data['formato_dictamen'] ?? null) ? trim($data['formato_dictamen']) : null;
        if ($formatoUrl) {
            $flujo['formato_dictamen_url'] = $formatoUrl;
        }
        $flujo[$cual] = array_merge($anterior, [
            'estado' => 'enviado',
            'docente_id' => $dest['docente_id'] ?? null,
            'asesor_externo_id' => $dest['asesor_externo_id'] ?? null,
            'nombre' => $dest['nombre'],
            'email' => $dest['email'],
            'formato_url' => $formatoUrl,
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

    /** Registra la respuesta del Dictaminante 1 o 2 (Apto, Con observaciones o Pendiente), con adjunto opcional. */
    public function resultado(Request $request, User $egresado)
    {
        $data = $request->validate([
            'cual' => 'required|in:d1,d2',
            'resultado' => 'required|in:aprobado,observado,pendiente',
            'observacion' => 'nullable|string|max:1500',
            'informe_observaciones' => 'nullable|file|mimes:doc,docx,pdf|max:20480',
        ], [
            'informe_observaciones.mimes' => 'El informe adjunto debe ser un archivo Word (.doc, .docx) o PDF.',
            'informe_observaciones.max' => 'El informe adjunto no puede superar los 20 MB.',
        ]);

        $cual = $data['cual'];
        $seg = SeguimientoTitulacion::with(['tesis', 'pti'])->where('user_id', $egresado->id)->firstOrFail();
        $flujo = $seg->tesis?->flujo_dictamen ?? [];
        $bloque = $flujo[$cual] ?? [];
        $etapaLabel = $cual === 'd1' ? 'Dictamen 1 (Asesor)' : 'Dictamen 2';

        $apto = $data['resultado'] === 'aprobado';
        $pendiente = $data['resultado'] === 'pendiente';
        $fechaLevantar = ($apto || $pendiente) ? null : DiasHabiles::sumar(now(), FlujoDictamenTesis::DIAS_ALUMNO_LEVANTAR);

        $asesorD1 = FlujoDictamenTesis::asesorParaD1($seg);
        if ($cual === 'd1' && empty($bloque['nombre']) && $asesorD1) {
            $bloque['docente_id'] = $asesorD1['docente_id'] ?? null;
            $bloque['asesor_externo_id'] = $asesorD1['asesor_externo_id'] ?? null;
            $bloque['nombre'] = $asesorD1['nombre'];
            $bloque['email'] = $asesorD1['email'];
        }

        $flujo[$cual] = array_merge($bloque, [
            'estado' => $data['resultado'],
            'aprobado_en' => $apto ? now()->toDateString() : ($pendiente ? null : ($bloque['aprobado_en'] ?? null)),
            'observado_en' => ($apto || $pendiente) ? ($pendiente ? null : ($bloque['observado_en'] ?? null)) : now()->toDateString(),
            'fecha_limite_levantar' => $fechaLevantar?->toDateString(),
            'observacion' => filled($data['observacion'] ?? null) ? trim($data['observacion']) : ($pendiente ? null : ($bloque['observacion'] ?? null)),
        ]);

        FlujoDictamenTesis::sincronizarGrupo($seg, $flujo);

        if ($cual === 'd1' && $asesorD1) {
            foreach (FlujoDictamenTesis::seguimientosGrupo($seg) as $miembro) {
                Participante::updateOrCreate(
                    ['seguimiento_id' => $miembro->id, 'etapa' => 'tesis', 'funcion' => 'jurado', 'cargo' => 'Dictaminante 1'],
                    ['docente_id' => $asesorD1['docente_id'] ?? null, 'asesor_externo_id' => $asesorD1['asesor_externo_id'] ?? null]
                );
            }
        }

        // Si se subió archivo (PDF/Word) del dictamen, guardarlo en Documentos del grupo.
        $archivoObs = $request->hasFile('informe_observaciones') ? $request->file('informe_observaciones') : null;
        $adjuntoRuta = $archivoObs?->getRealPath() ?: null;
        $adjuntoNombre = $archivoObs?->getClientOriginalName() ?: null;
        $adjuntoMime = $archivoObs?->getMimeType() ?: null;

        if ($archivoObs && strtolower((string) $archivoObs->getClientOriginalExtension()) === 'pdf') {
            $urlDoc = \App\Services\Titulacion\ArchivosRd::guardarSubido($archivoObs);
            $descDoc = $etapaLabel.' — '.($apto ? 'Aprobado (Apto)' : ($pendiente ? 'Pendiente' : 'Con observaciones'));
            foreach (FlujoDictamenTesis::seguimientosGrupo($seg) as $miembro) {
                $miembro->documentos()->create([
                    'tipo' => 'Dictamen',
                    'url' => $urlDoc,
                    'descripcion' => $descDoc,
                ]);
            }
        }

        if ($pendiente) {
            return $this->volver($egresado->id, "{$etapaLabel} marcado como Pendiente.");
        }

        $enviadosCorreo = 0;
        $enviadosObsCorreo = 0;
        $asesorNombre = $flujo['d1']['nombre'] ?? $asesorD1['nombre'] ?? 'su asesor(a)';
        $dictaminanteNombre = $cual === 'd1' ? $asesorNombre : ($flujo['d2']['nombre'] ?? 'Dictaminante 2');
        $tituloTesis = (string) ($seg->tesis?->titulo ?: $seg->pti?->titulo ?: 'Tesis');
        $enlaceTesis = $seg->tesis?->link_tesis ?: null;
        $mailer = (($cual === 'd1' && $apto) || ! $apto) ? Remitente::mailer('investigacion') : null;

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

                if ($cual === 'd1' && $apto && filled($u->email) && filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $mailable = new Dictamen1AprobadoAlumnoMail($asesorNombre, $tituloTesis);
                        $mailer
                            ? Mail::mailer($mailer)->to($u->email)->send($mailable)
                            : Mail::to($u->email)->send($mailable);
                        $enviadosCorreo++;
                    } catch (\Throwable $e) {
                        Log::warning('No se pudo enviar correo de Dictamen 1 aprobado al estudiante', ['user' => $u->id, 'error' => $e->getMessage()]);
                    }
                } elseif (! $apto && filled($u->email) && filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $mailable = new DictamenObservadoAlumnoMail(
                            $etapaLabel,
                            $dictaminanteNombre,
                            $tituloTesis,
                            $enlaceTesis,
                            $fechaLevantar->format('d/m/Y'),
                            $flujo[$cual]['observacion'] ?? null,
                            $adjuntoRuta,
                            $adjuntoNombre,
                            $adjuntoMime
                        );
                        $mailer
                            ? Mail::mailer($mailer)->to($u->email)->send($mailable)
                            : Mail::to($u->email)->send($mailable);
                        $enviadosObsCorreo++;
                    } catch (\Throwable $e) {
                        Log::warning('No se pudo enviar correo de observaciones de dictamen al estudiante', ['user' => $u->id, 'error' => $e->getMessage()]);
                    }
                }
            }
        }

        $msgApto = "{$etapaLabel} marcado como Aprobado (Apto)."
            .($cual === 'd1' && $enviadosCorreo > 0 ? " Se envió el correo de notificación a {$enviadosCorreo} bachiller(es)." : '');
        $msgObs = "{$etapaLabel} registrado con observaciones. Los tesistas tienen hasta el {$fechaLevantar->format('d/m/Y')} (4 días hábiles) para levantarlas."
            .($enviadosObsCorreo > 0 ? " Se envió el correo con observaciones".($adjuntoNombre ? " y el informe adjunto ({$adjuntoNombre})" : '')." a {$enviadosObsCorreo} bachiller(es)." : '');

        return $this->volver(
            $egresado->id,
            $apto ? $msgApto : $msgObs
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
