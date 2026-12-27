<?php

namespace App\Services\Titulacion;

/**
 * Ayuda paso a paso para el alumno: qué trámites (config/titulacion.php › tramites) le
 * tocan AHORA según su avance. El proceso se parte en tramos que terminan en algo que el
 * sistema sí registra (RD, informe, fecha, enlace, SUNEDU); solo se muestra el tramo en
 * curso, y dentro de él los trámites en orden. Lo que no registra el sistema (Turnitin,
 * carta, expediente, diploma) va dentro del tramo cuyo cierre sí conoce.
 *
 * Igual que AvanceTitulacion::siguientePaso(): si un tramo posterior ya está cerrado, los
 * anteriores sin dato se dan por superados (un dato que no se cargó no es algo que se deba).
 */
class GuiaTramites
{
    /** Tramo => [título, trámites]. El orden es exactamente el del proceso oficial (PTI → TI → Tesis). */
    public const BLOQUES = [
        'pti' => ['Aprobación de tu PTI', ['pti_aprobacion']],
        'ti_desarrollo' => ['Desarrollo y revisión de tu TI', ['carta_aplicacion', 'turnitin', 'revision_asesor']],
        'ti_exposicion' => ['Exposición de tu TI', ['fecha_exposicion']],
        'ti_rd' => ['Aprobación de tu TI', ['rd_ti']],
        'ti_repositorio' => ['Expediente y repositorio', ['expediente', 'repositorio']],
        'ti_bachiller' => ['Diploma y grado de Bachiller', ['diploma', 'sunedu_bachiller']],
        'tesis_sustentacion' => ['Desarrollo, dictamen y sustentación de tu Tesis', ['turnitin_tesis', 'dictamen_tesis', 'sustentacion_tesis']],
        'tesis_rd' => ['Aprobación de tu Tesis (R.D.)', ['rd_tesis']],
        'tesis_titulo' => ['Repositorio, Diploma y Título Profesional', ['repositorio_tesis', 'diploma_tesis', 'sunedu_tesis']],
    ];

    /**
     * Tramo en curso con sus trámites y cuáles ya constan hechos en el sistema, o null si ya
     * terminó todo el proceso (Licenciado en SUNEDU). Sin $avance: alumno sin proceso iniciado (PTI).
     *
     * @return array{clave:string, titulo:string, tramites:array<string, array>, hechos:array<int, string>}|null
     */
    public static function actual(?AvanceTitulacion $avance): ?array
    {
        $cerrado = self::cierres($avance);

        $ultimoCerrado = -1;
        foreach (array_keys(self::BLOQUES) as $i => $clave) {
            if ($cerrado[$clave]) {
                $ultimoCerrado = $i;
            }
        }
        $clave = array_keys(self::BLOQUES)[$ultimoCerrado + 1] ?? null;

        return $clave ? self::bloque($clave, $avance) : null;
    }

    /** @return array{clave:string, titulo:string, tramites:array<string, array>, hechos:array<int, string>, estados:array<string, array>} */
    public static function bloque(string $clave, ?AvanceTitulacion $avance = null, ?\App\Models\User $user = null): array
    {
        [$titulo, $tramites] = self::BLOQUES[$clave];
        $config = config('titulacion.tramites', []);
        $persona = $user ?? $avance?->seguimiento?->user ?? auth()->user();
        $estados = self::estadosTramites($tramites, $avance, $persona);
        $hechos = self::tramitesHechos($avance, $estados);

        return [
            'clave' => $clave,
            'titulo' => $titulo,
            'tramites' => collect($tramites)->filter(fn ($t) => isset($config[$t]))
                ->mapWithKeys(fn ($t) => [$t => $config[$t]])->all(),
            'hechos' => $hechos,
            'estados' => $estados,
        ];
    }

