<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('seguimiento_titulacion', 'es_procan')) {
            Schema::table('seguimiento_titulacion', function (Blueprint $table) {
                $table->boolean('es_procan')->default(false)->after('estado_titulacion_id');
            });
        }

        // Migrar registros existentes marcados con PROCAM/PROCAN en rd_ti (ej. 43522745)
        $segIds = DB::table('titulacion_tesis')
            ->whereRaw("UPPER(TRIM(COALESCE(rd_ti, ''))) IN ('PROCAM', 'PROCAN')")
            ->whereNull('deleted_at')
            ->pluck('seguimiento_id');

        if ($segIds->isNotEmpty()) {
            DB::table('seguimiento_titulacion')
                ->whereIn('id', $segIds)
                ->update([
                    'es_procan' => true,
                    'updated_at' => now(),
                ]);

            DB::table('titulacion_tesis')
                ->whereIn('seguimiento_id', $segIds)
                ->whereRaw("UPPER(TRIM(COALESCE(rd_ti, ''))) IN ('PROCAM', 'PROCAN')")
                ->update([
                    'rd_ti' => null,
                    'updated_at' => now(),
                ]);

            // Recalcular estado de los seguimientos migrados
            $bachillerId = DB::table('estados_titulacion')->where('clave', 'bachiller')->value('id');
            if ($bachillerId) {
                DB::table('seguimiento_titulacion')
                    ->whereIn('id', $segIds)
                    ->whereNotIn('estado_titulacion_id', [5, 6])
                    ->update(['estado_titulacion_id' => $bachillerId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seguimiento_titulacion', 'es_procan')) {
            Schema::table('seguimiento_titulacion', function (Blueprint $table) {
                $table->dropColumn('es_procan');
            });
        }
    }
};
