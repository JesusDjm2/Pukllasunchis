@php
    $ahora = \Carbon\Carbon::now('America/Lima');
    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'setiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];
    $lemas = \App\Services\Titulacion\PlantillasRd::LEMAS;
    $lemaAnio = $lemas[$ahora->year] ?? end($lemas);
    $fechaHoy = 'Cusco, '.($meses[$ahora->month] ?? 'enero').' '.str_pad((string) $ahora->day, 2, '0', STR_PAD_LEFT).' de '.$ahora->year;
@endphp
<x-mail::message>
<div style="text-align:center;font-size:13px;color:#475569;margin-bottom:4px;">
“{{ $lemaAnio }}”
</div>
<div style="text-align:center;font-weight:700;font-size:13px;color:#1e293b;margin-bottom:14px;">
CUSCO CAPITAL HISTÓRICA DEL PERÚ
</div>

{{ $fechaHoy }}

**De:** Coordinación de Unidad de Investigación  
**Profesor/a:** {{ $dictaminanteNombre }}  
**Asunto:** EMISIÓN DICTAMEN DE TESIS{{ $ronda > 1 ? ' (Revisión N° '.$ronda.')' : '' }}

Me dirijo a usted, a nombre de la Unidad de Investigación para solicitar formalmente la emisión de su dictamen, de la Tesis titulada **“{{ $tituloTesis }}”** de autoría de **{{ $tesistas }}** ({{ $programa }}).

@if ($esD2)
Este trámite se realiza con el propósito de hacer una {{ $ronda > 1 ? 'nueva revisión (tras el levantamiento de observaciones)' : 'segunda evaluación' }} de la Tesis a sustentar{{ filled($asesorNombre ?? null) ? '; la primera evaluación la realizó su asesora/or, '.$asesorNombre : '' }}. Para este dictamen, usted debe considerar las guías de investigación que se encuentran vinculadas dentro del formato de dictamen que usted debe llenar.

Este trámite se realiza con el propósito de proceder con el trámite de licenciatura. Usted debe leer el documento completo y evaluarlo con base al formato de dictamen que adjuntamos a este correo; recuerde que para dictaminar, usted tiene dos opciones:

- **Dictamen APTO:** significa que el/la egresado/a no tiene ninguna observación en su tesis y usted la avala porque cumple con los requerimientos mínimos que la EESPP dispuso, y que los resultados reflejan lo propuesto en los objetivos y se vinculan con la línea de formación de la Escuela. Con el dictamen APTO, usted da al egresado/a un requisito para su titulación como Licenciado/a en Educación.

- **Dictamen PENDIENTE:** significa que al revisar, usted encontró aspectos pendientes para que la tesis llegue a los requerimientos mínimos y/o identificó características faltantes, o recomendaciones que aún no son tenidas en cuenta, para que el documento cumpla tanto con los objetivos de investigación o para que se vinculen con la línea de formación de la escuela. Si este es su caso, por favor tenga en cuenta dejar sus observaciones directamente en el documento virtual, en la misma sección donde usted haya encontrado la observación, junto a sugerencias claras que le permita al egresado comprender cuál es la intención de su observación y así evitar interpretaciones subjetivas.

Para que usted pueda realizar este dictamen tiene **diez (10) días hábiles**, a partir de la fecha de entrega de esta comunicación; por ello, esperamos recibir su dictamen por este mismo correo, a más tardar, el día **{{ $fechaLimite }}**. Por favor no comparta este documento con los egresados, nosotros como Unidad de Investigación lo haremos. En caso sea necesario, podemos comunicarnos mutuamente para aclarar cualquier duda.

Una vez usted nos entregue su dictamen, nosotros como Unidad de Investigación lo enviaremos mediante correo formal al/la/las/los bachiller/es. En caso que usted deje observaciones, el/la/las/los bachiller/es podrá/n levantarlas en un plazo no mayor a **cuatro (4) días hábiles**; después de ese tiempo, él/ella/ellas/ellos nos debe/n enviar nuevamente a la Unidad de Investigación la versión de su trabajo corregida, y nosotros le haremos llegar a usted para una nueva revisión.

Asimismo, le informamos que le estaremos convocando más adelante para que sea jurado de esta investigación en el acto de sustentación.

