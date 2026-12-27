@php
    $notiUser = auth()->user();
    // Cuentas de área (p. ej. Secretaría, que además tiene rol admin): solo los avisos de su área.
    $notiFiltro = fn ($q) => \App\Support\NotificacionesPorRol::filtrar($q, $notiUser);
    $notiNoLeidasTotal = $notiUser ? $notiFiltro($notiUser->unreadNotifications())->count() : 0;

    $notiNoLeidas = $notiUser ? $notiFiltro($notiUser->unreadNotifications())->latest()->limit(30)->get() : collect();
    $cupoLeidas = max(0, 20 - $notiNoLeidas->count());
    $notiLeidasRecientes = $cupoLeidas > 0 && $notiUser
        ? $notiFiltro($notiUser->readNotifications())->latest()->limit($cupoLeidas)->get()
        : collect();
    $notiRecientes = $notiNoLeidas->concat($notiLeidasRecientes);

    $notiTono = fn (string $bg) => match ($bg) {
        'bg-success' => 'is-ok',
        'bg-warning' => 'is-warn',
        'bg-danger' => 'is-mal',
        'bg-info' => 'is-info',
        'bg-secondary' => 'is-muted',
        default => 'is-pri',
    };
@endphp
<style>
    .pk-noti-bell { position: relative; }
    .pk-noti-badge {
        font-size: .65rem;
        font-weight: 700;
        padding: .18rem .38rem;
        border-radius: 999px;
        box-shadow: 0 0 0 2px #fff;
    }
    body.dark-mode .pk-noti-badge { box-shadow: 0 0 0 2px #1e293b; }

    /* Backdrop y Drawer lateral derecho */
    .pk-noti-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .45);
        backdrop-filter: blur(2px);
        z-index: 1075;
        opacity: 0;
        visibility: hidden;
        transition: opacity .22s ease, visibility .22s ease;
    }
    .pk-noti-backdrop.is-open { opacity: 1; visibility: visible; }

    .pk-noti-drawer {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: min(440px, 100vw);
        background: #f8fafc;
        color: #0f172a;
        z-index: 1080;
        display: flex;
        flex-direction: column;
        box-shadow: -12px 0 36px rgba(15, 23, 42, .18);
        transform: translateX(100%);
        transition: transform .26s cubic-bezier(.22, 1, .36, 1);
    }
    .pk-noti-drawer.is-open { transform: translateX(0); }

    .pk-noti-head {
        background: linear-gradient(135deg, #1b2e43 0%, #274463 100%);
        color: #fff;
        padding: 1rem 1.15rem .9rem;
        flex-shrink: 0;
    }
    .pk-noti-head-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
    }
    .pk-noti-head-title {
        display: flex;
        align-items: center;
        gap: .55rem;
        font-size: 1.05rem;
        font-weight: 700;
        margin: 0;
        letter-spacing: -.01em;
    }
    .pk-noti-pill-count {
        font-size: .72rem;
        font-weight: 700;
        padding: .18rem .55rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, .16);
        color: #f8fafc;
    }
    .pk-noti-pill-count.has-unread { background: #ef4444; color: #fff; }
    .pk-noti-close {
        background: rgba(255, 255, 255, .12);
        border: 0;
        color: #fff;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background .15s ease;
    }
    .pk-noti-close:hover { background: rgba(255, 255, 255, .24); }

    .pk-noti-head-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: .7rem;
        gap: .5rem;
        flex-wrap: wrap;
    }
    .pk-noti-tabs {
        display: inline-flex;
        background: rgba(15, 23, 42, .28);
        padding: 3px;
        border-radius: 8px;
        gap: 2px;
    }
    .pk-noti-tab {
        border: 0;
        background: transparent;
        color: rgba(255, 255, 255, .78);
        font-size: .76rem;
        font-weight: 600;
        padding: .28rem .65rem;
        border-radius: 6px;
        cursor: pointer;
        transition: all .15s ease;
    }
    .pk-noti-tab.is-active {
        background: #fff;
        color: #1b2e43;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .15);
    }
    .pk-noti-mark-all {
        border: 1px solid rgba(255, 255, 255, .28);
        background: rgba(255, 255, 255, .08);
        color: #fff;
        font-size: .74rem;
        font-weight: 600;
        padding: .28rem .6rem;
        border-radius: 7px;
        cursor: pointer;
        transition: background .15s ease;
    }
    .pk-noti-mark-all:hover { background: rgba(255, 255, 255, .2); }

    .pk-noti-search-wrap {
        padding: .65rem 1rem;
        background: #fff;
        border-bottom: 1px solid #e2e8f0;
        flex-shrink: 0;
    }
    .pk-noti-search {
        position: relative;
        display: flex;
        align-items: center;
    }
    .pk-noti-search i {
        position: absolute;
        left: .7rem;
        color: #94a3b8;
        font-size: .8rem;
        pointer-events: none;
    }
    .pk-noti-search input {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: .4rem .75rem .4rem 2rem;
        font-size: .82rem;
        background: #f8fafc;
        color: #0f172a;
        outline: none;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .pk-noti-search input:focus {
        border-color: #274463;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(39, 68, 99, .12);
    }

    .pk-noti-body {
        flex: 1 1 auto;
        overflow-y: auto;
        padding: .75rem .9rem 1.25rem;
    }
    .pk-noti-body::-webkit-scrollbar { width: 6px; }
    .pk-noti-body::-webkit-scrollbar-thumb { background: rgba(100, 116, 139, .3); border-radius: 999px; }

    .pk-noti-grupo {
        font-size: .7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #64748b;
        margin: .65rem .25rem .4rem;
    }
    .pk-noti-grupo:first-child { margin-top: .15rem; }

    .pk-noti-card {
        display: flex;
        align-items: flex-start;
        gap: .75rem;
        padding: .72rem .8rem;
        margin-bottom: .45rem;
        border-radius: 11px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-left: 3px solid transparent;
        text-decoration: none !important;
        color: inherit;
        transition: transform .12s ease, box-shadow .15s ease, border-color .15s ease, background-color .15s ease;
    }
    .pk-noti-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, .07);
        border-color: #cbd5e1;
        color: inherit;
    }
    .pk-noti-card.is-unread {
        background: #f0f6ff;
        border-color: #bfdbfe;
        border-left-color: #2563eb;
    }
    .pk-noti-card.is-read { opacity: .82; }
    .pk-noti-card.is-read:hover { opacity: 1; }

    .pk-noti-ico {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: .9rem;
    }
    .pk-noti-ico.is-pri { background: rgba(37, 99, 235, .12); color: #1d4ed8; }
    .pk-noti-ico.is-ok { background: rgba(16, 185, 129, .14); color: #047857; }
    .pk-noti-ico.is-warn { background: rgba(245, 158, 11, .16); color: #b45309; }
    .pk-noti-ico.is-mal { background: rgba(239, 68, 68, .14); color: #b91c1c; }
    .pk-noti-ico.is-info { background: rgba(14, 165, 233, .14); color: #0369a1; }
    .pk-noti-ico.is-muted { background: rgba(100, 116, 139, .14); color: #475569; }

    .pk-noti-content { flex: 1 1 auto; min-width: 0; }
    .pk-noti-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .4rem;
        margin-bottom: .2rem;
    }
    .pk-noti-tag {
        font-size: .7rem;
        font-weight: 700;
        color: #1e3a5f;
        background: #e2e8f0;
        padding: .1rem .45rem;
        border-radius: 5px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 68%;
    }
    .pk-noti-card.is-unread .pk-noti-tag {
        background: #dbeafe;
        color: #1e40af;
    }
    .pk-noti-time {
        font-size: .7rem;
        color: #64748b;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: .35rem;
    }
    .pk-noti-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #2563eb;
        display: inline-block;
    }
    .pk-noti-msg {
        font-size: .82rem;
        line-height: 1.38;
        color: #334155;
        margin: 0;
        word-break: break-word;
    }
    .pk-noti-card.is-unread .pk-noti-msg {
        font-weight: 600;
        color: #0f172a;
    }
    .pk-noti-empty {
        text-align: center;
        padding: 2.5rem 1rem;
        color: #64748b;
        font-size: .88rem;
    }
    .pk-noti-empty i {
        display: block;
        font-size: 2rem;
        margin-bottom: .6rem;
        color: #cbd5e1;
    }

    /* Dark mode & dim mode */
    body.dark-mode .pk-noti-drawer { background: #0f172a; color: #e2e8f0; }
    body.dark-mode .pk-noti-search-wrap { background: #1e293b; border-bottom-color: #334155; }
    body.dark-mode .pk-noti-search input { background: #0f172a; border-color: #334155; color: #f1f5f9; }
    body.dark-mode .pk-noti-card { background: #1e293b; border-color: #334155; }
    body.dark-mode .pk-noti-card.is-unread { background: rgba(37, 99, 235, .14); border-color: rgba(59, 130, 246, .45); border-left-color: #3b82f6; }
    body.dark-mode .pk-noti-tag { background: #334155; color: #cbd5e1; }
    body.dark-mode .pk-noti-card.is-unread .pk-noti-tag { background: rgba(59, 130, 246, .25); color: #93c5fd; }
    body.dark-mode .pk-noti-msg { color: #cbd5e1; }
    body.dark-mode .pk-noti-card.is-unread .pk-noti-msg { color: #f8fafc; }
    body.dark-mode .pk-noti-time, body.dark-mode .pk-noti-grupo { color: #94a3b8; }

    body.dim-mode .pk-noti-drawer { background: #fdf2f4; color: #3f1d28; }
    body.dim-mode .pk-noti-head { background: linear-gradient(135deg, #6d2842 0%, #8b3656 100%); }
    body.dim-mode .pk-noti-search-wrap { background: #fff5f7; border-bottom-color: #f3d5dc; }
    body.dim-mode .pk-noti-search input { background: #fff; border-color: #f3d5dc; color: #3f1d28; }
    body.dim-mode .pk-noti-card { background: #fff; border-color: #f3d5dc; }
    body.dim-mode .pk-noti-card.is-unread { background: #fff0f4; border-color: #f4b6c6; border-left-color: #be185d; }
</style>

<li class="nav-item mx-1">
    <a class="nav-link pk-noti-bell" href="#" id="pkNotiTrigger" role="button" aria-haspopup="dialog" aria-controls="pkNotiDrawer" title="Notificaciones">
        <i class="fas fa-bell fa-fw"></i>
        @if ($notiNoLeidasTotal > 0)
            <span class="badge badge-danger badge-counter pk-noti-badge">{{ $notiNoLeidasTotal > 9 ? '9+' : $notiNoLeidasTotal }}</span>
        @endif
    </a>
</li>

<div class="pk-noti-backdrop" id="pkNotiBackdrop" aria-hidden="true"></div>
<aside class="pk-noti-drawer" id="pkNotiDrawer" role="dialog" aria-modal="true" aria-labelledby="pkNotiTitulo" aria-hidden="true">
    <header class="pk-noti-head">
        <div class="pk-noti-head-top">
            <h2 class="pk-noti-head-title" id="pkNotiTitulo">
                <i class="fas fa-bell"></i>
                <span>Notificaciones</span>
                <span class="pk-noti-pill-count {{ $notiNoLeidasTotal > 0 ? 'has-unread' : '' }}">
                    {{ $notiNoLeidasTotal > 0 ? $notiNoLeidasTotal.' sin leer' : 'Al día' }}
                </span>
            </h2>
            <button type="button" class="pk-noti-close" id="pkNotiClose" aria-label="Cerrar notificaciones">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="pk-noti-head-actions">
            <div class="pk-noti-tabs" role="tablist" aria-label="Filtrar notificaciones">
                <button type="button" class="pk-noti-tab is-active" data-noti-tab="todas">Todas ({{ $notiRecientes->count() }})</button>
                <button type="button" class="pk-noti-tab" data-noti-tab="noleidas">Sin leer ({{ $notiNoLeidasTotal }})</button>
            </div>
            @if ($notiNoLeidasTotal > 0)
                <form action="{{ route('notificaciones.marcarTodasLeidas') }}" method="POST" class="mb-0">
                    @csrf
                    <button type="submit" class="pk-noti-mark-all">
                        <i class="fas fa-check-double mr-1"></i>Marcar todas leídas
                    </button>
                </form>
            @endif
        </div>
    </header>

    <div class="pk-noti-search-wrap">
        <div class="pk-noti-search">
            <i class="fas fa-search"></i>
            <input type="search" id="pkNotiSearch" placeholder="Buscar por nombre, trámite o detalle…" autocomplete="off">
        </div>
    </div>

    <div class="pk-noti-body" id="pkNotiBody">
        @php $ultimoGrupo = null; @endphp
        @forelse ($notiRecientes as $n)
            @php
                $notiTipo = match ($n->type) {
                    \App\Notifications\IncidenciaCreada::class => [
                        'Incidencia', 'fa-clipboard-list', 'bg-warning',
                        $n->data['alumno_nombre'] ?? 'Alumno',
                    ],
                    \App\Notifications\TutoriaCreada::class => [
                        'Tutoría', 'fa-hands-helping', 'bg-danger',
                        $n->data['alumno_nombre'] ?? 'Alumno',
                    ],
                    \App\Notifications\SugerenciaCreada::class => [
                        'Sugerencia', 'fa-comment-dots', 'bg-success',
                        $n->data['alumno_nombre'] ?? 'Alumno',
                    ],
                    \App\Notifications\TutoriaAtendida::class => [
                        'Tutoría atendida', 'fa-check-circle', 'bg-primary',
                        'Tu solicitud de tutoría ya fue atendida',
                    ],
                    \App\Notifications\SugerenciaRevisada::class => [
                        'Sugerencia revisada', 'fa-check-circle', 'bg-primary',
                        'Tu sugerencia ya fue revisada',
                    ],
                    \App\Notifications\TaqeInvitacionGrupo::class => [
                        'Invitación de Investigaciones', 'fa-flask', 'bg-info',
                        'Te sumaron al grupo "'.($n->data['grupo_nombre'] ?? '').'" — '.($n->data['curso_nombre'] ?? ''),
                    ],
                    \App\Notifications\TaqeMiembroSalio::class => [
                        'Grupo de Investigaciones', 'fa-user-minus', 'bg-secondary',
                        ($n->data['alumno_nombre'] ?? 'Un integrante').' salió de "'.($n->data['grupo_nombre'] ?? '').'"'
                            .(($n->data['nuevo_organizador'] ?? false) ? ' — ahora eres el organizador' : ''),
                    ],
                    \App\Notifications\TaqeMiembroAcepto::class => [
                        'Grupo de Investigaciones', 'fa-user-plus', 'bg-success',
                        ($n->data['alumno_nombre'] ?? 'Un compañero').' se unió a "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeIntegranteRetirado::class => [
                        'Grupo de Investigaciones', 'fa-user-times', 'bg-danger',
                        'El organizador te retiró del grupo "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeOrganizadorCambiado::class => [
                        'Grupo de Investigaciones', 'fa-crown', 'bg-warning',
                        'Ahora eres el organizador del grupo "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeSolicitudAyudaCreada::class => [
                        'Ayuda en Investigaciones', 'fa-life-ring', 'bg-warning',
                        ($n->data['alumno_nombre'] ?? 'Un alumno').' pidió ayuda ('.($n->data['motivo'] ?? '').') — "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeSolicitudAtendida::class => [
                        'Solicitud atendida', 'fa-check-circle', 'bg-primary',
                        'Tu solicitud sobre "'.($n->data['grupo_nombre'] ?? '').'" ('.($n->data['motivo'] ?? '').') ya fue atendida',
                    ],
                    \App\Notifications\TaqeGrupoEliminado::class => [
                        'Grupo de Investigaciones', 'fa-trash-alt', 'bg-danger',
                        'El grupo "'.($n->data['grupo_nombre'] ?? '').'" fue eliminado por un administrador',
                    ],
                    \App\Notifications\TitulacionDatoReportado::class => [
                        'Titulación: dato por revisar', 'fa-user-graduate', 'bg-warning',
                        ($n->data['alumno_nombre'] ?? 'Un egresado').' — "'.($n->data['resumen'] ?? '').'"',
                    ],
                    \App\Notifications\TitulacionPtiSolicitada::class => [
                        'Solicitud de PTI', 'fa-file-signature', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un estudiante').' solicita la aprobación de su PTI «'.($n->data['titulo'] ?? '').'»',
                    ],
                    \App\Notifications\TitulacionOriginalidadSolicitada::class => [
                        'Revisión de originalidad', 'fa-spell-check', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita la revisión Turnitin de su '.(($n->data['etapa'] ?? '') ?: 'documento'),
                    ],
                    \App\Notifications\TitulacionDictamenObservacionesLevantadas::class => [
                        'Dictamen de Tesis', 'fa-redo-alt', 'bg-info',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' notificó que levantó las observaciones de '.($n->data['etapa'] ?? 'Dictamen').' · Listo para reenviar al dictaminante',
                    ],
                    \App\Notifications\TitulacionDictamenResultado::class => ($n->data['resultado'] ?? '') === 'aprobado'
                        ? ['Dictamen de Tesis', 'fa-check-circle', 'bg-success', ($n->data['etapa'] ?? 'Dictamen').' aprobado (Apto)']
                        : ['Dictamen de Tesis', 'fa-exclamation-triangle', 'bg-warning', ($n->data['etapa'] ?? 'Dictamen').' con observaciones · Tienes hasta '.($n->data['fecha_limite'] ?? '4 días hábiles').' para levantarlas'],
                    \App\Notifications\TitulacionOriginalidadAtendida::class => match (true) {
                        ($n->data['estado'] ?? '') === 'observada' => ['Revisión de originalidad', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud fue observada: revísala y envíala de nuevo'],
                        (bool) ($n->data['apto'] ?? false) => ['Revisión de originalidad', 'fa-check-circle', 'bg-success', 'Tu reporte Turnitin está listo: '.($n->data['similitud'] ?? '').' % de similitud (apto)'],
                        default => ['Revisión de originalidad', 'fa-times-circle', 'bg-danger', 'Tu reporte Turnitin está listo: '.($n->data['similitud'] ?? '').' % de similitud (supera el máximo: corrige y solicita otra revisión)'],
                    },
                    \App\Notifications\TitulacionRevisionTiSolicitada::class => (function () use ($n) {
                        $alumno = $n->data['alumno_nombre'] ?? 'Un tesista';
                        $rev = mb_strtolower(($n->data['revision'] ?? '') ?: 'revisión');
                        $envioEstado = $n->data['envio_estado'] ?? null;
                        $envioResumen = $n->data['envio_resumen'] ?? '';
                        $base = "{$alumno} solicita la {$rev} de su TI por el asesor/a";

                        if ($envioEstado === 'ok') {
                            return ['Revisión del TI', 'fa-user-check', 'bg-primary', $base.' · Correo enviado al asesor/a e Investigación'];
                        }
                        if (in_array($envioEstado, ['parcial', 'sin_asesor', 'sin_correo', 'error'], true)) {
                            $fondo = $envioEstado === 'error' ? 'bg-danger' : 'bg-warning';

                            return ['Revisión del TI · Atención correo', 'fa-exclamation-triangle', $fondo, $base.' · '.$envioResumen];
                        }

                        return ['Revisión del TI', 'fa-user-check', 'bg-primary', $base];
                    })(),
                    \App\Notifications\TitulacionRevisionTiAtendida::class => match (true) {
                        ($n->data['estado'] ?? '') === 'observada' => ['Revisión del TI', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud fue observada: revísala y envíala de nuevo'],
                        ($n->data['resultado'] ?? '') === 'apto' => ['Revisión del TI', 'fa-check-circle', 'bg-success', 'Tu Informe de TI apto está listo: ya puedes solicitar la fecha de exposición'],
                        default => ['Revisión del TI', 'fa-clipboard-list', 'bg-warning', 'Tu asesor/a envió observaciones a tu TI: corrígelas y solicita la segunda revisión'],
                    },
                    \App\Notifications\TitulacionFechaSustentacionSolicitada::class => [
                        'Fecha de sustentación', 'fa-calendar-check', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita asignación de fecha y hora de sustentación de Tesis',
                    ],
                    \App\Notifications\TitulacionFechaSustentacionAtendida::class => ($n->data['estado'] ?? '') === 'observada'
                        ? ['Fecha de sustentación', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud de fecha de sustentación fue observada: corrígela y envíala de nuevo']
                        : ['Fecha de sustentación', 'fa-calendar-check', 'bg-success', 'Se asignó fecha de sustentación'.(($n->data['fecha'] ?? null) ? ' para el '.\Carbon\Carbon::parse($n->data['fecha'])->format('d/m/Y') : '').(($n->data['hora'] ?? null) ? ' ('.$n->data['hora'].')' : '')],
                    \App\Notifications\TitulacionFechaExposicionSolicitada::class => [
                        'Fecha de exposición de TI', 'fa-calendar-check', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita asignación de fecha de exposición de su TI',
                    ],
                    \App\Notifications\TitulacionFechaExposicionAtendida::class => match ($n->data['estado'] ?? '') {
                        'observada' => ['Fecha de exposición de TI', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud de fecha de exposición fue observada: revísala y envíala de nuevo'],
                        default => ['Fecha de exposición de TI', 'fa-calendar-check', 'bg-success', 'Se asignó fecha de exposición de tu TI'.(! empty($n->data['fecha_exposicion']) ? ': '.\Carbon\Carbon::parse($n->data['fecha_exposicion'])->format('d/m/Y') : '')],
                    },
                    \App\Notifications\TitulacionRdTiSolicitada::class => [
                        'R.D. de aprobación de TI', 'fa-gavel', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita la R.D. de aprobación de su Trabajo de Investigación',
                    ],
                    \App\Notifications\TitulacionRevisionTesisSolicitada::class => [
                        'Revisión de Tesis', 'fa-user-check', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita revisión de Tesis por dictaminantes',
                    ],
                    \App\Notifications\TitulacionRevisionTesisAtendida::class => match ($n->data['estado'] ?? '') {
                        'observada' => ['Revisión de Tesis', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud de revisión de Tesis fue observada: revísala y envíala de nuevo'],
                        default => ['Revisión de Tesis', 'fa-user-check', ($n->data['resultado'] ?? '') === 'apto' ? 'bg-success' : 'bg-info', ($n->data['resultado'] ?? '') === 'apto' ? 'Tu Tesis fue calificada como Apta' : 'El Área de Investigación respondió tu revisión de Tesis'],
                    },
                    \App\Notifications\TitulacionRdTesisSolicitada::class => [
                        'R.D. de Sustentación de Tesis', 'fa-gavel', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita la R.D. de aprobación de sustentación de Tesis',
                    ],
                    \App\Notifications\TitulacionRdTesisAtendida::class => match ($n->data['estado'] ?? '') {
                        'observada' => ['R.D. de Sustentación de Tesis', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud de R.D. de sustentación de Tesis fue observada: revísala y envíala de nuevo'],
                        default => ['R.D. de Sustentación de Tesis', 'fa-gavel', 'bg-success', 'Tu solicitud de R.D. de sustentación de Tesis fue atendida'.(! empty($n->data['numero_rd']) ? ' (R.D. '.$n->data['numero_rd'].')' : '')],
                    },
                    \App\Notifications\TitulacionRdTiAtendida::class => match ($n->data['estado'] ?? '') {
                        'observada' => ['R.D. de aprobación de TI', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud de R.D. de aprobación de TI fue observada: revísala y envíala de nuevo'],
                        default => ['R.D. de aprobación de TI', 'fa-gavel', 'bg-success', 'Tu solicitud de R.D. de aprobación de TI fue atendida'.(! empty($n->data['numero_rd']) ? ' (R.D. '.$n->data['numero_rd'].')' : '')],
                    },
                    \App\Notifications\TitulacionRepositorioTiSolicitada::class => [
                        'Repositorio Institucional', 'fa-archive', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita el registro de su TI en el Repositorio Institucional Digital',
                    ],
                    \App\Notifications\TitulacionRepositorioTiAtendida::class => match ($n->data['estado'] ?? '') {
                        'observada' => ['Repositorio Institucional', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud de Repositorio Institucional fue observada: revísala y envíala de nuevo'],
                        default => ['Repositorio Institucional', 'fa-archive', 'bg-success', 'Tu Trabajo de Investigación fue registrado en el Repositorio Institucional'.(! empty($n->data['url_repositorio']) ? ' (URL Handle disponible)' : '')],
                    },
                    \App\Notifications\TitulacionPtiHabilitada::class => [
                        'Titulación', 'fa-user-check', 'bg-success',
                        'Secretaría te habilitó para solicitar la aprobación de tu PTI: ya puedes enviarla desde tu intranet',
                    ],
                    \App\Notifications\TitulacionPtiParaRd::class => [
                        'RD de PTI por emitir', 'fa-gavel', 'bg-warning',
                        'Se inició el proceso de '.($n->data['alumno_nombre'] ?? 'un estudiante').': emitir la RD de aprobación del PTI «'.($n->data['titulo'] ?? '').'»',
                    ],
                    \App\Notifications\TitulacionCartaSolicitada::class => [
                        'Carta de presentación', 'fa-envelope-open-text', 'bg-info',
                        ($n->data['alumno_nombre'] ?? 'Un estudiante').' la solicita para «'.($n->data['institucion'] ?? '').'»',
                    ],
                    \App\Notifications\TitulacionCartaAtendida::class => match ($n->data['estado'] ?? '') {
                        'emitida' => ['Carta de presentación', 'fa-check-circle', 'bg-success', 'Tu carta para «'.($n->data['institucion'] ?? '').'» fue aprobada'],
                        'enviada' => ['Carta de presentación', 'fa-inbox', 'bg-info', 'Secretaría recibió tu solicitud: te responderá en 3 días hábiles'],
                        default => ['Carta de presentación', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud fue observada: revísala y envíala de nuevo'],
                    },
                    \App\Notifications\TitulacionAmpliacionSolicitada::class => [
                        'Ampliación de PTI', 'fa-hourglass-half', 'bg-warning',
                        ($n->data['alumno_nombre'] ?? 'Un estudiante').' solicita prórroga de '.($n->data['meses'] ?? 6).' meses para «'.($n->data['titulo'] ?? '').'»',
                    ],
                    \App\Notifications\TitulacionAmpliacionAtendida::class => match ($n->data['estado'] ?? '') {
                        'atendida' => ['Ampliación de PTI', 'fa-check-circle', 'bg-success', 'Tu ampliación de PTI fue aprobada'.(! empty($n->data['numero_rd']) ? ' (R.D. '.$n->data['numero_rd'].')' : '')],
                        'observada' => ['Ampliación de PTI', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud fue observada: '.($n->data['observacion'] ?? 'revísala y envíala de nuevo')],
                        default => ['Ampliación de PTI', 'fa-info-circle', 'bg-info', 'Tu solicitud de ampliación de PTI fue actualizada'],
                    },
                    default => ['Notificación', 'fa-bell', 'bg-secondary', $n->data['alumno_nombre'] ?? ''],
                };
                [$notiLabel, $notiIcono, $notiColor, $notiTexto] = $notiTipo;
                $notiEsNoLeida = is_null($n->read_at);
                $grupoFecha = $n->created_at->isToday() ? 'Hoy' : ($n->created_at->isYesterday() ? 'Ayer' : 'Anteriores');
            @endphp
            @if ($grupoFecha !== $ultimoGrupo)
                <div class="pk-noti-grupo" data-noti-grupo>{{ $grupoFecha }}</div>
                @php $ultimoGrupo = $grupoFecha; @endphp
            @endif
            <a class="pk-noti-card {{ $notiEsNoLeida ? 'is-unread' : 'is-read' }}"
                href="{{ route('notificaciones.ir', $n->id) }}"
                data-noti-unread="{{ $notiEsNoLeida ? '1' : '0' }}"
                data-noti-text="{{ mb_strtolower($notiLabel.' '.$notiTexto) }}">
                <span class="pk-noti-ico {{ $notiTono($notiColor) }}">
                    <i class="fas {{ $notiIcono }}"></i>
                </span>
                <div class="pk-noti-content">
                    <div class="pk-noti-meta">
                        <span class="pk-noti-tag">{{ $notiLabel }}</span>
                        <span class="pk-noti-time">
                            {{ $n->created_at->diffForHumans() }}
                            @if ($notiEsNoLeida)<span class="pk-noti-dot" title="No leída"></span>@endif
                        </span>
                    </div>
                    <p class="pk-noti-msg">{{ $notiTexto ?: $notiLabel }}</p>
                </div>
            </a>
        @empty
            <div class="pk-noti-empty">
                <i class="far fa-bell-slash"></i>
                No tienes notificaciones por ahora.
            </div>
        @endforelse

        <div class="pk-noti-empty d-none" id="pkNotiEmptyFilter">
            <i class="fas fa-search"></i>
            Ninguna notificación coincide con ese filtro.
        </div>
        <a class="dropdown-item text-center small text-gray-500 font-weight-bold"
            href="{{ route('notificaciones.index') }}">Ver todas las notificaciones</a>
    </div>
</aside>

<script>
(function () {
    var trigger = document.getElementById('pkNotiTrigger');
    var drawer = document.getElementById('pkNotiDrawer');
    var backdrop = document.getElementById('pkNotiBackdrop');
    var closeBtn = document.getElementById('pkNotiClose');
    if (!trigger || !drawer || !backdrop) return;

    // Mover fuera de contenedores con overflow/z-index (topbar) para que cubra toda la pantalla.
    document.body.appendChild(backdrop);
    document.body.appendChild(drawer);

    function abrir(e) {
        if (e) e.preventDefault();
        backdrop.classList.add('is-open');
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        backdrop.setAttribute('aria-hidden', 'false');
    }
    function cerrar() {
        backdrop.classList.remove('is-open');
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        backdrop.setAttribute('aria-hidden', 'true');
    }

    trigger.addEventListener('click', abrir);
    backdrop.addEventListener('click', cerrar);
    if (closeBtn) closeBtn.addEventListener('click', cerrar);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) cerrar();
    });

    var tabActual = 'todas';
    var searchInput = document.getElementById('pkNotiSearch');
    var emptyFilter = document.getElementById('pkNotiEmptyFilter');
    var cards = Array.prototype.slice.call(drawer.querySelectorAll('.pk-noti-card'));
    var grupos = Array.prototype.slice.call(drawer.querySelectorAll('[data-noti-grupo]'));

    function aplicarFiltros() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var visibles = 0;
        cards.forEach(function (c) {
            var okTab = tabActual === 'todas' || c.dataset.notiUnread === '1';
            var okQ = !q || (c.dataset.notiText || '').indexOf(q) !== -1;
            var mostrar = okTab && okQ;
            c.style.display = mostrar ? 'flex' : 'none';
            if (mostrar) visibles++;
        });
        // Ocultar encabezados de fecha si todas sus tarjetas quedaron ocultas.
        grupos.forEach(function (g) {
            var el = g.nextElementSibling, tiene = false;
            while (el && !el.hasAttribute('data-noti-grupo')) {
                if (el.classList.contains('pk-noti-card') && el.style.display !== 'none') { tiene = true; break; }
                el = el.nextElementSibling;
            }
            g.style.display = tiene ? '' : 'none';
        });
        if (emptyFilter) emptyFilter.classList.toggle('d-none', visibles > 0 || cards.length === 0);
    }

    drawer.querySelectorAll('[data-noti-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            tabActual = btn.dataset.notiTab;
            drawer.querySelectorAll('[data-noti-tab]').forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            aplicarFiltros();
        });
    });
    if (searchInput) searchInput.addEventListener('input', aplicarFiltros);
})();
</script>
