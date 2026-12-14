<?php

namespace App\Services\SeguimientoEgresado;

use App\Models\SeguimientoEgresado\Campana;
use App\Models\User;
use App\Notifications\SeguimientoCampanaAviso;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Avisos de una campaña a los egresados que aún no respondieron (campanita + correo).
 *
 * En producción no hay cron ni worker de colas: Coordinación envía con un botón y el envío va por tandas
 * (TANDA personas por clic) para no pasar el tiempo máximo de la petición. Nada se envía dos veces:
 * - «apertura»: una sola vez por persona y campaña;
 * - «recordatorio»: no a quien recibió cualquier aviso de esta campaña en los últimos DIAS_ENTRE días.
 * Lo ya enviado se lee de la tabla «notifications» (sin tabla nueva).
 */
class CampanaAvisosService
{
    public const TANDA = 25;
    public const DIAS_ENTRE = 3;
    public const TIPOS = ['apertura' => 'Aviso de apertura', 'recordatorio' => 'Recordatorio'];

    public function __construct(private CampanaFlujoService $flujo) {}

    /** Avisos ya enviados de la campaña: user_id => fecha del último. Opcionalmente solo de un tipo. */
    public function enviados(Campana $campana, ?string $tipo = null): Collection
    {
        return DB::table('notifications')
            ->where('type', SeguimientoCampanaAviso::class)
            ->where('notifiable_type', User::class)
            ->where('data', 'like', '{"campana_id":' . (int) $campana->id . ',%')
            ->when($tipo, fn ($q) => $q->where('data', 'like', '%"tipo":"' . $tipo . '"%'))
            ->groupBy('notifiable_id')
            ->selectRaw('notifiable_id, MAX(created_at) AS ultimo')
            ->pluck('ultimo', 'notifiable_id');
    }

    /**
     * Estado de los avisos de la campaña para la pantalla Avance.
     *
     * @return array{puede:bool, motivo:?string, pendientes:int, sin_correo:int, por_avisar:array<string,int>, avisados:int, ultimo:?string, sugerido:string}
     */
    public function estado(Campana $campana, ?Collection $filas = null): array
    {
        $filas ??= $this->flujo->filasCampana($campana);
        $pendientes = $filas->where('estado', 'pendiente');
        $enviados = $this->enviados($campana);

        return [
            'puede' => $this->motivoBloqueo($campana) === null,
            'motivo' => $this->motivoBloqueo($campana),
            'pendientes' => $pendientes->count(),
            'sin_correo' => $pendientes->filter(fn ($f) => ! SeguimientoCampanaAviso::correoValido($f['email'] ?? null))->count(),
            'por_avisar' => collect(self::TIPOS)->map(fn ($t, $tipo) => $this->destinatarios($campana, $tipo, $filas)->count())->all(),
            'avisados' => $enviados->count(),
            'ultimo' => $enviados->max(),
            'sugerido' => $enviados->isEmpty() ? 'apertura' : 'recordatorio',
        ];
    }

    /** Por qué no se puede avisar (null si se puede). */
    public function motivoBloqueo(Campana $campana): ?string
    {
        return match (true) {
            (bool) $campana->es_ensayo => 'Es una campaña de ensayo: no se avisa a los egresados.',
            ! $campana->enCurso() => 'Solo se avisa mientras la campaña está en curso (revisa sus fechas).',
            default => null,
        };
    }

    /** Ids de quienes recibirían este tipo de aviso ahora (pendientes sin aviso reciente). */
    public function destinatarios(Campana $campana, string $tipo, ?Collection $filas = null): Collection
    {
        $filas ??= $this->flujo->filasCampana($campana);
        $excluir = $tipo === 'apertura'
            ? $this->enviados($campana, 'apertura')->keys()
            : $this->enviados($campana)->filter(fn ($f) => $f >= now()->subDays(self::DIAS_ENTRE)->toDateTimeString())->keys();
        $excluir = $excluir->map(fn ($id) => (int) $id)->flip();

        return $filas->where('estado', 'pendiente')->pluck('user_id')
            ->reject(fn ($id) => $excluir->has((int) $id))->values();
    }

    /**
     * Envía una tanda del aviso. Cada persona por separado: si su correo falla, igual queda el aviso en su campanita.
     *
     * @return array{enviados:int, correos:int, fallidos:int, quedan:int}
     */
    public function enviar(Campana $campana, string $tipo): array
    {
        abort_unless(isset(self::TIPOS[$tipo]), 422);
        abort_if(($motivo = $this->motivoBloqueo($campana)) !== null, 422, $motivo);

        $ids = $this->destinatarios($campana, $tipo);
        $tanda = User::whereIn('id', $ids->take(self::TANDA)->all() ?: [0])->get(['id', 'name', 'email']);
        @set_time_limit(180);

        $enviados = $correos = $fallidos = 0;
        foreach ($tanda as $u) {
            $aviso = new SeguimientoCampanaAviso($campana, $tipo);
            try {
                $u->notifyNow($aviso, ['database']);
                $enviados++;
            } catch (\Throwable $e) {
                Log::warning('Seguimiento: no se pudo guardar el aviso', ['user_id' => $u->id, 'error' => $e->getMessage()]);
                $fallidos++;
                continue;
            }
            if (SeguimientoCampanaAviso::correoValido($u->email)) {
                try {
                    $u->notifyNow($aviso, ['mail']);
                    $correos++;
                } catch (\Throwable $e) {
                    Log::warning('Seguimiento: no se pudo enviar el correo del aviso', ['user_id' => $u->id, 'error' => $e->getMessage()]);
                }
            }
        }

        return ['enviados' => $enviados, 'correos' => $correos, 'fallidos' => $fallidos, 'quedan' => max(0, $ids->count() - $tanda->count())];
    }
}
