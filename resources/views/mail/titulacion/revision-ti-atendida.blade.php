<x-mail::message>
{{ $saludo }}:

@if ($solicitud->estado === 'observada')
Revisamos tu solicitud de revisión del Trabajo de Investigación (**«{{ $solicitud->titulo }}»**) y necesitamos que corrijas lo siguiente antes de derivarla a tu asesor/a:

> {{ $solicitud->observacion }}

Ingresa a tu intranet para corregir tu solicitud y enviarla nuevamente.
@elseif ($esApto)
¡Buenas noticias! Tu asesor/a{{ ($solicitud->datos['asesor'] ?? null) ? ' ('.$solicitud->datos['asesor'].')' : '' }} ha emitido el **Informe de Trabajo de Investigación APTO PARA EXPOSICIÓN** para tu proyecto **«{{ $solicitud->titulo }}»**.

Adjuntamos el informe en este correo. Con este requisito aprobado ya puedes continuar con el siguiente paso: **solicitar fecha de exposición** desde tu intranet.
@if ($solicitud->observacion)

> {{ $solicitud->observacion }}
@endif
@else
Tu asesor/a{{ ($solicitud->datos['asesor'] ?? null) ? ' ('.$solicitud->datos['asesor'].')' : '' }} ha revisado tu Trabajo de Investigación (**«{{ $solicitud->titulo }}»**) y registró observaciones para una **segunda revisión**.

Adjuntamos el documento con las observaciones en este correo para que puedas levantarlas y enviar tu **segunda revisión** desde la intranet.
@if ($solicitud->observacion)

> {{ $solicitud->observacion }}
@endif
@endif

<x-mail::button :url="$enlace">
{{ $esApto ? 'Solicitar fecha de exposición' : 'Ir a Revisión de TI en mi intranet' }}
</x-mail::button>

Atentamente,

**Área de Investigación**<br>
EESP Pukllasunchis
</x-mail::message>
