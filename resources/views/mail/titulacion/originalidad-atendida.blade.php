<x-mail::message>
@if ($solicitud->estado === 'observada')
{{ $saludo }}:

Revisamos tu solicitud de **Revisión de Originalidad (Turnitin)** para tu **{{ $etapaNombre }}** («{{ $solicitud->titulo }}») y necesitamos que corrijas lo siguiente:

> {{ $solicitud->observacion }}

Ingresa a tu intranet para corregir tu solicitud y enviarla nuevamente.

<x-mail::button :url="$enlace">
Corregir solicitud en mi intranet
</x-mail::button>

Atentamente,

**Titulación**<br>
EESP Pukllasunchis
@elseif ($apto)
{{ $saludo }}:

Les saludamos cordialmente. Adjunto enviamos el reporte de originalidad tramitado para su {{ $etapaNombre }}.
Esta es la revisión correspondiente a las boletas **{{ $boletas }}**, del trámite solicitado el **{{ $solicitud->created_at?->format('d/m/Y') }}**, de su {{ $etapaNombre }}.

El resultado obtenido es el siguiente:

- **Reporte de originalidad:** {{ $similitud }}%
@if ($similitudIa !== null)
- **Reporte de escritura con IA:** {{ $iaMenosDe ? 'Menos de ' : '' }}{{ $similitudIa }}%
@endif

Con el resultado del reporte de originalidad, su trabajo cumple con los criterios establecidos en el Reglamento de Investigación, por lo que puede continuar con el siguiente trámite correspondiente al proceso de titulación.

@if ($solicitud->observacion)
> **Observación adicional:** {{ $solicitud->observacion }}

@endif
@if ($etapa === 'tesis')
**Siguiente paso:**

Solicitar la revisión de la Tesis (Dictaminantes)

Para ello, deberá realizar lo siguiente:

- Realizar el pago por derecho de revisión de Tesis en las oficinas de Caja Cusco.
  - **Monto:** S/ 100.00
  - **Código:** 32
  - **Concepto:** Revisión de Tesis
- Llenar el Formulario de Revisión de Tesis desde su intranet.
- Adjuntar los siguientes documentos:
  - Tesis en formato Word
  - Reporte de originalidad Turnitin (máximo 20% de similitud)
  - Comprobante de pago por derecho de revisión de Tesis

Como resultado de este trámite, recibirás en tu correo institucional el Informe de Tesis apta, en un plazo no mayor a 60 días hábiles.
@else
**Siguiente paso:**

Solicitar la revisión del Trabajo de Investigación por su asesor/a (Código 15 · S/ 100.00) desde su intranet, adjuntando su reporte de originalidad Turnitin (máximo 20% de similitud) y su boleta electrónica oficial.
@endif

Atentamente,

**Titulación**<br>
EESP Pukllasunchis
@else
Estimados bachilleres / tesistas:

Les saludamos cordialmente. Adjuntamos el Reporte de Originalidad correspondiente a la **{{ $ordinal }} revisión** de su {{ $etapaNombre }}.

Esta revisión corresponde a las boletas **{{ $boletas }}**. Los resultados obtenidos son los siguientes:

- **Reporte de originalidad:** {{ $similitud }}%.
@if ($similitudIa !== null)
- **Reporte de escritura con IA:** {{ $similitudIa }}%.
@endif

De acuerdo con el Reglamento de Investigación, el porcentaje máximo permitido es de **{{ $maximo }}%** para ambos reportes. Por tanto, será necesario realizar los ajustes correspondientes para reducir el porcentaje de similitud.

@if ($solicitud->observacion)
> **Observación de Titulación:** {{ $solicitud->observacion }}

@endif
Los animamos a continuar trabajando con dedicación en la revisión de su trabajo. Esta evaluación les permitirá identificar los aspectos que necesitan mejorar y orientar sus esfuerzos para alcanzar los porcentajes establecidos.

**Recomendación para realizar las correcciones**

A fin de facilitar este proceso, les recomendamos solicitar una cita con la Unidad de Investigación, donde podrán recibir orientación y acompañamiento para identificar las coincidencias que requieren atención y realizar las correcciones necesarias antes de presentar una nueva solicitud de revisión.

La Unidad de Investigación atenderá **lunes y martes, de 3:00 p. m. a 5:00 p. m.** Para coordinar su cita, pueden comunicarse al celular **972 577 170**.

Les sugerimos aprovechar este espacio de orientación para resolver sus dudas y realizar una revisión adecuada del documento, evitando nuevas observaciones en su siguiente solicitud.

Una vez realizadas las correcciones, podrán efectuar el pago correspondiente y solicitar una nueva revisión. Recuerden que el pago debe ser realizado por los integrantes del grupo (con nuevas boletas).

Confiamos en que, con dedicación y el acompañamiento necesario, lograrán superar esta observación y avanzar satisfactoriamente hacia la culminación de su proceso de titulación.

Atentamente,

**Titulación**<br>
EESP Pukllasunchis
@endif
</x-mail::message>
