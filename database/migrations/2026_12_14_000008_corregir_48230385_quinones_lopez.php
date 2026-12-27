<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('users')
            ->where('dni', '48230385')
            ->update([
                'apellidos' => 'Quiñones Lopez',
                'updated_at' => $now,
            ]);

        $userId = DB::table('users')->where('dni', '48230385')->value('id');
        if (! $userId) {
            return;
        }

        $segId = DB::table('seguimiento_titulacion')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->value('id');

        if (! $segId) {
            return;
        }

        // Asesora del grupo (misma que 41342907 Quispe Guillen, Betty en EXPO-SUST R248)
        $luzId = DB::table('users')
            ->where('apellidos', 'like', '%Quispe%Quispe%')
            ->where('name', 'like', '%Luz%Teresa%')
            ->value('id');

        if ($luzId) {
            DB::table('titulacion_ptis')
                ->where('seguimiento_id', $segId)
                ->whereNull('deleted_at')
                ->whereNull('asesor_id')
                ->whereNull('asesor_externo_id')
                ->update([
                    'asesor_id' => $luzId,
                    'updated_at' => $now,
                ]);

            DB::table('titulacion_tesis')
                ->where('seguimiento_id', $segId)
                ->whereNull('deleted_at')
                ->whereNull('asesor_id')
                ->whereNull('asesor_externo_id')
                ->update([
                    'asesor_id' => $luzId,
                    'updated_at' => $now,
                ]);
        }

        DB::table('titulacion_tesis')
            ->where('seguimiento_id', $segId)
            ->whereNull('deleted_at')
            ->whereNull('fecha_exposicion')
            ->update([
                'fecha_exposicion' => '2026-04-24',
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        // Corrección de ñ y asesor/fecha de exposición para 48230385
    }
};
