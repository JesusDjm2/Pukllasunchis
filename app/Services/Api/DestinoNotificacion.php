<?php

namespace App\Services\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * A qué pantalla de la app lleva una notificación. Cada notificación web guarda en `data.url` la página a la que
 * manda en la web; aquí se reconoce esa ruta por su nombre y se traduce a la pantalla equivalente de la app.
 * Así no hay que tocar las notificaciones web: si una ruta no tiene pantalla en la app, devuelve null y la app
 * ofrece abrir el enlace web.
 */
class DestinoNotificacion
{
    /** Nombre de ruta web → ruta de la app (go_router). */
    private const RUTAS = [
        'mi-titulacion.solicitud-pti' => '/titulacion/solicitud/solicitud-pti',
        'mi-titulacion.carta' => '/titulacion/solicitud/carta',
        'mi-titulacion.originalidad' => '/titulacion/solicitud/originalidad',
        'mi-titulacion.revision-ti' => '/titulacion/solicitud/revision-ti',
        'mi-titulacion.fecha-exposicion' => '/titulacion/solicitud/fecha-exposicion',
        'mi-titulacion.ampliacion-pti' => '/titulacion/solicitud/ampliacion-pti',
        'egresado.intranet' => '/titulacion',
        'taqe.index' => '/taqe',
        'alumno.atencion' => '/tutoria',
        'alumno.comunicados' => '/comunicados',
        'calificaciones' => '/calificaciones',
        'calificacionesppd' => '/calificaciones',
        'alumnos.index' => '/ficha-tecnica',
        'ppd.index' => '/ficha-tecnica',
        'tutor.dashboard' => '/docente/tutoria',
        'tutor.ciclo' => '/docente/tutoria',
        'notificaciones.index' => '/notificaciones',
    ];

    public static function para(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $partes = parse_url($url);
        // La intranet con #titulacion es el bloque del proceso de titulación.
        if (($partes['fragment'] ?? null) === 'titulacion') {
            return '/titulacion';
        }

        try {
            $nombre = Route::getRoutes()->match(Request::create($partes['path'] ?? '/', 'GET'))->getName();
        } catch (\Throwable) {
            return null;
        }

        return self::RUTAS[$nombre] ?? null;
    }
}
