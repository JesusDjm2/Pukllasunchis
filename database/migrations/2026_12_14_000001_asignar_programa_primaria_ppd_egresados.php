<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $programaId = DB::table('programas')
            ->where('nivel', 'PRIMARIA')
            ->where('modalidad', 'PPD')
            ->where('eib', false)
            ->value('id');

        if (! $programaId) {
            return;
        }

        DB::table('users')
            ->whereIn('dni', ['70996080', '23992126'])
            ->whereNull('programa_id')
            ->update([
                'programa_id' => $programaId,
                'updated_at' => now(),
            ]);

        DB::table('users')
            ->whereIn('dni', ['70996080', '23992126'])
            ->whereNull('perfil')
            ->update([
                'perfil' => 'Egresado',
                'updated_at' => now(),
            ]);

        // Completar título en PTI si está vacío y ya existe en Tesis (ej. 23992126)
        $userIds = DB::table('users')
            ->whereIn('dni', ['70996080', '23992126'])
            ->pluck('id');

        $seguimientoIds = DB::table('seguimiento_titulacion')
            ->whereIn('user_id', $userIds)
            ->pluck('id');

        foreach ($seguimientoIds as $segId) {
            $tituloTesis = DB::table('titulacion_tesis')
                ->where('seguimiento_id', $segId)
                ->value('titulo');

            if ($tituloTesis) {
                DB::table('titulacion_ptis')
                    ->where('seguimiento_id', $segId)
                    ->whereNull('titulo')
                    ->update([
                        'titulo' => $tituloTesis,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('users')
            ->whereIn('dni', ['70996080', '23992126'])
            ->update([
                'programa_id' => null,
                'updated_at' => now(),
            ]);
    }
};
