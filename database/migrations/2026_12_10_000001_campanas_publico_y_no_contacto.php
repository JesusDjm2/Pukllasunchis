<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Flujo de campañas de Seguimiento de egresados reordenado (10/12/2026):
 * - egresado_campanas.publico: a quiénes va dirigida la campaña (modalidades FID/PPD, años de egreso, programas).
 *   Vacío = todos los egresados. Define quién ve el formulario en su intranet y el filtro inicial al asignar.
 * - egresado_campana_asignaciones.no_contacto_*: el docente registra que no pudo contactar al egresado y por qué.
 *   Si después el formulario se completa, la respuesta prevalece.
 * Solo agrega columnas (nullable); down() las quita.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('egresado_campanas') && ! Schema::hasColumn('egresado_campanas', 'publico')) {
            Schema::table('egresado_campanas', function (Blueprint $table) {
                $table->json('publico')->nullable()->after('descripcion');
            });
        }

        if (Schema::hasTable('egresado_campana_asignaciones') && ! Schema::hasColumn('egresado_campana_asignaciones', 'no_contacto_motivo')) {
            Schema::table('egresado_campana_asignaciones', function (Blueprint $table) {
                $table->string('no_contacto_motivo', 40)->nullable()->after('observaciones');
                $table->text('no_contacto_detalle')->nullable()->after('no_contacto_motivo');
                $table->timestamp('no_contacto_at')->nullable()->after('no_contacto_detalle');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('egresado_campana_asignaciones', 'no_contacto_motivo')) {
            Schema::table('egresado_campana_asignaciones', function (Blueprint $table) {
                $table->dropColumn(['no_contacto_motivo', 'no_contacto_detalle', 'no_contacto_at']);
            });
        }
        if (Schema::hasColumn('egresado_campanas', 'publico')) {
            Schema::table('egresado_campanas', function (Blueprint $table) {
                $table->dropColumn('publico');
            });
        }
    }
};
