<?php

namespace App\Models\Titulacion;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Solicitud de un trámite de titulación (los formularios que hoy son de Google), una fila por envío.
 * 'tipo' = clave de App\Services\Titulacion\TramitesExtraordinarios. Por ahora: 'aprobacion_pti'.
 *  - recibida:  llegó la solicitud; Investigación debe atenderla.
 *  - atendida:  ya tiene su proceso (PTI registrado al iniciar el proceso desde aquí, o ya existía).
 *  - observada: se devolvió con un comentario.
 */
class Solicitud extends Model
{
    protected $table = 'titulacion_solicitudes';

    protected $fillable = [
        'tipo', 'solicitante_id', 'seguimiento_id', 'correo', 'integrantes', 'celulares', 'programa_estudios', 'ciclo',
        'titulo', 'datos', 'archivo', 'comprobante', 'numero_boleta', 'declaracion', 'estado', 'observacion', 'origen', 'clave_importacion',
        'atendido_por', 'atendido_en',
    ];

    protected $casts = [
        'integrantes' => 'array',
        'datos' => 'array',
        'declaracion' => 'boolean',
        'atendido_en' => 'datetime',
    ];

    public const PTI = 'aprobacion_pti';

    /** Revisión de originalidad (Turnitin), del TI o de la Tesis (datos.etapa). */
    public const ORIGINALIDAD = 'revision_originalidad';

    /** Ampliación de plazo de PTI (extensión extraordinaria). */
    public const AMPLIACION_PTI = 'ampliacion_pti';

    /** Revisión del Trabajo de Investigación por el asesor/a (resultado: Informe de TI apto u observaciones). */
    public const REVISION_TI = 'revision_ti';

    /** Pago en Caja Cusco de la revisión del TI (PDF oficial 2026-II): [código, monto, concepto]. */
    public const PAGO_REVISION_TI = [15, 100.00, 'REVISION DE TRABAJO DE INVESTI'];

    /** Días hábiles en que se entrega el informe de la revisión del TI. */
    public const DIAS_REVISION_TI = 30;

    /** «¿Qué revisión solicita?» (datos.revision). */
    public const REVISIONES = ['primera' => 'Primera revisión', 'segunda' => 'Segunda revisión con observaciones levantadas'];

    /** Resultado de la revisión del TI (datos.resultado). */
    public const RESULTADOS_TI = ['apto' => 'Informe de TI apto', 'observado' => 'Con observaciones del asesor/a'];

    /** Solicitud de asignación de fecha de exposición pública del TI (cód. 55). */
    public const FECHA_EXPOSICION = 'fecha_exposicion';

    /** Pago en Caja Cusco de la fecha de exposición del TI: [código, monto, concepto]. */
    public const PAGO_FECHA_EXPOSICION = [55, 50.00, 'FECHA DE EXPOSICIÓN DE TI'];

    /** Revisión de Tesis por Docentes Dictaminantes (designación y dictamen, cód. 32). */
    public const REVISION_TESIS = 'revision_tesis';

    /** Concepto y monto oficial para Revisión de Tesis [código, monto, concepto]. */
    public const PAGO_REVISION_TESIS = [32, 100.00, 'REVISIÓN DE TESIS'];

    /** Días hábiles de atención para la revisión de Tesis por dictaminantes. */
    public const DIAS_REVISION_TESIS = 60;

    /** Dictaminante solicitado en Revisión de Tesis. */
    public const DICTAMINANTES_SOLICITADOS = [
        'primero' => 'Primer dictaminante (Asesor)',
        'segundo' => 'Segundo dictaminante',
    ];

    /** Solicitud de asignación de fecha y hora de sustentación de Tesis (cód. 21). */
    public const FECHA_SUSTENTACION = 'fecha_sustentacion';

    /** Pago en Caja Cusco de la fecha de sustentación de Tesis: [código, monto, concepto]. */
    public const PAGO_FECHA_SUSTENTACION = [21, 100.00, 'RD FECHA DE SUSTENTACIÓN TESIS'];

