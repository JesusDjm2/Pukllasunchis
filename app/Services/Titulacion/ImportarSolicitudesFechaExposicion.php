<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\Solicitud;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Formulario de Google «Solicitud de Exposición de Trabajo de Investigación» (Bachiller, cód. 55,
 * pestaña «Solicitud de Exposición de TI») → solicitudes de tipo fecha_exposicion. Ver ImportarFormularioGoogle.
 *
 *  - Lo envía el grupo (columna «Grupo de Investigación:» con nombres separados por coma, salto de línea, etc.)
 *    y opcionalmente DNI(s) y correo. Se reconoce a cada integrante y a quien envía.
 *  - Estado: «atendida» (fuera del sistema) si ya tiene fecha de exposición en su tesis o avanzó a un paso posterior
 *    (ti_expuesto, ti_aprobado, ti_repositorio, bachiller), o si la solicitud tiene más de DIAS_ANTIGUA días;
 *    si es reciente y no tiene fecha registrada, queda «recibida» (por atender).
 */
class ImportarSolicitudesFechaExposicion extends ImportarFormularioGoogle
{
    public const TIPO = Solicitud::FECHA_EXPOSICION;

    /** Más días que esto: ya fue atendida fuera del sistema. */
    public const DIAS_ANTIGUA = 45;

    /** Pasos de avance que indican que la exposición ya se realizó o superó. */
    private const DESPUES = ['ti_expuesto', 'ti_aprobado', 'ti_repositorio', 'bachiller'];

    protected const COLUMNAS = [
        'fecha' => [['marca temporal'], ['timestamp']],
        'grupo' => [['grupo de investigacion'], ['nombres y apellidos']],
        'dni' => [['dni']],
        'celulares' => [['celular'], ['telefono']],
        'correo' => [['correo electronico'], ['correo']],
        'programa' => [['programa de estudios']],
        'titulo' => [['exposicion del trabajo de investigacion', 'titulado'], ['trabajo de investigacion titulado']],
        'grado' => [['grado academico']],
        'archivo' => [['anexo 1', 'informe de ti']],
        'turnitin' => [['reporte de originalidad de turnitin'], ['similitud']],
        'reporte_ia' => [['reporte de originalidad de ia'], ['deteccion de ia']],
        'ti_word' => [['version final del trabajo de investigacion']],
        'diapositivas' => [['diapositivas']],
        'declaracion' => [['declaracion']],
        'tesis_word' => [['tesis en formato word']],
        'actividad' => [['actividad', 'proposito'], ['actividad']],
        'idioma' => [['idioma']],
        'modalidad' => [['modalidad de formacion']],
        'link_ti' => [['link del ti'], ['google docs']],
        'link_tesis' => [['link de la tesis']],
        'link_anexo5' => [['carpeta con el nombre'], ['crea una carpeta']],
        'fotos' => [['fotografia']],
        'comprobante' => [['comprobante']],
    ];

    protected const IMPORTANTES = ['fecha', 'grupo', 'titulo', 'archivo'];

    private static array $hitos = [];

    protected static function esHoja(array $cabecera): bool
    {
        return self::tieneEncabezado($cabecera, ['exposicion del trabajo de investigacion', 'titulado']);
    }

