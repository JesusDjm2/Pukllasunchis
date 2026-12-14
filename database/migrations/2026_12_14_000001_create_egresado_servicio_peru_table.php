<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento del Compromiso de Servicio al Perú (becas PRONABEC) de los egresados: un registro por persona,
 * importado del Excel de Coordinación y editable desde Seguimiento de egresados.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('egresado_servicio_peru')) return;

        Schema::create('egresado_servicio_peru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('no_ubicable')->default(false);
            $table->boolean('extension_solicitada')->default(false);
            $table->boolean('extension_aceptada')->default(false);
            $table->string('segunda_extension', 10)->nullable();      // X = la pidió · NC = no corresponde
            $table->string('estado_servicio', 20)->nullable();        // no · intencion · constancias · proceso · logrado
            $table->string('ayuda_tramite', 80)->nullable();
            $table->string('documentos_pronabec', 80)->nullable();    // «X», «X (feb)»…: presentó documentos del C.S.P.
            $table->boolean('tiene_resolucion')->default(false);
            $table->string('resolucion', 200)->nullable();
            $table->text('trabajo')->nullable();
            $table->text('observaciones_2025')->nullable();
            $table->text('observaciones_2026')->nullable();
            $table->string('fuente', 150)->nullable();
            $table->date('fecha_corte')->nullable();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('estado_servicio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egresado_servicio_peru');
    }
};
