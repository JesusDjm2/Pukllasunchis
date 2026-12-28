<?php

namespace Database\Seeders;

use App\Models\CursosEspeciales\CeEjercicio;
use App\Models\CursosEspeciales\CeLeccion;
use App\Models\CursosEspeciales\CeNivel;
use App\Models\CursosEspeciales\CeUnidad;
use App\Models\CursosEspeciales\CursoEspecial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IaDocentesCursoSeeder extends Seeder
{
    private const COURSE_NAME = 'Herramientas de IA para Docentes';

    private const COURSE_DESCRIPTION = 'Curso asincrónico actualizado rumbo al 2027 para docentes de Inicial y Primaria. Cada lección combina video tutorial en español, guía práctica, prompts listos para copiar y mini-retos aplicables al aula (ChatGPT, Gemini, Copilot, Claude, NotebookLM, Canva Estudio Mágico, Gamma y MagicSchool AI), incluyendo planificación con CNEB, evaluación formativa, atención a la diversidad y ética en el uso de datos de menores.';

    public function run(): void
    {
        $curso = CursoEspecial::where('nombre', self::COURSE_NAME)
            ->orWhere('nombre', 'Uso de Herramientas de IA para Docentes')
            ->first();

        if ($curso && $curso->niveles()->exists()) {
            $this->command->info("El curso \"{$curso->nombre}\" ya tiene niveles cargados. Seeder omitido para proteger el progreso existente.");
            return;
        }

        DB::transaction(function () use (&$curso) {
            if (!$curso) {
                $curso = CursoEspecial::create([
                    'nombre'      => self::COURSE_NAME,
                    'descripcion' => self::COURSE_DESCRIPTION,
                    'activo'      => true,
                    'orden'       => (int) (CursoEspecial::max('orden') ?? 0) + 1,
                ]);
            } else {
                $curso->update([
                    'descripcion' => self::COURSE_DESCRIPTION,
                    'activo'      => true,
                ]);
            }

            foreach (self::DATA as $nivelData) {
                $nivel = CeNivel::create([
                    'curso_especial_id' => $curso->id,
                    'nombre'            => $nivelData['nombre'],
                    'orden'             => $nivelData['orden'],
                ]);

                foreach ($nivelData['unidades'] as $unidadData) {
                    $unidad = CeUnidad::create([
                        'ce_nivel_id' => $nivel->id,
                        'nombre'      => $unidadData['nombre'],
                        'descripcion' => $unidadData['descripcion'],
                        'orden'       => $unidadData['orden'],
                    ]);

                    foreach ($unidadData['lecciones'] as $leccionData) {
                        CeLeccion::create([
                            'ce_unidad_id'    => $unidad->id,
                            'nombre'          => $leccionData['nombre'],
                            'tipo'            => null, // 'mixto' automático (texto + video)
                            'contenido_texto' => $leccionData['contenido_texto'],
                            'video_url'       => $leccionData['video_url'],
                            'duracion_min'    => $leccionData['duracion_min'],
                            'orden'           => $leccionData['orden'],
                        ]);
                    }

                    foreach ($unidadData['ejercicios'] as $ejercicioData) {
                        CeEjercicio::create([
                            'ce_unidad_id'       => $unidad->id,
                            'tipo'               => $ejercicioData['tipo'],
                            'pregunta'           => $ejercicioData['pregunta'],
                            'opciones'           => $ejercicioData['opciones'] ?? null,
                            'respuesta_correcta' => $ejercicioData['respuesta_correcta'],
                            'puntaje_max'        => $ejercicioData['puntaje_max'],
                            'orden'              => $ejercicioData['orden'],
                        ]);
                    }
                }
            }
        });

        $this->command->info("✅ Curso \"{$curso->nombre}\" cargado con 3 niveles, 8 unidades, 19 lecciones con video y ejercicios prácticos.");
    }

    private const DATA = [
        // ══════════════════════════════════════════════════════════════
        // NIVEL 1: BÁSICO
        // ══════════════════════════════════════════════════════════════
        [
            'nombre' => 'Básico',
            'orden'  => 1,
            'unidades' => [
                [
                    'nombre'      => 'Introducción a la IA Educativa y Criterio Docente',
                    'descripcion' => 'Comprender cómo funciona la IA hoy, derribar mitos y elegir qué herramientas usar rumbo al 2027.',
                    'orden'       => 1,
                    'lecciones' => [
                        [
                            'nombre'       => '¿Qué es y qué no es la Inteligencia Artificial en el aula?',
                            'video_url'    => 'https://www.youtube.com/embed/jqdBLJRKi_E',
                            'duracion_min' => 12,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>La IA generativa funciona como un asistente veloz que reconoce patrones del lenguaje para ayudarte a redactar borradores, ideas y materiales. <strong>No reemplaza tu criterio pedagógico ni tu vínculo humano con los niños.</strong></p><h4>Mitos comunes en Inicial y Primaria</h4><ul><li><strong>Mito 1:</strong> «La IA va a reemplazar a los docentes». <em>Realidad:</em> libera horas de trabajo repetitivo para que te concentres en acompañar a tus estudiantes.</li><li><strong>Mito 2:</strong> «Necesito saber programar». <em>Realidad:</em> se usa escribiendo instrucciones claras en español, como en un chat.</li><li><strong>Mito 3:</strong> «Solo sirve para universidad». <em>Realidad:</em> es ideal para crear cuentos, rutinas, fichas visuales, preguntas graduadas y comunicados a familias.</li></ul><h4>El ciclo Propuesta → Validación → Aula</h4><ol><li><strong>Propuesta:</strong> la IA te entrega un primer borrador en segundos.</li><li><strong>Validación:</strong> revisas exactitud, tono, edad y alineación al CNEB.</li><li><strong>Aula:</strong> adaptas el recurso a tu grupo real y lo aplicas.</li></ol><h4>Mini-reto práctico (10 min)</h4><p>Mira el video y elige <strong>una tarea repetitiva</strong> de esta semana (por ejemplo, una lluvia de ideas para saludar a tus niños o un borrador de comunicado). Prúebala con tu asistente de IA y anota qué parte ajustaste tú.</p>",
                        ],
                        [
                            'nombre'       => '¿Qué herramientas de IA elegir rumbo al 2027?',
                            'video_url'    => 'https://www.youtube.com/embed/p-SfyxxqhwE',
                            'duracion_min' => 10,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>No necesitas probar 30 aplicaciones nuevas cada mes. Con un <strong>kit pequeño y vigente</strong> puedes cubrir casi toda tu labor docente.</p><h4>Tu kit esencial de IA (2027)</h4><ul><li><strong>Asistentes de texto:</strong> ChatGPT, Google Gemini, Microsoft Copilot y Claude.</li><li><strong>Estudio y planificación con tus PDFs:</strong> <strong>NotebookLM</strong> (trabaja solo con los documentos que tú subes, como el CNEB o sílabos).</li><li><strong>Diseño y presentaciones:</strong> <strong>Canva Estudio Mágico</strong> y <strong>Gamma</strong>.</li><li><strong>Plataforma hecha para docentes:</strong> <strong>MagicSchool AI</strong>.</li></ul><h4>Criterio para elegir</h4><p>Pregunta siempre tres cosas: ¿tiene versión gratuita útil?, ¿respeta la privacidad?, y ¿realmente me ahorra tiempo frente a hacerlo como antes?</p><h4>Mini-reto práctico (10 min)</h4><p>Crea o verifica tu cuenta gratuita en al menos <strong>dos herramientas</strong> del kit (recomendado: Gemini o ChatGPT + NotebookLM) y guárdalas en favoritos del navegador.</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Una colega dice que ya no revisa lo que genera la IA porque «siempre acierta». ¿Qué paso clave del ciclo docente está omitiendo?',
                            'opciones'           => ['La validación pedagógica y de exactitud antes de llevarlo al aula', 'Comprar una suscripción más cara', 'Escribir el prompt todo en mayúsculas', 'Publicarlo primero en redes sociales'],
                            'respuesta_correcta' => 'La validación pedagógica y de exactitud antes de llevarlo al aula',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => '¿Qué combinación resulta más práctica para un docente que recién empieza rumbo al 2027?',
                            'opciones'           => ['Instalar 25 aplicaciones distintas al mismo tiempo', 'Dominar un kit pequeño: un asistente de texto, NotebookLM y Canva/Gamma', 'Esperar a saber programar para usar IA', 'Usar únicamente IA para calificar sin revisar'],
                            'respuesta_correcta' => 'Dominar un kit pequeño: un asistente de texto, NotebookLM y Canva/Gamma',
                            'puntaje_max'        => 10,
                            'orden'              => 2,
                        ],
                    ],
                ],
                [
                    'nombre'      => 'Asistentes de Texto y Prompts Efectivos',
                    'descripcion' => 'Aprende paso a paso a usar ChatGPT, Google Gemini, Microsoft Copilot y Claude para tu trabajo diario.',
                    'orden'       => 2,
                    'lecciones' => [
                        [
                            'nombre'       => 'ChatGPT para docentes: sesiones, ideas y tareas cotidianas',
                            'video_url'    => 'https://www.youtube.com/embed/E9a0N36-BXg',
                            'duracion_min' => 15,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>ChatGPT es tu asistente versátil para redactar borradores de sesiones, actividades de inicio, preguntas de comprensión lectora y comunicados.</p><h4>La fórmula de un buen prompt (5 elementos)</h4><ul><li><strong>Rol:</strong> «Actúa como docente especialista en Educación Primaria en Perú».</li><li><strong>Contexto:</strong> grado, edad, tema y características del grupo.</li><li><strong>Tarea:</strong> exactamente qué necesitas generar.</li><li><strong>Formato:</strong> tabla, lista numerada, pasos cortos, etc.</li><li><strong>Restricciones:</strong> tiempo, materiales accesibles, lenguaje sencillo.</li></ul><h4>Prompt listo para copiar (Primaria — 3er grado)</h4><p><code>Actúa como docente de 3er grado de Primaria. Diseña una secuencia de 3 actividades breves para introducir fracciones con materiales concretos (frutas de papel o tapas). Incluye: propósito, desarrollo y una pregunta de cierre. Máximo 1 página, tono lúdico.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Adapta el prompt anterior con un tema real de tu próxima semana. Si la respuesta queda muy larga o genérica, pídele: <em>«Hazlo más breve y con materiales económicos que haya en el aula»</em>.</p>",
                        ],
                        [
                            'nombre'       => 'Google Gemini para profesores: integrado con tu Workspace',
                            'video_url'    => 'https://www.youtube.com/embed/3eErfSEEse4',
                            'duracion_min' => 14,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>Si usas Gmail, Google Drive, Docs o Classroom, <strong>Gemini</strong> encaja directamente en tu flujo diario. Además permite analizar imágenes, documentos y crear asistentes reutilizables (<em>Gems</em>).</p><h4>Prompt listo para copiar (Inicial — 4 años)</h4><p><code>Soy docente de aula de 4 años. Propón 3 canciones cortas y juegos de movimiento para la transición entre el juego libre y la hora de la lonchera. Explica los gestos paso a paso en una tabla.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Abre Gemini, pide 3 ideas para una dinámica de cierre de clase y prueba el botón de exportación o copia directa hacia Google Docs para guardarlo en tu carpeta de trabajo.</p>",
                        ],
                        [
                            'nombre'       => 'Microsoft Copilot para docentes: Word, PowerPoint y aula',
                            'video_url'    => 'https://www.youtube.com/embed/4mQXhVdYf2A',
                            'duracion_min' => 12,
                            'orden'        => 3,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p><strong>Copilot</strong> es una excelente alternativa gratuita con búsqueda web integrada y fuentes citadas, muy cómoda si trabajas en el ecosistema de Microsoft (Windows, Word, PowerPoint, Excel).</p><h4>Cuándo conviene usarlo</h4><ul><li>Cuando necesitas consultar información reciente con <strong>enlaces a fuentes</strong> para verificarla.</li><li>Para transformar un borrador en esquema de diapositivas o lista de cotejo.</li><li>Como respaldo cuando alcanzas el límite gratuito de otro asistente.</li></ul><h4>Prompt listo para copiar</h4><p><code>Actúa como docente de Primaria. Sugiere 5 preguntas de comprensión lectora (2 literales, 2 inferenciales y 1 crítica) para un cuento corto sobre el cuidado del agua en Cusco. Formato: lista numerada.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Haz la misma consulta en Copilot y en otro asistente (ChatGPT o Gemini) y compara cuál te entrega un borrador más cercano a lo que necesitas en tu salón.</p>",
                        ],
                        [
                            'nombre'       => 'Claude AI: análisis de textos largos y planificación profunda',
                            'video_url'    => 'https://www.youtube.com/embed/IpVTEyH8LmU',
                            'duracion_min' => 14,
                            'orden'        => 4,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p><strong>Claude</strong> destaca por su redacción natural y su gran capacidad para leer documentos extensos (sílabos, informes, secuencias didácticas completas) y dar observaciones ordenadas.</p><h4>Usos favoritos en docencia</h4><ul><li>Revisar si tu sesión de aprendizaje tiene coherencia entre propósito, actividades y criterios de evaluación.</li><li>Reescribir un texto informativo en 2 o 3 niveles de lectura para distintos ritmos de aprendizaje.</li><li>Crear tablas claras, listas de cotejo y guías interactivas.</li></ul><h4>Prompt listo para copiar</h4><p><code>Revisa este borrador de sesión de aprendizaje como un especialista pedagógico amable. Dime: 1) qué está muy bien, 2) qué criterio de evaluación podría ser más observable, y 3) sugiere una actividad de cierre más activa. [Pega aquí tu borrador sin datos personales]</code></p><h4>Mini-reto práctico (10 min)</h4><p>Pega una planificación antigua (sin nombres de estudiantes) y pide a Claude 3 sugerencias concretas para mejorar el cierre de la clase.</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Un docente de 2do grado escribe en ChatGPT: «Dame una clase de matemáticas». ¿Qué le falta al prompt para obtener un resultado realmente útil?',
                            'opciones'           => ['Escribirlo en inglés', 'Contexto (grado, tema), tarea específica, formato y restricciones de tiempo/materiales', 'Agregar muchos signos de exclamación', 'No le falta nada, la IA adivina el grado'],
                            'respuesta_correcta' => 'Contexto (grado, tema), tarea específica, formato y restricciones de tiempo/materiales',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Si deseas revisar un documento extenso de planificación y reescribir textos con redacción muy natural, ¿cuál asistente destaca especialmente para ello?',
                            'opciones'           => ['Claude AI', 'Un editor de fotos', 'Una calculadora científica', 'Un reproductor de música'],
                            'respuesta_correcta' => 'Claude AI',
                            'puntaje_max'        => 10,
                            'orden'              => 2,
                        ],
                    ],
                ],
                [
                    'nombre'      => 'Ética, Privacidad de Menores y Pensamiento Crítico',
                    'descripcion' => 'Aprende a proteger los datos de tus estudiantes, detectar errores de la IA y usarla con transparencia.',
                    'orden'       => 3,
                    'lecciones' => [
                        [
                            'nombre'       => 'Privacidad de datos de estudiantes y uso responsable',
                            'video_url'    => 'https://www.youtube.com/embed/cGd644Z_5jM',
                            'duracion_min' => 14,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>Antes de escribir en cualquier chat de IA, protege la identidad y dignidad de tus estudiantes y sus familias.</p><h4>Regla de oro: qué NUNCA subir a un chat público</h4><ul><li>Nombres y apellidos completos de niños o apoderados.</li><li>DNI, códigos de matrícula, direcciones o teléfonos.</li><li>Diagnósticos médicos o psicológicos identificables.</li><li>Fotografías reconocibles de menores de edad.</li></ul><h4>Cómo anonimizar en 5 segundos</h4><p>En lugar de escribir <em>«Juan Pérez (DNI…) tiene TDAH»</em>, escribe: <em>«Estudiante de 8 años que requiere consignas breves y apoyos visuales»</em>. Así obtienes toda la ayuda pedagógica sin exponer datos.</p><h4>Mini-reto práctico (10 min)</h4><p>Revisa un prompt que pensabas usar para retroalimentación y reemplaza cualquier dato personal por una descripción genérica o iniciales.</p>",
                        ],
                        [
                            'nombre'       => 'Cómo detectar errores («alucinaciones») y validar con criterio docente',
                            'video_url'    => 'https://www.youtube.com/embed/VSTEVfPz5T0',
                            'duracion_min' => 12,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>A veces la IA responde con mucha seguridad datos inventados (fechas incorrectas, autores falsos, referencias inexistentes o sesgos culturales). A eso se le llama <strong>alucinación</strong>.</p><h4>Lista rápida de verificación (30 segundos)</h4><ul><li>¿Las fechas, cifras y definiciones coinciden con una fuente confiable o con el CNEB?</li><li>¿Los ejemplos son pertinentes para niños de tu edad y contexto cultural (Cusco / Perú)?</li><li>¿Evita estereotipos de género, idioma o procedencia?</li></ul><h4>Mini-reto práctico (10 min)</h4><p>Pide a tu asistente una breve reseña sobre un tema de tu área y verifica al menos 2 datos clave en una fuente oficial (libro escolar, MINEDU o sitio institucional).</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Necesitas ayuda de la IA para adaptar una ficha a un niño con dificultades de lectura. ¿Cuál es la forma CORRECTA de redactar el prompt?',
                            'opciones'           => ['Subir una foto de su ficha con nombre completo y DNI', 'Indicar solo la edad y la necesidad de apoyo (ej.: «estudiante de 7 años que requiere letra grande y frases cortas»)', 'Pegar el informe psicológico completo con datos de la familia', 'No se puede pedir adaptaciones de forma segura'],
                            'respuesta_correcta' => 'Indicar solo la edad y la necesidad de apoyo (ej.: «estudiante de 7 años que requiere letra grande y frases cortas»)',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                    ],
                ],
            ],
        ],

        // ══════════════════════════════════════════════════════════════
        // NIVEL 2: INTERMEDIO
        // ══════════════════════════════════════════════════════════════
        [
            'nombre' => 'Intermedio',
            'orden'  => 2,
            'unidades' => [
                [
                    'nombre'      => 'Planificación con Fuentes Propias (NotebookLM y CNEB)',
                    'descripcion' => 'Trabaja directamente con tus propios PDFs (CNEB, sílabos, guías MINEDU) para evitar información inventada.',
                    'orden'       => 1,
                    'lecciones' => [
                        [
                            'nombre'       => 'NotebookLM para docentes: consulta el CNEB sin que la IA invente',
                            'video_url'    => 'https://www.youtube.com/embed/i2VB17Brw40',
                            'duracion_min' => 15,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p><strong>NotebookLM</strong> (de Google) es una de las herramientas más valiosas para docentes rumbo al 2027: responde <strong>únicamente a partir de los documentos que tú subes</strong> (PDFs, textos, enlaces o videos) y te cita exactamente de qué página sacó cada respuesta.</p><h4>Usos concretos con el CNEB</h4><ul><li>Sube el PDF del Programa Curricular de Inicial o Primaria.</li><li>Pide relaciones entre competencias, capacidades y desempeños de tu grado.</li><li>Genera preguntas, resúmenes y guías sin miedo a que la IA invente competencias.</li></ul><h4>Prompt listo para copiar</h4><p><code>Según los documentos subidos, lista los desempeños del grado correspondiente para la competencia seleccionada y sugiere 2 evidencias observables para una sesión de 45 minutos.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Crea un cuaderno en NotebookLM llamado <em>«Mi planificación 2027»</em> y sube un PDF de tu área o sílabo. Hazle una pregunta y revisa los números de cita que devuelve.</p>",
                        ],
                        [
                            'nombre'       => 'Domina NotebookLM en 7 minutos: guías, mapas y resúmenes en audio',
                            'video_url'    => 'https://www.youtube.com/embed/Xv5ZrnzA2DA',
                            'duracion_min' => 10,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>Además de responder preguntas sobre tus fuentes, NotebookLM puede transformar un documento largo en <strong>guías de estudio, mapas mentales, preguntas frecuentes y resúmenes en audio</strong> tipo pódcast.</p><h4>Idea para docentes ocupados</h4><p>Sube una guía metodológica extensa o un reglamento y genera el resumen en audio para escucharlo camino a la institución o mientras preparas materiales.</p><h4>Mini-reto práctico (10 min)</h4><p>Con el cuaderno que creaste en la lección anterior, genera una <em>guía de estudio</em> o un <em>resumen en audio</em> y evalúa si te ayuda a repasar los puntos clave en menos tiempo.</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => '¿Por qué NotebookLM es especialmente recomendable cuando trabajas con el CNEB o sílabos institucionales?',
                            'opciones'           => ['Porque inventa competencias nuevas automáticamente', 'Porque responde basándose solo en los documentos que tú subes y cita las fuentes', 'Porque solo funciona sin internet', 'Porque reemplaza el uso de la biblioteca'],
                            'respuesta_correcta' => 'Porque responde basándose solo en los documentos que tú subes y cita las fuentes',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                    ],
                ],
                [
                    'nombre'      => 'Creación de Materiales Didácticos y Presentaciones',
                    'descripcion' => 'Diseña cuentos, fichas visuales, presentaciones interactivas y recursos didácticos con herramientas actuales.',
                    'orden'       => 2,
                    'lecciones' => [
                        [
                            'nombre'       => 'Canva Estudio Mágico (IA): fichas, cuentos ilustrados e infografías',
                            'video_url'    => 'https://www.youtube.com/embed/5aYIVthKE90',
                            'duracion_min' => 15,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p><strong>Canva Estudio Mágico</strong> reúne en un solo lugar plantillas educativas, <em>Escritura Mágica</em>, generación de imágenes y edición rápida de fondos para crear fichas imprimibles, tarjetas de vocabulario y cuentos ilustrados.</p><h4>Flujo rápido para crear un cuento o ficha</h4><ol><li>Redacta el texto breve con ChatGPT, Gemini o Claude.</li><li>Pega el texto en una plantilla de Canva (libro ilustrado, ficha A4 o tarjetas).</li><li>Usa <em>Multimedia Mágico</em> para generar ilustraciones coherentes en un mismo estilo (ej.: «estilo acuarela infantil, colores suaves»).</li></ol><h4>Prompt listo para copiar (Inicial — 5 años)</h4><p><code>Crea un cuento corto de 5 párrafos para niños de 5 años sobre un zorro andino que aprende a pedir ayuda a sus amigos para cruzar el río. Vocabulario claro, emoción identificable y mensaje de cooperación.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Abre Canva, elige una plantilla de ficha educativa o tarjeta y prueba una función de Estudio Mágico (Escritura Mágica o generar una ilustración para tu próxima sesión).</p>",
                        ],
                        [
                            'nombre'       => 'Gamma App: presentaciones educativas en minutos',
                            'video_url'    => 'https://www.youtube.com/embed/4sPT5vVXZq0',
                            'duracion_min' => 13,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p><strong>Gamma</strong> transforma un esquema o tema en una presentación moderna, visual y ordenada en pocos minutos — y puedes exportarla a PowerPoint o PDF para usarla sin conexión en el aula.</p><h4>Prompt listo para copiar (Primaria — 4to grado)</h4><p><code>Crea una presentación de 6 diapositivas sobre el ciclo del agua para niños de 4to grado en Perú. Incluye: pregunta inicial, evaporación, condensación, precipitación, relación con las lluvias en la sierra y un reto final sencillo. Lenguaje claro y poco texto por diapositiva.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Genera una presentación breve sobre tu próximo tema en Gamma, revisa que los conceptos estén correctos y añade una pregunta interactiva en la última diapositiva.</p>",
                        ],
                        [
                            'nombre'       => 'MagicSchool AI: plataforma creada específicamente para docentes',
                            'video_url'    => 'https://www.youtube.com/embed/8mclnqHC7Ts',
                            'duracion_min' => 12,
                            'orden'        => 3,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p><strong>MagicSchool AI</strong> agrupa decenas de mini-herramientas diseñadas especialmente para profesores: generador de rúbricas, nivelador de textos, preguntas sobre videos de YouTube, adaptaciones y retroalimentación.</p><h4>Ventaja frente a un chat genérico</h4><p>Ya trae formularios guiados (grado, tema, criterios), lo que facilita empezar sin memorizar prompts largos.</p><h4>Mini-reto práctico (10 min)</h4><p>Explora MagicSchool AI y prueba <strong>una sola mini-herramienta</strong> (por ejemplo, el generador de preguntas para un video o el nivelador de lectura) con un contenido real de tu curso.</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Necesitas una presentación visual de 6 diapositivas sobre el ciclo del agua para proyectar mañana y exportarla a PDF. ¿Qué herramienta actual es la más directa?',
                            'opciones'           => ['Gamma App', 'Solo el Bloc de notas', 'Una hoja de cálculo', 'Un traductor de idiomas'],
                            'respuesta_correcta' => 'Gamma App',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Al ilustrar un cuento infantil en Canva Estudio Mágico, ¿qué detalle ayuda a que las imágenes se vean armónicas entre sí?',
                            'opciones'           => ['Pedir cada dibujo en un estilo totalmente distinto', 'Repetir la misma descripción de estilo visual en cada prompt (ej.: «acuarela infantil, colores suaves»)', 'No describir los colores ni el escenario', 'Usar texto en lugar de imágenes'],
                            'respuesta_correcta' => 'Repetir la misma descripción de estilo visual en cada prompt (ej.: «acuarela infantil, colores suaves»)',
                            'puntaje_max'        => 10,
                            'orden'              => 2,
                        ],
                    ],
                ],
                [
                    'nombre'      => 'Evaluación Formativa, Rúbricas y Atención a la Diversidad',
                    'descripcion' => 'Crea rúbricas observables, listas de cotejo, retroalimentación cálida y adaptaciones para distintos ritmos.',
                    'orden'       => 3,
                    'lecciones' => [
                        [
                            'nombre'       => 'Diseña rúbricas y listas de cotejo en minutos',
                            'video_url'    => 'https://www.youtube.com/embed/DxcbHT8ltiY',
                            'duracion_min' => 13,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>Una buena rúbrica describe <strong>lo que realmente se observa</strong> en el desempeño del niño. La IA puede armar la tabla base en segundos para que tú afines los criterios.</p><h4>Prompt listo para copiar (formato tabla)</h4><p><code>Actúa como docente de Primaria. Diseña una rúbrica en tabla para evaluar una exposición oral sobre animales del Perú en 3er grado. Usa 4 niveles (Inicio, Proceso, Logrado, Destacado) y 3 criterios: claridad al expresar ideas, contenido correcto y uso de material de apoyo. Descriptores breves y observables.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Genera una rúbrica o lista de cotejo para una actividad próxima y cambia al menos 2 descriptores para que suenen exactamente como tú evalúas en el aula.</p>",
                        ],
                        [
                            'nombre'       => 'Planifica evaluaciones completas y da retroalimentación personalizada',
                            'video_url'    => 'https://www.youtube.com/embed/3uvGObre7t0',
                            'duracion_min' => 15,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>Dar retroalimentación descriptiva a 25 o 30 estudiantes consume mucho tiempo. La IA te ayuda a redactar <strong>borradores positivos y concretos</strong> (qué logró y cuál es el siguiente paso) y a adaptar actividades para estudiantes con distintos ritmos o NEE.</p><h4>Prompt listo para copiar (sin datos personales)</h4><p><code>Redacta un mensaje breve y alentador de retroalimentación para una familia de un estudiante de 5 años que ya reconoce su nombre escrito y ahora está practicando escribir la primera letra con apoyo. Incluye una sugerencia sencilla de juego en casa.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Genera un borrador de retroalimentación descriptiva y una versión simplificada de una actividad (consignas más cortas y paso a paso visual) para atender la diversidad de tu aula.</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => '¿Cuál es el mejor uso de la IA en la atención a la diversidad del aula?',
                            'opciones'           => ['Dar exactamente la misma ficha a todos los estudiantes', 'Adaptar consignas, extensión y apoyos visuales según distintos ritmos de aprendizaje', 'Dejar de acompañar personalmente a los estudiantes que más apoyo necesitan', 'Evitar la evaluación formativa'],
                            'respuesta_correcta' => 'Adaptar consignas, extensión y apoyos visuales según distintos ritmos de aprendizaje',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                    ],
                ],
            ],
        ],

        // ══════════════════════════════════════════════════════════════
        // NIVEL 3: AVANZADO
        // ══════════════════════════════════════════════════════════════
        [
            'nombre' => 'Avanzado',
            'orden'  => 3,
            'unidades' => [
                [
                    'nombre'      => 'Proyectos de Aprendizaje e Innovación Pedagógica',
                    'descripcion' => 'Diseña proyectos interdisciplinarios con IA cuidando la autoría docente y la transparencia educativa rumbo al 2027.',
                    'orden'       => 1,
                    'lecciones' => [
                        [
                            'nombre'       => 'Diseño de proyectos interdisciplinarios con IA',
                            'video_url'    => 'https://www.youtube.com/embed/tHHDNI2bqXU',
                            'duracion_min' => 15,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>La IA acelera la lluvia de ideas para conectar varias áreas (Comunicación, Matemática, Ciencia, Personal Social y Arte) alrededor de una pregunta retadora significativa para tus estudiantes.</p><h4>Prompt listo para copiar (Primaria — 3 semanas)</h4><p><code>Diseña un proyecto de aprendizaje de 3 semanas sobre «Alimentación saludable con productos locales de nuestra comunidad». Integra Comunicación, Matemática, Ciencia y Tecnología y Arte. Incluye: pregunta retadora, 2 actividades por semana, producto final y materiales accesibles.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Genera el esqueleto de un proyecto para el próximo bimestre y descarta todo lo que no sea factible en tu colegio. Quédate solo con lo que sí entusiasmaría a tu grupo.</p>",
                        ],
                        [
                            'nombre'       => 'Uso ético y autoría en proyectos educativos (enfoque 2027)',
                            'video_url'    => 'https://www.youtube.com/embed/EFUmjeBnKUE',
                            'duracion_min' => 14,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>En proyectos de innovación, concursos e informes institucionales rumbo al 2027, la <strong>transparencia y la autoría docente</strong> son esenciales. La IA ayuda a organizar, pulir o explorar ideas, pero la experiencia de aula, los datos reales y las decisiones pedagógicas deben ser tuyos.</p><h4>Buenas prácticas de transparencia</h4><ul><li>Declara con naturalidad qué apoyo recibiste de la IA (por ejemplo: <em>«revisión de redacción o generación de esquema inicial»</em>).</li><li>Nunca inventes testimonios, evidencias ni resultados de estudiantes.</li><li>Guarda siempre tus borradores y evidencias auténticas de clase.</li></ul><h4>Mini-reto práctico (10 min)</h4><p>Redacta en 2 líneas tu propia «nota de uso responsable de IA» para incluirla en tus futuros materiales o proyectos cuando corresponda.</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Al presentar un proyecto de innovación educativa en 2027 en el que usaste IA como apoyo para ordenar ideas, ¿qué práctica demuestra ética y autoría docente?',
                            'opciones'           => ['Ocultar que se usó y dejar datos inventados', 'Declarar transparentemente el apoyo de la IA y sustentar el proyecto con evidencias reales de tu aula', 'Copiar y pegar todo sin leerlo', 'Pedir a la IA que invente testimonios de los niños'],
                            'respuesta_correcta' => 'Declarar transparentemente el apoyo de la IA y sustentar el proyecto con evidencias reales de tu aula',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                    ],
                ],
                [
                    'nombre'      => 'Comunicación con Familias y Accesibilidad Lingüística',
                    'descripcion' => 'Redacta mensajes claros, afectuosos e interculturales para fortalecer el vínculo con las familias.',
                    'orden'       => 2,
                    'lecciones' => [
                        [
                            'nombre'       => 'Comunicados claros y afectuosos para familias',
                            'video_url'    => 'https://www.youtube.com/embed/wfiFFs1p0zA',
                            'duracion_min' => 12,
                            'orden'        => 1,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>Las familias valoran mensajes breves, claros y con un llamado a la acción evidente (traer un material, confirmar asistencia o realizar un juego en casa).</p><h4>Prompt listo para copiar (WhatsApp o agenda)</h4><p><code>Redacta un mensaje para WhatsApp dirigido a familias de sala de 4 años recordando la reunión del viernes a las 4:00 p. m. Dame 3 versiones: 1) muy breve, 2) cálida y cercana, 3) formal. Incluye una frase de agradecimiento.</code></p><h4>Mini-reto práctico (10 min)</h4><p>Toma tu próximo comunicado a familias, pide 3 tonos distintos y personaliza la versión elegida con tu voz docente antes de enviarla.</p>",
                        ],
                        [
                            'nombre'       => 'Traducción, lenguaje sencillo y apoyo intercultural (quechua / inglés)',
                            'video_url'    => 'https://www.youtube.com/embed/AsK3x7VwZ8U',
                            'duracion_min' => 12,
                            'orden'        => 2,
                            'contenido_texto' => "<h4>Para qué sirve hoy</h4><p>La IA facilita acercar información a familias con distintos niveles lectores o lenguas (como quechua o inglés). <strong>Importante:</strong> en lenguas originarias como el quechua, pide siempre apoyo de un hablante o colega bilingüe para validar la traducción antes de difundirla.</p><h4>Prompt listo para copiar</h4><p><code>Reescribe este comunicado en lenguaje muy sencillo y claro (frases cortas, sin tecnicismos) y prepara un borrador de traducción referencial al quechua o inglés para que un especialista lo revise: [pega tu comunicado].</code></p><h4>Mini-reto práctico (10 min)</h4><p>Simplifica un documento institucional o comunicado extenso en 5 viñetas claras para familias ocupadas y guarda la plantilla para reutilizarla todo el año.</p>",
                        ],
                    ],
                    'ejercicios' => [
                        [
                            'tipo'               => 'multiple',
                            'pregunta'           => 'Si utilizas una IA para obtener un borrador de comunicado en quechua dirigido a familias, ¿qué paso es indispensable antes de enviarlo?',
                            'opciones'           => ['Enviarlo de inmediato sin leerlo', 'Validarlo con un hablante o colega bilingüe para asegurar precisión y pertinencia cultural', 'Escribirlo únicamente en mayúsculas', 'Agregar palabras técnicas complejas'],
                            'respuesta_correcta' => 'Validarlo con un hablante o colega bilingüe para asegurar precisión y pertinencia cultural',
                            'puntaje_max'        => 10,
                            'orden'              => 1,
                        ],
                    ],
                ],
            ],
        ],
    ];
}