    /** Solicitud de R.D. de aprobación de sustentación de Tesis (cód. 33). */
    public const RD_TESIS = 'rd_tesis';

    /** Pago en Caja Cusco de la R.D. de aprobación de sustentación de Tesis: [código, monto, concepto]. */
    public const PAGO_RD_TESIS = [33, 50.00, 'RD DE APROBACION DE TESIS'];

    /** Títulos profesionales a optar en la sustentación de Tesis. */
    public const TITULOS_LICENCIATURA = [
        'Licenciado en Educación Inicial',
        'Licenciado en Educación Primaria Intercultural Bilingüe',
        'Licenciado en Educación Primaria',
        'Segunda Especialidad en Educación',
    ];

    public const DRIVE_EVIDENCIAS_TESIS = 'https://drive.google.com/drive/folders/1a9-NGRneL1V0rWeNaeENgkxf56esZNK3?usp=sharing';

    public const DRIVE_PRODUCTO_TESIS = 'https://drive.google.com/drive/folders/11MPAdoetdtL2tPwD63S7FNke_BO6IZ-Q?usp=sharing';

    public const CORREO_INVESTIGACION_DOCS = 'u.investigacion.eespp@pukllavirtual.edu.pe';

    /** Solicitud de Resolución Directoral (R.D.) de aprobación del TI (cód. 17). */
    public const RD_TI = 'rd_ti';

    /** Pago en Caja Cusco de la R.D. de aprobación del TI: [código, monto, concepto]. */
    public const PAGO_RD_TI = [17, 50.00, 'RD DE APROBACIÓN DE TI'];

    /** Solicitud de registro en el Repositorio Institucional Digital (cód. 19). */
    public const REPOSITORIO_TI = 'repositorio_ti';

    /** Pago en Caja Cusco del registro en Repositorio: [código, monto, concepto]. */
    public const PAGO_REPOSITORIO_TI = [19, 50.00, 'REGISTRO DEL TI AL REPOSITORIO'];

    /** Grados académicos a optar en la exposición del TI. */
    public const GRADOS_BACHILLER = [
        'Bachiller en Educación Inicial',
        'Bachiller en Educación Primaria Intercultural Bilingüe',
        'Bachiller en Educación Primaria',
    ];

    /** Modalidades de formación para la exposición del TI. */
    public const MODALIDADES_FORMACION = [
        'FID' => 'Formación Inicial Docente (FID) - 5 años de estudios',
        'PPD' => 'Programa de Profesionalización Docente (PPD) - 1 año de estudios',
    ];

    /** Idiomas de sustentación para la exposición del TI. */
    public const IDIOMAS_SUSTENTACION = [
        'solo_quechua' => 'Sólo en quechua',
        'castellano' => 'Castellano',
        'castellano_quechua' => 'Castellano y quechua',
    ];

    /** Enlaces oficiales usados en la solicitud de fecha de exposición del TI. */
    public const GUIA_DIAPOSITIVAS_TI = 'https://docs.google.com/presentation/d/1ZEJr0MN4n8NXXdO-d3tD7i2_-VYmxanm08OPpcLwu9k/edit?usp=sharing';

    public const DRIVE_ANEXO5_EXPOSICION = 'https://drive.google.com/drive/folders/1dqU3w20oHuKULN07zNgGI5SF7NIngDmH';

    /** Pago en Caja Cusco de ampliación de plazo (Cód. 11 - S/ 50.00). */
    public const PAGO_AMPLIACION = [11, 50.00, 'EXTENSIÓN DE PLAZO'];

    public const ETAPAS = ['ti' => 'Trabajo de Investigación', 'tesis' => 'Tesis'];

