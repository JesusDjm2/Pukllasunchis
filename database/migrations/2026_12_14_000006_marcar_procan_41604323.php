<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $userId = DB::table('users')->where('dni', '41604323')->value('id');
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

        DB::table('seguimiento_titulacion')
            ->where('id', $segId)
            ->update([
                'es_procan' => true,
                'updated_at' => now(),
            ]);

        DB::table('titulacion_tesis')
            ->where('seguimiento_id', $segId)
            ->whereNull('deleted_at')
            ->where('rd_ti', 'No corresponde')
            ->update([
                'rd_ti' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $userId = DB::table('users')->where('dni', '41604323')->value('id');
        if (! $userId) {
            return;
        }

        DB::table('seguimiento_titulacion')
            ->where('user_id', $userId)
            ->update([
                'es_procan' => false,
                'updated_at' => now(),
            ]);
    }
};
