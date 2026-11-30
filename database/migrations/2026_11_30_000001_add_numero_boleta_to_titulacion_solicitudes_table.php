<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titulacion_solicitudes', function (Blueprint $table) {
            $table->string('numero_boleta', 60)->nullable()->after('comprobante')->index();
        });
    }

    public function down(): void
    {
        Schema::table('titulacion_solicitudes', function (Blueprint $table) {
            $table->dropIndex(['numero_boleta']);
            $table->dropColumn('numero_boleta');
        });
    }
};
