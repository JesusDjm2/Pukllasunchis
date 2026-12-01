<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\EgresadoIntranetController;
use App\Http\Controllers\Titulacion\TitulacionController as WebTitulacionController;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;
use App\Services\Api\PerfilEstudiante;
use App\Services\Titulacion\AvanceTitulacion;
use App\Services\Titulacion\GuiaTramites;
use App\Services\Titulacion\VigenciaPti;
use App\Support\PanelDeUsuario;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * "Mi proceso de titulación" para la app: lo mismo que la web muestra en
 * titulacion/_avance_alumno (con proceso) o titulacion/_guia_inicio (sin
 * proceso, pero ya puede iniciarlo), calculado con los mismos servicios.
 *
 * Solo lectura: cada trámite trae el estado de su última solicitud y `formulario_app`, el formulario nativo
 * de la app que lo envía (MiTitulacionSolicitudController). Qué tarjeta se muestra y cuándo es lo mismo que
 * titulacion/_avance_alumno en la web (revisión del TI, fecha de exposición, ampliación y reinicio del PTI).
 */
class TitulacionController extends Controller
{
    /** Ruta web del formulario → formulario nativo de la app (MiTitulacionSolicitudController). */
    private const FORMULARIOS_APP = [
        'mi-titulacion.solicitud-pti' => 'solicitud-pti',
        'mi-titulacion.carta' => 'carta',
        'mi-titulacion.originalidad' => 'originalidad',
        'mi-titulacion.revision-ti' => 'revision-ti',
        'mi-titulacion.fecha-exposicion' => 'fecha-exposicion',
        'mi-titulacion.ampliacion-pti' => 'ampliacion-pti',
    ];

    public function show(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $esEgresado = $user->condicion === 'Egresado';

        $seguimiento = SeguimientoTitulacion::where('user_id', $user->id)
            ->with(['pti.asesor', 'pti.asesorExterno', 'ptis', 'tesis.asesor', 'tesis.asesorExterno', 'actas', 'resoluciones', 'cartasAceptacion'])
            ->first();

        // Un egresado siempre puede iniciar; un alumno activo, según su ciclo (FID desde el IX).
        $puedeIniciar = ! $seguimiento && ($esEgresado || WebTitulacionController::puedeIniciar($user));

        $perfil = PerfilEstudiante::de($user);
        $base = [
            'es_egresado' => $esEgresado,
            'modalidad' => $perfil['modalidad'] ?? null,
            'tipo_panel' => $perfil['tipo_panel'] ?? null,
            'promocion' => $esEgresado ? EgresadoIntranetController::promocion($user) : null,
            'disponible' => (bool) $seguimiento || $puedeIniciar,
            'tiene_proceso' => (bool) $seguimiento,
            'puede_iniciar' => $puedeIniciar,
            'enlace_web' => PanelDeUsuario::url($user),
        ];

        if (! $seguimiento) {
            return response()->json(['data' => $base + [
                'estado' => null,
                'siguiente_paso' => null,
                'etapas' => $puedeIniciar ? $this->etapas($this->avanceVacio()) : [],
                'vigencia_pti' => null,
                'solicitud_pti' => $puedeIniciar ? $this->solicitudPti($user) : null,
                'carta' => null,
                'originalidad' => null,
                'revision_ti' => null,
                'fecha_exposicion' => null,
                'ampliacion_pti' => null,
                'tramites' => $puedeIniciar ? $this->tramites(GuiaTramites::bloque('pti')) : null,
            ]]);
        }

        $avance = $seguimiento->avance();
        $estadoClave = $avance->estadoClave();
        $siguiente = $avance->siguientePaso();
        $vigencia = $this->vigencia($seguimiento, $estadoClave);
        $ptiVencido = (bool) ($vigencia['vencido'] ?? false);

        return response()->json(['data' => $base + [
            'estado' => [
                'clave' => $estadoClave,
                'nombre' => $avance->estadoNombre(),
                'color' => AvanceTitulacion::badge($estadoClave),
            ],
            'siguiente_paso' => $siguiente ? [
                'clave' => $siguiente['clave'],
                'etapa' => $siguiente['etapa'],
                'etapa_titulo' => AvanceTitulacion::ETAPAS[$siguiente['etapa']] ?? null,
                'label' => $siguiente['label'],
                'falta' => $siguiente['falta'],
            ] : null,
            'etapas' => $this->etapas($avance),
            'vigencia_pti' => $vigencia,
            // Con el PTI vencido se puede (o se debe) iniciar de nuevo con un nuevo PTI, como en la web.
            'solicitud_pti' => $ptiVencido ? $this->solicitudPti($user, true) : null,
            'carta' => $this->carta($seguimiento, $avance),
            'originalidad' => $this->originalidad($avance, $seguimiento),
            'revision_ti' => $ptiVencido ? null : $this->revisionTi($avance, $user),
            'fecha_exposicion' => $ptiVencido ? null : $this->fechaExposicion($avance, $user),
            'ampliacion_pti' => $this->ampliacion($vigencia, $user),
            // Con el trámite detenido por vencimiento, la web oculta "qué hacer ahora".
            'tramites' => $ptiVencido ? null : $this->tramites(GuiaTramites::actual($avance)),
        ]]);
    }

