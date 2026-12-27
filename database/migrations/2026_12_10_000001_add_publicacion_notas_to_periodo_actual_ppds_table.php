<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fechas de publicación de notas PPD, una por semestre (Ciclo I / Ciclo II): desde ese día el alumno
 * ve sus notas; el docente califica y edita siempre. Sin fecha = aún no publicadas.
 * Los períodos ya existentes quedan publicados desde hoy, para que nadie deje de ver lo que ya veía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periodo_actual_ppds', function (Blueprint $table) {
            $table->date('publicacion_notas_1')->nullable()->after('semestre_matricula');
            $table->date('publicacion_notas_2')->nullable()->after('publicacion_notas_1');
        });
        DB::table('periodo_actual_ppds')->update(['publicacion_notas_1' => now()->toDateString(), 'publicacion_notas_2' => now()->toDateString()]);
    }

    public function down(): void
    {
        Schema::table('periodo_actual_ppds', function (Blueprint $table) {
            $table->dropColumn(['publicacion_notas_1', 'publicacion_notas_2']);
        });
    }
};
