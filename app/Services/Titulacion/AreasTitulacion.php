<?php

namespace App\Services\Titulacion;

/**
 * Qué área puede hacer qué en Titulación. Ver el proceso lo pueden Secretaría e Investigación;
 * modificar, cada una lo suyo. Es la única lista: la aplica el middleware AreaTitulacion en el
 * servidor y las vistas la usan para mostrar los formularios en modo lectura.
 *
 *  - secretaria: rol «secretaria». Las RD y el pago del trámite de sustentación.
 *  - investigacion: rol «gestor-titulacion». Todo lo demás del proceso.
 *  - super-admin: todo, y además lo que solo es suyo (sincronizar planilla).
 *
 * Una acción de escritura que no esté en la lista queda solo para el super-admin.
 */
class AreasTitulacion
{
    public const SECRETARIA = 'secretaria';

    public const INVESTIGACION = 'investigacion';

    public const SOLO_SUPER_ADMIN = 'super-admin';

    /** Acciones que pueden hacer las dos áreas (p. ej. iniciar el proceso desde una solicitud de PTI). */
    public const AMBAS = 'secretaria-investigacion';

    /** Rol que da cada área. */
    private const ROLES = [self::SECRETARIA => 'secretaria', self::INVESTIGACION => 'gestor-titulacion'];

    public const NOMBRES = [self::SECRETARIA => 'Secretaría', self::INVESTIGACION => 'el Área de Investigación', self::SOLO_SUPER_ADMIN => 'el super-admin', self::AMBAS => 'Secretaría o al Área de Investigación'];

