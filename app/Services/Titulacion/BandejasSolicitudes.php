<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\CartaAceptacion;
use App\Models\Titulacion\Solicitud;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Las bandejas de solicitudes de Titulación, como pestañas de una sola sección «Solicitudes»:
 * «Por atender» (lo pendiente de todos los trámites) y una pestaña por trámite. Para sumar un trámite
 * nuevo (cambio de asesor, extensión de plazo…) se agrega aquí su pestaña y su consulta de pendientes.
 */
class BandejasSolicitudes
{
    /** clave => [título, icono, ruta, patrón de ruta activa, área que lo atiende]. En el orden del proceso. */
    public const PESTANAS = [
        'pti' => ['Aprobación de PTI', 'fa-file-signature', 'titulacion.solicitudes-pti.index', 'titulacion.solicitudes-pti.*', 'Investigación'],
        'cartas' => ['Carta de presentación', 'fa-envelope-open-text', 'titulacion.cartas.index', 'titulacion.cartas.*', 'Secretaría'],
        'originalidad' => ['Revisión de originalidad', 'fa-spell-check', 'titulacion.solicitudes-originalidad.index', 'titulacion.solicitudes-originalidad.*', 'Investigación'],
        'revision-ti' => ['Revisión del TI', 'fa-user-check', 'titulacion.solicitudes-revision-ti.index', 'titulacion.solicitudes-revision-ti.*', 'Investigación'],
        'fecha-exposicion' => ['Fecha de exposición de TI', 'fa-calendar-check', 'titulacion.solicitudes-fecha-exposicion.index', 'titulacion.solicitudes-fecha-exposicion.*', 'Investigación'],
        'revision-tesis' => ['Revisión de Tesis', 'fa-user-check', 'titulacion.solicitudes-revision-tesis.index', 'titulacion.solicitudes-revision-tesis.*', 'Investigación'],
        'fecha-sustentacion' => ['Fecha de sustentación de Tesis', 'fa-graduation-cap', 'titulacion.solicitudes-fecha-sustentacion.index', 'titulacion.solicitudes-fecha-sustentacion.*', 'Investigación'],
        'rd-tesis' => ['R.D. de Sustentación de Tesis', 'fa-gavel', 'titulacion.solicitudes-rd-tesis.index', 'titulacion.solicitudes-rd-tesis.*', 'Secretaría'],
        'rd-ti' => ['R.D. de aprobación de TI', 'fa-gavel', 'titulacion.solicitudes-rd-ti.index', 'titulacion.solicitudes-rd-ti.*', 'Secretaría'],
        'repositorio-ti' => ['Repositorio Institucional', 'fa-archive', 'titulacion.solicitudes-repositorio-ti.index', 'titulacion.solicitudes-repositorio-ti.*', 'Investigación'],
        'ampliacion-pti' => ['Ampliación de PTI', 'fa-hourglass-half', 'titulacion.solicitudes-ampliacion.index', 'titulacion.solicitudes-ampliacion.*', 'Secretaría'],
    ];

    /** Cuántas hay por atender en cada trámite (clave => número). */
    public static function pendientes(): array
    {
        return [
            'pti' => Solicitud::deTipo(Solicitud::PTI)->where('estado', 'recibida')->count(),
            'cartas' => CartaAceptacion::where('estado', 'enviada')->distinct('lote')->count('lote'),
            'originalidad' => Solicitud::deTipo(Solicitud::ORIGINALIDAD)->where('estado', 'recibida')->count(),
            'revision-ti' => Solicitud::deTipo(Solicitud::REVISION_TI)->where('estado', 'recibida')->count(),
            'fecha-exposicion' => Solicitud::deTipo(Solicitud::FECHA_EXPOSICION)->where('estado', 'recibida')->count(),
            'revision-tesis' => Solicitud::deTipo(Solicitud::REVISION_TESIS)->where('estado', 'recibida')->count(),
            'fecha-sustentacion' => Solicitud::deTipo(Solicitud::FECHA_SUSTENTACION)->where('estado', 'recibida')->count(),
            'rd-tesis' => Solicitud::deTipo(Solicitud::RD_TESIS)->where('estado', 'recibida')->count(),
            'rd-ti' => Solicitud::deTipo(Solicitud::RD_TI)->where('estado', 'recibida')->count(),
            'repositorio-ti' => Solicitud::deTipo(Solicitud::REPOSITORIO_TI)->where('estado', 'recibida')->count(),
            'ampliacion-pti' => Solicitud::deTipo(Solicitud::AMPLIACION_PTI)->where('estado', 'recibida')->count(),
        ];
    }

