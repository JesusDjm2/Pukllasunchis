<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('titulacion_ptis', 'tipo_trabajo')) {
            Schema::table('titulacion_ptis', function (Blueprint $table) {
                $table->string('tipo_trabajo', 80)->nullable()->after('titulo');
            });
        }

        if (! Schema::hasColumn('titulacion_tesis', 'tipo_trabajo')) {
            Schema::table('titulacion_tesis', function (Blueprint $table) {
                $table->string('tipo_trabajo', 80)->nullable()->after('titulo');
            });
        }

        if (! Schema::hasTable('titulacion_publicaciones')) {
            Schema::create('titulacion_publicaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('seguimiento_id')->nullable()->constrained('seguimiento_titulacion')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('anio_egreso', 10)->nullable();
                $table->string('anio_diploma', 10)->nullable();
                $table->text('titulo');
                $table->string('tipo_publicacion', 80);
                $table->string('numero_autores', 40);
                $table->string('nombre_revista', 255);
                $table->string('issn_isbn', 80);
                $table->string('fecha_publicacion', 20);
                $table->string('doi_url', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('titulacion_publicaciones');

        if (Schema::hasColumn('titulacion_tesis', 'tipo_trabajo')) {
            Schema::table('titulacion_tesis', function (Blueprint $table) {
                $table->dropColumn('tipo_trabajo');
            });
        }

        if (Schema::hasColumn('titulacion_ptis', 'tipo_trabajo')) {
            Schema::table('titulacion_ptis', function (Blueprint $table) {
                $table->dropColumn('tipo_trabajo');
            });
        }
    }
};
