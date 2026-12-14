@php
    $notiUser = auth()->user();
    // Cuentas de área (p. ej. Secretaría, que además tiene rol admin): solo los avisos de su área.
    $notiFiltro = fn ($q) => \App\Support\NotificacionesPorRol::filtrar($q, $notiUser);
    $notiNoLeidasTotal = $notiUser ? $notiFiltro($notiUser->unreadNotifications())->count() : 0;

    $notiNoLeidas = $notiUser ? $notiFiltro($notiUser->unreadNotifications())->latest()->limit(30)->get() : collect();
    $cupoLeidas = max(0, 5 - $notiNoLeidas->count());
    $notiLeidasRecientes = $cupoLeidas > 0 && $notiUser
        ? $notiFiltro($notiUser->readNotifications())->latest()->limit($cupoLeidas)->get()
        : collect();
    $notiRecientes = $notiNoLeidas->concat($notiLeidasRecientes);
@endphp
<style>
    .noti-item {
        border-left: 3px solid transparent;
        transition: background-color .15s ease;
    }

    .noti-item.is-unread {
        background-color: rgba(78, 115, 223, .12);
        border-left-color: #4e73df;
    }

    .noti-item:not(.is-unread) {
        opacity: .7;
    }
 
    .noti-item:not(.is-unread):hover {
        opacity: 1;
    }

    .noti-texto.is-unread-text {
        font-weight: 700;
    }

    .noti-dot {
        width: .5rem;
        height: .5rem;
        border-radius: 50%;
        background: #e74a3b;
        display: inline-block;
        margin-left: .4rem;
        flex-shrink: 0;
    }

    /* Alto fijo para ~5 notificaciones con scroll propio para el resto —
       antes la lista crecía sin límite (hasta 8 ítems) y podía salirse de
       la pantalla sin forma de ver lo que quedaba más abajo. */
    .noti-scroll {
        max-height: 340px;
        overflow-y: auto;
    }

    .noti-scroll::-webkit-scrollbar {
        width: .4rem;
    }

    .noti-scroll::-webkit-scrollbar-thumb {
        background-color: rgba(0, 0, 0, .18);
        border-radius: 10px;
    }
