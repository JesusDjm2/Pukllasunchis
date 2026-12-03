<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\Solicitud;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Formulario de Google «Solicitud de revisión del Trabajo de Investigación por asesor/a» (pestaña «Revisión TI»,
 * cód. 15) → solicitudes de tipo revision_ti. Ver ImportarFormularioGoogle.
 *
 *  - Lo envía UNA persona («Yo, …» con su DNI): el grupo no está en el Excel; se toma quien envió.
 *  - Anexos como enlaces de Drive: el TI en Word, el reporte de originalidad, los comprobantes y las fotos de los
 *    integrantes. El «Anexo 2: Tesis en Word» (copiado del formulario de Tesis) y la carta de aceptación de las
 *    respuestas más antiguas se guardan en datos solo como referencia.
 *  - El informe del asesor se enviaba por correo y no está en el Excel. Estado: «atendida» (fuera del sistema) si
 *    la persona ya tiene el informe ITI o pasó a un paso posterior, o si la solicitud tiene más de DIAS_ANTIGUA días;
 *    si no, «por atender».
 */
class ImportarSolicitudesRevisionTi extends ImportarFormularioGoogle
{
    public const TIPO = Solicitud::REVISION_TI;

    /** Más días que esto: ya se atendió fuera del sistema (el plazo es de 30 días hábiles ≈ 42 corridos). */
    public const DIAS_ANTIGUA = 45;

    /** Pasos posteriores a la revisión del TI (AvanceTitulacion). El informe ITI se mira aparte (PTI.link_iti). */
    private const DESPUES = ['ti_expuesto', 'ti_aprobado', 'ti_repositorio', 'bachiller'];

    protected const COLUMNAS = [
        'fecha' => [['marca temporal'], ['timestamp']],
        'nombre' => [['nombres y apellidos'], ['yo,']],
        'dni' => [['dni']],
        'celulares' => [['celular']],
        'modalidad' => [['modalidad de formacion']],
        'programa' => [['programa de estudios']],
        'ciclo' => [['ciclo']],
        'domicilio' => [['domicilio']],
        'titulo' => [['trabajo de investigacion titulado'], ['revision del trabajo de investigacion']],
        'archivo' => [['anexo 1']],
        'tesis' => [['anexo 2', 'tesis']],
        'carta' => [['carta de aceptacion']],
        'originalidad' => [['reporte de originalidad']],
        'comprobante' => [['comprobante']],
        'fotos' => [['fotografia']],
        'revision' => [['que revision solicita']],
        'dictaminante' => [['dictaminante']],
        'declaracion' => [['declaracion']],
    ];

    protected const IMPORTANTES = ['fecha', 'nombre', 'titulo', 'archivo', 'comprobante'];

    private static array $hitos = [];

    protected static function esHoja(array $cabecera): bool
    {
        return self::tieneEncabezado($cabecera, ['revision del trabajo de investigacion', 'titulado'])
            && ! self::tieneEncabezado($cabecera, ['turnitin']);
    }

    protected static function fila(string $hoja, int $numFila, \Closure $txt, Carbon $fecha, string $crudoFecha, ReconocerPersonas $p): array
    {
        $dni = preg_replace('/\D/', '', $txt('dni'));
        [$integrantes, $usuario, $metodo] = self::reconocerGrupo($p, [
            ['nombre' => $txt('nombre'), 'dni' => $dni],
        ], '', $txt('celulares'));

        $seguimiento = $usuario?->seguimientoTitulacion;
        [$estado, $porQue] = self::estado($usuario?->id, $seguimiento, $fecha);
        $revision = Str::lower(Str::ascii($txt('revision')));

        return [
            'correo' => (string) $usuario?->email, 'integrantes' => $integrantes, 'celulares' => $txt('celulares'),
            'programa' => ImportarSolicitudesOriginalidad::programa($txt('programa') ?: $txt('modalidad')) ?? Str::limit($txt('programa') ?: $txt('modalidad'), 100, ''),
            'ciclo' => $txt('ciclo'), 'titulo' => $txt('titulo'),
            'archivo' => $txt('archivo'), 'comprobante' => $txt('comprobante'), 'declaracion' => $txt('declaracion') !== '',
            'datos' => array_filter([
                'revision' => str_contains($revision, 'segunda') ? 'segunda' : (str_contains($revision, 'primera') ? 'primera' : null),
                'modalidad' => self::modalidad($txt('modalidad').' '.$txt('programa')),
                'domicilio' => $txt('domicilio') ?: null,
                'originalidad' => $txt('originalidad') ?: null,
                'fotos' => $txt('fotos') ?: null,
                'tesis_word' => $txt('tesis') ?: null,
                'carta_ie' => $txt('carta') ?: null,
                'nota_formulario' => $txt('dictaminante') ?: null,
                'atendida_fuera' => $estado === 'atendida' ? $porQue : null,
                'hoja' => $hoja, 'fila' => $numFila, 'reconocido_por' => $metodo,
            ]),
            'usuario' => $usuario, 'metodo' => $metodo,
            'motivo' => $usuario ? null : ($txt('nombre') === '' && $txt('titulo') === ''
                ? 'Fila sin respuesta (nota escrita en el Excel): no se importa'
                : 'No se encontró a quien envió (DNI, nombre ni celular)'),
            'seguimiento_id' => $seguimiento?->id,
            'estado' => $estado,
            'clave' => self::clave($hoja, $crudoFecha, $dni, $txt('nombre'), $txt('titulo')),
        ];
    }

    /** @return array{0:string, 1:?string} [estado, por qué se da por atendida: 'avance' | 'antigua'] */
    private static function estado(?int $userId, $seguimiento, Carbon $fecha): array
    {
        if ($seguimiento) {
            $hitos = self::$hitos[$userId] ??= $seguimiento->avance()->hitos;
            if (filled($seguimiento->pti?->link_iti) || collect(self::DESPUES)->contains(fn ($h) => $hitos[$h]['logrado'] ?? false)) {
                return ['atendida', 'avance'];
            }
        }

        return $fecha->lt(now()->subDays(self::DIAS_ANTIGUA)) ? ['atendida', 'antigua'] : ['recibida', null];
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
}
