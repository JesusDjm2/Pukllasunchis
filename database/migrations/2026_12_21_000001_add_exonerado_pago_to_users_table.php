<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'exonerado_pago')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('exonerado_pago')->default(false)->after('beca');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'exonerado_pago')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('exonerado_pago');
            });
        }
    }
};