    /** Ruta (sin el prefijo «titulacion.») => área a la que le corresponde. Las que no están son de lectura. */
    public const RUTAS = [
        'rd.crear' => self::SECRETARIA,
        'rd.emitir' => self::SECRETARIA,
        'rd.subir' => self::SECRETARIA,
        'rd.correo' => self::SECRETARIA,
        'resoluciones.guardar' => self::SECRETARIA,
        'resoluciones.actualizar' => self::SECRETARIA,
        'resoluciones.eliminar' => self::SECRETARIA,
        'pti.ampliacion' => self::SECRETARIA,
        'pti.eliminar' => self::SECRETARIA,
        'tesis.tramite' => self::SECRETARIA,

        'crear-cuentas-masivo.preview' => self::INVESTIGACION,
        'crear-cuentas-masivo.ejecutar' => self::INVESTIGACION,
        'importaciones.crear-cuenta.form' => self::INVESTIGACION,
        'importaciones.crear-cuenta.guardar' => self::INVESTIGACION,
        'importaciones.completar-ficha.form' => self::INVESTIGACION,
        'importaciones.completar-ficha.guardar' => self::INVESTIGACION,
        'importaciones.eliminar-pendiente' => self::AMBAS,
        'iniciar' => self::INVESTIGACION,
        // Iniciar el proceso (desde una solicitud de PTI o a mano): Investigación o Secretaría (12/11).
        'inicio.buscar' => self::AMBAS,
        'inicio.crear' => self::AMBAS,
        'inicio.guardar' => self::AMBAS,
        'estado.actualizar' => self::INVESTIGACION,
        'pti.guardar' => self::AMBAS,
        'pti.nuevo' => self::AMBAS,
        'aviso-pti.enviar' => self::INVESTIGACION,
        'ti.informe' => self::INVESTIGACION,
        'cartas.atender' => self::SECRETARIA,
        'cartas.habilitar-reenvio' => self::SECRETARIA,
        'cartas.externa' => self::SECRETARIA,
        'grupo.editar' => self::SECRETARIA,
        'grupo.cambiar' => self::SECRETARIA,
        'rdpti.completar' => self::SECRETARIA,
        'rdpti.normalizar' => self::SOLO_SUPER_ADMIN,
        'atencion.guardar' => self::SOLO_SUPER_ADMIN,
        'habilitaciones.store' => self::SECRETARIA,
        'habilitaciones.destroy' => self::SECRETARIA,
        'solicitudes.editar' => self::SECRETARIA,
        'solicitudes.actualizar' => self::SECRETARIA,
        'solicitudes.habilitar-reenvio' => self::SECRETARIA,
        'solicitudes-pti.observar' => self::AMBAS,
        'solicitudes-pti.estado' => self::AMBAS,
        'solicitudes-originalidad.atender' => self::SOLO_SUPER_ADMIN,
        'solicitudes-originalidad.observar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-originalidad.importar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-originalidad.importar.previa' => self::SOLO_SUPER_ADMIN,
        'solicitudes-originalidad.importar.vista' => self::SOLO_SUPER_ADMIN,
        'solicitudes-originalidad.importar.aplicar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-revision-ti.atender' => self::INVESTIGACION,
        'solicitudes-revision-ti.observar' => self::INVESTIGACION,
        'solicitudes-revision-tesis.atender' => self::INVESTIGACION,
        'solicitudes-revision-tesis.observar' => self::INVESTIGACION,
        'solicitudes-fecha-exposicion.atender' => self::AMBAS,
        'solicitudes-fecha-exposicion.observar' => self::AMBAS,
        'solicitudes-fecha-sustentacion.atender' => self::AMBAS,
        'solicitudes-fecha-sustentacion.observar' => self::AMBAS,
        'solicitudes-fecha-exposicion.importar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-fecha-exposicion.importar.previa' => self::SOLO_SUPER_ADMIN,
        'solicitudes-fecha-exposicion.importar.vista' => self::SOLO_SUPER_ADMIN,
        'solicitudes-fecha-exposicion.importar.aplicar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-rd-ti.atender' => self::AMBAS,
        'solicitudes-rd-ti.observar' => self::AMBAS,
        'solicitudes-rd-ti.correo' => self::SECRETARIA,
        'solicitudes-rd-tesis.atender' => self::SECRETARIA,
        'solicitudes-rd-tesis.observar' => self::SECRETARIA,
        'solicitudes-repositorio-ti.atender' => self::AMBAS,
        'solicitudes-repositorio-ti.observar' => self::AMBAS,
        'solicitudes-revision-ti.importar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-revision-ti.importar.previa' => self::SOLO_SUPER_ADMIN,
        'solicitudes-revision-ti.importar.vista' => self::SOLO_SUPER_ADMIN,
        'solicitudes-revision-ti.importar.aplicar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-ampliacion.atender' => self::SECRETARIA,
        'solicitudes-ampliacion.observar' => self::SECRETARIA,
        'solicitudes-ampliacion.importar' => self::SECRETARIA,
        'solicitudes-ampliacion.importar.previa' => self::SECRETARIA,
        'solicitudes-ampliacion.importar.vista' => self::SECRETARIA,
        'solicitudes-ampliacion.importar.aplicar' => self::SECRETARIA,
        'solicitudes-pti.importar' => self::SOLO_SUPER_ADMIN,
        'solicitudes-pti.importar.previa' => self::SOLO_SUPER_ADMIN,
        'solicitudes-pti.importar.vista' => self::SOLO_SUPER_ADMIN,
        'solicitudes-pti.importar.aplicar' => self::SOLO_SUPER_ADMIN,
        'cartas.importar' => self::SOLO_SUPER_ADMIN,
        'cartas.importar.previa' => self::SOLO_SUPER_ADMIN,
        'cartas.importar.vista' => self::SOLO_SUPER_ADMIN,
        'cartas.importar.aplicar' => self::SOLO_SUPER_ADMIN,
        'rdpti.aplicar' => self::SOLO_SUPER_ADMIN,
        'ti.correo-jurado' => self::INVESTIGACION,
        'tesis.dictamen.asignar-d2' => self::INVESTIGACION,
        'tesis.dictamen.asignar-extras' => self::SECRETARIA,
        'tesis.dictamen.enviar' => self::INVESTIGACION,
        'tesis.dictamen.resultado' => self::INVESTIGACION,
        // Dictaminantes de la Tesis: Investigación; jurado de sustentación de la Tesis: Secretaría (ver areaParticipante()).
        'participantes.guardar' => self::AMBAS,
        'participantes.eliminar' => self::AMBAS,
        'tesis.guardar' => self::INVESTIGACION,
        'actas.guardar' => self::INVESTIGACION,
        'actas.actualizar' => self::INVESTIGACION,
        'actas.eliminar' => self::INVESTIGACION,
        'jurados.guardar' => self::INVESTIGACION,
        'jurados.eliminar' => self::INVESTIGACION,
        'asesores.guardar' => self::INVESTIGACION,
        'asesores.actualizar' => self::INVESTIGACION,
        'documentos.guardar' => self::INVESTIGACION,
        'documentos.eliminar' => self::INVESTIGACION,

        'sincronizar.form' => self::SOLO_SUPER_ADMIN,
        'sincronizar.previa' => self::SOLO_SUPER_ADMIN,
        'sincronizar.aplicar' => self::SOLO_SUPER_ADMIN,
        'sincronizar.limpiar-repetidos' => self::SOLO_SUPER_ADMIN,

        'reportes-minedu.publicaciones.store' => self::INVESTIGACION,
        'reportes-minedu.publicaciones.destroy' => self::INVESTIGACION,
        'reportes-minedu.tipo-trabajo.actualizar' => self::INVESTIGACION,
        'reportes-minedu.completar' => self::AMBAS,
        'reportes-minedu.completar-masivo' => self::AMBAS,
        'reportes-minedu.importar-fechas' => self::AMBAS,
        'reportes-minedu.importar-ppd-general' => self::AMBAS,
        'seguimiento.procan' => self::SECRETARIA,
    ];

