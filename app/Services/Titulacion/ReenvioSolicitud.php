<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\CartaAceptacion;
use App\Models\Titulacion\Solicitud;
use App\Models\User;

/**
 * Permite que Secretaría habilite un nuevo envío sobre cualquier solicitud o carta
 * ya atendida/emitida, sin borrar ni perder el historial ni las RD anteriores.
 */
class ReenvioSolicitud
{
    public static function habilitado(Solicitud|CartaAceptacion|null $registro): bool
    {
        if (! $registro) {
            return false;
        }
        if ($registro instanceof CartaAceptacion) {
            return (bool) ($registro->datos_extra['reenvio_habilitado'] ?? false);
        }

        return (bool) ($registro->datos['reenvio_habilitado'] ?? false);
    }

    public static function motivo(Solicitud|CartaAceptacion|null $registro): ?string
    {
        if (! $registro) {
            return null;
        }

        return $registro instanceof CartaAceptacion
            ? ($registro->datos_extra['reenvio_motivo'] ?? null)
            : ($registro->datos['reenvio_motivo'] ?? null);
    }

    public static function habilitarSolicitud(Solicitud $solicitud, User $secretaria, ?string $motivo = null): void
    {
        $datos = $solicitud->datos ?? [];
        $datos['reenvio_habilitado'] = true;
        $datos['reenvio_por'] = trim($secretaria->apellidos.' '.$secretaria->name);
        $datos['reenvio_en'] = now()->format('d/m/Y H:i');
        $datos['reenvio_motivo'] = filled($motivo) ? trim($motivo) : null;

        $solicitud->update(['datos' => $datos]);
    }

    public static function deshabilitarSolicitud(?Solicitud $solicitud): void
    {
        if (! $solicitud || ! self::habilitado($solicitud)) {
            return;
        }
        $datos = $solicitud->datos ?? [];
        unset($datos['reenvio_habilitado']);
        $solicitud->update(['datos' => $datos]);
    }

    public static function habilitarCarta(CartaAceptacion $carta, User $secretaria, ?string $motivo = null): void
    {
        $por = trim($secretaria->apellidos.' '.$secretaria->name);
        $en = now()->format('d/m/Y H:i');
        $motivoLimpio = filled($motivo) ? trim($motivo) : null;

        foreach ($carta->delLote()->get() as $fila) {
            $extra = $fila->datos_extra ?? [];
            $extra['reenvio_habilitado'] = true;
            $extra['reenvio_por'] = $por;
            $extra['reenvio_en'] = $en;
            $extra['reenvio_motivo'] = $motivoLimpio;
            $fila->update(['datos_extra' => $extra]);
        }
    }

    public static function deshabilitarCarta(?CartaAceptacion $carta): void
    {
        if (! $carta || ! self::habilitado($carta)) {
            return;
        }
        foreach ($carta->delLote()->get() as $fila) {
            $extra = $fila->datos_extra ?? [];
            unset($extra['reenvio_habilitado']);
            $fila->update(['datos_extra' => $extra]);
        }
    }
}
