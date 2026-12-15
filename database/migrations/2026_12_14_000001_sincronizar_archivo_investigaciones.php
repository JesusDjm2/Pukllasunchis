<?php

use App\Models\Titulacion\Pti;
use App\Models\Titulacion\SeguimientoTitulacion;
use App\Models\Titulacion\Tesis;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $path = storage_path('app/plantillas_minedu/datos_archivo_investigaciones.json');
        if (! is_file($path)) {
            return;
        }

        $datos = json_decode((string) file_get_contents($path), true);
        if (! is_array($datos)) {
            return;
        }

        $usersPorDni = [];
        $docentesPorDni = [];
        foreach (User::all(['id', 'dni', 'telefono']) as $u) {
            $dni = str_pad(preg_replace('/\D+/', '', (string) ($u->dni ?? '')), 8, '0', STR_PAD_LEFT);
            if ($dni !== '00000000') {
                $usersPorDni[$dni] = $u;
                $docentesPorDni[$dni] = $u->id;
            }
        }
        $asesoresExternosIds = \App\Models\Titulacion\Asesor::pluck('id')->flip()->all();

        foreach ($datos as $dni => $info) {
            $user = $usersPorDni[$dni] ?? null;
            if (! $user) {
                continue;
            }

            if (blank($user->telefono) && ! empty($info['telefono'])) {
                $user->update(['telefono' => $info['telefono']]);
            }

            if (! empty($info['es_retirado'])) {
                $uUpd = [];
                if ($user->perfil !== 'Retirado') {
                    $uUpd['perfil'] = 'Retirado';
                }
                if ($user->condicion === 'Egresado') {
                    $uUpd['condicion'] = 'Regular';
                }
                if ($uUpd) {
                    $user->update($uUpd);
                }
            }

            $seg = SeguimientoTitulacion::with(['pti', 'tesis'])->where('user_id', $user->id)->first();
            if (! $seg) {
                $seg = SeguimientoTitulacion::create([
                    'user_id' => $user->id,
                    'estado_titulacion_id' => 1,
                ]);
            }

            $segUpd = [];
            if (blank($seg->periodo_estudios) && ! empty($info['periodo_estudios'])) {
                $segUpd['periodo_estudios'] = $info['periodo_estudios'];
            }
            if (blank($seg->numero_expediente) && ! empty($info['numero_expediente'])) {
                $segUpd['numero_expediente'] = $info['numero_expediente'];
            }
            if (! $seg->fecha_inicio && ! empty($info['fecha_inicio'])) {
                $segUpd['fecha_inicio'] = $info['fecha_inicio'];
            }
            if (! $seg->grupo_id && ! empty($info['grupo_id'])) {
                $segUpd['grupo_id'] = $info['grupo_id'];
            }
            if (! empty($info['es_retirado']) && blank($seg->observaciones)) {
                $segUpd['observaciones'] = 'Retirado(a) según Archivo Investigaciones';
            }
            if ($segUpd) {
                $seg->update($segUpd);
            }

            if (! empty($info['pti']) && is_array($info['pti'])) {
                $pInfo = $info['pti'];
                $pti = $seg->pti ?: Pti::firstOrCreate(['seguimiento_id' => $seg->id], ['numero' => 1, 'etapa' => 'bachiller']);
                $ptiUpd = [];
                foreach (['titulo', 'rd_pti', 'link_iti', 'fecha_pti', 'fecha_vencimiento'] as $campo) {
                    if (blank($pti->{$campo}) && ! empty($pInfo[$campo])) {
                        $ptiUpd[$campo] = $pInfo[$campo];
                    }
                }
                if (blank($pti->asesor_id) && blank($pti->asesor_externo_id)) {
                    if (! empty($pInfo['asesor_dni']) && isset($docentesPorDni[$pInfo['asesor_dni']])) {
                        $ptiUpd['asesor_id'] = $docentesPorDni[$pInfo['asesor_dni']];
                    } elseif (! empty($pInfo['asesor_externo_id']) && isset($asesoresExternosIds[$pInfo['asesor_externo_id']])) {
                        $ptiUpd['asesor_externo_id'] = $pInfo['asesor_externo_id'];
                    }
                }
                if ($ptiUpd) {
                    $pti->update($ptiUpd);
                }
            }

            if (! empty($info['tesis']) && is_array($info['tesis'])) {
                $tInfo = $info['tesis'];
                $tesis = $seg->tesis ?: Tesis::firstOrCreate(['seguimiento_id' => $seg->id]);
                $tUpd = [];
                foreach ([
                    'titulo', 'fecha_exposicion', 'rd_ti', 'rd_extension', 'rd_tesis',
                    'bachiller_sunedu', 'url_repositorio_ti',
                    'fecha_sustentacion', 'link_tesis', 'estado', 'url_repositorio',
                    'titulo_sunedu', 'fecha_titulo_sunedu',
                ] as $campo) {
                    if (blank($tesis->{$campo}) && ! empty($tInfo[$campo])) {
                        $tUpd[$campo] = $tInfo[$campo];
                    }
                }
                if (empty($tesis->enlaces_dictamen) && ! empty($tInfo['enlaces_dictamen'])) {
                    $tUpd['enlaces_dictamen'] = $tInfo['enlaces_dictamen'];
                }
                if (! $tesis->licenciatura_escuela && ! empty($tInfo['licenciatura_escuela'])) {
                    $tUpd['licenciatura_escuela'] = true;
                }
                if (blank($tesis->asesor_id) && blank($tesis->asesor_externo_id)) {
                    if (! empty($tInfo['asesor_dni']) && isset($docentesPorDni[$tInfo['asesor_dni']])) {
                        $tUpd['asesor_id'] = $docentesPorDni[$tInfo['asesor_dni']];
                    } elseif (! empty($tInfo['asesor_externo_id']) && isset($asesoresExternosIds[$tInfo['asesor_externo_id']])) {
                        $tUpd['asesor_externo_id'] = $tInfo['asesor_externo_id'];
                    }
                }
                if ($tUpd) {
                    $tesis->update($tUpd);
                }
            }

            $seg->refresh()->load(['pti', 'tesis', 'actas', 'resoluciones']);
            $seg->recalcularEstado();
        }
    }

    public function down(): void
    {
        // Migración de sincronización no destructiva
    }
};
