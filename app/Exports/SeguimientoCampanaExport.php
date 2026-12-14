<?php

namespace App\Exports;

use App\Models\SeguimientoEgresado\Campana;
use App\Services\SeguimientoEgresado\CampanaFlujoService;
use App\Services\SeguimientoEgresado\CampanaResultadosService;
use App\Services\SeguimientoEgresado\FormularioSeguimientoService;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel de una campaña de seguimiento para los informes de Coordinación (solo personal de gestión):
 * 1 Resumen (campaña, avance e indicadores), 2 Respuestas (una fila por persona de la campaña, con su última
 * respuesta) y 3 Avance por docente. Contiene datos personales: el pie de cada hoja lo recuerda (Ley 29733).
 * Las variables de la ficha de matrícula NO van aquí: se ven solo agregadas en Resultados.
 */
class SeguimientoCampanaExport
{
    private const OSCURO = '1E293B';
    private const ORO = 'CD9244';
    private const ORO_SUAVE = 'FBF3E8';
    private const ZEBRA = 'F5F7FA';
    private const GRIS = '64748B';

    private const SI_NO = [true => 'Sí', false => 'No'];
    private const AVISO = 'Contiene datos personales (Ley 29733): úsalo solo para el seguimiento institucional; no lo compartas fuera de Coordinación.';

    public function __construct(
        private Campana $campana,
        private CampanaFlujoService $flujo,
        private CampanaResultadosService $resultados,
        private FormularioSeguimientoService $formularios,
        private string $autor,
    ) {}

    public function nombreArchivo(): string
    {
        $base = \Illuminate\Support\Str::slug($this->campana->codigo ?: $this->campana->nombre) ?: 'campana';

        return 'seguimiento_' . $base . '_' . now()->format('Y-m-d_His') . '.xlsx';
    }

