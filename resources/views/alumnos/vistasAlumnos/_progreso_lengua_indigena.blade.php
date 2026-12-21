{{-- Progreso en cursos de Lengua Indígena u Originaria (FID — Programa Inicial).
     Espera $progreso (array retornado por App\Services\Alumno\ProgresoLenguaIndigena::para()). --}}
@php
    $items = $progreso['items'] ?? collect();
    $total = $progreso['total'] ?? 0;
    $aprobados = $progreso['aprobados'] ?? 0;
    $porcentaje = $progreso['porcentaje'] ?? 0;
    $iconos = [
        'aprobado' => 'fa-check-circle',
        'en_curso' => 'fa-spinner',
        'desaprobado' => 'fa-exclamation-circle',
        'pendiente' => 'fa-clock',
        'por_cursar' => 'fa-hourglass-half',
    ];
@endphp

<section class="al-card al-li-card" aria-label="Progreso en Lengua Indígena">
    <div class="al-card-cab al-li-cab">
        <span class="al-card-cab-icono al-li-icono"><i class="fas fa-language"></i></span>
        <div>
            <span class="al-li-kicker"><i class="fas fa-award mr-1"></i>Ruta extracurricular · Quechua</span>
            <h2>Progreso en Lengua Indígena</h2>
            <p>Seguimiento obligatorio de Lengua Indígena u Originaria en los Ciclos II, IV y VI.</p>
        </div>
        <div class="al-card-cab-extra d-flex align-items-center flex-wrap" style="gap:.5rem;">
            <span class="al-li-resumen-pill {{ $aprobados === $total && $total > 0 ? 'is-ok' : 'is-info' }}">
                <i class="fas {{ $aprobados === $total && $total > 0 ? 'fa-trophy' : 'fa-chart-line' }} mr-1"></i>
                {{ $aprobados }} de {{ $total }} {{ $aprobados === 1 ? 'aprobado' : 'aprobados' }} · {{ $porcentaje }}%
            </span>
            @if ($aprobados > 0)
                <button type="button" class="al-li-btn-constancia" data-toggle="modal" data-target="#modalConstanciaQuechua">
                    <i class="fas fa-certificate mr-1"></i>Ver constancia
                </button>
            @endif
        </div>
    </div>

    <div class="al-card-cuerpo pt-2">
        <div class="al-li-bar-head">
            <span>Avance de la ruta</span>
            <strong>{{ $porcentaje }}% completado</strong>
        </div>
        <div class="al-li-bar" role="progressbar" aria-valuenow="{{ $porcentaje }}" aria-valuemin="0" aria-valuemax="100" aria-label="Porcentaje de cursos de Lengua Indígena aprobados">
            <div class="al-li-bar-fill" style="width: {{ $porcentaje }}%;"></div>
        </div>

        <div class="al-li-grid">
            @foreach ($items as $idx => $item)
                @php
                    $icono = $iconos[$item->estado] ?? 'fa-circle';
                    $numPaso = $idx + 1;
                @endphp
                <article class="al-li-step is-{{ $item->tono }}">
                    <div class="al-li-step-top">
                        <span class="al-li-ciclo">
                            <span class="al-li-num">
                                @if ($item->estado === 'aprobado')
                                    <i class="fas fa-check"></i>
                                @else
                                    {{ $numPaso }}
                                @endif
                            </span>
                            Ciclo {{ $item->ciclo_nombre }}
                        </span>
                        <span class="al-badge is-{{ $item->tono }}">
                            <i class="fas {{ $icono }} mr-1"></i>{{ $item->etiqueta }}
                        </span>
                    </div>

                    <div class="al-li-nombre">{{ $item->curso->nombre }}</div>

                    <div class="al-li-meta">
                        @if ($item->nota !== null)
                            <span class="al-li-nota-pill">
                                Nota: <strong>{{ $item->nota }}</strong>
                                @if ($item->nivel_logro)
                                    <span class="al-li-logro">· {{ $item->nivel_logro }}</span>
                                @endif
                            </span>
                        @endif
                        <span class="al-li-detalle">{{ $item->detalle }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<style>
    .al-li-card {
        border-top: 3px solid #d97706 !important;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
    }
    .al-li-cab {
        background: linear-gradient(135deg, rgba(217, 119, 6, .08) 0%, rgba(15, 118, 110, .05) 100%);
        border-bottom: 1px solid var(--al-borde);
    }
    .al-li-icono {
        background: linear-gradient(135deg, #d97706, #b45309) !important;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(217, 119, 6, .28);
    }
    .al-li-kicker {
        display: inline-block;
        font-size: .68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: #b45309;
        background: rgba(217, 119, 6, .12);
        border: 1px solid rgba(217, 119, 6, .25);
        padding: .12rem .5rem;
        border-radius: 999px;
        margin-bottom: .3rem;
    }
    .al-li-resumen-pill {
        display: inline-flex;
        align-items: center;
        font-size: .8rem;
        font-weight: 700;
        padding: .35rem .75rem;
        border-radius: 999px;
    }
    .al-li-resumen-pill.is-info {
        background: rgba(37, 99, 235, .1);
        color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, .25);
    }
    .al-li-resumen-pill.is-ok {
        background: rgba(16, 185, 129, .14);
        color: #047857;
        border: 1px solid rgba(16, 185, 129, .3);
    }
    .al-li-bar-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: .76rem;
        color: var(--al-suave);
        margin-bottom: .35rem;
    }
    .al-li-bar-head strong {
        color: var(--al-texto);
        font-weight: 700;
    }
    .al-li-bar {
        height: 10px;
        border-radius: 999px;
        background: var(--al-fondo-2);
        border: 1px solid var(--al-borde);
        overflow: hidden;
        margin-bottom: 1.05rem;
    }
    .al-li-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #d97706 0%, #0d9488 55%, #16a34a 100%);
        transition: width .35s ease;
    }
    .al-li-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .9rem;
    }
    @media (max-width: 991.98px) {
        .al-li-grid { grid-template-columns: 1fr; }
    }
    .al-li-step {
        background: var(--al-fondo-2);
        border: 1px solid var(--al-borde);
        border-left-width: 4px;
        border-radius: 12px;
        padding: .95rem 1.05rem;
        display: flex;
        flex-direction: column;
        gap: .5rem;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .al-li-step:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, .05);
    }
    .al-li-step.is-ok    { border-left-color: var(--al-ok); border-color: rgba(16, 185, 129, .28); border-left-width: 4px; background: rgba(16, 185, 129, .05); }
    .al-li-step.is-info  { border-left-color: var(--al-info); border-color: rgba(59, 130, 246, .28); border-left-width: 4px; background: rgba(59, 130, 246, .06); }
    .al-li-step.is-warn  { border-left-color: var(--al-warn); border-color: rgba(245, 158, 11, .3); border-left-width: 4px; background: rgba(245, 158, 11, .06); }
    .al-li-step.is-mal   { border-left-color: var(--al-mal); border-color: rgba(239, 68, 68, .28); border-left-width: 4px; background: rgba(239, 68, 68, .05); }
    .al-li-step.is-muted { border-left-color: var(--al-suave); border-style: dashed; opacity: .88; }
    .al-li-step-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        flex-wrap: wrap;
    }
    .al-li-ciclo {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        font-size: .73rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--al-suave);
    }
    .al-li-num {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .68rem;
        font-weight: 800;
        background: var(--al-borde);
        color: var(--al-texto);
    }
    .al-li-step.is-ok .al-li-num { background: var(--al-ok); color: #fff; }
    .al-li-step.is-info .al-li-num { background: var(--al-info); color: #fff; }
    .al-li-step.is-warn .al-li-num { background: var(--al-warn); color: #fff; }
    .al-li-step.is-mal .al-li-num { background: var(--al-mal); color: #fff; }
    .al-li-nombre {
        font-size: .95rem;
        font-weight: 700;
        color: var(--al-texto);
        line-height: 1.32;
    }
    .al-li-meta {
        font-size: .78rem;
        color: var(--al-suave);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem;
        margin-top: auto;
        padding-top: .25rem;
    }
    .al-li-nota-pill {
        display: inline-flex;
        align-items: center;
        gap: .2rem;
        padding: .15rem .5rem;
        border-radius: 6px;
        background: rgba(15, 23, 42, .06);
        color: var(--al-texto);
        font-weight: 600;
    }
    .al-li-logro { color: var(--al-suave); font-weight: 500; }
    .dark-mode .al-li-kicker, .dim-mode .al-li-kicker { color: #fbbf24; background: rgba(251, 191, 36, .14); border-color: rgba(251, 191, 36, .3); }
    .dark-mode .al-li-resumen-pill.is-info, .dim-mode .al-li-resumen-pill.is-info { color: #93c5fd; background: rgba(59, 130, 246, .16); border-color: rgba(59, 130, 246, .35); }
    .dark-mode .al-li-resumen-pill.is-ok, .dim-mode .al-li-resumen-pill.is-ok { color: #6ee7b7; background: rgba(16, 185, 129, .16); border-color: rgba(16, 185, 129, .35); }
    .dark-mode .al-li-nota-pill, .dim-mode .al-li-nota-pill { background: rgba(255, 255, 255, .08); }
    .al-li-btn-constancia {
        border: 0;
        border-radius: 999px;
        padding: .38rem .9rem;
        font-size: .8rem;
        font-weight: 700;
        background: linear-gradient(135deg, #1e3a5f, #0f766e);
        color: #fff;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(30, 58, 95, .22);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .al-li-btn-constancia:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(30, 58, 95, .3);
    }
    .al-li-constancia-wrap {
        position: relative;
        display: inline-block;
        width: 100%;
        user-select: none;
        -webkit-user-select: none;
        -webkit-touch-callout: none;
    }
    .al-li-constancia-img {
        width: 100%;
        height: auto;
        display: block;
        border-radius: 8px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, .16);
        pointer-events: none;
    }
    .al-li-constancia-escudo {
        position: absolute;
        inset: 0;
        z-index: 2;
    }
</style>

@if ($aprobados > 0)
    @php
        $uConst = auth()->user();
        $nombreCompletoConst = mb_strtoupper(trim(($uConst?->name ?? '').' '.($uConst?->apellidos ?? '')));
        $cicloActualRomano = $alumno?->ciclo?->numeroRomano ?: preg_replace('/^ciclo\s+/i', '', trim((string) ($alumno?->ciclo?->nombre ?? '')));
        $programaConst = $alumno?->programa?->nombre ?: 'Educación Inicial';
        if (mb_stripos($programaConst, 'inicial') !== false) {
            $programaConst = 'Educación Inicial';
        }
        $filasConst = $items->where('estado', 'aprobado')->map(fn ($it) => [
            'ciclo' => (string) $it->ciclo_nombre,
            'periodo' => (string) ($it->periodo_nombre ?: '—'),
            'cualitativa' => (string) ($it->nivel_logro ?: 'Logrado'),
            'estado' => (string) $it->etiqueta,
        ])->values();
        $fechaConst = \Carbon\Carbon::now()->locale('es')->translatedFormat('d \d\e F \d\e Y');
        $rutaLogoConst = public_path('img/logo-iesp-pukllasunchis.png');
        $logoBase64Const = is_file($rutaLogoConst)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($rutaLogoConst))
            : asset('img/logo-iesp-pukllasunchis.png');
    @endphp

    <div class="modal fade" id="modalConstanciaQuechua" tabindex="-1" role="dialog" aria-labelledby="modalConstanciaQuechuaLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title font-weight-bold" id="modalConstanciaQuechuaLabel">
                        <i class="fas fa-certificate mr-2 text-warning"></i>Constancia Preliminar — Quechua Collao
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body text-center" style="background:#eef2f7; padding: 1.25rem;" oncontextmenu="return false;">
                    <div id="constanciaCargando" class="py-5 text-muted small">
                        <i class="fas fa-spinner fa-spin mr-1"></i> Generando vista previa de constancia...
                    </div>
                    <div class="al-li-constancia-wrap d-none" id="constanciaWrap" oncontextmenu="return false;">
                        <img id="constanciaImg" class="al-li-constancia-img" alt="Constancia Preliminar de Aprobación Progresiva" draggable="false" oncontextmenu="return false;">
                        <div class="al-li-constancia-escudo" oncontextmenu="return false;"></div>
                    </div>
                </div>
                <div class="modal-footer py-2 justify-content-between">
                    <span class="small text-muted"><i class="fas fa-eye mr-1"></i>Solo visualización (documento preliminar).</span>
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var generada = false;
            var datos = {
                logo: @json($logoBase64Const),
                nombre: @json($nombreCompletoConst),
                programa: @json($programaConst),
                ciclo: @json($cicloActualRomano ?: '—'),
                filas: @json($filasConst),
                fecha: @json('Cusco, '.$fechaConst.'.')
            };

            function envolver(ctx, texto, maxW) {
                var palabras = String(texto || '').split(/\s+/);
                var lineas = [];
                var linea = '';
                for (var i = 0; i < palabras.length; i++) {
                    var test = linea ? linea + ' ' + palabras[i] : palabras[i];
                    if (ctx.measureText(test).width > maxW && linea) {
                        lineas.push(linea);
                        linea = palabras[i];
                    } else {
                        linea = test;
                    }
                }
                if (linea) lineas.push(linea);
                return lineas;
            }

            function dibujarConstancia(logoImg) {
                var W = 1240, H = 1754;
                var canvas = document.createElement('canvas');
                canvas.width = W;
                canvas.height = H;
                var ctx = canvas.getContext('2d');

                // Fondo pergamino claro elegante
                ctx.fillStyle = '#fdfcf8';
                ctx.fillRect(0, 0, W, H);

                // Marca de agua central
                if (logoImg) {
                    ctx.save();
                    ctx.globalAlpha = 0.055;
                    var wmW = 540, wmH = logoImg.height * (wmW / logoImg.width);
                    ctx.drawImage(logoImg, (W - wmW) / 2, (H - wmH) / 2 + 40, wmW, wmH);
                    ctx.restore();
                }

                // Doble marco institucional (azul marino + dorado)
                ctx.strokeStyle = '#1e3a5f';
                ctx.lineWidth = 6;
                ctx.strokeRect(44, 44, W - 88, H - 88);
                ctx.strokeStyle = '#c58a1b';
                ctx.lineWidth = 2;
                ctx.strokeRect(58, 58, W - 116, H - 116);

                // Banda superior sutil
                ctx.fillStyle = 'rgba(30, 58, 95, 0.035)';
                ctx.fillRect(62, 62, W - 124, 215);

                // Logo superior izquierdo + encabezado institucional
                var y = 100;
                if (logoImg) {
                    var lw = 112, lh = logoImg.height * (lw / logoImg.width);
                    ctx.drawImage(logoImg, 105, y - 6, lw, lh);
                }

                ctx.textAlign = 'center';
                ctx.fillStyle = '#1e3a5f';
                ctx.font = 'bold 25px Georgia, "Times New Roman", serif';
                ctx.fillText('ESCUELA DE EDUCACIÓN SUPERIOR PEDAGÓGICA PRIVADA', W / 2 + 35, y + 30);
                ctx.font = 'bold 30px Georgia, "Times New Roman", serif';
                ctx.fillText('PUKLLASUNCHIS', W / 2 + 35, y + 68);

                // Línea dorada decorativa
                ctx.strokeStyle = '#c58a1b';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.moveTo(270, y + 92);
                ctx.lineTo(W - 200, y + 92);
                ctx.stroke();

                y = 325;
                ctx.fillStyle = '#1e3a5f';
                ctx.font = 'bold 31px Georgia, "Times New Roman", serif';
                ctx.fillText('CONSTANCIA PRELIMINAR DE APROBACIÓN PROGRESIVA', W / 2, y);

                y += 38;
                ctx.fillStyle = '#b45309';
                ctx.font = 'italic bold 22px Georgia, "Times New Roman", serif';
                ctx.fillText('Curso extracurricular de Lengua Indígena u Originaria – Quechua Collao', W / 2, y);

                y += 58;
                ctx.fillStyle = '#334155';
                ctx.font = '21px Georgia, "Times New Roman", serif';
                ctx.fillText('La Escuela de Educación Superior Pedagógica Privada Pukllasunchis hace constar que:', W / 2, y);

                y += 52;
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 29px Georgia, "Times New Roman", serif';
                ctx.fillText(datos.nombre, W / 2, y);

                // Subrayado elegante bajo el nombre
                var nomW = Math.min(ctx.measureText(datos.nombre).width + 60, 820);
                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = 1.5;
                ctx.beginPath();
                ctx.moveTo((W - nomW) / 2, y + 12);
                ctx.lineTo((W + nomW) / 2, y + 12);
                ctx.stroke();

                // Párrafo principal
                var xPad = 110, maxW = W - xPad * 2;
                y += 55;
                ctx.textAlign = 'left';
                ctx.fillStyle = '#1e293b';
                ctx.font = '20px Georgia, "Times New Roman", serif';
                var intro = 'Estudiante del programa de estudios de ' + datos.programa + ', actualmente matriculado(a) en el ' + datos.ciclo + ' ciclo, ha aprobado satisfactoriamente el curso extracurricular de Lengua Indígena u Originaria, correspondiente a los periodos académicos que se detallan a continuación, en el marco de su formación inicial docente y del fortalecimiento de sus competencias comunicativas e interculturales.';
                var lIntro = envolver(ctx, intro, maxW);
                for (var i = 0; i < lIntro.length; i++) {
                    ctx.fillText(lIntro[i], xPad, y);
                    y += 30;
                }

                // Título tabla
                y += 22;
                ctx.textAlign = 'center';
                ctx.fillStyle = '#1e3a5f';
                ctx.font = 'bold 20px Arial, sans-serif';
                ctx.fillText('Registro de desempeño académico acumulado', W / 2, y);
                y += 18;

                // Tabla elegante
                var cols = [170, 260, 340, 250];
                var xTbl = xPad;
                var rowH = 44;

                ctx.fillStyle = '#1e3a5f';
                ctx.fillRect(xTbl, y, maxW, rowH);
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 18px Arial, sans-serif';
                var headers = ['Ciclo', 'Periodo académico', 'Calificación cualitativa', 'Estado'];
                var cx = xTbl;
                for (var c = 0; c < 4; c++) {
                    ctx.fillText(headers[c], cx + cols[c] / 2, y + 28);
                    cx += cols[c];
                }
                y += rowH;

                for (var r = 0; r < datos.filas.length; r++) {
                    var f = datos.filas[r];
                    ctx.fillStyle = r % 2 === 0 ? '#ffffff' : '#f8fafc';
                    ctx.fillRect(xTbl, y, maxW, rowH);
                    ctx.strokeStyle = '#cbd5e1';
                    ctx.lineWidth = 1;
                    ctx.strokeRect(xTbl, y, maxW, rowH);

                    ctx.fillStyle = '#0f172a';
                    ctx.font = '18px Arial, sans-serif';
                    var vals = [f.ciclo, f.periodo, f.cualitativa, f.estado];
                    cx = xTbl;
                    for (var c2 = 0; c2 < 4; c2++) {
                        ctx.fillStyle = c2 === 3 ? '#047857' : '#0f172a';
                        ctx.font = c2 === 3 ? 'bold 18px Arial, sans-serif' : '18px Arial, sans-serif';
                        ctx.fillText(vals[c2], cx + cols[c2] / 2, y + 28);
                        cx += cols[c2];
                    }
                    y += rowH;
                }

                // Párrafo competencias
                y += 36;
                ctx.textAlign = 'left';
                ctx.fillStyle = '#1e293b';
                ctx.font = '19px Georgia, "Times New Roman", serif';
                var compIntro = 'El curso extracurricular de Lengua Indígena u Originaria contribuye al desarrollo de las competencias profesionales docentes del Perfil de egreso de la Formación Inicial Docente, establecidas en el Diseño Curricular Básico Nacional del programa de estudios de ' + datos.programa + ', particularmente de aquellas relacionadas con:';
                var lComp = envolver(ctx, compIntro, maxW);
                for (var j = 0; j < lComp.length; j++) {
                    ctx.fillText(lComp[j], xPad, y);
                    y += 28;
                }

                y += 10;
                var bullets = [
                    'El conocimiento y la comprensión de las características lingüísticas y socioculturales de los estudiantes y sus contextos (competencia 1).',
                    'La generación de ambientes de aprendizaje que promuevan el respeto, la valoración de la diversidad y la convivencia intercultural (competencia 3).',
                    'El establecimiento de relaciones de respeto, colaboración y corresponsabilidad con las familias y la comunidad, incorporando sus saberes y recursos culturales en los procesos educativos (competencia 7).'
                ];
                ctx.font = '18.5px Georgia, "Times New Roman", serif';
                for (var b = 0; b < bullets.length; b++) {
                    ctx.fillStyle = '#b45309';
                    ctx.fillText('•', xPad + 14, y);
                    ctx.fillStyle = '#1e293b';
                    var lB = envolver(ctx, bullets[b], maxW - 42);
                    for (var k = 0; k < lB.length; k++) {
                        ctx.fillText(lB[k], xPad + 36, y);
                        y += 26;
                    }
                    y += 6;
                }

                y += 8;
                ctx.font = '19px Georgia, "Times New Roman", serif';
                var cierre = 'Asimismo, fortalece la formación intercultural del estudiante de Formación Inicial Docente mediante el aprendizaje y la valoración de la lengua originaria como medio de comunicación, expresión de la identidad cultural y acercamiento a las familias y comunidades quechuahablantes.';
                var lCierre = envolver(ctx, cierre, maxW);
                for (var m = 0; m < lCierre.length; m++) {
                    ctx.fillText(lCierre[m], xPad, y);
                    y += 28;
                }

                // Nota preliminar en recuadro sutil
                y += 20;
                var nota1 = 'Nota: La presente constancia es de carácter preliminar y acredita el desempeño académico acumulado en los periodos concluidos y aprobados del curso extracurricular de Lengua Indígena u Originaria.';
                var nota2 = 'La constancia oficial será otorgada al culminar y aprobar satisfactoriamente el curso hasta el X Ciclo, previa verificación del cumplimiento de los requisitos establecidos por la institución, e incluirá las calificaciones correspondientes a los periodos académicos cursados.';
                ctx.font = 'italic 17px Georgia, "Times New Roman", serif';
                var lN1 = envolver(ctx, nota1, maxW - 36);
                var lN2 = envolver(ctx, nota2, maxW - 36);
                var notaBoxH = (lN1.length + lN2.length) * 24 + 28;

                ctx.fillStyle = 'rgba(217, 119, 6, 0.06)';
                ctx.fillRect(xPad, y, maxW, notaBoxH);
                ctx.fillStyle = '#c58a1b';
                ctx.fillRect(xPad, y, 4, notaBoxH);

                var ny = y + 26;
                ctx.fillStyle = '#334155';
                for (var n1 = 0; n1 < lN1.length; n1++) { ctx.fillText(lN1[n1], xPad + 18, ny); ny += 24; }
                ny += 4;
                for (var n2 = 0; n2 < lN2.length; n2++) { ctx.fillText(lN2[n2], xPad + 18, ny); ny += 24; }

                // Fecha al pie
                ctx.textAlign = 'right';
                ctx.fillStyle = '#1e293b';
                ctx.font = 'bold 20px Georgia, "Times New Roman", serif';
                ctx.fillText(datos.fecha, W - xPad, H - 96);

                var imgEl = document.getElementById('constanciaImg');
                imgEl.src = canvas.toDataURL('image/png');
                document.getElementById('constanciaCargando').classList.add('d-none');
                document.getElementById('constanciaWrap').classList.remove('d-none');
                generada = true;
            }

            function iniciarConstancia() {
                if (generada) return;
                var img = new Image();
                img.onload = function () { dibujarConstancia(img); };
                img.onerror = function () { dibujarConstancia(null); };
                img.src = datos.logo;
            }

            document.addEventListener('click', function (e) {
                if (e.target.closest('.al-li-btn-constancia')) {
                    iniciarConstancia();
                }
            });
            document.addEventListener('DOMContentLoaded', function () {
                if (window.jQuery) {
                    window.jQuery('#modalConstanciaQuechua').on('shown.bs.modal', iniciarConstancia);
                }
            });
        })();
    </script>
@endif