</style>
<li class="nav-item dropdown no-arrow mx-1">
    <a class="nav-link dropdown-toggle" href="#" id="notificacionesDropdown" role="button"
        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Notificaciones">
        <i class="fas fa-bell fa-fw"></i>
        @if ($notiNoLeidasTotal > 0)
            <span class="badge badge-danger badge-counter">{{ $notiNoLeidasTotal > 9 ? '9+' : $notiNoLeidasTotal }}</span>
        @endif
    </a>
    <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
        aria-labelledby="notificacionesDropdown">
        <h6 class="dropdown-header d-flex justify-content-between align-items-center">
            Notificaciones
            @if ($notiNoLeidasTotal > 0)
                <form action="{{ route('notificaciones.marcarTodasLeidas') }}" method="POST" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm p-0" style="font-size:.72rem;">
                        Marcar todas leídas
                    </button>
                </form>
            @endif
        </h6>
        <div class="noti-scroll">
        @forelse ($notiRecientes as $n)
            @php
                $notiTipo = match ($n->type) {
                    \App\Notifications\RedPukllaAviso::class => ['Red Puklla de Egresados','fa-people-carry','bg-primary',$n->data['mensaje']??'Tienes un aviso de tu comunidad.'],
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
                        "Invitación de Investigaciones", 'fa-flask', 'bg-info',
                        'Te sumaron al grupo "'.($n->data['grupo_nombre'] ?? '').'" — '.($n->data['curso_nombre'] ?? ''),
                    ],
                    \App\Notifications\TaqeMiembroSalio::class => [
                        "Grupo de Investigaciones", 'fa-user-minus', 'bg-secondary',
                        ($n->data['alumno_nombre'] ?? 'Un integrante').' salió de "'.($n->data['grupo_nombre'] ?? '').'"'
                            .(($n->data['nuevo_organizador'] ?? false) ? ' — ahora eres el organizador' : ''),
                    ],
                    \App\Notifications\TaqeMiembroAcepto::class => [
                        "Grupo de Investigaciones", 'fa-user-plus', 'bg-success',
                        ($n->data['alumno_nombre'] ?? 'Un compañero').' se unió a "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeIntegranteRetirado::class => [
                        "Grupo de Investigaciones", 'fa-user-times', 'bg-danger',
                        'El organizador te retiró del grupo "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeOrganizadorCambiado::class => [
                        "Grupo de Investigaciones", 'fa-crown', 'bg-warning',
                        'Ahora eres el organizador del grupo "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeSolicitudAyudaCreada::class => [
                        "Solicitud de ayuda de Investigaciones", 'fa-life-ring', 'bg-warning',
                        ($n->data['alumno_nombre'] ?? 'Un alumno').' pidió ayuda ('.($n->data['motivo'] ?? '').') — "'.($n->data['grupo_nombre'] ?? '').'"',
                    ],
                    \App\Notifications\TaqeSolicitudAtendida::class => [
                        "Solicitud atendida", 'fa-check-circle', 'bg-primary',
                        'Tu solicitud sobre "'.($n->data['grupo_nombre'] ?? '').'" ('.($n->data['motivo'] ?? '').') ya fue atendida',
                    ],
                    \App\Notifications\TaqeGrupoEliminado::class => [
                        "Grupo de Investigaciones", 'fa-trash-alt', 'bg-danger',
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
                    \App\Notifications\TitulacionOriginalidadAtendida::class => match (true) {
                        ($n->data['estado'] ?? '') === 'observada' => ['Revisión de originalidad', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud fue observada: revísala y envíala de nuevo'],
                        (bool) ($n->data['apto'] ?? false) => ['Revisión de originalidad', 'fa-check-circle', 'bg-success', 'Tu reporte Turnitin está listo: '.($n->data['similitud'] ?? '').' % de similitud (apto)'],
                        default => ['Revisión de originalidad', 'fa-times-circle', 'bg-danger', 'Tu reporte Turnitin está listo: '.($n->data['similitud'] ?? '').' % de similitud (supera el máximo: corrige y solicita otra revisión)'],
                    },
                    \App\Notifications\TitulacionRevisionTiSolicitada::class => [
                        'Revisión del TI', 'fa-user-check', 'bg-primary',
                        ($n->data['alumno_nombre'] ?? 'Un tesista').' solicita la '.mb_strtolower(($n->data['revision'] ?? '') ?: 'revisión').' de su TI por el asesor/a',
                    ],
                    \App\Notifications\TitulacionRevisionTiAtendida::class => match (true) {
                        ($n->data['estado'] ?? '') === 'observada' => ['Revisión del TI', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud fue observada: revísala y envíala de nuevo'],
                        ($n->data['resultado'] ?? '') === 'apto' => ['Revisión del TI', 'fa-check-circle', 'bg-success', 'Tu Informe de TI apto está listo: ya puedes solicitar la fecha de exposición'],
                        default => ['Revisión del TI', 'fa-clipboard-list', 'bg-warning', 'Tu asesor/a envió observaciones a tu TI: corrígelas y solicita la segunda revisión'],
                    },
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
                        'Carta de aceptación', 'fa-envelope-open-text', 'bg-info',
                        ($n->data['alumno_nombre'] ?? 'Un estudiante').' la solicita para «'.($n->data['institucion'] ?? '').'»',
                    ],
                    \App\Notifications\TitulacionCartaAtendida::class => match ($n->data['estado'] ?? '') {
                        'emitida' => ['Carta de aceptación', 'fa-check-circle', 'bg-success', 'Tu carta para «'.($n->data['institucion'] ?? '').'» fue aprobada'],
                        'enviada' => ['Carta de aceptación', 'fa-inbox', 'bg-info', 'Secretaría recibió tu solicitud: te responderá en 3 días hábiles'],
                        default => ['Carta de aceptación', 'fa-exclamation-circle', 'bg-warning', 'Tu solicitud fue observada: revísala y envíala de nuevo'],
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
                    \App\Notifications\SeguimientoCampanaAviso::class => [
                        'Seguimiento de egresados', 'fa-clipboard-check', 'bg-warning',
                        (($n->data['tipo'] ?? '') === 'recordatorio' ? 'Recordatorio: aún' : 'Tienes').' pendiente el formulario «'.($n->data['campana'] ?? '').'»'.(! empty($n->data['fecha_fin']) ? ' (hasta el '.\Carbon\Carbon::parse($n->data['fecha_fin'])->format('d/m').')' : ''),
                    ],
                    default => ['Notificación', 'fa-bell', 'bg-secondary', $n->data['alumno_nombre'] ?? ''],
                };
                [$notiLabel, $notiIcono, $notiColor, $notiTexto] = $notiTipo;
                $notiEsNoLeida = is_null($n->read_at);
            @endphp
            <a class="dropdown-item d-flex align-items-center noti-item {{ $notiEsNoLeida ? 'is-unread' : '' }}"
                href="{{ route('notificaciones.ir', $n->id) }}">
                <div class="mr-3">
                    <div class="icon-circle {{ $notiColor }}">
                        <i class="fas {{ $notiIcono }} text-white"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="small text-gray-500">{{ $n->created_at->diffForHumans() }}</div>
                    <span class="noti-texto {{ $notiEsNoLeida ? 'is-unread-text' : '' }}">
                        {{ $notiLabel }}{{ $notiTexto ? ' — '.$notiTexto : '' }}
                    </span>
                </div>
                @if ($notiEsNoLeida)
                    <span class="noti-dot" title="No leída"></span>
                @endif
            </a>
        @empty
            <div class="dropdown-item text-center text-muted small py-3">Sin notificaciones</div>
        @endforelse
        </div>
    </div>
</li>
