<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titulacion_asesores', function (Blueprint $table) {
            if (! Schema::hasColumn('titulacion_asesores', 'orcid')) {
                $table->string('orcid', 50)->nullable()->after('dni');
            }
        });
    }

    public function down(): void
    {
        Schema::table('titulacion_asesores', function (Blueprint $table) {
            if (Schema::hasColumn('titulacion_asesores', 'orcid')) {
                $table->dropColumn('orcid');
            }
        });
    }
};