    /** Pago en Caja Cusco de cada revisión de originalidad: etapa => [código, monto, concepto] (PDF oficial 2026-II). */
    public const PAGO_ORIGINALIDAD = [
        'ti' => [16, 25.00, 'UNA REVISIÓN DE TURNITIN DE TI'],
        'tesis' => [37, 25.00, 'UNA REVISIÓN TURNITIN DE TESIS'],
    ];

    /** Similitud máxima (%) para que el documento quede apto. */
    public const SIMILITUD_MAXIMA = 20;

    /** Días hábiles en que se entrega el reporte de originalidad. */
    public const DIAS_ORIGINALIDAD = 10;

    /** Resultado de la revisión del TI: 'apto' | 'observado' (null si aún no se atiende). */
    public function resultadoTi(): ?string
    {
        return $this->datos['resultado'] ?? null;
    }

    public function etapa(): ?string
    {
        return $this->datos['etapa'] ?? null;
    }

    /** % de similitud del reporte (null si todavía no hay resultado). */
    public function similitud(): ?float
    {
        return isset($this->datos['similitud']) ? (float) $this->datos['similitud'] : null;
    }

    public function similitudIa(): ?float
    {
        $v = $this->datos['similitud_ia'] ?? null;

        return $v === null || $v === '' ? null : (float) $v;
    }

    public function esApto(): ?bool
    {
        $s = $this->similitud();
        if ($s === null) {
            return null;
        }
        $ia = $this->similitudIa();

        return $s <= self::SIMILITUD_MAXIMA && ($ia === null || $ia <= self::SIMILITUD_MAXIMA);
    }

    /** Fecha límite de la respuesta, en días hábiles desde que se recibió (null si el tipo no tiene plazo). */
    public function fechaLimite(): ?\Carbon\CarbonInterface
    {
        $dias = [self::ORIGINALIDAD => self::DIAS_ORIGINALIDAD, self::REVISION_TI => self::DIAS_REVISION_TI][$this->tipo] ?? null;

        return $dias ? \App\Services\Titulacion\DiasHabiles::sumar($this->created_at ?? now(), $dias) : null;
    }

    /** Claves guardadas (no cambiar) => nombre visible. */
    public const ESTADOS = ['recibida' => 'Por atender', 'atendida' => 'Atendida', 'observada' => 'Observada'];

    public const ORIGENES = ['sistema' => 'Formulario del sistema', 'formulario' => 'Importada del formulario de Google', 'manual' => 'Registrada a mano'];

    public const PROGRAMAS_ESTUDIOS = ['Educación Inicial', 'Educación Primaria', 'Educación Primaria Intercultural Bilingüe'];

    /** «Ciclo o programa» del formulario del PTI. */
    public const CICLOS = ['IX Ciclo', 'X Ciclo', 'Egresado', 'PPD'];

    /** Áreas de investigación (formulario del PTI). */
    public const AREAS = [
        'D1' => 'Área D1: Preparación para el aprendizaje de los estudiantes',
        'D2' => 'Área D2: Enseñanza para el aprendizaje de los estudiantes',
        'D3' => 'Área D3: Participación en gestión de la escuela articulada a la comunidad',
        'D4' => 'Área D4: Desarrollo personal, profesional e identidad docente',
    ];

