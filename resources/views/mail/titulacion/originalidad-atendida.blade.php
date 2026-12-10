<x-mail::message>
{{ $saludo }}:

@if ($solicitud->estado === 'observada')
Revisamos tu solicitud de **Revisión de Originalidad (Turnitin)** para tu **{{ $etapaNombre }}** («{{ $solicitud->titulo }}») y necesitamos que corrijas lo siguiente:

> {{ $solicitud->observacion }}

Ingresa a tu intranet para corregir tu solicitud y enviarla nuevamente.
@elseif ($apto)
El Área de Investigación ha registrado el resultado de tu **Revisión de Originalidad (Turnitin)** para tu **{{ $etapaNombre }}** («{{ $solicitud->titulo }}»):

- **Porcentaje de similitud:** **{{ $similitud }} %** (máximo permitido: {{ $maximo }} %)
- **Resultado:** **APTO**

Adjuntamos el reporte de Turnitin en PDF. Con este resultado aprobado puedes continuar con la siguiente etapa de tu proceso de titulación.
@if ($solicitud->observacion)

> **Mensaje del Área de Investigación:** {{ $solicitud->observacion }}
@endif
@else
El Área de Investigación ha registrado el resultado de tu **Revisión de Originalidad (Turnitin)** para tu **{{ $etapaNombre }}** («{{ $solicitud->titulo }}»):

- **Porcentaje de similitud:** **{{ $similitud }} %** (máximo permitido: {{ $maximo }} %)
- **Resultado:** **NO APTO**

Adjuntamos el reporte de Turnitin en PDF. Deberás levantar las observaciones/similitud en tu documento y **repetir el trámite de Revisión de Originalidad** desde tu intranet hasta obtener un porcentaje igual o menor al {{ $maximo }} %.
@if ($solicitud->observacion)

> **Mensaje del Área de Investigación:** {{ $solicitud->observacion }}
@endif
@endif

<x-mail::button :url="$enlace">
{{ $apto ? 'Ver reporte en mi intranet' : 'Ir a Revisión de Originalidad' }}
</x-mail::button>

Atentamente,

**Área de Investigación**<br>
EESP Pukllasunchis
</x-mail::message>
