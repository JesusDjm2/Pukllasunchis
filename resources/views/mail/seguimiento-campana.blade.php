<x-mail::message>
# Hola{{ $nombre !== '' ? ', '.$nombre : '' }}

@if ($tipo === 'recordatorio')
Todavía no recibimos tus respuestas al **seguimiento de egresados** de la EESP Pukllasunchis{{ $fin ? ', que cierra el '.$fin : '' }}.
@else
En la EESP Pukllasunchis queremos saber cómo te va después de egresar: dónde vives, si trabajas en educación y qué te gustaría seguir aprendiendo.
@endif

Son unos minutos. Tus datos académicos (programa, año de egreso y titulación) ya los tenemos: solo te preguntamos lo que cambió.

<x-mail::button :url="$urlEncuesta" color="primary">
Responder con mi DNI
</x-mail::button>

Si tienes cuenta en la intranet, también puedes responder desde **Mi espacio**: {{ $urlIntranet }}

Tus respuestas se usan solo en cifras de grupo para mejorar la formación y la Red de egresados; nunca se publican por persona.

Si ya respondiste, gracias: puedes ignorar este mensaje.

EESP Pukllasunchis — Seguimiento de egresados
</x-mail::message>