    /** Líneas de investigación; la clave empieza con su área. */
    public const LINEAS = [
        'D1-1' => 'D1-Línea 1. Comprensión y conocimiento de estudiantes, su contexto y su territorio',
        'D1-2' => 'D1-Línea 2. Propuestas curriculares alternativas, contextualizadas y diversificadas',
        'D1-3' => 'D1-Línea 3. Revitalización y/o fortalecimiento de lenguas originarias',
        'D1-4' => 'D1-Línea 4. Recuperación, fortalecimiento e incorporación de saberes culturales en prácticas pedagógicas y/o curriculares',
        'D2-1' => 'D2-Línea 1. Clima de aula y relacionamiento docente - estudiante - familia - comunidad',
        'D2-2' => 'D2-Línea 2. Enseñanza mediante modelos pedagógicos alternativos en contextos socioculturales diversos',
        'D2-3' => 'D2-Línea 3. Evaluación, valoración y atención de procesos de aprendizaje',
        'D2-4' => 'D2-Línea 4. Diversidad e Inclusión educativa',
        'D3-1' => 'D3-Línea 1. Promoción de la participación comunitaria en la gestión de escuelas',
        'D3-2' => 'D3-Línea 2. Integración y colaboración escuela y familia, escuela y comunidad',
        'D3-3' => 'D3-Línea 3. Gestión Educativa Intercultural',
        'D4-1' => 'D4-Línea 1. Reflexión sobre el desempeño y la práctica pedagógica',
        'D4-2' => 'D4-Línea 2. Ética de la profesión docente',
        'D4-3' => 'D4-Línea 3. Desarrollo personal del docente en su ejercicio profesional',
        'D4-4' => 'D4-Línea 4. Desarrollo personal del estudiante en su proceso de aprendizaje',
        'D4-5' => 'D4-Línea 5. Educación mediada por Tecnologías de la Información y la Comunicación (TIC)',
    ];

    public function solicitante()
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    public function seguimiento()
    {
        return $this->belongsTo(SeguimientoTitulacion::class, 'seguimiento_id');
    }

    public function atendidoPor()
    {
        return $this->belongsTo(User::class, 'atendido_por');
    }

    public function scopeDeTipo($q, string $tipo)
    {
        return $q->where('tipo', $tipo);
    }

    /** Nombres de los integrantes, como los escribieron. */
    public function nombresIntegrantes(): array
    {
        return array_values(array_filter(array_map(fn ($i) => trim((string) ($i['nombre'] ?? '')), $this->integrantes ?? [])));
    }

