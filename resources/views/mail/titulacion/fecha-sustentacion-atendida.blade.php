<x-mail::message>
{{ $saludo }}:

@if ($solicitud->estado === 'observada')
Revisamos tu solicitud de **Fecha y Hora de Sustentación de Tesis** («{{ $solicitud->titulo }}») y necesitamos que corrijas lo siguiente:

> {{ $solicitud->observacion }}

Ingresa a tu intranet para corregir tu solicitud y enviarla nuevamente.
@else
Tu solicitud de **Fecha y Hora de Sustentación de Tesis** («{{ $solicitud->titulo }}») ha sido atendida.

@if ($fechaTexto)
- **Fecha programada:** **{{ $fechaTexto }}**
@endif
@if ($horaTexto)
- **Hora:** **{{ $horaTexto }}**
@endif
@if ($solicitud->observacion)

> {{ $solicitud->observacion }}
@endif
@endif

<x-mail::button :url="$enlace">
{{ $solicitud->estado === 'observada' ? 'Corregir solicitud' : 'Ver en mi intranet' }}
</x-mail::button>

Atentamente,

**Área de Investigación**<br>
EESP Pukllasunchis
</x-mail::message>
