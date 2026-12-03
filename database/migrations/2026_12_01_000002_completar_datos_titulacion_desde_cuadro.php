<?php

use App\Models\Titulacion\SeguimientoTitulacion;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $path = storage_path('app/plantillas_minedu/datos_recuperados_cuadro.json');
        if (! is_file($path)) {
            return;
        }

        $datos = json_decode((string) file_get_contents($path), true);
        if (! is_array($datos)) {
            return;
        }

        $seguimientos = SeguimientoTitulacion::with(['user', 'pti'])->get();
        foreach ($seguimientos as $seg) {
            $dni = str_pad(preg_replace('/\D+/', '', (string) ($seg->user->dni ?? '')), 8, '0', STR_PAD_LEFT);
            if ($dni === '00000000' || ! isset($datos[$dni])) {
                continue;
            }

            $info = $datos[$dni];

            if (blank($seg->periodo_estudios) && ! empty($info['periodo_estudios'])) {
                $seg->periodo_estudios = $info['periodo_estudios'];
                $seg->save();
            }

            if ($seg->pti && ! $seg->pti->fecha_pti && ! empty($info['fecha_pti'])) {
                $seg->pti->fecha_pti = $info['fecha_pti'];
                if (! $seg->pti->fecha_vencimiento) {
                    $seg->pti->fecha_vencimiento = Carbon::parse($info['fecha_pti'])->addYears(2)->format('Y-m-d');
                }
                $seg->pti->save();
            }
        }
    }

    public function down(): void
    {
        // Migración de completado de datos: no destructiva
    }
};
