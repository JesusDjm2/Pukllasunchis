<x-mail::message>
**De:** Coordinación de Unidad de Investigación  
**Dictaminante ({{ $etapaLabel }}):** {{ $dictaminanteNombre }}  
**Asunto:** Solicitud de {{ $etapaLabel }} de Tesis{{ $ronda > 1 ? ' (Revisión N° '.$ronda.')' : '' }}

Estimado(a) docente:

Me dirijo a usted a nombre de la Unidad de Investigación para solicitarle{{ $ronda > 1 ? ' una nueva revisión (tras el levantamiento de observaciones por parte de los/las tesistas)' : ' la revisión y emisión del dictamen' }} de la Tesis titulada **«{{ $tituloTesis }}»**, presentada por **{{ $tesistas }}**, del programa de estudios de **{{ $programa }}**.

Para su revisión se comparten los **dos enlaces de Google**:

1. **Enlace de la Tesis (Google Drive / Docs editable):**  
[{{ $enlaceTesis }}]({{ $enlaceTesis }})
2. **Formato de Dictamen de Tesis (Google Docs / Drive):**  
[{{ $enlaceFormato }}]({{ $enlaceFormato }})

<x-mail::button :url="$enlaceTesis">
Abrir Tesis para revisión
</x-mail::button>

### Indicaciones y plazo
- Puede dejar sus comentarios directamente en el **Enlace de la Tesis** y completar el **Formato de Dictamen** indicando si la tesis resulta **APTA** o **CON OBSERVACIONES**.
- Dispone de **ocho (08) días hábiles** a partir del envío de este correo, teniendo como fecha máxima el **{{ $fechaLimite }}**.
- Por favor responda a este mismo correo adjuntando o compartiendo el dictamen emitido para continuar con el proceso.

¡Muchas gracias por su valioso apoyo!

Atentamente,

**Coordinación de Unidad de Investigación**<br>
EESP Pukllasunchis
</x-mail::message>
