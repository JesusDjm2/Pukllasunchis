<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulario de seguimiento editable por Coordinación.
 *
 *  - egresado_formularios: una plantilla base (campana_id NULL) y una copia por campaña. Guarda solo lo editable:
 *    textos y ayudas de las preguntas del núcleo, cuáles opcionales se ocultan y las preguntas propias de la campaña.
 *  - egresado_perfil_versiones y egresado_respuestas_publicas: cada respuesta queda ligada a su campaña y a la versión
 *    del formulario con que se respondió.
 *
 * Aditiva: no modifica ni borra datos existentes; down() quita solo lo que agrega.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('egresado_formularios')) {
            Schema::create('egresado_formularios', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campana_id')->nullable()->unique()->constrained('egresado_campanas')->cascadeOnDelete();
                $table->longText('estructura');
                $table->unsignedInteger('version')->default(1);
                $table->foreignId('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('egresado_perfil_versiones')) {
            Schema::table('egresado_perfil_versiones', function (Blueprint $table) {
                if (! Schema::hasColumn('egresado_perfil_versiones', 'campana_id')) {
                    $table->unsignedBigInteger('campana_id')->nullable()->after('canal')->index();
                }
                if (! Schema::hasColumn('egresado_perfil_versiones', 'formulario_id')) {
                    $table->unsignedBigInteger('formulario_id')->nullable()->after('campana_id');
                }
                if (! Schema::hasColumn('egresado_perfil_versiones', 'formulario_version')) {
                    $table->unsignedInteger('formulario_version')->nullable()->after('formulario_id');
                }
            });
        }

        if (Schema::hasTable('egresado_respuestas_publicas')) {
            Schema::table('egresado_respuestas_publicas', function (Blueprint $table) {
                if (! Schema::hasColumn('egresado_respuestas_publicas', 'formulario_id')) {
                    $table->unsignedBigInteger('formulario_id')->nullable()->after('campana_id');
                }
                if (! Schema::hasColumn('egresado_respuestas_publicas', 'formulario_version')) {
                    $table->unsignedInteger('formulario_version')->nullable()->after('formulario_id');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['egresado_respuestas_publicas' => ['formulario_version', 'formulario_id'],
                  'egresado_perfil_versiones' => ['formulario_version', 'formulario_id', 'campana_id']] as $tabla => $columnas) {
            if (! Schema::hasTable($tabla)) continue;
            Schema::table($tabla, function (Blueprint $table) use ($tabla, $columnas) {
                if (in_array('campana_id', $columnas, true) && Schema::hasColumn($tabla, 'campana_id')) {
                    $table->dropIndex([ 'campana_id' ]);
                }
                foreach ($columnas as $c) {
                    if (Schema::hasColumn($tabla, $c)) $table->dropColumn($c);
                }
            });
        }
        Schema::dropIfExists('egresado_formularios');
    }
};
