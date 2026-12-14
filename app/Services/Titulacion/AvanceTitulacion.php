<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\SeguimientoTitulacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Avance real del proceso de titulación, calculado SOLO a partir de los datos
 * registrados (nunca de un select manual). Reglas de la institución:
 *  - Toda RD (resolución) equivale a aprobación de esa etapa.
 *  - Los grados (Bachiller y Licenciado) cuentan desde su inscripción en SUNEDU.
 *  - FID y PPD siguen el mismo camino: PTI → TI (Bachiller) → Tesis (Licenciatura).
 *
 * Una RD se reconoce tanto en su campo propio (pti.rd_pti, tesis.rd_ti,
 * tesis.rd_tesis) como en la lista de Resoluciones, porque el importador y el
 * panel las cargan por ambos lados.
 *
 * Espera $seguimiento con pti, tesis, actas y resoluciones cargados (si no,
 * Eloquent los carga solos, con una consulta por relación).
 */
class AvanceTitulacion
{
    /**
     * Estados (clave => nombre visible), en orden. La clave es la que se guarda
     * en estados_titulacion.clave; el estado de cada seguimiento es el hito
     * "de estado" más alto alcanzado.
     */
    public const ESTADOS = [
        'sin_pti' => 'Sin PTI',
        'pti_en_proceso' => 'PTI en proceso',
        'pti_aprobado' => 'PTI aprobado',
        'ti_aprobado' => 'TI aprobado',
        'bachiller' => 'Bachiller',
        'tesis_aprobada' => 'Tesis aprobada',
        'licenciado' => 'Licenciado',
    ];

    /** Color (badge de Bootstrap) de cada estado; los grados resaltan. */
    public static function badge(?string $estadoClave): string
    {
        return match ($estadoClave) {
            'licenciado' => 'success',
            'bachiller' => 'info',
            'pti_aprobado', 'ti_aprobado', 'tesis_aprobada' => 'primary',
            'pti_en_proceso' => 'warning',
            default => 'secondary',
        };
    }

    /** Hito que define cada estado (los demás hitos son intermedios, solo informativos). */
    private const HITO_DE_ESTADO = [
        'licenciado' => 'licenciado',
        'tesis_aprobada' => 'tesis_aprobada',
        'bachiller' => 'bachiller',
        'ti_aprobado' => 'ti_aprobado',
        'pti_aprobado' => 'pti_aprobado',
        'pti_en_proceso' => 'pti_inscrito',
    ];

    /** @var array<string, array{clave:string, etapa:string, label:string, logrado:bool, fecha:?Carbon, detalle:?string, falta:string, enlace:?string}> */
    public readonly array $hitos;