    /** Ids de los integrantes que se reconocieron en el sistema (sin repetir). */
    public function idsIntegrantes(): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($i) => $i['user_id'] ?? null, $this->integrantes ?? []))));
    }

    /** Enlaces (uno o varios, separados por coma) de un campo con archivos del formulario de Google. */
    public static function enlaces(?string $valor): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,\s]+/', (string) $valor)), fn ($e) => str_starts_with($e, 'http')));
    }

    /** Carpeta (disco local, no pública) de los archivos que se suben desde el formulario del sistema. */
    public const CARPETA = 'titulacion/solicitudes';

    /** Archivos que guarda el sistema: «local:{uuid}.{ext}» separados por coma. */
    public static function locales(?string $valor): array
    {
        return array_values(array_filter(array_map(fn ($e) => preg_match('/^local:([0-9a-f\-]{36}\.(pdf|docx?|pptx?|jpe?g|png))$/i', trim($e), $m) ? $m[1] : null,
            explode(',', (string) $valor))));
    }

    /**
     * Enlaces para abrir los archivos de un campo ('archivo' o 'comprobante'): los de Drive (formulario de Google)
     * tal cual, y los del sistema por la ruta que revisa quién puede verlos.
     */
    public function urls(string $campo): array
    {
        $valor = $this->valorArchivo($campo);
        $locales = array_map(fn ($n) => route('mi-titulacion.solicitud-pti.archivo', [$this->id, $campo, $n]), array_keys(self::locales($valor)));

        return array_merge(self::enlaces($valor), $locales);
    }

    /**
     * Campos con archivos: 'archivo' y 'comprobante' (columnas); en datos, 'reporte' (Turnitin que sube quien
     * atiende), en la revisión del TI 'originalidad', 'fotos' e 'informe', y en fecha de exposición 'diapositivas'.
     */
    public const CAMPOS_ARCHIVO = ['archivo', 'comprobante', 'reporte', 'originalidad', 'reporte_ia', 'fotos', 'informe', 'diapositivas', 'acta_ti', 'acta_sustentacion', 'autorizacion', 'declaracion_autenticidad', 'constancia_sunedu', 'carta_respuesta', 'observaciones_exposicion', 'tesis_word', 'tesis_pdf', 'productos_pedagogicos'];

    public function valorArchivo(string $campo): ?string
    {
        return match ($campo) {
            'archivo', 'comprobante' => $this->{$campo},
            'reporte', 'originalidad', 'reporte_ia', 'fotos', 'informe', 'diapositivas', 'acta_ti', 'acta_sustentacion', 'autorizacion', 'declaracion_autenticidad', 'constancia_sunedu', 'carta_respuesta', 'observaciones_exposicion', 'tesis_word', 'tesis_pdf', 'productos_pedagogicos' => $this->datos[$campo] ?? null,
            default => null,
        };
    }

    /** Indica si el estudiante cuenta con beneficio de Beca o exoneración de pago (exonerado de pagos regulares de titulación). */
    public static function esExoneradoBeca(User $u): bool
    {
        return (bool) ($u->beca || $u->exonerado_pago);
    }

    /** Indica si todo el grupo (o estudiante individual) está exonerado de pago por Beca. */
    public static function grupoExoneradoBeca(iterable $tesistas): bool
    {
        $lista = collect($tesistas);

        return $lista->isNotEmpty() && $lista->every(fn ($u) => $u instanceof User && self::esExoneradoBeca($u));
    }

    /** Normaliza el número de boleta electrónica (mayúsculas, sin espacios extra). */
    public static function normalizarBoleta(?string $boleta): ?string
    {
        $limpia = mb_strtoupper(preg_replace('/\s+/', '', trim((string) $boleta)));

        return $limpia !== '' ? $limpia : null;
    }

    /** Indica si ese número de boleta ya fue usado en otra solicitud activa o atendida. */
    public static function boletaYaUsada(string $boleta, ?int $ignorarSolicitudId = null): bool
    {
        $norm = self::normalizarBoleta($boleta);
        if (! $norm) {
            return false;
        }

        return self::where('numero_boleta', $norm)
            ->where('estado', '!=', 'observada')
            ->when($ignorarSolicitudId, fn ($q) => $q->where('id', '!=', $ignorarSolicitudId))
            ->exists();
    }

    /** Solicitudes de un tipo en las que figura la persona (la envió o es integrante), de la más reciente a la más antigua. */
    public static function dePersona(string $tipo, User $u)
    {
        return self::deTipo($tipo)
            ->where(fn ($q) => $q->where('solicitante_id', $u->id)->orWhereJsonContains('integrantes', ['user_id' => $u->id]))
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Solicitudes de PTI en las que figura la persona. */
    public static function ptiDe(User $u)
    {
        return self::dePersona(self::PTI, $u);
    }

    /** ¿La persona figura en esta solicitud? */
    public function incluye(User $u): bool
    {
        return $this->solicitante_id === $u->id || in_array($u->id, $this->idsIntegrantes(), true);
    }

    public function area(): ?string
    {
        return self::AREAS[$this->datos['area'] ?? ''] ?? ($this->datos['area_texto'] ?? null);
    }

    public function linea(): ?string
    {
        return self::LINEAS[$this->datos['linea'] ?? ''] ?? ($this->datos['linea_texto'] ?? null);
    }

    /** Clave del área a partir del texto del formulario («Área D2: …» → D2). */
    public static function claveArea(string $texto): ?string
    {
        return preg_match('/\bD([1-4])\b/u', $texto, $m) ? 'D'.$m[1] : null;
    }

    /** Clave de la línea a partir del texto del formulario («D2-Línea 3. …» → D2-3). */
    public static function claveLinea(string $texto): ?string
    {
        return preg_match('/D([1-4])\s*-\s*L[ií]nea\s*(\d)/iu', $texto, $m) && isset(self::LINEAS['D'.$m[1].'-'.$m[2]]) ? 'D'.$m[1].'-'.$m[2] : null;
    }
}