En el correo electrónico le estamos adjuntando lo siguiente:

- **Enlace de Tesis:** [{{ $enlaceTesis }}]({{ $enlaceTesis }})
- **Formato para realizar el dictamen:** Archivo Word adjunto (**Informe-Dictamen-Revision-Tesis.docx**){{ ! empty($enlaceFormato) ? ' · También disponible en línea: ' : '' }}@if (! empty($enlaceFormato))[{{ $enlaceFormato }}]({{ $enlaceFormato }})@endif
@else
Este trámite se realiza con el propósito de hacer una {{ $ronda > 1 ? 'nueva evaluación (tras el levantamiento de observaciones)' : 'primera evaluación completa' }} de todo el informe de tesis a sustentar. Para este dictamen, usted debe considerar las guías de investigación que se encuentran vinculadas dentro del formato de dictamen que usted debe llenar.

Es necesario que antes de emitir este dictamen, considere las observaciones y/o correcciones sugeridas por el jurado que evaluó la sustentación para el grado de Bachiller; estas observaciones fueron entregadas a los o las egresadas de forma oral el mismo día de la exposición de su Trabajo de Investigación, y además, se les adjuntó de forma resumida en su Acta de aprobación de este mismo trabajo.

Una vez ajustada toda la tesis, usted debe leer el documento completo y evaluarlo con base al formato de dictamen que adjuntamos a este correo; recuerde que para dictaminar, usted tiene dos opciones:

**Dictamen APTO:** significa que el egresado/a no tiene ninguna observación en su tesis y usted la avala porque cumple con los requerimientos mínimos que la EESPP dispuso, y que los resultados reflejan lo propuesto en los objetivos y se vinculan con la línea de formación de la Escuela. Con el dictamen APTO, usted da al estudiante un requisito para su titulación como Licenciada/o en Educación.

**Dictamen PENDIENTE:** significa que al revisar, usted encontró aspectos pendientes para que la tesis llegue a los requerimientos mínimos y/o identificó características faltantes, o recomendaciones que aún no son tenidas en cuenta, para que el documento cumpla tanto con los objetivos de investigación o para que se vinculen con la línea de formación de la escuela. Si este es su caso, por favor tenga en cuenta dejar sus observaciones directamente en el documento virtual, en la misma sección donde usted haya encontrado la observación, junto a sugerencias claras que le permita al egresado comprender cuál es la intención de su observación y así evitar interpretaciones subjetivas.

Para que usted pueda realizar este dictamen tiene **ocho (08) días hábiles**, a partir de la fecha de entrega de esta comunicación; por ello, esperamos recibir su dictamen por este mismo correo, a más tardar, el día **{{ $fechaLimite }}**. Por favor no comparta este documento con los egresados, nosotros como Unidad de Investigación lo haremos. En caso sea necesario, podemos comunicarnos mutuamente para aclarar cualquier duda.

Una vez usted nos entregue su dictamen, nosotros como Unidad de Investigación lo enviaremos mediante correo formal al/la/las/los bachiller/es. En caso que usted deje observaciones, ellos deben levantarlas en un plazo no mayor a **cuatro (4) días hábiles**; después de ese tiempo, ellos deben enviar nuevamente a la Unidad de Investigación la nueva versión de su trabajo, y nosotros le haremos llegar a usted para una segunda revisión.

En el correo electrónico le estamos enviando lo siguiente:

- **Tesis (enlace editable):** [{{ $enlaceTesis }}]({{ $enlaceTesis }})
- **Formato para realizar el dictamen:** Archivo Word adjunto (**Informe-Dictamen-Revision-Tesis.docx**){{ ! empty($enlaceFormato) ? ' · También disponible en línea: ' : '' }}@if (! empty($enlaceFormato))[{{ $enlaceFormato }}]({{ $enlaceFormato }})@endif
- **Observaciones a tener en cuenta en su evaluación.**
@endif

<x-mail::button :url="$enlaceTesis">
Abrir Tesis para revisión
</x-mail::button>

Por favor responder a este correo dando conformidad con las indicaciones. Cualquier duda, comunicarla por este mismo medio.

¡Muchas gracias por su atención y prioridad a este trámite!

Atentamente,<br>
**Coordinación de Unidad de Investigación**<br>
EESP Pukllasunchis
</x-mail::message>