    /** Línea de tiempo PTI → TI → Tesis con la situación de cada hito. */
    private function etapas(AvanceTitulacion $avance): array
    {
        return collect($avance->lineaDeTiempo())->map(fn ($etapa, $clave) => [
            'clave' => $clave,
            'titulo' => $etapa['titulo'],
            'estado' => $etapa['estado'],
            'resumen' => $etapa['resumen'],
            'hitos' => array_map(fn ($h) => [
                'clave' => $h['clave'],
                'label' => $h['label'],
                'situacion' => $h['situacion'],
                'fecha' => $this->fecha($h['fecha']),
                'detalle' => $h['detalle'],
                'falta' => $h['falta'],
                'enlace' => $h['enlace'] ?? null,
            ], $etapa['hitos']),
        ])->values()->all();
    }

    /** Las etapas con sus pasos, sin nada logrado (guía del que aún no inicia). */
    private function avanceVacio(): AvanceTitulacion
    {
        $vacio = new SeguimientoTitulacion();
        foreach (['ptis' => collect(), 'resoluciones' => collect(), 'actas' => collect(), 'cartasAceptacion' => collect(), 'participantes' => collect(), 'pti' => null, 'tesis' => null] as $rel => $valor) {
            $vacio->setRelation($rel, $valor);
        }

        return new AvanceTitulacion($vacio);
    }

    /** Vigencia del PTI: importa mientras falte llegar a la Tesis (mismo criterio que la web). */
    private function vigencia(SeguimientoTitulacion $seguimiento, string $estadoClave): ?array
    {
        $vigencia = new VigenciaPti($seguimiento->pti);
        if (! $vigencia->conocida() || ! in_array($estadoClave, ['pti_en_proceso', 'pti_aprobado', 'ti_aprobado', 'bachiller'], true)) {
            return null;
        }

        $extension = $seguimiento->tesis?->fecha_extension;
        $conExtension = $extension && $extension->gt($vigencia->vencimiento);
        $venceEl = $conExtension ? $extension : $vigencia->vencimiento;
        $vencido = $venceEl->copy()->endOfDay()->isPast() || $seguimiento->pti?->estado === 'vencido';
        $puedeAmpliar = $vigencia->puedeSolicitarAmpliacion();

        return [
            'vence_el' => $this->fecha($venceEl),
            'vencido' => $vencido,
            // Vencido, hay 2 días de gracia para pedir ampliación; pasados, se reinicia con un nuevo PTI.
            'puede_ampliar' => $puedeAmpliar,
            'debe_reiniciar' => $vencido && ! $puedeAmpliar,
            'limite_ampliacion' => $this->fecha($vigencia->limiteSolicitarAmpliacion()),
            'con_extension' => (bool) $conExtension,
            'meses_restantes' => $vencido ? 0 : max(0, (int) now()->startOfDay()->diffInMonths($venceEl, false)),
            'urgente' => ! $vencido && now()->startOfDay()->diffInMonths($venceEl, false) <= VigenciaPti::MESES_AVISO_URGENTE,
        ];
    }

