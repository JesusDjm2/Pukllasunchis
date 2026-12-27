<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titulacion_tesis', function (Blueprint $table) {
            $table->longText('flujo_dictamen')->nullable()->after('enlaces_dictamen');
        });
    }

    public function down(): void
    {
        Schema::table('titulacion_tesis', function (Blueprint $table) {
            $table->dropColumn('flujo_dictamen');
        });
    }
};