    /** Campos de RD dentro de los formularios del PTI y la Tesis, que son de Investigación. */
    private const CAMPOS_DE_RD = ['rd_pti', 'rd_ampliacion', 'fecha_ampliacion', 'vencimiento_ampliado', 'rd_ti', 'rd_extension', 'fecha_extension', 'rd_tesis'];

    public static function puede(string $area): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('super-admin')) {
            return true;
        }
        if ($area === self::AMBAS) {
            return $user->hasAnyRole(array_values(self::ROLES));
        }

        return isset(self::ROLES[$area]) && $user->hasRole(self::ROLES[$area]);
    }

    /**
     * Quién agrega o quita un participante: el jurado de la sustentación de Tesis lo asigna Secretaría
     * (pasa a la RD de fecha de sustentación); asesores, jurados de TI y dictaminantes de Tesis, Investigación.
     */
    public static function areaParticipante(?string $etapa, ?string $funcion, ?string $cargo): string
    {
        return $etapa === 'tesis' && $funcion === 'jurado' && ! PasosProceso::esDictaminante($cargo)
            ? self::SECRETARIA
            : self::INVESTIGACION;
    }

    /** $ruta con o sin el prefijo «titulacion.». Las que no están en la lista son de lectura. */
    public static function puedeRuta(string $ruta): bool
    {
        $area = self::areaDe($ruta);

        return $area === null || self::puede($area);
    }

    public static function areaDe(string $ruta): ?string
    {
        return self::RUTAS[preg_replace('/^titulacion\./', '', $ruta)] ?? null;
    }

    /** Quita los campos de RD si quien guarda no es de Secretaría, aunque se altere el formulario. */
    public static function sinCamposDeRd(array $data): array
    {
        return self::puede(self::SECRETARIA) ? $data : array_diff_key($data, array_flip(self::CAMPOS_DE_RD));
    }

    /**
     * A quién avisar (campanita) de un trámite de titulación: Secretaría SIEMPRE (es parte de todo el proceso:
     * solicitudes y RD) y, si se indica, también Investigación. Sin repetir; si no hay nadie con esos roles,
     * el super-admin.
     *
     * @param  array<int, string>  $areas  self::SECRETARIA, self::INVESTIGACION
     * @return \Illuminate\Support\Collection<int, \App\Models\User>
     */
    public static function destinatarios(array $areas = [self::SECRETARIA]): \Illuminate\Support\Collection
    {
        $roles = collect(array_unique([self::SECRETARIA, ...$areas]))->map(fn ($a) => self::ROLES[$a] ?? null)->filter()->values()->all();
        $usuarios = \App\Models\User::role($roles)->get()->unique('id')->values();

        return $usuarios->isNotEmpty() ? $usuarios : \App\Models\User::role('super-admin')->get();
    }
}
