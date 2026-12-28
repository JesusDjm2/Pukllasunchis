<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ce_ejercicios', 'explicacion')) {
            Schema::table('ce_ejercicios', function (Blueprint $table) {
                $table->text('explicacion')->nullable()->after('respuesta_correcta');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ce_ejercicios', 'explicacion')) {
            Schema::table('ce_ejercicios', function (Blueprint $table) {
                $table->dropColumn('explicacion');
            });
        }
    }
};
