<x-mail::message>
**De:** Coordinación de Unidad de Investigación  
**Profesor(a):** {{ $asesorNombre }}  
**Asunto:** EMISIÓN DE INFORME DE TRABAJO DE INVESTIGACIÓN

Me dirijo a usted, a nombre de la Unidad de Investigación para solicitar formalmente la **{{ $revisionTexto }}** del Trabajo de Investigación (TI) titulado **«{{ $titulo }}»**, presentado por **{{ $integrantes }}**, del programa de estudios de **{{ $programa }}**. Junto a esta asignación, usted está recibiendo el enlace del documento y las indicaciones de evaluación:

**Enlace del Trabajo de Investigación (editable):**  
[{{ $enlaceTi }}]({{ $enlaceTi }})

<x-mail::button :url="$enlaceTi">
Abrir Trabajo de Investigación para revisión
</x-mail::button>

- **Documento TI (enlace editable):** es el TI que usted acompañó en la elaboración y corresponde al marco teórico de la tesis, cuyo porcentaje de revisión de originalidad es igual o menor al 20%.
- **Formato de evaluación Informe Final de TI:** después de leer el TI, debe evaluar los criterios especificados en el formato adjunto que debe valorar con **SÍ** o **NO**, según sea el caso; completar los datos necesarios y emitir su informe **APTO** o **PENDIENTE**, según estas indicaciones:

**Opción 1 - Informe APTO PARA EXPOSICIÓN:** Significa que usted avala que el TI cumple con los requerimientos mínimos que la EESPP dispuso en su página web y según los criterios del formato adjunto para la revisión de conceptos, teorías y antecedentes asociados al tema de investigación. Con este informe APTO, usted aprueba que las/os estudiantes expongan su trabajo ante un jurado, y además, les brinda un requisito para su titulación como **BACHILLER**.

**Opción 2 - Informe PENDIENTE PARA SEGUNDA REVISIÓN:** Significa que al revisar, usted encontró que falta cumplir requerimientos, identificó aspectos que no se vinculan con la línea de formación de la escuela, y/o identificó características faltantes e indispensables de la revisión mínima de la teoría necesaria para esta investigación.

En caso que usted elija la **opción 2**: debe dejar sus observaciones directamente en el mismo documento TI (mediante comentarios en el enlace) y/o enviarlo en formato PDF por este correo; nosotros se lo pasaremos a el/la egresada/os, para que ellos levanten sus observaciones en un plazo determinado, y posteriormente se lo volveremos a enviar a usted para que haga su segunda revisión.

El informe que usted emita debe enviarlo a este correo en formato PDF, y nosotros se lo entregaremos a las/os egresadas/os, para que corrijan o sigan con el trámite de solicitud de fecha de exposición; sin su informe, no se puede asignar fecha de sustentación.

Para que usted pueda realizar este informe tiene **ocho (08) días hábiles**, a partir del envío de este correo, es decir, como fecha máxima el **{{ $fechaMaxima }}**. Por favor responder a este correo en conformidad a las indicaciones.

Nosotros le enviaremos un correo aparte a sus asesoradas/os para informarles en qué va su solicitud. Por favor confirmar la recepción y comprensión de esta información; en caso de duda o para cualquier respuesta debe formalizarla por este medio.

¡Muchas gracias por su atención y prioridad con su informe!

Atentamente,

**Coordinación de Unidad de Investigación**<br>
EESP Pukllasunchis
</x-mail::message>
