<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('admin_fids', 'beca_habilitada')) {
            Schema::table('admin_fids', function (Blueprint $table) {
                $table->boolean('beca_habilitada')->default(false)->after('estado');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('admin_fids', 'beca_habilitada')) {
            Schema::table('admin_fids', function (Blueprint $table) {
                $table->dropColumn('beca_habilitada');
            });
        }
    }
};
