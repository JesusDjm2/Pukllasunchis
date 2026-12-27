<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('postulantes_ppds', 'admin_ppds_id')) {
            Schema::table('postulantes_ppds', function (Blueprint $table) {
                $table->foreignId('admin_ppds_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('admin_ppds')
                    ->nullOnDelete();
            });
        }

        // Reemplazar índices únicos globales por índices únicos por periodo (para permitir re-postular en años futuros)
        $indexes = collect(DB::select('SHOW INDEX FROM postulantes_ppds'))->pluck('Key_name')->unique();

        Schema::table('postulantes_ppds', function (Blueprint $table) use ($indexes) {
            if ($indexes->contains('postulantes_ppds_email_unique')) {
                $table->dropUnique('postulantes_ppds_email_unique');
            }
            if ($indexes->contains('postulantes_ppds_dni_unique')) {
                $table->dropUnique('postulantes_ppds_dni_unique');
            }
            if (! $indexes->contains('postulantes_ppds_periodo_email_unique')) {
                $table->unique(['admin_ppds_id', 'email'], 'postulantes_ppds_periodo_email_unique');
            }
            if (! $indexes->contains('postulantes_ppds_periodo_dni_unique')) {
                $table->unique(['admin_ppds_id', 'dni'], 'postulantes_ppds_periodo_dni_unique');
            }
        });

        // Asociar registros PPD existentes sin periodo a Admisión PPD 2026 (o el primer periodo PPD disponible)
        $periodo2026Id = DB::table('admin_ppds')->where('anio', 2026)->value('id')
            ?? DB::table('admin_ppds')->orderBy('id')->value('id');

        if ($periodo2026Id) {
            DB::table('postulantes_ppds')
                ->whereNull('admin_ppds_id')
                ->update(['admin_ppds_id' => $periodo2026Id]);
        }
    }

    public function down(): void
    {
        $indexes = collect(DB::select('SHOW INDEX FROM postulantes_ppds'))->pluck('Key_name')->unique();

        Schema::table('postulantes_ppds', function (Blueprint $table) use ($indexes) {
            if ($indexes->contains('postulantes_ppds_periodo_email_unique')) {
                $table->dropUnique('postulantes_ppds_periodo_email_unique');
            }
            if ($indexes->contains('postulantes_ppds_periodo_dni_unique')) {
                $table->dropUnique('postulantes_ppds_periodo_dni_unique');
            }
        });

        if (Schema::hasColumn('postulantes_ppds', 'admin_ppds_id')) {
            Schema::table('postulantes_ppds', function (Blueprint $table) {
                $table->dropConstrainedForeignId('admin_ppds_id');
            });
        }
    }
};
