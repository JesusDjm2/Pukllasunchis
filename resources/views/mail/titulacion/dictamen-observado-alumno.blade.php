<x-mail::message>
Estimado/s bachiller/es,

Desde la Unidad de Investigación de la EESPP les comunicamos que su tesis titulada **«{{ $tituloTesis }}»** ha recibido **observaciones** en el **{{ $etapaLabel }}** ({{ $dictaminanteNombre }}), las cuales deben corregir para continuar con el proceso.

@if (filled($observacion))
**Detalle / observaciones registradas:**  
{{ $observacion }}

@endif
### Indicaciones importantes para el levantamiento de observaciones
- **No den «check» (resolver) a los comentarios u observaciones** que el asesor/dictaminante agregó en el documento.
- **Levanten las observaciones escribiendo sus correcciones con otro color de texto** para que puedan ser identificadas con claridad en la nueva revisión.
- Disponen de **cuatro (04) días hábiles** (hasta el **{{ $fechaLimiteLevantar }}**) para corregirlas y notificar desde su Intranet que ya levantaron las observaciones.
@if ($tieneAdjunto)
- Se adjunta a este correo el informe del dictaminante (**{{ $adjuntoNombre }}**) para su revisión.
@endif

@if (filled($enlaceTesis))
**Enlace de su Tesis:**  
[{{ $enlaceTesis }}]({{ $enlaceTesis }})

<x-mail::button :url="$enlaceTesis">
Abrir Tesis
</x-mail::button>
@endif

Quedamos atentos a cualquier consulta.

Saludos cordiales,<br>
**Unidad de Investigación**<br>
EESP Pukllasunchis
</x-mail::message>
