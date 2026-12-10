<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Firma digital (imagen, de preferencia PNG con fondo transparente) del asesor/jurado de Titulación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titulacion_asesores', function (Blueprint $table) {
            if (! Schema::hasColumn('titulacion_asesores', 'firma')) {
                $table->string('firma', 255)->nullable()->after('orcid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('titulacion_asesores', function (Blueprint $table) {
            if (Schema::hasColumn('titulacion_asesores', 'firma')) {
                $table->dropColumn('firma');
            }
        });
    }
};
