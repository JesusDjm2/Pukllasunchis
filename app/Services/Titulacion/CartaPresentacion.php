<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\CartaAceptacion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/**
 * «Carta de Presentación para aplicación» que Secretaría envía al aprobar una solicitud de carta de
 * aceptación, y el modelo de Carta de Aceptación que llena la IE. Desde el 10/12 ambos van en PDF
 * (dompdf, como las RD): el texto es el de las plantillas Word de Secretaría, que siguen en
 * resources/plantillas/titulacion como referencia. Las cartas ya enviadas en Word se siguen sirviendo.
 */
class CartaPresentacion
{
    /** Firma y sello del Director General (sacada de la plantilla Word de Secretaría). */
    public const FIRMA = 'plantillas/titulacion/firma-director.png';

    public const TIPO_PDF = 'application/pdf';

    /** Solo para las cartas antiguas guardadas en Word. */
    public const TIPO_DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /** Integrantes del grupo de la solicitud, ordenados por apellidos. */
    public static function integrantes(CartaAceptacion $carta): Collection
    {
        return User::whereIn('id', $carta->delLote()->with('seguimiento')->get()->pluck('seguimiento.user_id')->filter())
            ->with(['programa', 'alumno:id,user_id,genero', 'alumnoB:id,user_id,genero'])
            ->orderBy('apellidos')->orderBy('name')->get();
    }

    /** Lo que Secretaría revisa antes de enviar, ya rellenado. */
    public static function sugeridos(CartaAceptacion $carta): array
    {
        $integrantes = self::integrantes($carta);

        return [
            'numero_carta' => self::numero((string) self::siguienteNumero((int) now()->year)),
            'fecha_carta' => now()->toDateString(),
            'destinatario_genero' => '',
            'destinatario' => $carta->director,
            'art_ie' => 'de la',
            'institucion_carta' => $carta->institucion,
            'periodo' => (string) now()->year,
            'genero' => PlantillasRd::generoSugerido($integrantes),
            'titulo_carta' => $carta->titulo,
        ];
    }

    /** Siguiente N° de carta del año (las ya enviadas por el sistema). */
    public static function siguienteNumero(int $anio): int
    {
        return (int) CartaAceptacion::whereNotNull('numero_carta')->whereYear('atendido_en', $anio)
            ->get(['numero_carta'])->map(fn ($c) => (int) $c->numero_carta)->max() + 1;
    }

    /**
     * Genera la Carta de Presentación en PDF (mismo texto y membrete que la plantilla Word de Secretaría,
     * con la firma y sello del Director) en un archivo temporal y devuelve su ruta.
     */
    public static function generar(CartaAceptacion $carta, array $d): string
    {
        $integrantes = self::integrantes($carta);
        $g = PlantillasRd::gramatica($d['genero']);
        $fem = in_array($g['art'], ['la', 'las'], true);
        $fecha = Carbon::parse($d['fecha_carta']);
        $directora = $d['destinatario_genero'] === 'f';

        $pdf = Pdf::loadView('titulacion.carta.pdf.presentacion', [
            // Como las RD: 1 → «001», 45 → «045».
            'numero' => '0'.self::numero($d['numero_carta']),
            'anio' => (string) $fecha->year,
            'fecha' => PlantillasRd::fechaLarga($fecha).' del '.$fecha->year,
            'tratamiento' => $directora ? 'Señora' : 'Señor',
            'destinatario' => trim($d['destinatario']),
            'cargo' => $directora ? 'Directora' : 'Director',
            'artIe' => trim($d['art_ie']),
            'institucion' => trim($d['institucion_carta']),
            'g' => $g,
            'nombres' => self::nombres($integrantes) ?: $carta->grupo,
            'programa' => self::nombrePrograma($carta, $integrantes),
            'periodo' => trim($d['periodo']),
            'mencionados' => ($fem ? 'mencionada' : 'mencionado').($g['plural'] ? 's' : ''),
            'titulo' => trim($d['titulo_carta'], " \"“”"),
            'firma' => self::imagen(self::FIRMA),
        ])->setPaper('a4');

        $ruta = tempnam(sys_get_temp_dir(), 'carta');
        file_put_contents($ruta, $pdf->output());

        return $ruta;
    }

    /**
     * Modelo de Carta de Aceptación en PDF (lo firma y sella la IE). Como un PDF no se edita, viene con los
     * datos de la solicitud ya escritos; quedan en blanco solo la fecha y el periodo de la aplicación.
     */
    public static function modelo(CartaAceptacion $carta): string
    {
        $integrantes = self::integrantes($carta);
        $g = PlantillasRd::gramatica($integrantes->isNotEmpty() ? PlantillasRd::generoSugerido($integrantes) : 'mp');

        return Pdf::loadView('titulacion.carta.pdf.modelo-aceptacion', [
            'g' => $g,
            'nombres' => self::nombres($integrantes) ?: $carta->grupo,
            'programa' => self::nombrePrograma($carta, $integrantes),
            'institucion' => trim((string) $carta->institucion),
            'titulo' => trim((string) $carta->titulo, " \"“”"),
            'director' => trim((string) $carta->director),
        ])->setPaper('a4')->output();
    }

    /** «Ana Pérez Rojas y Luis Quispe Mamani» (nombre y apellidos, en mayúscula inicial). */
    private static function nombres(Collection $integrantes): string
    {
        return PlantillasRd::listaNombres($integrantes->map(fn (User $u) => mb_convert_case(trim($u->name.' '.$u->apellidos), MB_CASE_TITLE)));
    }

    /** Nombre oficial del programa de estudios (PPD: «Profesionalización Docente en …»). */
    private static function nombrePrograma(CartaAceptacion $carta, Collection $integrantes): string
    {
        $programa = $integrantes->first()?->programa;
        $nombre = $programa ? (PlantillasRd::programaOficial($programa) ?: $programa->nombre) : (string) $carta->programa_estudios;
        if ($programa?->esPpd() && ! Str::contains(Str::lower($nombre), 'profesionaliz')) {
            $nombre = 'Profesionalización Docente en '.$nombre;
        }

        return $nombre;
    }

    /** Imagen de resources/ como data URI (la firma no se publica en public/). */
    private static function imagen(string $relativa): string
    {
        return 'data:image/png;base64,'.base64_encode((string) file_get_contents(resource_path($relativa)));
    }

    /** Número sin el «0» inicial de la plantilla, con al menos 2 cifras: 1 → «01» (se ve «001»). */
    public static function numero(?string $numero): string
    {
        return str_pad(ltrim((string) $numero, '0') ?: '0', 2, '0', STR_PAD_LEFT);
    }

    /** Nombre del archivo para el estudiante: «Carta de Presentación N° 045-2026.pdf» (.docx en las antiguas). */
    public static function nombreArchivo(?string $numero, $fecha = null, string $ext = 'pdf'): string
    {
        $anio = $fecha ? Carbon::parse($fecha)->year : now()->year;

        return 'Carta de Presentación'.($numero ? ' N° 0'.self::numero($numero).'-'.$anio : '').'.'.$ext;
    }
}