    protected static function fila(string $hoja, int $numFila, \Closure $txt, Carbon $fecha, string $crudoFecha, ReconocerPersonas $p): array
    {
        $correo = mb_strtolower($txt('correo'));
        $dnis = preg_split('/[^\d]+/', $txt('dni'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $nombres = self::separarNombres($txt('grupo'));

        $escritos = [];
        foreach ($nombres as $i => $nombre) {
            $escritos[] = [
                'nombre' => $nombre,
                'dni' => $dnis[$i] ?? ($i === 0 ? ($dnis[0] ?? '') : ''),
                'correo' => $i === 0 ? $correo : '',
            ];
        }
        if ($escritos === [] && ($correo !== '' || ($dnis[0] ?? '') !== '')) {
            $escritos[] = ['nombre' => '', 'dni' => $dnis[0] ?? '', 'correo' => $correo];
        }

        [$integrantes, $usuario, $metodo] = self::reconocerGrupo($p, $escritos, $correo, $txt('celulares'));

        $seguimiento = $usuario?->seguimientoTitulacion;
        [$estado, $porQue] = self::estado($usuario?->id, $seguimiento, $fecha);
        $modalidad = self::modalidad($txt('modalidad').' '.$txt('programa'));

        return [
            'correo' => $correo ?: (string) $usuario?->email,
            'integrantes' => $integrantes,
            'celulares' => $txt('celulares'),
            'programa' => ImportarSolicitudesOriginalidad::programa($txt('programa')) ?? Str::limit($txt('programa'), 100, ''),
            'ciclo' => $modalidad === 'PPD' ? 'PPD' : 'Egresado',
            'titulo' => $txt('titulo'),
            'archivo' => $txt('archivo'),
            'comprobante' => $txt('comprobante'),
            'declaracion' => $txt('declaracion') !== '',
            'datos' => array_filter([
                'modalidad' => $modalidad,
                'grado' => $txt('grado') ?: null,
                'idioma' => self::idioma($txt('idioma')),
                'diapositivas' => $txt('diapositivas') ?: null,
                'link_ti' => $txt('link_ti') ?: null,
                'link_tesis' => $txt('link_tesis') ?: null,
                'link_anexo5' => $txt('link_anexo5') ?: null,
                'actividad' => $txt('actividad') ?: null,
                'turnitin' => $txt('turnitin') ?: null,
                'reporte_ia' => $txt('reporte_ia') ?: null,
                'ti_word' => $txt('ti_word') ?: null,
                'tesis_word' => $txt('tesis_word') ?: null,
                'fotos' => $txt('fotos') ?: null,
                'atendida_fuera' => $estado === 'atendida' ? $porQue : null,
                'hoja' => $hoja,
                'fila' => $numFila,
                'reconocido_por' => $metodo,
            ]),
            'usuario' => $usuario,
            'metodo' => $metodo,
            'motivo' => $usuario ? null : ($txt('grupo') === '' && $txt('titulo') === ''
                ? 'Fila sin respuesta (nota escrita en el Excel): no se importa'
                : 'No se encontró a ningún integrante (DNI, correo, nombre ni celular)'),
            'seguimiento_id' => $seguimiento?->id,
            'estado' => $estado,
            'clave' => self::clave($hoja, $crudoFecha, $dnis[0] ?? '', $txt('grupo'), $txt('titulo')),
        ];
    }

    /** @return array{0:string, 1:?string} */
    private static function estado(?int $userId, $seguimiento, Carbon $fecha): array
    {
        if ($seguimiento) {
            if (filled($seguimiento->tesis?->fecha_exposicion)) {
                return ['atendida', 'avance'];
            }
            $hitos = self::$hitos[$userId] ??= $seguimiento->avance()->hitos;
            if (collect(self::DESPUES)->contains(fn ($h) => $hitos[$h]['logrado'] ?? false)) {
                return ['atendida', 'avance'];
            }
        }

        return $fecha->lt(now()->subDays(self::DIAS_ANTIGUA)) ? ['atendida', 'antigua'] : ['recibida', null];
    }

    /** Separa los nombres del campo «Grupo de Investigación:» (comas, punto y coma, guiones, saltos o « / »). */
    private static function separarNombres(string $texto): array
    {
        $partes = preg_split('/[\r\n,;\/•]+|\s+y\s+|\s*-\s*/iu', $texto) ?: [];

        return array_values(array_filter(array_map('trim', $partes), fn ($n) => $n !== ''));
    }

    private static function modalidad(string $t): ?string
    {
        $t = Str::lower(Str::ascii($t));

        return match (true) {
            str_contains($t, 'profesionaliz') || str_contains($t, 'ppd') => 'PPD',
            str_contains($t, 'formacion inicial') || str_contains($t, 'fid') => 'FID',
            default => null,
        };
    }

    private static function idioma(string $t): ?string
    {
        $t = Str::lower(Str::ascii($t));

        return match (true) {
            str_contains($t, 'castellano') && str_contains($t, 'quechua') => 'castellano_quechua',
            str_contains($t, 'quechua') => 'solo_quechua',
            str_contains($t, 'castellano') => 'castellano',
            default => null,
        };
    }
}
