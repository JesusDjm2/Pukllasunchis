<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('postulantes_regulars', function (Blueprint $table) {
            if (! Schema::hasColumn('postulantes_regulars', 'motivo_observacion')) {
                $table->text('motivo_observacion')->nullable()->after('observaciones');
            }
            if (! Schema::hasColumn('postulantes_regulars', 'observado_at')) {
                $table->timestamp('observado_at')->nullable()->after('motivo_observacion');
            }
        });

        Schema::table('postulantes_ppds', function (Blueprint $table) {
            if (! Schema::hasColumn('postulantes_ppds', 'observaciones')) {
                $table->boolean('observaciones')->default(false)->after('enviado');
            }
            if (! Schema::hasColumn('postulantes_ppds', 'motivo_observacion')) {
                $table->text('motivo_observacion')->nullable()->after('observaciones');
            }
            if (! Schema::hasColumn('postulantes_ppds', 'observado_at')) {
                $table->timestamp('observado_at')->nullable()->after('motivo_observacion');
            }
        });
    }

    public function down(): void
    {
        Schema::table('postulantes_regulars', function (Blueprint $table) {
            $cols = array_filter(['motivo_observacion', 'observado_at'], fn ($c) => Schema::hasColumn('postulantes_regulars', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('postulantes_ppds', function (Blueprint $table) {
            $cols = array_filter(['observaciones', 'motivo_observacion', 'observado_at'], fn ($c) => Schema::hasColumn('postulantes_ppds', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