    /**
     * Lo pendiente de todos los trámites, de lo más antiguo a lo más reciente.
     *
     * @return Collection<int, array{tipo:string, fecha:\Carbon\CarbonInterface, quien:string, detalle:string, limite:?\Carbon\CarbonInterface, url:string}>
     */
    public static function porAtender(): Collection
    {
        $pti = Solicitud::deTipo(Solicitud::PTI)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'pti',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => '“'.Str::limit((string) $s->titulo, 110).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-pti.index', ['resaltar' => $s->id]),
            ]);

        // La primera fila de cada lote es la de quien la envió.
        $cartas = CartaAceptacion::whereIn('id', CartaAceptacion::selectRaw('MIN(id)')->groupBy('lote'))
            ->where('estado', 'enviada')->with('solicitante')->get()
            ->map(fn (CartaAceptacion $c) => [
                'tipo' => 'cartas',
                'fecha' => $c->created_at,
                'quien' => trim(($c->solicitante?->apellidos ?? '').', '.($c->solicitante?->name ?? ''), ', ') ?: Str::limit($c->grupo, 60),
                'detalle' => 'Para «'.Str::limit($c->institucion, 90).'»',
                'origen' => $c->origen,
                'limite' => $c->fechaLimite(),
                'url' => route('titulacion.cartas.index', ['resaltar' => $c->lote]),
            ]);

        $originalidad = Solicitud::deTipo(Solicitud::ORIGINALIDAD)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'originalidad',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => (Solicitud::ETAPAS[$s->etapa()] ?? 'Documento').': “'.Str::limit((string) $s->titulo, 100).'”',
                'origen' => $s->origen,
                'limite' => $s->fechaLimite(),
                'url' => route('titulacion.solicitudes-originalidad.index', ['resaltar' => $s->id]),
            ]);

        $revisionesTi = Solicitud::deTipo(Solicitud::REVISION_TI)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'revision-ti',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => (Solicitud::REVISIONES[$s->datos['revision'] ?? ''] ?? 'Revisión').': “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => $s->fechaLimite(),
                'url' => route('titulacion.solicitudes-revision-ti.index', ['resaltar' => $s->id]),
            ]);

        $exposiciones = Solicitud::deTipo(Solicitud::FECHA_EXPOSICION)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'fecha-exposicion',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => 'Fecha de exposición de TI: “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-fecha-exposicion.index', ['resaltar' => $s->id]),
            ]);

        $rdTi = Solicitud::deTipo(Solicitud::RD_TI)->where('estado', 'recibida')->with(['solicitante', 'seguimiento.tesis', 'atendidoPor'])->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'rd-ti',
                'solicitud' => $s,
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => 'R.D. de aprobación de TI: “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-rd-ti.index', ['resaltar' => $s->id]),
            ]);

        $repositorioTi = Solicitud::deTipo(Solicitud::REPOSITORIO_TI)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'repositorio-ti',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => 'Repositorio Institucional: “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-repositorio-ti.index', ['resaltar' => $s->id]),
            ]);

        $ampliaciones = Solicitud::deTipo(Solicitud::AMPLIACION_PTI)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'ampliacion-pti',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => 'Ampliación de PTI ('.($s->datos['meses_solicitados'] ?? '6').' meses): “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-ampliacion.index', ['resaltar' => $s->id]),
            ]);

        $sustentaciones = Solicitud::deTipo(Solicitud::FECHA_SUSTENTACION)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'fecha-sustentacion',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => 'Fecha de sustentación de Tesis: “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-fecha-sustentacion.index', ['resaltar' => $s->id]),
            ]);

        $revisionesTesis = Solicitud::deTipo(Solicitud::REVISION_TESIS)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'revision-tesis',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => 'Revisión de Tesis (Dictaminantes): “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-revision-tesis.index', ['resaltar' => $s->id]),
            ]);

        $rdTesis = Solicitud::deTipo(Solicitud::RD_TESIS)->where('estado', 'recibida')->with('solicitante')->get()
            ->map(fn (Solicitud $s) => [
                'tipo' => 'rd-tesis',
                'fecha' => $s->created_at,
                'quien' => $s->solicitante ? trim($s->solicitante->apellidos.', '.$s->solicitante->name) : (implode('; ', $s->nombresIntegrantes()) ?: '—'),
                'detalle' => 'R.D. de sustentación de Tesis: “'.Str::limit((string) $s->titulo, 90).'”',
                'origen' => $s->origen,
                'limite' => null,
                'url' => route('titulacion.solicitudes-rd-tesis.index', ['resaltar' => $s->id]),
            ]);

        return $pti->concat($cartas)->concat($originalidad)->concat($revisionesTi)->concat($exposiciones)->concat($revisionesTesis)->concat($sustentaciones)->concat($rdTesis)->concat($rdTi)->concat($repositorioTi)->concat($ampliaciones)
            ->sortBy('fecha')->values();
    }

    public static function total(): int
    {
        return array_sum(self::pendientes());
    }
}
