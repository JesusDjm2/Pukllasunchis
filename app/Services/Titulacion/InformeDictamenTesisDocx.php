<?php

namespace App\Services\Titulacion;

use Carbon\Carbon;
use ZipArchive;

/**
 * Genera el documento Word (.docx) «Informe dictamen de revisión de tesis»
 * prellenado con el dictaminante, título de la tesis, egresados/as, programa y fecha actual,
 * para adjuntarlo al correo dirigido al Dictaminante 1 y Dictaminante 2.
 */
class InformeDictamenTesisDocx
{
    public static function generar(
        string $dictaminanteNombre,
        string $tituloTesis,
        string $tesistas,
        string $programa
    ): string {
        $titulo = trim($tituloTesis, " \"“”") ?: '—';
        $tesistasLimpio = trim($tesistas) ?: 'los/las egresados/as';
        $programaLimpio = trim($programa) ?: 'Educación';
        $dictaminanteLimpio = trim($dictaminanteNombre) ?: 'Dictaminante';

        $ahora = Carbon::now('America/Lima');
        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'setiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $fechaTexto = sprintf('Cusco, %02d de %s, %d', $ahora->day, $meses[$ahora->month] ?? 'enero', $ahora->year);

        $docXml = self::buildDocumentXml(
            $dictaminanteLimpio,
            $fechaTexto,
            $titulo,
            $tesistasLimpio,
            $programaLimpio
        );

        $ruta = tempnam(sys_get_temp_dir(), 'dictamen_tesis_').'.docx';
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el documento Word del Informe de Dictamen de Tesis.');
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

    private static function run(string $text, bool $bold = false, string $color = '1E293B', int $sizeHalfPt = 21, bool $italic = false): string
    {
        $b = $bold ? '<w:b/>' : '';
        $i = $italic ? '<w:i/>' : '';

        return '<w:r><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>'.$b.$i.'<w:color w:val="'.$color.'"/><w:sz w:val="'.$sizeHalfPt.'"/></w:rPr><w:t xml:space="preserve">'.self::esc($text).'</w:t></w:r>';
    }

    private static function seccion(string $tituloSeccion, array $parrafos): string
    {
        $xml = self::p(self::run($tituloSeccion, true, '1E3A5F', 21), 'left', 80);
        foreach ($parrafos as $texto) {
            $xml .= self::p(self::run($texto), 'both', 110);
        }

        return $xml;
    }

    private static function buildDocumentXml(
        string $dictaminanteNombre,
        string $fechaTexto,
        string $titulo,
        string $tesistas,
        string $programa
    ): string {
        $body = '';

        $body .= self::p(self::run('INFORME DICTAMEN DE REVISIÓN DE TESIS', true, '1E3A5F', 24), 'center', 160);
        $body .= self::p(self::run('A: ', true).self::run('Coordinación de la Unidad de Investigación'), 'left', 60);
        $body .= self::p(self::run('De: ', true).self::run("Lic. {$dictaminanteNombre}"), 'left', 60);
        $body .= self::p(self::run('Asunto: ', true).self::run('Informe dictamen de revisión de tesis'), 'left', 60);
        $body .= self::p(self::run('Fecha: ', true).self::run($fechaTexto), 'left', 140);

        $intro = self::run('Me dirijo a usted para hacer de su conocimiento que he revisado la tesis titulada ')
            .self::run("«{$titulo}»", true)
            .self::run(' de autoría de la/s egresadas/os ')
            .self::run($tesistas, true)
            .self::run(', del Programa de ')
            .self::run($programa, true)
            .self::run('.');
        $body .= self::p($intro, 'both', 120);

        $body .= self::p(self::run('Al respecto de esta revisión encontré lo siguiente:', true), 'left', 100);
        $body .= self::p(
            self::run('(Sus observaciones como dictaminante deben ser descriptivas, cualitativas y orientadas con sugerencias claras en el documento virtual hacia los requerimientos mínimos solicitados para cada capítulo. Los aspectos generales de estos requerimientos están en la Guía 0 de la carpeta de investigación o en este link: 0 Guía: Estructura de tesis EESPP. En medio del formato encontrará, como esta, otras recomendaciones de redacción que pueden servirle, por favor borre todas estas recomendaciones al terminar. Gracias)', false, '64748B', 19, true),
            'both',
            140
        );

        $body .= self::seccion('Con relación a estructura y presentación del documento:', [
            'El trabajo responde coherentemente a lo sugerido por la Escuela de Educación Superior Pedagógica Pukllasunchis. Cuenta con las características iniciales (portada, resumen, introducción), además desarrolla un cuerpo del documento organizado (capítulo I, II, III, IV, V), presenta también evidencias en los anexos y registra las referencias de las fuentes de información utilizadas. El trabajo es de fácil lectura, se comprende bien la intención del autor y resulta atractivo.',
        ]);

        $body .= self::seccion('Respecto al capítulo I Planteamiento del problema:', [
            'Se traza una identificación del problema, presenta argumentos claros en la justificación para el estudio de la investigación y establece una ruta coherente del proceso investigativo con objetivos coherentes, viabilidad, alcances y limitaciones. Puedo destacar que… Está correctamente escrito (redacción, ortografía) … Está claro y bien planteado …',
            'También se observa que el proceso de este capítulo refleja los aspectos mínimos esperados en las políticas de investigación de la EESPP, propuestos en su guía 1 (1 Guía: Capítulo I.docx).',
        ]);

        $body .= self::seccion('En cuanto al capítulo II Marco Teórico:', [
            'Esta investigación cuenta con al menos cuatro antecedentes: dos nacionales y dos internacionales, los cuales evidencian que el estudiante se ha detenido a revisar estudios previos para desarrollar el tema elegido, ya que se destaca que utilizó referencias teóricas y/o metodológicas de estos antecedentes para su propio proceso investigativo.',
            'La base teórica que utiliza la investigación, los autores y argumentos a los que hace referencia, son consistentes con el tema, esto significa que las categorías o variables de estudio planteadas en el título y los objetivos, corresponden a los temas desarrollados en la base teórica. Así mismo, se redacta una relación clara con el tema y el desarrollo de la investigación.',
            'También se consideran bases legales correspondientes a los temas de estudio y propone una base conceptual clara.',
            'Un aspecto interesante es que entre las fuentes que se nombran para definir o explicar conceptos, incluye expresiones o testimonios de sabios o abuelos.',
            'Por último, se nota que la elaboración de este capítulo II refleja los aspectos mínimos esperados de las políticas de investigación de la EESPP, propuestos en su guía 2 (2 Guía: Capítulo II Marco Teórico).',
        ]);

        $body .= self::seccion('En el capítulo III Marco Metodológico:', [
            'En cuanto a la descripción del contexto de la investigación, se observa una narración clara que considera aspectos claves, esta descripción ofrece una imagen de la comunidad, escuela o escenario de investigación relacionada al tema de investigación. Además, se ha utilizado adecuadamente recursos como imágenes, mapas, descripción territorial lo cual aporta a su investigación.',
            'La población participante tiene una descripción clara en características diversas, las cuales permiten hacer una relación entre esta población y el tema que se investiga con estas personas.',
            'En cuanto a la metodología cualitativa se comprende el porqué esta metodología favorece su estudio, ya que… . Por otro lado, en cuanto a la metodología, se describe con claridad y precisión, el enfoque y el tipo de diseño (sistematización, etnografía, investigación acción participativa) siendo esta descripción coherente con lo realizado. Respecto a la descripción de actividades e instrumentos, están bien planteados.',
            'Este capítulo III refleja los aspectos mínimos esperados de las políticas de investigación de la EESPP, y descritos en su guía 3 (3 Guía: Capítulo III Metodología).',
        ]);

        $body .= self::seccion('Acerca del capítulo IV Resultados:', [
            'Hay un análisis preciso y minucioso de los resultados, el cual se evidencia tanto en el reporte, evidencias, categorización e interpretación de los hallazgos, puesto que…',
            'Así mismo, la construcción de su propia interpretación de la información, deja ver los nuevos aprendizajes y conocimientos pedagógicos de las estudiantes porque…',
            'De esa manera, es evidente que los hallazgos de la investigación son completamente consistentes con cada uno de los objetivos específicos propuestos. Por ende, el resultado en general de la investigación, responde al objetivo general, habiendo alcanzado su propósito de investigación.',
            'Además, la redacción de los resultados, se reporta con evidencias directas y referenciadas en los anexos, como también, la redacción de estos resultados hace un diálogo con los autores revisados en la base teórica, lo cual da un sustento y argumento claro al desarrollo de sus hallazgos.',
            'Se nota que el proceso de este capítulo responde a las políticas de investigación de la EESPP, propuestos en su guía 4 (4 Guía: Capítulo IV Resultados).',
        ]);

        $body .= self::seccion('En consideración al capítulo V Conclusiones y Recomendaciones:', [
            'Cada conclusión responde a los objetivos específicos y, asimismo, la conclusión general permite visualizar una reflexión interesante en relación al objetivo general.',
            'Por lo anterior, puedo señalar que las conclusiones, reflejan una reflexión interesante que evidencia criticidad y creatividad por parte del estudiante.',
            'Además, este capítulo responde a las políticas de investigación de la EESPP, presentada en su guía 5 (5 Guía: Capítulo V Conclusiones y Recomendaciones).',
        ]);

        $body .= self::seccion('Sobre la redacción, argumentación:', [
            'Se observa que las estudiantes están construyendo un estilo propio en su redacción, y que incorporan elementos de redacción como conectores, estructura básica, entre otros. Esto hace comprensible su escritura, dejando ideas claras y con un lenguaje que cualquier lector puede comprender.',
            'También se lee el texto con un estilo propio, incorporando formas escritas de castellano andino y expresiones quechuas que dan especial énfasis a ciertas ideas. Los argumentos están sustentados y el estudiante logra un adecuado equilibrio entre las fuentes de información y su producción personal.',
        ]);

        $body .= self::seccion('Estructura, estilo y presentación:', [
            'La elaboración de este documento está orientada en la página web de la EESPP, disponible en este link Guía de Redacción y se evidencia que se tuvo en cuenta todas las indicaciones ahí presentadas. Además, cumple con los estándares de elaboración y presentación de trabajos escritos para la obtención de un título de licenciatura.',
            'Además, las fuentes utilizadas para ampliar su información, cuidan los criterios establecidos en la versión actual de las normas APA que rigen la escritura de documentos en esta institución.',
            'El trabajo en general es atractivo, interesante y considero que aporta a la reflexión sobre la educación.',
        ]);

        $body .= self::p(self::run('Por lo anteriormente expuesto, mi dictamen sobre esta tesis es:', true, '1E3A5F', 21), 'left', 100);
        $body .= self::p(self::run('• Tesis APTA para sustentación', true, '0E7490', 20), 'both', 80);
        $body .= self::p(
            self::run('• Tesis PENDIENTE para mi segunda revisión, con observaciones levantadas, en un plazo máximo de 15 días hábiles posterior dictamen. ', true, '9A3412', 20)
            .self::run('(Borre la opción que no sea parte de su dictamen y deje solamente la que refleje su opinión)', false, 'C0392B', 18, true),
            'both',
            140
        );

        $body .= self::p(self::run('Entrego este dictamen para que su informe sea comunicado a las instancias correspondientes y con copia a las autoras de la tesis.'), 'both', 200);
        $body .= self::p(self::run('Atentamente,'), 'center', 240);
        $body .= self::p(self::run('____________________________________________'), 'center', 60);
        $body .= self::p(self::run("Dictaminante: Grado académico, {$dictaminanteNombre}", true), 'center', 40);
        $body .= self::p(self::run('DNI: ___________________________'), 'center', 40);
        $body .= self::p(self::run('ORCID: ___________________________'), 'center', 80);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr></w:body>'
            .'</w:document>';
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.relationships+xml"/>'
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
