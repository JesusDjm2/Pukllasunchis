<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('taqe_valoraciones')) {
            Schema::create('taqe_valoraciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('taqe_grupo_id')->constrained('taqe_grupos')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('rol_evaluador', 30); // encargado | organizador | super-admin
                $table->unsignedTinyInteger('puntaje'); // 1 a 5
                $table->text('comentario')->nullable();
                $table->timestamps();

                $table->unique(['taqe_grupo_id', 'user_id']);
            });
        }

        Schema::table('taqe_grupos', function (Blueprint $table) {
            if (! Schema::hasColumn('taqe_grupos', 'seleccionado_repositorio')) {
                $table->boolean('seleccionado_repositorio')->default(false)->after('entregado_at');
            }
            if (! Schema::hasColumn('taqe_grupos', 'seleccionado_por_user_id')) {
                $table->foreignId('seleccionado_por_user_id')->nullable()->after('seleccionado_repositorio')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('taqe_grupos', 'seleccionado_at')) {
                $table->timestamp('seleccionado_at')->nullable()->after('seleccionado_por_user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('taqe_grupos', function (Blueprint $table) {
            foreach (['seleccionado_por_user_id', 'seleccionado_repositorio', 'seleccionado_at'] as $col) {
                if (Schema::hasColumn('taqe_grupos', $col)) {
                    if ($col === 'seleccionado_por_user_id') {
                        $table->dropForeign(['seleccionado_por_user_id']);
                    }
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('taqe_valoraciones');
    }
};
