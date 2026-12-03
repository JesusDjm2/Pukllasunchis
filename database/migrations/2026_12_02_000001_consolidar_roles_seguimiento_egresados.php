<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seguimiento de Egresados: deja un solo rol propio del módulo y no modifica los roles del sistema.
 *
 *  - Egresado      → users.condicion = 'Egresado' (sin rol).
 *  - Entrevistador → docente o tutor con asignación activa en una campaña (sin rol).
 *  - Coordinación  → rol «seguimiento-egresados» con todos los permisos operativos del módulo.
 *  - Dirección, Bienestar y casos especiales → permisos delegados persona por persona.
 *  - admin y super-admin → acceso por Gate::before (AuthServiceProvider), sin permisos guardados en su rol.
 *
 * Retira los roles creados por fases anteriores del módulo que no se usan. Si alguno tuviera usuarios,
 * primero los traslada al esquema nuevo; nunca deja a nadie sin el acceso que tenía.
 */
return new class extends Migration
{
    private const ROL = 'seguimiento-egresados';

    private const PERMISOS = [
        'seguimiento-egresados.ver-dashboard',
        'seguimiento-egresados.ver-perfiles-autorizados',
        'seguimiento-egresados.actualizar-perfiles-autorizados',
        'seguimiento-egresados.registrar-entrevistas',
        'seguimiento-egresados.gestionar-campanas',
        'seguimiento-egresados.gestionar-grupos',
        'seguimiento-egresados.ver-analitica',
        'seguimiento-egresados.exportar-analitica',
        'seguimiento-egresados.gestionar-casos',
        'seguimiento-egresados.ver-contactos-autorizados',
    ];

    private const BIENESTAR = 'seguimiento-egresados.atender-bienestar';

    /** Permisos que el rol tenía antes como «habilitación operativa» (para down()). */
    private const PERMISOS_OPERATIVOS_ANTERIORES = [
        'seguimiento-egresados.ver-dashboard',
        'seguimiento-egresados.ver-perfiles-autorizados',
        'seguimiento-egresados.actualizar-perfiles-autorizados',
        'seguimiento-egresados.registrar-entrevistas',
        'seguimiento-egresados.ver-contactos-autorizados',
    ];

    /** Roles retirados y a qué pasan sus usuarios, si los hubiera. */
    private const RETIRADOS = [
        'coordinacion-empleabilidad' => 'rol',      // → rol seguimiento-egresados
        'bienestar' => 'permiso-bienestar',          // → permiso atender-bienestar
        'egresado' => 'nada',                        // → se identifica por users.condicion
        'encuestador-seguimiento' => 'nada',         // → asignación en campaña
        'formacion-continua' => 'nada',              // → sin uso en el módulo
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([...self::PERMISOS, self::BIENESTAR] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $coordinacion = Role::firstOrCreate(['name' => self::ROL, 'guard_name' => 'web']);
        $coordinacion->syncPermissions(self::PERMISOS);

        // Roles existentes del sistema: vuelven a no tener permisos del módulo (los cubre Gate::before).
        foreach (['admin', 'super-admin'] as $nombre) {
            if ($rol = Role::where(['name' => $nombre, 'guard_name' => 'web'])->first()) {
                $rol->revokePermissionTo(array_values(array_intersect($rol->permissions->pluck('name')->all(), [...self::PERMISOS, self::BIENESTAR])));
            }
        }

        foreach (self::RETIRADOS as $nombre => $destino) {
            $rol = Role::where(['name' => $nombre, 'guard_name' => 'web'])->first();
            if (! $rol) {
                continue;
            }
            $usuarios = $rol->users()->get();
            foreach ($usuarios as $usuario) {
                if ($destino === 'rol') {
                    $usuario->assignRole(self::ROL);
                } elseif ($destino === 'permiso-bienestar') {
                    $usuario->givePermissionTo(self::BIENESTAR);
                }
            }
            if ($usuarios->isNotEmpty()) {
                Log::info("Seguimiento de Egresados: rol «{$nombre}» retirado; usuarios trasladados ({$destino}).", [
                    'user_ids' => $usuarios->pluck('id')->all(),
                ]);
            }
            $rol->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Recrea los roles retirados (vacíos) y los permisos que tenían antes.
        foreach (array_keys(self::RETIRADOS) as $nombre) {
            Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
        }
        Role::findByName('coordinacion-empleabilidad', 'web')->syncPermissions(self::PERMISOS);
        foreach (['admin', 'super-admin'] as $nombre) {
            Role::where(['name' => $nombre, 'guard_name' => 'web'])->first()?->givePermissionTo(self::PERMISOS);
        }
        Role::where(['name' => self::ROL, 'guard_name' => 'web'])->first()?->syncPermissions(self::PERMISOS_OPERATIVOS_ANTERIORES);

        // El permiso de Bienestar solo existe desde esta migración.
        if ($permiso = Permission::where(['name' => self::BIENESTAR, 'guard_name' => 'web'])->first()) {
            DB::table('model_has_permissions')->where('permission_id', $permiso->id)->delete();
            $permiso->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