    /**
     * Estado real en el sistema de todos los trámites con formulario propio para evitar
     * reenvíos y mostrar siempre un indicador claro de «Solicitud enviada» / «Atendida» / «Observada».
     *
     * @param  array<int, string>  $tramites
     * @return array<string, array{tipo:string, chip:string, aviso:string, boton:string}>
     */
    private static function estadosTramites(array $tramites, ?AvanceTitulacion $avance, ?\App\Models\User $persona): array
    {
        $estados = [];

        if (in_array('pti_aprobacion', $tramites, true) && $persona) {
            if ($sol = \App\Models\Titulacion\Solicitud::ptiDe($persona)->first()) {
                $estados['pti_aprobacion'] = self::estadoSolicitud($sol, 'tu solicitud de PTI', 'Corregir y reenviar PTI', 'el Área de Investigación');
            }
        }

        if (in_array('carta_aplicacion', $tramites, true) && $avance) {
            $carta = $avance->seguimiento->cartasAceptacion->first();
            if ($carta) {
                $fecha = $carta->created_at?->format('d/m/Y') ?: '';
                $estados['carta_aplicacion'] = match ($carta->estado) {
                    'emitida' => [
                        'tipo' => 'aprobada',
                        'chip' => 'Carta aprobada',
                        'aviso' => 'Tu carta de presentación ya fue aprobada. No necesitas volver a solicitarla.',
                        'boton' => 'Ver mi carta aprobada',
                    ],
                    'observada' => [
                        'tipo' => 'observada',
                        'chip' => 'Observada · Corregir',
                        'aviso' => 'Secretaría observó tu solicitud de carta. Revisa el comentario, corrige y reenvía.',
                        'boton' => 'Corregir y reenviar carta',
                    ],
                    default => [
                        'tipo' => 'enviada',
                        'chip' => 'Ya enviada · En revisión',
                        'aviso' => 'Ya enviaste tu solicitud de carta el '.$fecha.'. Secretaría te responderá en hasta 3 días hábiles; no necesitas volver a enviarla.',
                        'boton' => 'Ver mi solicitud enviada',
                    ],
                };
            }
        }

        if ($persona) {
            $mapaSolicitudes = [
                'revision_asesor' => [\App\Models\Titulacion\Solicitud::REVISION_TI, 'tu solicitud de revisión del TI', 'Corregir y reenviar revisión', 'el Área de Investigación'],
                'dictamen_tesis' => [\App\Models\Titulacion\Solicitud::REVISION_TESIS, 'tu solicitud de revisión de Tesis', 'Corregir y reenviar solicitud', 'el Área de Investigación'],
                'fecha_exposicion' => [\App\Models\Titulacion\Solicitud::FECHA_EXPOSICION, 'tu solicitud de fecha de exposición', 'Corregir y reenviar solicitud', 'el Área de Investigación'],
                'rd_ti' => [\App\Models\Titulacion\Solicitud::RD_TI, 'tu solicitud de R.D. de aprobación de TI', 'Corregir y reenviar solicitud', 'Secretaría'],
                'rd_tesis' => [\App\Models\Titulacion\Solicitud::RD_TESIS, 'tu solicitud de R.D. de sustentación de Tesis', 'Corregir y reenviar solicitud', 'Secretaría'],
                'repositorio' => [\App\Models\Titulacion\Solicitud::REPOSITORIO_TI, 'tu solicitud de registro en el Repositorio', 'Corregir y reenviar solicitud', 'el Área de Investigación'],
            ];
            foreach ($mapaSolicitudes as $clave => [$tipoSol, $etiqueta, $btnCorregir, $area]) {
                if (in_array($clave, $tramites, true) && ($sol = \App\Models\Titulacion\Solicitud::dePersona($tipoSol, $persona)->first())) {
                    $estados[$clave] = self::estadoSolicitud($sol, $etiqueta, $btnCorregir, $area);
                }
            }

            if (in_array('turnitin', $tramites, true) || in_array('turnitin_tesis', $tramites, true)) {
                $originalidades = \App\Models\Titulacion\Solicitud::dePersona(\App\Models\Titulacion\Solicitud::ORIGINALIDAD, $persona)->get();
                foreach (['turnitin' => 'ti', 'turnitin_tesis' => 'tesis'] as $clave => $etapa) {
                    if (in_array($clave, $tramites, true)) {
                        $sol = $originalidades->first(fn ($s) => ($s->etapa() ?: 'ti') === $etapa);
                        if ($sol) {
                            $estados[$clave] = self::estadoSolicitud($sol, 'tu solicitud de revisión de originalidad', 'Corregir y reenviar originalidad', 'el Área de Investigación');
                        }
                    }
                }
            }
        }

        return $estados;
    }

