{{-- Carta de Presentación para aplicación (PDF con dompdf). Texto de la plantilla Word de Secretaría
     (resources/plantillas/titulacion/carta-presentacion.docx) con el membrete de las RD.
     Variables desde CartaPresentacion::generar(). --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Carta N° {{ $numero }}-{{ $anio }}</title>
    <style>
        @page { margin: 3.1cm 2.5cm 3.4cm 2.5cm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 11.5pt; line-height: 1.3; color: #111; }

        .membrete { position: fixed; top: -2.6cm; left: -0.4cm; }
        .membrete img { height: 2.05cm; }
        /* Pie (franja + árbol), como en las RD: detrás del texto. */
        .pie { position: fixed; left: -2.6cm; bottom: -3.5cm; width: 21.2cm; height: 5.37cm; z-index: -1; }
        .pie img { display: block; width: 21.2cm; height: 5.37cm; }
        .pie__datos { position: fixed; right: -0.35cm; bottom: -3cm; text-align: right; font-family: Helvetica, Arial, sans-serif; font-size: 8pt; line-height: 1.45; color: #fff; font-weight: bold; }
        .pie__datos img { width: 8pt; height: 8pt; margin-right: 3pt; vertical-align: -1pt; }

        .numero { font-weight: bold; margin: 0 0 .4em; }
        .fecha { text-align: right; margin: 0 0 .9em; }
        .destinatario { margin: 0 0 .9em; }
        p { text-align: justify; margin: 0 0 .75em; }

        .cierre { position: relative; height: 3.3cm; margin-top: .2em; }
        .cierre__firma { position: absolute; left: -1.2cm; top: .35cm; width: 6.9cm; z-index: -1; }
        .firmante { margin-top: 0; line-height: 1.15; }
        .iniciales { margin-top: .9em; font-size: 7.5pt; line-height: 1.2; }
    </style>
</head>
<body>
    <div class="membrete"><img src="{{ public_path('img/logo-iesp-pukllasunchis.png') }}" alt="EESPP Pukllasunchis"></div>
    <div class="pie"><img src="{{ public_path('img/rd/pie-resolucion.png') }}" alt=""></div>
    @php
        $icono = fn (string $d) => 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24"><path fill="#ffffff" d="'.$d.'"/></svg>');
    @endphp
    <div class="pie__datos">
        <img src="{{ $icono('M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z') }}" alt="">Siete Diablitos 222, San Blas, Cusco<br>
        <img src="{{ $icono('M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.2z') }}" alt="">(84) 23 79 18 - 26 14 31<br>
        <img src="{{ $icono('M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm6.93 6h-2.95a15.6 15.6 0 0 0-1.38-3.56A8.03 8.03 0 0 1 18.93 8zM12 4.04c.83 1.2 1.48 2.53 1.91 3.96h-3.82c.43-1.43 1.08-2.76 1.91-3.96zM4.26 14a8.2 8.2 0 0 1 0-4h3.38a16.5 16.5 0 0 0 0 4H4.26zm.82 2h2.95c.32 1.25.78 2.45 1.38 3.56A8 8 0 0 1 5.08 16zm2.95-8H5.08a8 8 0 0 1 4.33-3.56A15.6 15.6 0 0 0 8.03 8zM12 19.96c-.83-1.2-1.48-2.53-1.91-3.96h3.82c-.43 1.43-1.08 2.76-1.91 3.96zM14.34 14H9.66a14.7 14.7 0 0 1 0-4h4.68a14.7 14.7 0 0 1 0 4zm.25 5.56c.6-1.11 1.06-2.31 1.38-3.56h2.95a8.03 8.03 0 0 1-4.33 3.56zM16.36 14a16.5 16.5 0 0 0 0-4h3.38a8.2 8.2 0 0 1 0 4h-3.38z') }}" alt="">www.eesppukllasunchis.edu.pe
    </div>

    <div class="numero">CARTA N° {{ $numero }}-{{ $anio }}-DG- EESP-PUKLLASUNCHIS</div>
    <div class="fecha">Cusco, {{ $fecha }}</div>

    <div class="destinatario">
        {{ $tratamiento }}:<br>
        {{ $destinatario }}<br>
        {{ $cargo }} {{ $artIe }} {{ $institucion }}<br>
        Presente.-
    </div>

    <p>De nuestra consideración:</p>
    <p>
        Por la presente, la <strong>Escuela de Educación Superior Pedagógica Privada Pukllasunchis</strong> tiene el
        agrado de presentar {{ $g['a_art'] }} {{ $g['estudiante'] }} <strong>{{ $nombres }}</strong>
        {{ $g['quien'] }} {{ $g['plural'] ? 'se encuentran cursando' : 'se encuentra cursando' }} el Programa de
        {{ $programa }} periodo académico {{ $periodo }} en nuestra institución.
    </p>
    <p>
        El motivo de la presente es solicitar su colaboración para que {{ $g['art'] }} {{ $mencionados }}
        {{ $g['estudiante'] }} {{ $g['plural'] ? 'puedan' : 'pueda' }} llevar a cabo actividades relacionadas a la
        Investigación titulada <em>"{{ $titulo }}"</em> con fines de titulación.
    </p>
    <p>
        Esta investigación constituye una parte esencial de su formación académica y desarrollo profesional, alineada
        con los objetivos educativos de nuestro Programa de Estudios, para obtener su permiso, será necesario que
        ustedes como I.E, entreguen un documento oficial con firma y sello de dirección a la estudiante, autorizando
        realizar el trabajo de campo necesario y el permiso para colocar el nombre de la I.E. en su Tesis y los
        documentos de titulación relacionados a este.
    </p>
    <p>
        Agradecemos de antemano su apoyo y disposición para contribuir a la formación de futuros profesionales en
        educación. Quedamos atentos a cualquier consulta adicional y a la coordinación necesaria para facilitar este
        proceso.
    </p>
    <p>Sin otro particular por el momento, nos despedimos de usted con un cordial saludo.</p>

    <div style="page-break-inside: avoid;">
        <p style="margin-bottom:0;">Atentamente,</p>
        <div class="cierre"><img class="cierre__firma" src="{{ $firma }}" alt=""></div>
        <div class="firmante">
            _______________________<br>
            Dr. Richard Suárez Sánchez<br>
            Director General<br>
            EESPP Pukllasunchis
        </div>
        <div class="iniciales">DG/RSS<br>Sec. Adm/ML</div>
    </div>
</body>
</html>
