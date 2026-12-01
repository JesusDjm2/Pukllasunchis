<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taqe_grupos', function (Blueprint $table) {
            $table->string('titulo_investigacion', 500)->nullable()->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('taqe_grupos', function (Blueprint $table) {
            $table->dropColumn('titulo_investigacion');
        });
    }
};
