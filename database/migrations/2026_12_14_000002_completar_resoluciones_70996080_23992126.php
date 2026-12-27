<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $registros = [
            '70996080' => [
                'rd_pti' => 'RD 0319-PPP-PTI  RAMOS CHOSEC, PATRICK ANDERSON y Yabar Amezquita, Irina.pdf',
                'resoluciones' => [
                    [
                        'tipo' => 'PTI',
                        'numero_rd' => 'RD 0319-PPP-PTI  RAMOS CHOSEC, PATRICK ANDERSON y Yabar Amezquita, Irina.pdf',
                        'archivo' => 'https://drive.google.com/open?id=1n0TqGNpHL1La8ayZ2GnQjSiIrP5YI7f6&usp=drive_copy',
                    ],
                    [
                        'tipo' => 'Exposicion',
                        'numero_rd' => 'RD - 0332 APROB. DE EXPOSICION (PPD) Ramos Chosec, Patrick Anderson  y Yabar Amezquita, Irina.pdf',
                        'archivo' => 'https://drive.google.com/open?id=1zPnDFjpqEXlBoVOQRMeKh_Ag7kdmvaYg&usp=drive_copy',
                    ],
                    [
                        'tipo' => 'Tesis',
                        'numero_rd' => 'RD- 120 APROB. SUSTENTACION RAMOS CHOSEC, PATRICK ANDERSON Y YABAR AMEZQUITA, IRINA.pdf',
                        'archivo' => 'https://drive.google.com/open?id=158-MXSLwx778YfqvMHVFThh7aqf5vT3w&usp=drive_copy',
                    ],
                ],
            ],
            '23992126' => [
                'rd_pti' => 'RD- 013 APROB. PTI-PPD  KANCHA LATORRE, SOFIA JUANA; CAYO QUISPE, JUAN DIEGO; y ORTIZ APAZA, KAROL YOSELYNE.docx.pdf',
                'resoluciones' => [
                    [
                        'tipo' => 'PTI',
                        'numero_rd' => 'RD- 013 APROB. PTI-PPD  KANCHA LATORRE, SOFIA JUANA; CAYO QUISPE, JUAN DIEGO; y ORTIZ APAZA, KAROL YOSELYNE.docx.pdf',
                        'archivo' => 'https://drive.google.com/open?id=1EQ8f_-mqmzjKw4tRz49ELEWnQ6cyRENr&usp=drive_copy',
                    ],
                    [
                        'tipo' => 'Exposicion',
                        'numero_rd' => 'RD-33 APROB.EXPOSICION KANCHA LATORRE, SOFIA JUANA CAYO QUISPE, JUAN DIEGO; Y ORTIZ APAZA, KAROL YOSELYNE.pdf',
                        'archivo' => 'https://drive.google.com/open?id=1sOC_u5WkFqC21Ji9AaRPK3KiS1c7dhzf&usp=drive_copy',
                    ],
                ],
            ],
        ];

        foreach ($registros as $dni => $info) {
            $userId = DB::table('users')->where('dni', $dni)->value('id');
            if (! $userId) {
                continue;
            }

            $segId = DB::table('seguimiento_titulacion')
                ->where('user_id', $userId)
                ->whereNull('deleted_at')
                ->value('id');

            if (! $segId) {
                continue;
            }

            DB::table('titulacion_ptis')
                ->where('seguimiento_id', $segId)
                ->whereNull('deleted_at')
                ->update([
                    'rd_pti' => $info['rd_pti'],
                    'updated_at' => $now,
                ]);

            foreach ($info['resoluciones'] as $res) {
                $existe = DB::table('titulacion_resoluciones')
                    ->where('seguimiento_id', $segId)
                    ->where('tipo', $res['tipo'])
                    ->whereNull('deleted_at')
                    ->exists();

                if (! $existe) {
                    DB::table('titulacion_resoluciones')->insert([
                        'seguimiento_id' => $segId,
                        'tipo' => $res['tipo'],
                        'numero_rd' => $res['numero_rd'],
                        'archivo' => $res['archivo'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $userIds = DB::table('users')->whereIn('dni', ['70996080', '23992126'])->pluck('id');
        $segIds = DB::table('seguimiento_titulacion')->whereIn('user_id', $userIds)->pluck('id');

        DB::table('titulacion_resoluciones')
            ->whereIn('seguimiento_id', $segIds)
            ->delete();
    }
};