    /** @return array{tipo:string, chip:string, aviso:string, boton:string} */
    private static function estadoSolicitud(\App\Models\Titulacion\Solicitud $sol, string $etiqueta, string $btnCorregir, string $area): array
    {
        $fecha = $sol->created_at?->format('d/m/Y') ?: '';

        return match ($sol->estado) {
            'atendida' => [
                'tipo' => 'aprobada',
                'chip' => 'Solicitud atendida',
                'aviso' => 'Ya enviaste '.$etiqueta.' el '.$fecha.' y fue atendida. No necesitas volver a enviarla.',
                'boton' => 'Ver mi solicitud',
            ],
            'observada' => [
                'tipo' => 'observada',
                'chip' => 'Observada · Corregir',
                'aviso' => ucfirst($etiqueta).' fue observada por '.$area.'. Revisa el comentario, corrige y reenvía.',
                'boton' => $btnCorregir,
            ],
            default => [
                'tipo' => 'enviada',
                'chip' => 'Ya enviada · En revisión',
                'aviso' => 'Ya enviaste '.$etiqueta.' el '.$fecha.'. '.$area.' la está revisando; no necesitas volver a enviarla.',
                'boton' => 'Ver mi solicitud enviada',
            ],
        };
    }

    /** Trámites individuales que el sistema ya sabe completados dentro de un tramo en curso. */
    private static function tramitesHechos(?AvanceTitulacion $avance, array $estados = []): array
    {
        $hechos = [];

        foreach (['pti_aprobacion', 'turnitin', 'turnitin_tesis'] as $claveSol) {
            if (($estados[$claveSol]['tipo'] ?? null) === 'aprobada') {
                $hechos[] = $claveSol;
            }
        }
        if (! $avance) {
            return $hechos;
        }
        $h = fn (string $hito) => (bool) ($avance->hitos[$hito]['logrado'] ?? false);
        $pti = $avance->seguimiento->pti;
        $tesis = $avance->seguimiento->tesis;

        $mapaHitos = [
            'pti_aprobacion' => $h('pti_aprobado'),
            'carta_aplicacion' => $h('pti_carta'),
            'turnitin' => filled($pti?->link_iti) || $h('ti_expuesto') || $h('ti_aprobado'),
            'revision_asesor' => filled($pti?->link_iti) || $h('ti_expuesto') || $h('ti_aprobado'),
            'fecha_exposicion' => $h('ti_expuesto') || $h('ti_aprobado'),
            'rd_ti' => $h('ti_aprobado'),
            'expediente' => $h('ti_repositorio') || $h('bachiller') || (($estados['repositorio']['tipo'] ?? null) !== null && ($estados['repositorio']['tipo'] ?? null) !== 'observada'),
            'repositorio' => $h('ti_repositorio'),
            'bachiller' => $h('bachiller'),
            'turnitin_tesis' => $h('tesis_sustentada') || $h('tesis_aprobada'),
            'dictamen_tesis' => ! empty($tesis?->enlaces_dictamen) || $h('tesis_sustentada') || $h('tesis_aprobada'),
            'sustentacion_tesis' => $h('tesis_sustentada') || $h('tesis_aprobada'),
            'rd_tesis' => $h('tesis_aprobada'),
            'repositorio_tesis' => filled($tesis?->url_repositorio),
            'diploma_tesis' => (bool) $tesis?->licenciatura_escuela || $h('licenciado'),
            'sunedu_tesis' => $h('licenciado'),
        ];

        foreach ($mapaHitos as $clave => $cumplido) {
            if ($cumplido && ! in_array($clave, $hechos, true)) {
                $hechos[] = $clave;
            }
        }

        return $hechos;
    }

    /** Si cada tramo ya terminó, con lo que registra el sistema. */
    private static function cierres(?AvanceTitulacion $avance): array
    {
        $h = fn (string $hito) => (bool) ($avance?->hitos[$hito]['logrado'] ?? false);
        $pti = $avance?->seguimiento->pti;

        return [
            'pti' => $h('pti_aprobado'),
            // El Informe de TI apto del asesor (link_iti) cierra la revisión.
            'ti_desarrollo' => filled($pti?->link_iti),
            'ti_exposicion' => $h('ti_expuesto'),
            'ti_rd' => $h('ti_aprobado'),
            'ti_repositorio' => $h('ti_repositorio'),
            'ti_bachiller' => $h('bachiller'),
            'tesis_sustentacion' => $h('tesis_sustentada'),
            'tesis_rd' => $h('tesis_aprobada'),
            'tesis_titulo' => $h('licenciado'),
        ];
    }
}