    public function __construct(public readonly SeguimientoTitulacion $seguimiento)
    {
        // Los hitos de la etapa PTI miran el último PTI de Bachiller: si vence
        // sin TI se registra otro y el proceso vuelve a empezar; un PTI de
        // Licenciatura (vence después del TI) no borra lo ya logrado.
        $ptis = $seguimiento->relationLoaded('ptis') ? $seguimiento->ptis : collect(array_filter([$seguimiento->pti]));
        $ptisBachiller = $ptis->where('etapa', '!=', 'licenciatura');
        $pti = $ptisBachiller->sortBy('numero')->last() ?? $seguimiento->pti;
        $tesis = $seguimiento->tesis;
        // Si hay varias RD del tipo, primero la que tiene su PDF enlazado.
        $rd = fn (string $tipo) => $seguimiento->resoluciones
            ->where('tipo', $tipo)
            ->sortByDesc(fn ($r) => filled($r->archivo))
            ->first(fn ($r) => filled($r->numero_rd));
        $acta = fn (string $tipo) => $seguimiento->actas->firstWhere('tipo', $tipo);

        $rdPti = $rd('PTI');
        if ($ptisBachiller->count() > 1) {
            // Con un PTI nuevo, las RD de PTI anteriores ya no lo aprueban:
            // solo vale la que coincide con la RD de este PTI (para su PDF).
            $rdPti = filled($pti?->rd_pti)
                ? $seguimiento->resoluciones->where('tipo', 'PTI')->first(fn ($r) => trim((string) $r->numero_rd) === trim($pti->rd_pti))
                : null;
        }
        $rdTi = $rd('Exposicion');
        $rdTesis = $rd('Tesis');
        $actaExpo = $acta('expo');
        $actaTesis = $acta('tesis');
        $cartaEmitida = $seguimiento->cartasAceptacion->firstWhere('estado', 'emitida');
        // Quien ya entró al TI antes de que existiera el trámite (asesor del TI, enlace, exposición, RD…)
        // no queda trabado por la carta: se da por cumplida.
        $yaEnTi = filled($tesis?->link_ti) || $tesis?->fecha_exposicion || $actaExpo || filled($tesis?->rd_ti) || $rdTi
            || filled($tesis?->url_repositorio_ti) || $tesis?->fecha_bachiller_sunedu || filled($tesis?->bachiller_sunedu)
            || $tesis?->fecha_sustentacion || $actaTesis || filled($tesis?->rd_tesis) || $rdTesis || filled($pti?->link_iti)
            || $seguimiento->participantes->contains(fn ($p) => $p->etapa === 'ti');

        $esProcan = (bool) $seguimiento->es_procan;

        $hitos = [
            $this->hito('pti_inscrito', 'pti', 'PTI inscrito',
                // Un vencimiento registrado ("FV julio 2026") también prueba que el PTI se inscribió.
                $esProcan || (bool) ($pti && ($pti->fecha_pti || $pti->fecha_vencimiento || filled($pti->titulo) || filled($pti->rd_pti))),
                $pti?->fecha_pti, $esProcan && ! $pti ? 'Exonerado (PROCAN)' : null,
                'Inscribir el Plan de Trabajo de Investigación (PTI).'),
            $this->hito('pti_aprobado', 'pti', 'PTI aprobado (RD)',
                $esProcan || filled($pti?->rd_pti) || $rdPti,
                $rdPti?->fecha, $pti?->rd_pti ?: $rdPti?->numero_rd ?: ($esProcan ? 'Exonerado (PROCAN)' : null),
                'Obtener la RD que aprueba el PTI.'),
            // Carta de aceptación de la IE (desde el 05/11): la solicita el estudiante (Recibida) e Investigación
            // envía la respuesta de aprobación. Cierra la etapa PTI: sin ella no se entra al TI · Bachiller.
            $this->hito('pti_carta', 'pti', 'Carta de presentación para la Institución Educativa',
                $esProcan || $cartaEmitida || $yaEnTi,
                $cartaEmitida?->atendido_en,
                $cartaEmitida ? Str::limit($cartaEmitida->institucion, 60) : ($esProcan ? 'Exonerado (PROCAN)' : ($yaEnTi ? 'Antes del trámite en el sistema' : null)),
                'Solicitar la carta de presentación para la Institución Educativa donde harás tu investigación.'),
            // Enlace del TI que el estudiante comparte y el asesor aprueba (desde el 29/10). Un
            // enlace sin estado de un TI que ya tiene su RD se da por aprobado (registros anteriores).
            $this->hito('ti_enlace', 'ti', 'Enlace del TI aprobado por el asesor',
                $esProcan || $tesis?->estadoEnlace('ti') === 'aprobado' || ($tesis?->estadoEnlace('ti') && (filled($tesis?->rd_ti) || $rdTi)),
                $tesis?->link_ti_aprobado_en, $esProcan ? 'Exonerado (PROCAN)' : null,
                'Enviar el enlace del TI y que el asesor lo apruebe.'),
            $this->hito('ti_expuesto', 'ti', 'TI expuesto',
                $esProcan || (bool) ($tesis?->fecha_exposicion || $actaExpo),
                $tesis?->fecha_exposicion ?? $actaExpo?->fecha, $actaExpo?->numero_acta ? 'Acta '.$actaExpo->numero_acta : ($esProcan ? 'Exonerado (PROCAN)' : null),
                'Exponer el Trabajo de Investigación (TI).'),
            $this->hito('ti_aprobado', 'ti', 'TI aprobado (RD)',
                $esProcan || filled($tesis?->rd_ti) || $rdTi,
                $rdTi?->fecha, $tesis?->rd_ti ?: $rdTi?->numero_rd ?: ($esProcan ? 'Exonerado (PROCAN)' : null),
                'Obtener la RD que aprueba el TI.'),
            // Desde el 19/10: el TI aprobado se sube al Repositorio Institucional antes de
            // inscribir el Bachiller en SUNEDU.
            $this->hito('ti_repositorio', 'ti', 'TI en Repositorio Institucional',
                $esProcan || filled($tesis?->url_repositorio_ti),
                null, $esProcan ? 'Exonerado (PROCAN)' : null,
                'Subir el TI al Repositorio Institucional y registrar su enlace.'),
            $this->hito('bachiller', 'ti', 'Bachiller (SUNEDU)',
                $esProcan || (bool) ($tesis?->fecha_bachiller_sunedu || filled($tesis?->bachiller_sunedu)),
                $tesis?->fecha_bachiller_sunedu, $tesis?->bachiller_sunedu ?: ($esProcan ? 'Bachiller externo (PROCAN)' : null),
                'Inscribir el grado de Bachiller en SUNEDU.'),
            $this->hito('tesis_sustentada', 'tesis', 'Tesis sustentada',
                (bool) ($tesis?->fecha_sustentacion || $actaTesis),
                $tesis?->fecha_sustentacion ?? $actaTesis?->fecha, $actaTesis?->numero_acta ? 'Acta '.$actaTesis->numero_acta : null,
                'Sustentar la Tesis.'),
            $this->hito('tesis_enlace', 'tesis', 'Revisión de originalidad (Turnitin)',
                $tesis?->estadoEnlace('tesis') === 'aprobado' || ($tesis?->estadoEnlace('tesis') && (filled($tesis?->rd_tesis) || $rdTesis)),
                $tesis?->link_tesis_aprobado_en, null,
                'Solicitar la revisión de originalidad (Turnitin) de la Tesis y obtener resultado apto (≤ 20%).'),
            // Desde el 30/10 el estudiante paga el trámite de aprobación de sustentación antes de la
            // RD. Una Tesis que ya tiene su RD lo tuvo (registros anteriores).
            $this->hito('tesis_tramite', 'tesis', 'Trámite de aprobación de sustentación pagado',
                (bool) $tesis?->tramite_sust_pagado_en || filled($tesis?->rd_tesis) || $rdTesis,
                $tesis?->tramite_sust_pagado_en, $tesis?->tramite_sust_recibo ? 'Recibo '.$tesis->tramite_sust_recibo : null,
                'Pagar el trámite de aprobación de sustentación.'),
            $this->hito('tesis_aprobada', 'tesis', 'Tesis aprobada (RD)',
                filled($tesis?->rd_tesis) || $rdTesis,
                $rdTesis?->fecha, $tesis?->rd_tesis ?: $rdTesis?->numero_rd,
                'Obtener la RD que aprueba la Tesis.'),
            $this->hito('licenciado', 'tesis', 'Licenciado (SUNEDU)',
                (bool) ($tesis?->fecha_titulo_sunedu || filled($tesis?->titulo_sunedu)),
                $tesis?->fecha_titulo_sunedu, $tesis?->titulo_sunedu,
                'Inscribir el título de Licenciado en SUNEDU.'),
        ];

        // Enlace al PDF de la RD (titulacion_resoluciones.archivo), si se tiene.
        $enlaces = ['pti_carta' => $cartaEmitida?->carta ? route('mi-titulacion.carta.archivo', [$cartaEmitida->id, 'carta']) : null, 'pti_aprobado' => $rdPti?->archivo, 'ti_aprobado' => $rdTi?->archivo, 'ti_repositorio' => $tesis?->url_repositorio_ti, 'tesis_aprobada' => $rdTesis?->archivo];

        $this->hitos = collect($hitos)
            ->map(fn ($h) => $h + ['enlace' => filled($enlaces[$h['clave']] ?? null) ? $enlaces[$h['clave']] : null])
            ->keyBy('clave')->all();
    }

