<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $userIds = DB::table('users')
            ->where('dni', '99999901')
            ->pluck('id');

        if ($userIds->isEmpty()) {
            return;
        }

        $segIds = DB::table('seguimiento_titulacion')
            ->whereIn('user_id', $userIds)
            ->pluck('id');

        if ($segIds->isNotEmpty()) {
            foreach ([
                'titulacion_solicitudes',
                'titulacion_participantes',
                'titulacion_actas',
                'titulacion_resoluciones',
                'titulacion_documentos',
                'titulacion_tesis',
                'titulacion_ptis',
            ] as $tabla) {
                if (Schema::hasTable($tabla)) {
                    DB::table($tabla)->whereIn('seguimiento_id', $segIds)->delete();
                }
            }

            DB::table('seguimiento_titulacion')->whereIn('id', $segIds)->delete();
        }

        if (Schema::hasTable('titulacion_publicaciones')) {
            DB::table('titulacion_publicaciones')->whereIn('user_id', $userIds)->delete();
        }
        if (Schema::hasTable('model_has_roles')) {
            DB::table('model_has_roles')
                ->where('model_type', 'App\\Models\\User')
                ->whereIn('model_id', $userIds)
                ->delete();
        }
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('notifiable_type', 'App\\Models\\User')
                ->whereIn('notifiable_id', $userIds)
                ->delete();
        }

        DB::table('users')->whereIn('id', $userIds)->delete();
    }

    public function down(): void
    {
        // Registro de prueba eliminado permanentemente
    }
};