    /**
     * Última solicitud de aprobación del PTI (primer paso del que aún no tiene proceso). Con `$reinicio` (PTI vencido)
     * la atendida era la del PTI anterior: no cuenta, se parte de una nueva (MiSolicitudPtiController@crear).
     */
    private function solicitudPti(User $user, bool $reinicio = false): array
    {
        $s = Solicitud::ptiDe($user)->first();
        if ($reinicio && $s?->estado === 'atendida') {
            $s = null;
        }

        return [
            'estado' => $s?->estado,
            'fecha' => $this->fecha($s?->created_at),
            'mensaje' => match ($s?->estado) {
                'recibida' => 'El Área de Investigación recibió tu solicitud del '.$s->created_at->format('d/m/Y').' y la está revisando.',
                'observada' => 'El Área de Investigación observó tu solicitud: corrígela y envíala de nuevo.',
                'atendida' => 'Tu solicitud fue atendida: pronto verás aquí tu proceso de titulación.',
                default => $reinicio
                    ? 'Tu PTI venció: para continuar, inicia nuevamente el proceso enviando la solicitud de aprobación de un nuevo PTI.'
                    : 'Inscribe tu Plan de Trabajo de Investigación (PTI): envía tu solicitud de aprobación con tu PTI y el comprobante de pago.',
            },
            'boton' => match ($s?->estado) {
                'recibida', 'atendida' => 'Ver mi solicitud',
                'observada' => 'Corregir y enviar',
                default => $reinicio ? 'Iniciar nuevamente el proceso' : 'Solicitar aprobación del PTI',
            },
            'url' => $this->ruta('mi-titulacion.solicitud-pti'),
            'formulario_app' => 'solicitud-pti',
        ];
    }

    /** Carta de aceptación de la IE: con el PTI aprobado (salvo que ya se dé por cumplida). */
    private function carta(SeguimientoTitulacion $seguimiento, AvanceTitulacion $avance): ?array
    {
        $ultima = $seguimiento->cartasAceptacion->first();
        if (! $avance->hitos['pti_aprobado']['logrado'] || (! $ultima && $avance->hitos['pti_carta']['logrado'])) {
            return null;
        }

        [$mensaje, $boton] = match ($ultima?->estado) {
            'emitida' => ['Tu carta para «'.Str::limit($ultima->institucion, 60).'» fue aprobada: ya continúas con el Bachiller.', 'Ver respuesta'],
            'enviada' => ['Secretaría recibió tu solicitud: te responderá en 3 días hábiles.', 'Ver mi solicitud'],
            'observada' => ['Secretaría observó tu solicitud: corrígela y envíala de nuevo.', 'Corregir y enviar'],
            default => ['Con tu PTI aprobado, solicita la carta para la Institución Educativa donde harás tu investigación.', 'Solicitar carta'],
        };

        return ['estado' => $ultima?->estado, 'mensaje' => $mensaje, 'boton' => $boton, 'url' => $this->ruta('mi-titulacion.carta'), 'formulario_app' => 'carta'];
    }