    private function hito(string $clave, string $etapa, string $label, $logrado, $fecha, ?string $detalle, string $falta): array
    {
        return [
            'clave' => $clave,
            'etapa' => $etapa,
            'label' => $label,
            'logrado' => (bool) $logrado,
            'fecha' => $fecha instanceof Carbon ? $fecha : null,
            'detalle' => filled($detalle) ? trim($detalle) : null,
            'falta' => $falta,
        ];
    }

    /** Clave del estado actual (ver ESTADOS). */
    public function estadoClave(): string
    {
        foreach (self::HITO_DE_ESTADO as $estado => $hito) {
            if ($this->hitos[$hito]['logrado']) {
                return $estado;
            }
        }

        return 'sin_pti';
    }

    public function estadoNombre(): string
    {
        return self::ESTADOS[$this->estadoClave()];
    }

    /**
     * Estado de cada etapa para el indicador PTI → TI → Tesis:
     * 'completo' (llegó a su RD / grado), 'en_proceso' (tiene algún hito o es la
     * siguiente por hacer) o 'pendiente'.
     */
    public function etapas(): array
    {
        $cierre = ['pti' => 'pti_carta', 'ti' => 'bachiller', 'tesis' => 'licenciado'];
        $resultado = [];
        $anteriorCompleta = true;

        $tiYaAprobado = (bool) ($this->hitos['ti_aprobado']['logrado'] || $this->hitos['bachiller']['logrado'] || $this->hitos['licenciado']['logrado']);
        $ptiVencido = ! $tiYaAprobado && (bool) $this->seguimiento->pti?->estaVencido();

        foreach ($cierre as $etapa => $hitoCierre) {
            $hitosEtapa = collect($this->hitos)->where('etapa', $etapa);
            $estado = match (true) {
                $etapa === 'pti' && $ptiVencido => 'vencido',
                $this->hitos[$hitoCierre]['logrado'] => 'completo',
                $etapa === 'ti' && $ptiVencido => 'bloqueado',
                $hitosEtapa->contains('logrado', true) || $anteriorCompleta => 'en_proceso',
                default => 'pendiente',
            };
            $ultimo = $hitosEtapa->where('logrado', true)->last();
            $resumen = match (true) {
                $etapa === 'pti' && $ptiVencido => 'Vencido ('.($this->seguimiento->pti->fecha_vencimiento ? $this->seguimiento->pti->fecha_vencimiento->format('d/m/Y') : 'plazo cumplido').')',
                $etapa === 'ti' && $ptiVencido => 'Pausado por PTI vencido',
                $estado === 'completo' => $this->hitos[$hitoCierre]['label'],
                default => ($ultimo['label'] ?? ($estado === 'en_proceso' ? 'Por iniciar' : null)),
            };
            $resultado[$etapa] = [
                'estado' => $estado,
                'hitos' => $hitosEtapa->values()->all(),
                // Resumen corto bajo cada paso del indicador.
                'resumen' => $resumen,
            ];
            $anteriorCompleta = $estado === 'completo';
        }

        return $resultado;
    }