    public function libro(): Spreadsheet
    {
        $filas = $this->flujo->filasCampana($this->campana);
        $respuestas = $this->resultados->respuestas($this->campana);
        $extras = $this->formularios->paraFormulario($this->campana->id)['extras'] ?? [];

        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator('EESP Pukllasunchis')->setTitle('Seguimiento de egresados · ' . $this->campana->nombre);
        $this->resumen($libro->getActiveSheet(), $filas, $respuestas);
        $this->respuestas($libro->createSheet(), $filas, $respuestas, $extras);
        $this->porDocente($libro->createSheet(), $filas);
        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    // ── 1 · Resumen ────────────────────────────────────────────────────────────────────

    private function resumen(Worksheet $h, Collection $filas, Collection $respuestas): void
    {
        $h->setTitle('Resumen');
        $r = $this->flujo->resumen($this->campana, $filas);
        $pe = $r['por_estado'];
        $fecha = fn ($f) => $f ? \Carbon\Carbon::parse($f)->format('d/m/Y') : '—';

        $this->titulo($h, 'Seguimiento de egresados · ' . $this->campana->nombre, 3);
        $fila = 3;
        foreach ([
            'Código' => $this->campana->codigo ?: '—',
            'Periodo' => trim($this->campana->anio . ' · ' . $this->campana->semestre, ' ·'),
            'Fechas' => $fecha($this->campana->fecha_inicio) . ' al ' . $fecha($this->campana->fecha_fin),
            'Público' => $this->flujo->describirPublico($this->campana),
            'Generado' => now()->format('d/m/Y H:i') . ' por ' . $this->autor,
        ] as $k => $v) {
            $h->setCellValue("A{$fila}", $k)->setCellValueExplicit("B{$fila}", (string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $h->mergeCells("B{$fila}:C{$fila}");
            $h->getStyle("A{$fila}")->getFont()->setBold(true)->getColor()->setRGB(self::GRIS);
            $fila++;
        }

        $fila++;
        $fila = $this->bloque($h, $fila, 'Avance', ['Personas', 'Cantidad', '%'], [
            ['Personas en la campaña', $r['personas'], null],
            ['Respondieron ellos mismos', $pe['egresado'], $this->pct($pe['egresado'], $r['personas'])],
            ['Llenados por el docente', $pe['docente'], $this->pct($pe['docente'], $r['personas'])],
            ['Por verificar (encuesta con DNI)', $pe['por_verificar'], $this->pct($pe['por_verificar'], $r['personas'])],
            ['No se pudo contactar', $pe['no_contactado'], $this->pct($pe['no_contactado'], $r['personas'])],
            ['Pendientes', $pe['pendiente'], $this->pct($pe['pendiente'], $r['personas'])],
            ['Sin docente asignado', $r['sin_asignar'], $this->pct($r['sin_asignar'], $r['personas'])],
        ]);

        $n = $respuestas->count();
        $ind = $respuestas->map(fn ($p) => $this->indicadores($p));
        $fila++;
        $this->bloque($h, $fila, 'Indicadores (de ' . $n . ' ' . ($n === 1 ? 'respuesta' : 'respuestas') . ')', ['Indicador', 'Personas', '%'],
            collect(CampanaResultadosService::INDICADORES)->map(fn ($t, $k) => [$t, $c = $ind->where($k, true)->count(), $this->pct($c, $n)])->values()->all());

        $h->getColumnDimension('A')->setWidth(38);
        $h->getColumnDimension('B')->setWidth(16);
        $h->getColumnDimension('C')->setWidth(40);
        $this->pie($h, $h->getHighestRow() + 2, 3);
    }

    /** Tabla con título: devuelve la fila siguiente. */
    private function bloque(Worksheet $h, int $fila, string $titulo, array $cab, array $datos): int
    {
        $h->setCellValue("A{$fila}", $titulo);
        $h->getStyle("A{$fila}")->getFont()->setBold(true)->setSize(12)->getColor()->setRGB(self::OSCURO);
        $fila++;
        $h->fromArray($cab, null, "A{$fila}");
        $this->cabecera($h, "A{$fila}:C{$fila}");
        foreach ($datos as $i => [$t, $c, $p]) {
            $fila++;
            $h->setCellValue("A{$fila}", $t)->setCellValue("B{$fila}", $c);
            if ($p !== null) {
                $h->setCellValue("C{$fila}", $p);
                $h->getStyle("C{$fila}")->getNumberFormat()->setFormatCode('0%');
            }
            $h->getStyle("B{$fila}:C{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($i % 2) $this->relleno($h, "A{$fila}:C{$fila}", self::ZEBRA);
        }

        return $fila + 1;
    }

    // ── 2 · Respuestas ─────────────────────────────────────────────────────────────────

    private function respuestas(Worksheet $h, Collection $filas, Collection $respuestas, array $extras): void
    {
        $h->setTitle('Respuestas');
        $estados = collect(CampanaFlujoService::ESTADOS)->map(fn ($e) => is_array($e) ? $e[0] : $e);
        $et = fn (string $dic, $v) => $v === null || $v === '' ? '' : (self::etiqueta($dic, $v) ?? $v);

        $columnas = [
            'Apellidos y nombres' => 34, 'DNI' => 11, 'Modalidad' => 10, 'Programa' => 28, 'Año de egreso' => 9,
            'Estado' => 18, 'Respondió el' => 12, 'Docente asignado' => 26, 'Motivo de no contacto' => 24,
            'Correo' => 28, 'Teléfono' => 14,
            'Departamento donde vive' => 16, 'Provincia' => 16, 'Distrito' => 16, 'Comunidad' => 18,
            'Trabaja' => 10, 'Búsqueda de empleo' => 22,
            'Institución (empleo actual)' => 30, 'Cargo' => 20, 'En educación' => 10, 'Hace docencia' => 10,
            'Modalidad educativa' => 14, 'Nivel' => 14, 'Área' => 10, 'EIB' => 14, 'Código modular' => 12,
            'Lenguas con que enseña' => 20, 'Otros empleos vigentes' => 10,
            'Pide apoyo' => 9, 'Tema de apoyo' => 16, 'Detalle del apoyo' => 36,
            'Qué le gustaría aprender' => 30, 'Qué podría compartir' => 30, 'Otros estudios' => 24,
            'Influencia de su formación' => 14, 'Reporta un dato oficial incorrecto' => 30,
        ];
        foreach ($extras as $p) $columnas[$p['etiqueta']] = 22;

        $nCols = count($columnas);
        $ultima = Coordinate::stringFromColumnIndex($nCols);
        $this->titulo($h, 'Respuestas · ' . $this->campana->nombre, $nCols);
        $this->escribir($h, 3, array_keys($columnas));
        $this->cabecera($h, "A3:{$ultima}3");
        $h->getRowDimension(3)->setRowHeight(32);
        $i = 1;
        foreach ($columnas as $w) $h->getColumnDimension(Coordinate::stringFromColumnIndex($i++))->setWidth($w);

        $hoy = now()->toDateString();
        $datos = $filas->map(function ($f) use ($respuestas, $extras, $estados, $et, $hoy) {
            $p = $respuestas->get($f['user_id']) ?? [];
            $vig = collect($p['trabajos'] ?? [])->filter(fn ($j) => empty($j['fin']) || $j['fin'] >= $hoy)->values();
            $j = $vig->first(fn ($x) => ! empty($x['educativo'])) ?? $vig->first() ?? [];
            $res = $p['residencia'] ?? [];
            $com = trim(($et('comunidad_tipo', $res['comunidad_tipo'] ?? null)) . (! empty($res['comunidad_nombre']) ? ' · ' . $res['comunidad_nombre'] : ''), ' ·');
            $bool = fn ($v) => $v === null ? '' : self::SI_NO[(bool) $v];
            $disc = ! empty($p['discrepancia']['reportar']) ? ($p['discrepancia']['detalle'] ?? 'Sí') : '';

            $fila = [
                $f['nombre'], (string) $f['dni'], $f['modalidad'], $f['programa'], $f['anio'],
                $estados[$f['estado']] ?? $f['estado'],
                $f['respondido_at'] ? \Carbon\Carbon::parse($f['respondido_at'])->format('d/m/Y') : '',
                $f['docente'] ?? '', $f['no_contacto_motivo'] ? (CampanaFlujoService::MOTIVOS_NO_CONTACTO[$f['no_contacto_motivo']] ?? $f['no_contacto_motivo']) . (! empty($f['no_contacto_detalle']) ? ' · ' . $f['no_contacto_detalle'] : '') : '',
                $p['contacto']['correo'] ?? $f['email'] ?? '', (string) ($p['contacto']['telefono'] ?? $f['telefono'] ?? ''),
                $res['departamento'] ?? '', $res['provincia'] ?? '', $res['distrito'] ?? '', $com,
                $et('trabaja', $p['trabaja'] ?? null), $et('busqueda', $p['busqueda'] ?? null),
                $j['institucion'] ?? '', $j['cargo'] ?? '', $j ? $bool($j['educativo'] ?? false) : '', $j ? $bool($j['docencia'] ?? false) : '',
                $et('modalidad', $j['modalidad'] ?? null), $j['nivel'] ?? '', $et('area', $j['area'] ?? null), $et('eib', $j['eib'] ?? null),
                (string) ($j['codigo_modular'] ?? ''), $j['lenguas'] ?? '', $vig->count() > 1 ? $vig->count() - 1 : '',
                $p ? $bool(! empty($p['apoyo']['solicitar'])) : '', $et('apoyo', $p['apoyo']['tema'] ?? null), $p['apoyo']['detalle'] ?? '',
                $p['formacion']['temas'] ?? '', $p['formacion']['compartir'] ?? '', $p['formacion']['estudios'] ?? '',
                self::INFLUENCIA[$p['comunidad']['influencia'] ?? ''] ?? '', $disc,
            ];
            foreach ($extras as $q) {
                $v = $p['extra'][$q['clave']] ?? '';
                $fila[] = is_array($v) ? implode(', ', $v) : ($q['tipo'] === 'si_no' && $v !== '' ? ($v === 'si' ? 'Sí' : 'No') : $v);
            }

            return $fila;
        })->all();

        if ($datos) {
            $fin = 3 + count($datos);
            foreach ($datos as $k => $row) {
                $this->escribir($h, 4 + $k, $row);
                if ($k % 2) $this->relleno($h, 'A' . (4 + $k) . ":{$ultima}" . (4 + $k), self::ZEBRA);
            }
            $h->getStyle("A4:{$ultima}{$fin}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $h->getStyle("A4:A{$fin}")->getFont()->setBold(true);
            $h->setAutoFilter("A3:{$ultima}{$fin}");
        }
        $h->freezePane('B4');
        $this->pie($h, 5 + count($datos), $nCols);
    }

    private const INFLUENCIA = ['mucho' => 'Mucho', 'algo' => 'Algo', 'poco' => 'Poco', 'nada' => 'Nada', 'no_preciso' => 'No precisa'];

    // ── 3 · Avance por docente ──────────────────────────────────────────────────────────

    private function porDocente(Worksheet $h, Collection $filas): void
    {
        $h->setTitle('Avance por docente');
        $this->titulo($h, 'Avance por docente · ' . $this->campana->nombre, 7);
        $h->fromArray(['Docente', 'Asignados', 'Respondidos', 'Llenados por el docente', 'No contactados', 'Pendientes', '% cerrado'], null, 'A3');
        $this->cabecera($h, 'A3:G3');
        $fila = 3;
        foreach ($this->flujo->porDocente($filas)->values() as $i => $d) {
            $fila++;
            $this->escribir($h, $fila, [$d['docente'], $d['asignados'], $d['respondidos'], $d['llenados_docente'], $d['no_contactados'], $d['pendientes'], $d['porcentaje'] / 100]);
            if ($i % 2) $this->relleno($h, "A{$fila}:G{$fila}", self::ZEBRA);
        }
        if ($fila === 3) {
            $h->setCellValue('A4', 'Aún no hay docentes asignados en esta campaña.');
            $fila = 4;
        } else {
            $h->getStyle("G4:G{$fila}")->getNumberFormat()->setFormatCode('0%');
            $h->getStyle("B4:G{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $h->getColumnDimension('A')->setWidth(36);
        foreach (range('B', 'G') as $c) $h->getColumnDimension($c)->setWidth(14);
        $h->getRowDimension(3)->setRowHeight(30);
        $h->freezePane('B4');
        $this->pie($h, $fila + 2, 7);
    }

    // ── Ayudas ─────────────────────────────────────────────────────────────────────────

    /** Los mismos indicadores del cruce en Resultados (empleos vigentes al responder). */
    private function indicadores(array $p): array
    {
        $hoy = now()->toDateString();
        $vig = collect($p['trabajos'] ?? [])->filter(fn ($j) => empty($j['fin']) || $j['fin'] >= $hoy);
        $edu = $vig->filter(fn ($j) => ! empty($j['educativo']));

        return [
            'trabaja' => ($p['trabaja'] ?? null) === 'si',
            'educacion' => $edu->isNotEmpty(),
            'docencia' => $edu->contains(fn ($j) => ! empty($j['docencia'])),
            'eib' => $vig->contains(fn ($j) => ($j['eib'] ?? null) === 'si'),
            'rural' => $vig->contains(fn ($j) => ($j['area'] ?? null) === 'rural'),
            'busca' => in_array($p['busqueda'] ?? null, ['primer_empleo', 'con_experiencia', 'otras_oportunidades'], true),
            'apoyo' => ! empty($p['apoyo']['solicitar']),
        ];
    }

    /**
     * Escribe una fila: los números como número y TODO texto como texto explícito. Así una respuesta que empiece con
     * «=», «+», «-» o «@» no se convierte en fórmula al abrir el Excel (inyección de fórmulas), y el DNI, el teléfono
     * y el código modular conservan sus ceros a la izquierda.
     */
    private function escribir(Worksheet $h, int $fila, array $valores): void
    {
        foreach (array_values($valores) as $i => $v) {
            $celda = Coordinate::stringFromColumnIndex($i + 1) . $fila;
            if (is_int($v) || is_float($v)) {
                $h->setCellValue($celda, $v);
            } elseif ($v !== null && $v !== '') {
                $h->setCellValueExplicit($celda, (string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
    }

    private static function etiqueta(string $dic, $v): ?string
    {
        return CampanaResultadosService::etiquetas()[$dic][$v] ?? null;
    }

    private function pct(int $c, int $total): float
    {
        return $total ? round($c / $total, 4) : 0;
    }

    private function titulo(Worksheet $h, string $texto, int $nCols): void
    {
        $ultima = Coordinate::stringFromColumnIndex(max(1, $nCols));
        $h->setCellValueExplicit('A1', $texto, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $h->mergeCells("A1:{$ultima}1");
        $h->getStyle("A1:{$ultima}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::OSCURO]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $h->getRowDimension(1)->setRowHeight(28);
    }

    private function cabecera(Worksheet $h, string $rango): void
    {
        $h->getStyle($rango)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::OSCURO]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::ORO_SUAVE]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::ORO]]],
        ]);
    }

    private function relleno(Worksheet $h, string $rango, string $rgb): void
    {
        $h->getStyle($rango)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
    }

    private function pie(Worksheet $h, int $fila, int $nCols): void
    {
        $h->setCellValue("A{$fila}", self::AVISO);
        $h->mergeCells("A{$fila}:" . Coordinate::stringFromColumnIndex(max(3, min($nCols, 8))) . $fila);
        $h->getStyle("A{$fila}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::GRIS);
    }
}