    /** Revisión de originalidad (Turnitin): solo si está encendida para alumnos, con el PTI aprobado y hasta titularse. */
    private function originalidad(AvanceTitulacion $avance, SeguimientoTitulacion $seguimiento): ?array
    {
        if (! config('titulacion.originalidad_alumnos') || ! $avance->hitos['pti_aprobado']['logrado'] || $avance->hitos['licenciado']['logrado']) {
            return null;
        }

        $ultima = Solicitud::dePersona(Solicitud::ORIGINALIDAD, $seguimiento->user)->first();
        $sim = $ultima?->similitud();
        $doc = $ultima ? (Solicitud::ETAPAS[$ultima->etapa()] ?? 'documento') : null;
        $pct = $sim !== null ? rtrim(rtrim(number_format($sim, 2), '0'), '.').' %' : null;

        [$mensaje, $boton] = match (true) {
            ! $ultima => ['Cuando termines tu TI o tu Tesis, solicita la revisión de originalidad en Turnitin (máximo '.Solicitud::SIMILITUD_MAXIMA.' % de similitud).', 'Solicitar revisión'],
            $ultima->estado === 'recibida' => ['Tu revisión de '.$doc.' está en curso: el reporte llega a más tardar el '.$ultima->fechaLimite()?->format('d/m/Y').'.', 'Ver mi solicitud'],
            $ultima->estado === 'observada' => ['Tu solicitud de revisión fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
            $sim !== null && $ultima->esApto() => ['Tu '.$doc.' tiene '.$pct.' de similitud: está apto.', 'Ver reporte'],
            $sim !== null => ['Tu '.$doc.' tiene '.$pct.' de similitud: corrígelo y solicita otra revisión.', 'Ver y solicitar otra'],
            default => ['Tu última revisión ('.$doc.') se atendió por correo. Solicita aquí la siguiente revisión.', 'Solicitar revisión'],
        };

        return ['estado' => $ultima?->estado, 'similitud' => $sim, 'mensaje' => $mensaje, 'boton' => $boton, 'url' => $this->ruta('mi-titulacion.originalidad'), 'formulario_app' => 'originalidad'];
    }

    /** Revisión del TI por asesor/a (cód. 15): con la carta aprobada y hasta tener el TI aprobado. */
    private function revisionTi(AvanceTitulacion $avance, User $user): ?array
    {
        if (! config('titulacion.revision_ti_alumnos') || ! $avance->hitos['pti_carta']['logrado'] || $avance->hitos['ti_aprobado']['logrado']) {
            return null;
        }
        $ultima = Solicitud::dePersona(Solicitud::REVISION_TI, $user)->first();

        [$tono, $mensaje, $boton] = match (true) {
            ! $ultima => ['', 'Con tu reporte de originalidad apto, solicita que tu asesor/a revise tu Trabajo de Investigación.', 'Solicitar revisión'],
            $ultima->estado === 'recibida' => ['info', 'Tu asesor/a está revisando tu TI: la respuesta llega a más tardar el '.$ultima->fechaLimite()?->format('d/m/Y').'.', 'Ver mi solicitud'],
            $ultima->estado === 'observada' => ['warn', 'Tu solicitud de revisión fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
            $ultima->resultadoTi() === 'apto' => ['ok', 'Tu Trabajo de Investigación está apto: ya puedes solicitar la fecha de exposición.', 'Ver informe'],
            $ultima->resultadoTi() === 'observado' => ['warn', 'Tu asesor/a envió observaciones: corrígelas y solicita la segunda revisión.', 'Ver y solicitar'],
            default => ['', 'Tu última revisión se atendió por correo. Solicita aquí la siguiente, si te hace falta.', 'Ver'],
        };

        return ['estado' => $ultima?->estado, 'resultado' => $ultima?->resultadoTi(), 'tono' => $tono, 'mensaje' => $mensaje, 'boton' => $boton,
            'url' => $this->ruta('mi-titulacion.revision-ti'), 'formulario_app' => 'revision-ti'];
    }

    /** Fecha de exposición del TI (cód. 55): con la carta aprobada y hasta tener la RD de aprobación del TI. */
    private function fechaExposicion(AvanceTitulacion $avance, User $user): ?array
    {
        if (! config('titulacion.fecha_exposicion_alumnos') || ! $avance->hitos['pti_carta']['logrado'] || $avance->hitos['ti_aprobado']['logrado']) {
            return null;
        }
        $ultima = Solicitud::dePersona(Solicitud::FECHA_EXPOSICION, $user)->first();
        $asignada = $ultima?->datos['fecha_exposicion'] ?? null;
        $hora = $ultima?->datos['hora_exposicion'] ?? null;

        [$tono, $mensaje, $boton] = match (true) {
            ! $ultima => ['', 'Con tu Informe de TI apto, solicita fecha y hora para la exposición pública de tu Trabajo de Investigación.', 'Solicitar fecha'],
            $ultima->estado === 'recibida' => ['info', 'Tu solicitud de fecha de exposición está en revisión: te avisaremos cuando sea programada.', 'Ver mi solicitud'],
            $ultima->estado === 'observada' => ['warn', 'Tu solicitud de fecha de exposición fue observada: corrígela y envíala de nuevo.', 'Corregir y enviar'],
            $ultima->estado === 'atendida' && $asignada => ['ok', 'Fecha de exposición asignada: '.Carbon::parse($asignada)->format('d/m/Y').($hora ? ' a las '.$hora : '').'.', 'Ver detalle'],
            default => ['ok', 'Tu solicitud de fecha de exposición fue atendida.', 'Ver detalle'],
        };

        return ['estado' => $ultima?->estado, 'fecha_asignada' => $asignada ? Carbon::parse($asignada)->toDateString() : null, 'hora' => $hora,
            'tono' => $tono, 'mensaje' => $mensaje, 'boton' => $boton,
            'url' => $this->ruta('mi-titulacion.fecha-exposicion'), 'formulario_app' => 'fecha-exposicion'];
    }

    /**
     * Ampliación del plazo del PTI: se ofrece cuando faltan 4 meses o menos, o ya venció (con 2 días de gracia).
     * Pasada la gracia solo queda verla si ya hay una solicitud en curso u observada (como en la web).
     */
    private function ampliacion(?array $vigencia, User $user): ?array
    {
        if (! $vigencia || (! $vigencia['urgente'] && ! $vigencia['vencido'])) {
            return null;
        }
        $ultima = Solicitud::dePersona(Solicitud::AMPLIACION_PTI, $user)->first();
        $limite = $vigencia['limite_ampliacion'] ? Carbon::parse($vigencia['limite_ampliacion'])->format('d/m/Y') : null;

        [$tono, $mensaje] = match (true) {
            $ultima?->estado === 'recibida' => ['info', 'Solicitud de prórroga enviada: en revisión por Secretaría General.'],
            $ultima?->estado === 'observada' => ['warn', 'Tu solicitud fue observada: corrígela para continuar.'],
            $vigencia['debe_reiniciar'] => ['mal', 'Plazo de ampliación caducado (venció el '.$limite.'): debes iniciar el proceso desde cero con un nuevo PTI.'],
            $vigencia['vencido'] => ['mal', 'Plazo vencido: puedes tramitar tu ampliación hasta el '.$limite.' (2 días de tolerancia) o iniciar un nuevo PTI.'],
            default => ['warn', 'Próximo a vencer: puedes solicitar tu ampliación de plazo (Cód. 11 · S/ 50.00).'],
        };
        $boton = match ($ultima?->estado) {
            'recibida' => 'Ver mi solicitud (en revisión)',
            'observada' => 'Corregir y enviar',
            'atendida' => 'Ver ampliación otorgada',
            default => 'Solicitar ampliación de plazo',
        };
        $puedeAbrir = ! $vigencia['debe_reiniciar'] || in_array($ultima?->estado, ['observada', 'recibida'], true);

        return ['estado' => $ultima?->estado, 'tono' => $tono, 'mensaje' => $mensaje, 'boton' => $puedeAbrir ? $boton : null,
            'url' => $this->ruta('mi-titulacion.ampliacion-pti'), 'formulario_app' => $puedeAbrir ? 'ampliacion-pti' : null];
    }

    /** "Qué hacer ahora": trámites del tramo en curso, con pago, pasos, formulario y descargas. */
    private function tramites(?array $bloque): ?array
    {
        if (! $bloque) {
            return null;
        }

        return [
            'clave' => $bloque['clave'],
            'titulo' => $bloque['titulo'],
            'items' => collect($bloque['tramites'])->map(fn ($t, $clave) => [
                'clave' => $clave,
                'titulo' => $t['titulo'] ?? '',
                'opcional' => $t['opcional'] ?? null,
                'pago' => isset($t['pago']) ? ['monto' => $t['pago'][0], 'codigo' => $t['pago'][1], 'concepto' => $t['pago'][2]] : null,
                'pasos' => $t['pasos'] ?? [],
                'formulario' => isset($t['formulario']) ? [
                    'texto' => $t['formulario'][0],
                    'url' => $this->ruta($t['formulario'][1]),
                    // Formularios del sistema que la app tiene en nativo (los de Google se abren en el navegador).
                    'formulario_app' => self::FORMULARIOS_APP[$t['formulario'][1]] ?? null,
                ] : null,
                'descargas' => array_map(fn ($d) => ['texto' => $d[0], 'url' => asset($d[1])], $t['descargas'] ?? []),
                'adjuntar' => $t['adjuntar'] ?? [],
                'resultado' => $t['resultado'] ?? null,
                'plazo' => $t['plazo'] ?? null,
                'nota' => $t['nota'] ?? null,
            ])->values()->all(),
            'contactos' => array_map(fn ($c) => ['nombre' => $c[0], 'telefono' => $c[1]], config('titulacion.contactos', [])),
        ];
    }

    /** Nombre de ruta → URL absoluta; una URL externa se deja tal cual. */
    private function ruta(string $nombreOUrl): string
    {
        return Route::has($nombreOUrl) ? route($nombreOUrl) : $nombreOUrl;
    }

    private function fecha($f): ?string
    {
        return $f instanceof CarbonInterface ? $f->toDateString() : null;
    }
}