    /** Nombre largo de cada etapa (línea de tiempo del alumno). */
    public const ETAPAS = [
        'pti' => 'Plan de Trabajo de Investigación (PTI)',
        'ti' => 'Trabajo de Investigación (TI) · Grado de Bachiller',
        'tesis' => 'Tesis · Título de Licenciado',
    ];

    /**
     * Etapas con sus hitos para la línea de tiempo. Cada hito trae su
     * 'situacion': 'logrado'; 'actual' (el siguiente paso); 'pendiente'; o
     * 'sin_registro' cuando falta pero un hito posterior ya se logró (p. ej.
     * no se registró la fecha de exposición pero ya hay RD de TI): no es algo
     * que la persona deba, solo un dato que no se cargó.
     */
    public function lineaDeTiempo(): array
    {
        $claves = array_keys($this->hitos);
        $ultimoLogrado = -1;
        foreach ($claves as $i => $clave) {
            if ($this->hitos[$clave]['logrado']) {
                $ultimoLogrado = $i;
            }
        }
        $actual = $this->siguientePaso()['clave'] ?? null;

        $etapas = $this->etapas();
        foreach ($etapas as $etapa => &$datos) {
            $datos['titulo'] = self::ETAPAS[$etapa];
            $datos['hitos'] = array_map(function ($hito) use ($claves, $ultimoLogrado, $actual) {
                $hito['situacion'] = match (true) {
                    $hito['logrado'] => 'logrado',
                    array_search($hito['clave'], $claves) < $ultimoLogrado => 'sin_registro',
                    $hito['clave'] === $actual => 'actual',
                    default => 'pendiente',
                };

                return $hito;
            }, $datos['hitos']);
        }

        return $etapas;
    }

    /**
     * Primer hito pendiente en el orden del proceso (lo que toca hacer ahora).
     * Si un hito posterior ya está logrado, los anteriores faltantes se omiten:
     * p. ej. quien ya tiene RD de Tesis no "debe" una fecha de exposición
     * que simplemente no se registró.
     */
    public function siguientePaso(): ?array
    {
        $tiYaAprobado = (bool) ($this->hitos['ti_aprobado']['logrado'] || $this->hitos['bachiller']['logrado'] || $this->hitos['licenciado']['logrado']);
        if (! $tiYaAprobado && $this->seguimiento->pti?->estaVencido()) {
            $vigencia = new VigenciaPti($this->seguimiento->pti);
            $vence = $this->seguimiento->pti->fecha_vencimiento?->format('d/m/Y');
            $puedeAmpliar = $vigencia->puedeSolicitarAmpliacion();
            $limiteAmp = $vigencia->limiteSolicitarAmpliacion()?->format('d/m/Y');

            $falta = $puedeAmpliar
                ? 'Tu Plan de Trabajo de Investigación venció'.($vence ? ' el '.$vence : '').'. Tienes hasta el '.$limiteAmp.' (hasta 2 días después del vencimiento) para solicitar una Ampliación de plazo o Iniciar un nuevo PTI.'
                : 'Tu Plan de Trabajo de Investigación venció'.($vence ? ' el '.$vence : '').' y el plazo para solicitar ampliación (hasta 2 días después) ha caducado. Para continuar, debes Iniciar nuevamente el proceso desde cero con un nuevo PTI.';

            return [
                'clave' => 'pti_vencido',
                'etapa' => 'pti',
                'label' => 'PTI vencido',
                'logrado' => false,
                'fecha' => $this->seguimiento->pti->fecha_vencimiento,
                'detalle' => 'Venció'.($vence ? ' el '.$vence : ''),
                'falta' => $falta,
                'enlace' => null,
            ];
        }

        $siguiente = null;
        foreach (array_reverse($this->hitos) as $hito) {
            if ($hito['logrado']) {
                break;
            }
            $siguiente = $hito;
        }

        return $siguiente;
    }
}
