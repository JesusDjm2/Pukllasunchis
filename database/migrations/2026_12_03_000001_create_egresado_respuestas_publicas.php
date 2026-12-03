<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encuesta de seguimiento sin iniciar sesión (formulario público con DNI).
 *
 * - egresado_respuestas_publicas: lo que responde un egresado sin sesión queda «por verificar». Pasa a su perfil
 *   cuando Coordinación lo valida o cuando el propio egresado lo confirma al entrar a su cuenta.
 * - egresado_perfil_versiones.canal: de dónde vino cada versión del perfil (egresado, entrevista o formulario público),
 *   para la bandeja de respuestas.
 *
 * Aditiva y reversible: down() solo quita lo que esta migración agrega.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('egresado_respuestas_publicas')) {
            Schema::create('egresado_respuestas_publicas', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->index();          // egresado identificado por DNI
                $t->unsignedBigInteger('campana_id')->nullable()->index();
                $t->json('datos');                                     // solo lo que respondió (sin campos vacíos)
                $t->string('estado', 20)->default('por_verificar')->index(); // por_verificar | validada | confirmada | descartada
                $t->unsignedBigInteger('revisado_por')->nullable();   // Coordinación (validada/descartada) o el egresado (confirmada)
                $t->timestamp('revisado_at')->nullable();
                $t->string('motivo', 500)->nullable();                // motivo al descartar
                $t->timestamps();
            });
        }

        if (Schema::hasTable('egresado_perfil_versiones') && ! Schema::hasColumn('egresado_perfil_versiones', 'canal')) {
            Schema::table('egresado_perfil_versiones', function (Blueprint $t) {
                $t->string('canal', 30)->nullable()->after('registrado_por'); // egresado | entrevista | formulario_publico
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('egresado_perfil_versiones') && Schema::hasColumn('egresado_perfil_versiones', 'canal')) {
            Schema::table('egresado_perfil_versiones', fn (Blueprint $t) => $t->dropColumn('canal'));
        }
        Schema::dropIfExists('egresado_respuestas_publicas');
    }
};
