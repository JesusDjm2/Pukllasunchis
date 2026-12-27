{{-- Modelo de Carta de Aceptación (PDF con dompdf): la imprime la IE, completa la fecha y el periodo,
     y la firma y sella. Texto de resources/plantillas/titulacion/modelo-carta-aceptacion.docx, con los
     datos de la solicitud ya escritos. Variables desde CartaPresentacion::modelo(). --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Modelo de Carta de Aceptación</title>
    <style>
        @page { margin: 2.5cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; line-height: 1.4; color: #111; }
        p { text-align: justify; margin: 0 0 1.1em; }
        .fecha { text-align: right; margin: 0 0 2.4em; }
        .bloque { margin: 0 0 1.1em; }
        .asunto { margin: 1.6em 0 1.6em; }
        .sangria { text-indent: 1.27cm; }
        .linea { display: inline-block; border-bottom: 1px solid #111; }
        .firma { margin-top: 3.2em; page-break-inside: avoid; }
        .nota { font-size: 9.5pt; color: #444; margin-bottom: 3.2em; }
    </style>
</head>
<body>
    <div class="fecha">Cusco, <span class="linea" style="width:1.2cm;"></span> de <span class="linea" style="width:3cm;"></span> de 20<span class="linea" style="width:.9cm;"></span></div>

    <div class="bloque">
        Señor<br>
        Dr. Richard Suárez Sánchez<br>
        Director General de la EESP Pukllasunchis
    </div>
    <div class="bloque">
        Mg. Carlos Andres Guevara Zambrano<br>
        <strong>Coordinación de Unidad de Investigación</strong>
    </div>
    <div class="bloque">Ciudad</div>

    <div class="asunto">Asunto: Aceptación de Aplicación del Proceso de Investigación</div>

    <p class="sangria">Cordial saludo</p>

    <p class="sangria">
        Mediante la presente me dirijo a ustedes para confirmar que {{ $g['art'] }} {{ $g['estudiante'] }}
        <strong>{{ $nombres }}</strong>, del programa de estudios {{ $programa }} de su institución,
        {{ $g['plural'] ? 'realizaron' : 'realizó' }} en nuestra institución
        @if ($institucion !== '')<strong>{{ $institucion }}</strong>@else<span class="linea" style="width:6cm;"></span>@endif
        su investigación titulada <em>“{{ $titulo }}”</em>, durante el periodo del mes de
        <span class="linea" style="width:2.6cm;"></span> al mes de <span class="linea" style="width:2.6cm;"></span>
        del año <span class="linea" style="width:1.4cm;"></span>.
    </p>

    <p class="sangria">
        Como director/a de esta institución, acepto y autorizo los permisos necesarios para que {{ $g['art'] }}
        {{ $g['estudiante'] }} {{ $g['plural'] ? 'desarrollen' : 'desarrolle' }} su trabajo de campo,
        {{ $g['plural'] ? 'recojan' : 'recoja' }} la información necesaria y {{ $g['plural'] ? 'usen' : 'use' }}
        el nombre de nuestra institución en su documento final de tesis y los documentos reglamentarios
        relacionados con su proceso de Titulación.
    </p>

    <p class="sangria">Se despide atentamente,</p>

    <div class="firma">
        <div class="nota">(Carta válida únicamente con sello y firma)</div>
        ________________________________<br>
        {{ $director !== '' ? $director : 'Nombre Completo de Director/a' }}<br>
        Dirección
    </div>
</body>
</html>
