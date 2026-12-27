<?php

namespace App\Services\Titulacion;

use App\Models\Titulacion\Solicitud;
use Carbon\Carbon;
use ZipArchive;

/**
 * Genera el documento Word (.docx) «Formato de evaluación Informe Final de TI»
 * prellenado con el título del TI, integrantes, programa, asesor/a y fecha actual,
 * para adjuntarlo al correo dirigido al asesor/a dictaminante.
 */
class InformeDictaminanteDocx
{
    public static function generar(Solicitud $solicitud, string $asesorNombre): string
    {
        $integrantes = collect($solicitud->integrantes ?? [])
            ->pluck('nombre')
            ->filter()
            ->implode(', ') ?: 'los/las egresados/as';

        $titulo = trim((string) $solicitud->titulo, " \"“”") ?: '—';
        $programa = $solicitud->programa_estudios ?: 'Educación';
        $ahora = Carbon::now('America/Lima');
        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'setiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $fechaTexto = sprintf('Cusco, %02d de %s, %d', $ahora->day, $meses[$ahora->month] ?? 'enero', $ahora->year);

        $criterios = [
            ['Título', [
                'Es concreto, preciso, llamativo (sin contexto donde se hace la investigación).',
                'Refleja los temas principales de la investigación a desarrollar.',
            ]],
            ['Estructura', [
                'La portada cumple con lo estipulado por la EESPP en la página web.',
                'El formato y estilo de presentación del TI, cumple con lo estipulado por la EESPP en la página web: https://www.eesppukllasunchis.edu.pe/titulacion-trabajo.html',
                'La estructura de presentación de contenidos del TI, refleja los temas centrales y necesarios para abordar la investigación y cumple con lo estipulado en la página web.',
                'Las referencias presentadas al final del documento, corresponden a las citas y/o paráfrasis realizadas dentro del documento.',
            ]],
            ['Contenidos', [
                'Evidencia en cada capítulo dominio teórico de temas, y los relaciona con su investigación.',
                'Sustenta sus ideas referenciando al menos cuatro autores base para su análisis teórico.',
                'Evidencia el dominio de una base conceptual transversal a su análisis de información.',
            ]],
            ['Redacción', [
                'Su escritura es fluida, clara, escribe sólo en primera o en tercera persona del singular/plural, utiliza conectores adecuados y su redacción es coherente.',
                'Se nota un estilo propio de escritura y tiene uso del castellano (regional) que es comprensible.',
                'Aplica adecuadamente las normas ortográficas básicas.',
                'Cumple con las características de citas y referencias de la última versión de normas APA.',
            ]],
            ['Reflexiones finales', [
                'La revisión teórica aporta a su tema y reflexión de Investigación.',
                'Este trabajo deja en su(s) autor(es) una reflexión y dominio del tema más amplia.',
            ]],
        ];

        $docXml = self::buildDocumentXml(
            $ahora->year,
            $asesorNombre,
            $fechaTexto,
            $titulo,
            $integrantes,
            $programa,
            $criterios
        );

        $ruta = tempnam(sys_get_temp_dir(), 'informe_ti_').'.docx';
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el documento Word del Informe de TI.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::relsXml());
        $zip->addFromString('word/_rels/document.xml.rels', self::documentRelsXml());
        $zip->addFromString('word/document.xml', $docXml);
        $zip->close();

