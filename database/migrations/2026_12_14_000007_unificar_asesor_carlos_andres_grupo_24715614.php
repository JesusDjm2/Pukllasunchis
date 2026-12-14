<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $carlosId = DB::table('users')
            ->where(function ($q) {
                $q->where('apellidos', 'like', '%Guevara%Zambrano%')
                    ->where('name', 'like', '%Carlos%');
            })
            ->value('id');

        if (! $carlosId) {
            return;
        }

        $userIds = DB::table('users')
            ->whereIn('dni', ['24715614', '24716894', '23941266'])
            ->pluck('id');

        $segIds = DB::table('seguimiento_titulacion')
            ->whereIn('user_id', $userIds)
            ->whereNull('deleted_at')
            ->pluck('id');

        if ($segIds->isEmpty()) {
            return;
        }

        DB::table('titulacion_ptis')
            ->whereIn('seguimiento_id', $segIds)
            ->whereNull('deleted_at')
            ->update([
                'asesor_id' => $carlosId,
                'asesor_externo_id' => null,
                'updated_at' => now(),
            ]);

        DB::table('titulacion_tesis')
            ->whereIn('seguimiento_id', $segIds)
            ->whereNull('deleted_at')
            ->update([
                'asesor_id' => $carlosId,
                'asesor_externo_id' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Unificación de asesoría del grupo
    }
};
