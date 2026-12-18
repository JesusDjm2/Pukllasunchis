<?php

namespace App\Services\Titulacion;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Configuración global de fechas de atención para trámites de Titulación
 * (por ejemplo, receso académico o vacaciones), administrada por Super Admin.
 */
class AtencionTitulacion
{
    private const RUTA = 'titulacion/atencion.json';

    public static function obtener(): array
    {
        $defecto = [
            'activo' => false,
            'fecha_inicio' => null,
            'fecha_comunicado' => '25/11/2026',
            'mensaje' => null,
            'actualizado_por' => null,
            'actualizado_en' => null,
        ];

        $disk = Storage::disk('local');
        if (! $disk->exists(self::RUTA)) {
            return $defecto;
        }

        $data = json_decode((string) $disk->get(self::RUTA), true);
        if (! is_array($data)) {
            return $defecto;
        }

        return array_merge($defecto, $data);
    }

    public static function guardar(array $datos, ?User $usuario = null): array
    {
        $actual = self::obtener();
        $nuevo = [
            'activo' => (bool) ($datos['activo'] ?? false),
            'fecha_inicio' => ! empty($datos['fecha_inicio']) ? (string) $datos['fecha_inicio'] : null,
            'fecha_comunicado' => filled($datos['fecha_comunicado'] ?? null) ? trim((string) $datos['fecha_comunicado']) : '25/11/2026',
            'mensaje' => filled($datos['mensaje'] ?? null) ? trim((string) $datos['mensaje']) : null,
            'actualizado_por' => $usuario ? trim($usuario->apellidos.' '.$usuario->name) : ($actual['actualizado_por'] ?? null),
            'actualizado_en' => now()->format('d/m/Y H:i'),
        ];

        Storage::disk('local')->put(self::RUTA, json_encode($nuevo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $nuevo;
    }

    public static function avisoActivo(): ?array
    {
        $cfg = self::obtener();
        if (empty($cfg['activo']) || empty($cfg['fecha_inicio'])) {
            return null;
        }

        return $cfg;
    }

    public static function fechaFormateada(?string $fecha): string
    {
        if (! $fecha) {
            return '';
        }
        try {
            return Carbon::parse($fecha)->locale('es')->translatedFormat('d \d\e F \d\e Y');
        } catch (\Throwable $e) {
            return (string) $fecha;
        }
    }

    public static function textoParaEstudiante(?array $aviso = null): string
    {
        $aviso ??= self::avisoActivo();
        if (! $aviso) {
            return '';
        }

        $fechaBonita = self::fechaFormateada($aviso['fecha_inicio'] ?? null);
        $fechaCorta = '';
        if (! empty($aviso['fecha_inicio'])) {
            try {
                $fechaCorta = Carbon::parse($aviso['fecha_inicio'])->format('d/m/Y');
            } catch (\Throwable $e) {
                $fechaCorta = (string) $aviso['fecha_inicio'];
            }
        }

        if (filled($aviso['mensaje'] ?? null)) {
            return str_replace(['{fecha}', '{fecha_corta}'], [$fechaBonita, $fechaCorta], (string) $aviso['mensaje']);
        }

        return 'Por período de vacaciones, las solicitudes enviadas serán revisadas y respondidas a partir del '.$fechaBonita.' ('.$fechaCorta.'). Puedes registrar tu solicitud con normalidad y quedará en cola de atención.';
    }

    /** Mensaje mostrado al estudiante inmediatamente después de enviar una solicitud. */
    public static function mensajeEnvio(string $mensajeNormal): string
    {
        $aviso = self::avisoActivo();
        if (! $aviso) {
            return $mensajeNormal;
        }

        $fechaBonita = self::fechaFormateada($aviso['fecha_inicio'] ?? null);
        $fechaComunicado = filled($aviso['fecha_comunicado'] ?? null) ? trim((string) $aviso['fecha_comunicado']) : '25/11/2026';

        return 'Tu solicitud ha sido enviada exitosamente. Esta será atendida a partir del '.$fechaBonita.', de acuerdo al comunicado del '.$fechaComunicado.' UI. Gracias por tu tiempo.';
    }
}
