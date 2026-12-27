<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $programaId = DB::table('programas')
            ->where('nivel', 'PRIMARIA')
            ->where('modalidad', 'PPD')
            ->where('eib', true)
            ->value('id');

        if ($programaId) {
            DB::table('users')
                ->where('dni', '23992622')
                ->whereNull('programa_id')
                ->update([
                    'programa_id' => $programaId,
                    'updated_at' => $now,
                ]);
        }

        DB::table('users')
            ->where('dni', '23992622')
            ->whereNull('perfil')
            ->update([
                'perfil' => 'Egresado',
                'updated_at' => $now,
            ]);

        $userId = DB::table('users')->where('dni', '23992622')->value('id');
        if (! $userId) {
            return;
        }

        $segId = DB::table('seguimiento_titulacion')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->value('id');

        if (! $segId) {
            return;
        }

        // Asesora Eutropia Delgado Castro (id=3)
        $asesorExtId = DB::table('titulacion_asesores')
            ->where('apellidos', 'like', '%Delgado Castro%')
            ->where('nombres', 'like', '%Eutropia%')
            ->value('id') ?? 3;

        $rdPti = 'RD-16 APROB.  PTI SULLCA TITO, HERNAN Y TORRES ARAUJO LUIS ALBER.pdf';
        $driveUrl = 'https://drive.google.com/file/d/1yisj2-we6TAWONaqZiDRe06b0Y8vAX5P/view?usp=sharing';

        DB::table('titulacion_ptis')
            ->where('seguimiento_id', $segId)
            ->whereNull('deleted_at')
            ->update([
                'rd_pti' => $rdPti,
                'asesor_externo_id' => DB::raw("COALESCE(asesor_externo_id, {$asesorExtId})"),
                'updated_at' => $now,
            ]);

        DB::table('titulacion_tesis')
            ->where('seguimiento_id', $segId)
            ->whereNull('deleted_at')
            ->whereNull('asesor_id')
            ->whereNull('asesor_externo_id')
            ->update([
                'asesor_externo_id' => $asesorExtId,
                'updated_at' => $now,
            ]);

        $existeRes = DB::table('titulacion_resoluciones')
            ->where('seguimiento_id', $segId)
            ->where('tipo', 'PTI')
            ->whereNull('deleted_at')
            ->exists();

        if (! $existeRes) {
            DB::table('titulacion_resoluciones')->insert([
                'seguimiento_id' => $segId,
                'tipo' => 'PTI',
                'numero_rd' => $rdPti,
                'archivo' => $driveUrl,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $userId = DB::table('users')->where('dni', '23992622')->value('id');
        if (! $userId) {
            return;
        }

        $segId = DB::table('seguimiento_titulacion')
            ->where('user_id', $userId)
            ->value('id');

        if ($segId) {
            DB::table('titulacion_resoluciones')
                ->where('seguimiento_id', $segId)
                ->where('tipo', 'PTI')
                ->delete();
        }
    }
};
