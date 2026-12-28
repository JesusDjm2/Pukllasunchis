<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Constancia — {{ $curso->nombre }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px;
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #1b2434;
            background: #ffffff;
        }
        .outer-frame {
            border: 4px solid #b88136;
            padding: 10px;
            height: 734px;
            position: relative;
        }
        .inner-frame {
            border: 1.5px solid #e3c798;
            padding: 36px 52px;
            height: 100%;
            text-align: center;
            position: relative;
        }
        .logo {
            height: 68px;
            margin-bottom: 10px;
        }
        .inst {
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #8a5e22;
            font-weight: bold;
            margin: 0 0 18px;
        }
        .title {
            font-size: 38px;
            font-weight: bold;
            color: #1b2434;
            letter-spacing: 1px;
            margin: 0 0 6px;
        }
        .subtitle {
            font-size: 13px;
            color: #64748b;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin: 0 0 26px;
        }
        .otorga {
            font-size: 14px;
            color: #475569;
            margin: 0 0 8px;
        }
        .student-name {
            font-size: 28px;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 2px solid #b88136;
            display: inline-block;
            padding: 0 26px 8px;
            margin: 0 0 20px;
        }
        .desc {
            font-size: 14px;
            line-height: 1.65;
            color: #334155;
            max-width: 680px;
            margin: 0 auto 10px;
        }
        .course-name {
            font-size: 21px;
            font-weight: bold;
            color: #1e3a5f;
            margin: 8px 0 14px;
        }
        .stats {
            font-size: 12px;
            color: #64748b;
            margin: 0 0 38px;
        }
        .footer-table {
            width: 100%;
            margin-top: 28px;
            border-collapse: collapse;
        }
        .footer-table td {
            width: 33.33%;
            vertical-align: bottom;
            text-align: center;
            padding: 0 12px;
        }
        .sig-line {
            border-top: 1.2px solid #475569;
            margin: 0 auto 6px;
            width: 210px;
        }
        .sig-label {
            font-size: 11px;
            font-weight: bold;
            color: #1e293b;
        }
        .sig-sub {
            font-size: 10px;
            color: #64748b;
        }
        .verify-box {
            font-size: 10px;
            color: #475569;
            line-height: 1.5;
        }
        .verify-code {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 12px;
            font-weight: bold;
            color: #8a5e22;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div class="outer-frame">
        <div class="inner-frame">
            @if (file_exists(public_path('img/logo-iesp-pukllasunchis.png')))
                <img src="{{ public_path('img/logo-iesp-pukllasunchis.png') }}" alt="EESP Pukllasunchis" class="logo">
            @endif
            <p class="inst">Escuela de Educación Superior Pedagógica Pukllasunchis · Cusco</p>
            <h1 class="title">Constancia de Culminación</h1>
            <p class="subtitle">Formación Continua — Modalidad Asincrónica</p>

            <p class="otorga">Se otorga la presente constancia a:</p>
            <div class="student-name">{{ mb_strtoupper(trim($user->name . ' ' . ($user->apellidos ?? ''))) }}</div>

            <p class="desc">
                Por haber concluido satisfactoriamente el <strong>100%</strong> de las lecciones y ejercicios del curso asincrónico:
            </p>
            <div class="course-name">«{{ $curso->nombre }}»</div>
            <p class="stats">
                {{ $totalLecciones }} lecciones completadas &nbsp;·&nbsp; {{ $totalEjercicios }} ejercicios resueltos
                &nbsp;·&nbsp; Duración estimada: {{ $totalMinutos }} min
            </p>

            <table class="footer-table">
                <tr>
                    <td>
                        <div class="verify-box">
                            Emitido en Cusco, el <strong>{{ $fechaEmision }}</strong><br>
                            Código de verificación:<br>
                            <span class="verify-code">{{ $codigo }}</span>
                        </div>
                    </td>
                    <td>
                        <div class="sig-line"></div>
                        <div class="sig-label">EESP Pukllasunchis</div>
                        <div class="sig-sub">Dirección / Coordinación Académica</div>
                    </td>
                    <td>
                        <div class="sig-line"></div>
                        <div class="sig-label">{{ $curso->docente?->nombre ?? 'Área de Formación Continua' }}</div>
                        <div class="sig-sub">{{ $curso->docente ? 'Docente Responsable' : 'Plataforma Virtual' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