        return $ruta;
    }

    private static function esc(string $texto): string
    {
        return htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function p(string $runsXml, string $align = 'left', int $after = 100): string
    {
        return '<w:p><w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:after="'.$after.'" w:line="260" w:lineRule="auto"/></w:pPr>'.$runsXml.'</w:p>';
    }

    private static function run(string $text, bool $bold = false, string $color = '1E293B', int $sizeHalfPt = 20): string
    {
        $b = $bold ? '<w:b/>' : '';

        return '<w:r><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>'.$b.'<w:color w:val="'.$color.'"/><w:sz w:val="'.$sizeHalfPt.'"/></w:rPr><w:t xml:space="preserve">'.self::esc($text).'</w:t></w:r>';
    }

    private static function buildDocumentXml(
        int $anio,
        string $asesorNombre,
        string $fechaTexto,
        string $titulo,
        string $integrantes,
        string $programa,
        array $criterios
    ): string {
        $body = '';

        $body .= self::p(self::run("INFORME TI N° ___-{$anio}-A-___-Puk.", true, '1E3A5F', 24), 'center', 160);
        $body .= self::p(self::run('Para: ', true).self::run('Coordinación Unidad de Investigación'), 'left', 60);
        $body .= self::p(self::run('De: ', true).self::run("Grado Académico. {$asesorNombre} — Asesor/a de Trabajo de Investigación"), 'left', 60);
        $body .= self::p(self::run('Asunto: ', true).self::run('Informe dictamen de Trabajo de Investigación'), 'left', 60);
        $body .= self::p(self::run('Fecha: ', true).self::run($fechaTexto), 'left', 140);

        $intro = self::run('Me dirijo a usted para hacer de su conocimiento que he revisado el Trabajo de Investigación, en adelante TI, titulado ')
            .self::run("«{$titulo}»", true)
            .self::run(', presentado por los/las egresados/as: ')
            .self::run($integrantes, true)
            .self::run(' del programa de estudios de ')
            .self::run($programa, true)
            .self::run('. Luego de dicha revisión, hago llegar el informe en los siguientes términos:');
        $body .= self::p($intro, 'both', 160);

        // Tabla de criterios
        $rows = '';
        $rows .= '<w:tr>'
            .self::cell(self::run('Criterios', true, 'FFFFFF', 19), 2000, '1E3A5F')
            .self::cell(self::run('Presentación', true, 'FFFFFF', 19), 6200, '1E3A5F')
            .self::cell(self::run('Sí', true, 'FFFFFF', 19), 650, '1E3A5F', 'center')
            .self::cell(self::run('No', true, 'FFFFFF', 19), 650, '1E3A5F', 'center')
            .'</w:tr>';

        foreach ($criterios as [$categoria, $items]) {
            foreach ($items as $idx => $texto) {
                $catXml = $idx === 0 ? self::run($categoria, true, '1E3A5F', 18) : self::run('', false, '1E293B', 18);
                $rows .= '<w:tr>'
                    .self::cell($catXml, 2000)
                    .self::cell(self::run($texto, false, '1E293B', 18), 6200)
                    .self::cell(self::run('', false, '1E293B', 18), 650, null, 'center')
                    .self::cell(self::run('', false, '1E293B', 18), 650, null, 'center')
                    .'</w:tr>';
            }
        }

        $body .= '<w:tbl><w:tblPr><w:tblW w:w="9500" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:left w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:right w:val="single" w:sz="6" w:space="0" w:color="CBD5E1"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>'
            .'</w:tblBorders></w:tblPr>'.$rows.'</w:tbl>';

        $body .= self::p('', 'left', 120);
        $body .= self::p(
            self::run('Por lo tanto, mi informe frente a este Trabajo de Investigación es: ', true)
            .self::run('(por favor elija sólo una de las dos opciones y borre tanto la opción que no sea necesaria como esta indicación en rojo).', false, 'C0392B', 18),
            'both',
            120
        );
        $body .= self::p(self::run('• COMO ASESOR/A APRUEBO ESTE TI PARA EXPOSICIÓN Y SOLICITUD DE TRÁMITE PARA GRADO BACHILLER.', true, '0E7490', 19), 'both', 100);
        $body .= self::p(self::run('• COMO ASESOR/A DEJO PENDIENTE PARA YO REALIZAR UNA SEGUNDA REVISIÓN DE ESTE TI, UNA VEZ LOS ESTUDIANTES LEVANTEN LAS OBSERVACIONES QUE DEJO DETALLADAS EN ESTE DOCUMENTO.', true, '9A3412', 19), 'both', 240);

        $body .= self::p(self::run('Atentamente,'), 'center', 280);
        $body .= self::p(self::run('_____________________________________________'), 'center', 60);
        $body .= self::p(self::run("Grado académico. {$asesorNombre}", true), 'center', 40);
        $body .= self::p(self::run('Código ORCID: ___________________________'), 'center', 80);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr></w:body>'
            .'</w:document>';
    }

    private static function cell(string $runsXml, int $widthDxa, ?string $fill = null, string $align = 'left'): string
    {
        $shd = $fill ? '<w:shd w:val="clear" w:color="auto" w:fill="'.$fill.'"/>' : '';

        return '<w:tc><w:tcPr><w:tcW w:w="'.$widthDxa.'" w:type="dxa"/>'.$shd
            .'<w:tcMar><w:top w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:left w:w="110" w:type="dxa"/><w:right w:w="110" w:type="dxa"/></w:tcMar>'
            .'</w:tcPr>'.self::p($runsXml, $align, 0).'</w:tc>';
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>';
    }

    private static function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';
    }

    private static function documentRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>';
    }
}
