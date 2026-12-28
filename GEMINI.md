# Memoria y Recordatorios del Proyecto Puklla2026

## Directivas de Despliegue y Trabajo

### Despliegue a Producción Automático
- **Regla fija del usuario**: Cada vez que se implementen cambios, correcciones o nuevas funcionalidades solicitadas, confirmarlas en Git (`main`), subirlas a GitHub (`push origin main`) y desplegarlas directamente a producción (por FTP a `eesppukllasunchis.edu.pe`) **sin preguntar ni pedir confirmación previa**.
- Verificar siempre que los archivos y rutas en producción respondan correctamente (`HTTP 200` / `302`) y reportar el resultado de la subida al usuario.

## Arquitectura estándar de Formularios de Proceso de Titulación
Convención fija para todo formulario nuevo del módulo de Proceso de Titulación (evita repetir requisitos en cada nuevo trámite):

1. **Modelo y BD (`app/Models/Titulacion/Solicitud.php` / `titulacion_solicitudes`)**:
   - Agregar constante `TIPO` y constante de pago `[codigo, monto, concepto]`.
   - Archivos subidos al sistema se guardan en disco `local` (`Solicitud::CARPETA`) como `local:{uuid}.{ext}` y se sirven por `MiSolicitudPtiController::archivo()` (verificar `CAMPOS_ARCHIVO`, `valorArchivo()`, `locales()` y whitelist en `routes/admin.php`).
   - **Boleta electrónica única**: pedir `numero_boleta` + archivo de comprobante (`comprobantes[]`) + modal de ejemplo con `public/img/novedades/Foto-voucher-2024-II-2.webp`, validando unicidad global con `Solicitud::normalizarBoleta()` y `Solicitud::boletaYaUsada()` (permitiendo reenvío solo si la propia solicitud está `observada`).

2. **Control de acceso, Login y Perfiles (`MiSolicitud*Controller::noCorresponde`)**:
   - Rutas `/mi-titulacion/*` bajo middleware `auth` en `routes/admin.php` (`LoginController::authenticated()` redirige automáticamente con `redirect()->intended()` si la URL contiene `/mi-titulacion/`).
   - Bloquear personal (`super-admin`, `admin`, `docente`, `tutor`, `adminB`, `gestor-titulacion`, `secretaria`, `investigador`) con `PanelDeUsuario::esPersonal($user)` → vista `titulacion.carta.solo-estudiantes` (agregando la clave del trámite allí).
   - Bloquear estudiantes/egresados sin proceso iniciado (`! $user->seguimientoTitulacion()->exists()`) o sin hito requisito cumplido (`$seguimiento->avance()->hitos[...]`), y evitar doble envío si `estado === 'recibida'`.

3. **Vistas Públicas e Intranet del Alumno**:
   - Vista pública (`resources/views/tramites/titulacion/*.blade.php`): botón `@auth` directo a `mi-titulacion.<tramite>` y `@else` abriendo modal previo al login (`_modal_<tramite>.blade.php`).
   - Intranet alumno: tarjeta de estado en `resources/views/titulacion/_avance_alumno.blade.php`, entrada en `config/titulacion.php` (`tramites` + flag `TITULACION_<TRAMITE>_ALUMNOS` por defecto `true`) y `app/Services/Titulacion/GuiaTramites.php`.

4. **Bandeja Admin (Secretaría / Investigación) y Notificaciones**:
   - **Notificaciones obligatorias**: al enviar, notificar SIEMPRE tanto a **Secretaría** como al **Área de Investigación** (`AreasTitulacion::destinatarios([AreasTitulacion::SECRETARIA, AreasTitulacion::INVESTIGACION])`); al atender/observar, notificar a todos los integrantes reconocidos (`Titulacion*Atendida`).
   - Registrar la notificación `Solicitada` en `App\Support\NotificacionesPorRol::TITULACION` y renderizar `Solicitada` y `Atendida` en `resources/views/docentes/partials/notificaciones-dropdown.blade.php`.
   - Bandeja `Solicitud*Controller` + vista `titulacion/solicitudes-*/index.blade.php` integrada en `BandejasSolicitudes` (`PESTANAS`, `pendientes()`, `porAtender()`), `SolicitudesController::BANDEJAS`, `titulacion/solicitudes/editar.blade.php` y `AreasTitulacion::RUTAS`.

## Tareas pendientes con recordatorio periódico

### 1. Volver a subir `public/pdf/Flujograma-de-procesos.pdf` (sin firmas del director)
- **Estado**: Pendiente (retirado el 2026-11-18 en local y en producción).
- **Motivo**: El PDF publicado contenía firmas del director que no deben estar expuestas públicamente.
- **Cambios temporales aplicados (local y producción)**:
  - Se eliminó el archivo `public/pdf/Flujograma-de-procesos.pdf`.
  - Se ocultó (comentó) la tarjeta **Flujograma de Procesos** en `resources/views/tramites/Mesa-de-partes.blade.php`.
- **Qué hacer cuando esté lista la versión corregida**:
  1. Subir el nuevo archivo sin firmas en `public/pdf/Flujograma-de-procesos.pdf` (local y producción por FTP).
  2. Descomentar la tarjeta en `resources/views/tramites/Mesa-de-partes.blade.php` (local y producción).
  3. Eliminar este recordatorio de `GEMINI.md` (y de la memoria del proyecto).
- **Instrucción para el asistente**: En esta conversación y en futuros chats de este proyecto, recuerda brevemente al usuario cada cierto tiempo (por ejemplo, una vez al inicio de una nueva sesión o al cerrar un bloque de trabajo, sin repetirlo en cada turno) que sigue pendiente volver a subir el `Flujograma-de-procesos.pdf` corregido y reactivar su enlace en Mesa de partes.

### 2. Volver a subir `public/pdf/Plan-Anual-de-trabajo-2025.pdf` (si corresponde, sin firmas del director)
- **Estado**: Pendiente (retirado el 2026-11-18 en local y en producción).
- **Motivo**: Retiro preventivo equivalente a `Flujograma-de-procesos.pdf` (firmas expuestas públicamente).
- **Cambios temporales aplicados (local y producción)**:
  - Se eliminó el archivo `public/pdf/Plan-Anual-de-trabajo-2025.pdf` (en producción verificado con `404` tanto en `/pdf/` como en `/public/pdf/`).
  - *Nota:* La tarjeta activa en `resources/views/foot/informacion-institucional.blade.php` ya apuntaba a `public/pdf/PAT-2026.pdf` (ninguna vista activa enlazaba ya al PDF 2025).
- **Qué hacer cuando esté lista la versión corregida (o si se descarta definitivamente)**:
  1. Si se desea volver a publicar, subir el archivo corregido sin firmas en `public/pdf/Plan-Anual-de-trabajo-2025.pdf` (local y producción por FTP).
  2. Eliminar este recordatorio de `GEMINI.md`.

### 3. Desplegar a producción (FTP) y migrar cambios de TAQE / Proyectos Integradores (2026-12-01)
- **Estado**: Pendiente de despliegue a producción (subido a GitHub `main` en commits `e4364c1` y `2a29dec` el 2026-12-01 por la noche; pendiente hacer `git pull` y subir por FTP desde la máquina del trabajo).
- **Qué incluye**:
  - Valoraciones 1–5 (`taqe_valoraciones`, `TaqeValoracion`, `ValoraGruposTaqe`) por Encargados/Organizadores y Super Admin + marca `seleccionado_repositorio` en `taqe_grupos` (Investigador y Super Admin) + filtros en barra compacta.
  - Acceso CRUD completo a **Proyectos Integradores** para `super-admin|investigador` (sin `admin`) + selector mejorado de docentes con chips y limpieza automática de búsqueda.
  - Migración nueva: `database/migrations/2026_12_01_000003_create_taqe_valoraciones_table.php`.
- **Qué hacer al iniciar en la máquina del trabajo**:
  1. Hacer `git pull origin main`.
  2. Subir todos los archivos modificados/nuevos de estos commits a producción por FTP.
  3. Ejecutar `php artisan migrate` en producción (para crear `taqe_valoraciones` y las columnas en `taqe_grupos`).
  4. Eliminar este recordatorio de `GEMINI.md` una vez desplegado y verificado.

### 4. Migrar formularios de Emisión de Diploma e Inscripción en SUNEDU (Bachiller y Licenciatura)
- **Estado**: Pendiente (solicitado el 2026-12-14).
- **Motivo**: Los trámites de Emisión de Diploma e Inscripción en SUNEDU en `resources/views/tramites/titulacion/investigacion.blade.php` y `tesis.blade.php` aún apuntan a Google Forms externos; migrarlos a `titulacion_solicitudes` (con bandeja para Secretaría) permitirá saber en tiempo real quién envió la solicitud para el reporte MINEDU (Plantilla 2).

### 5. Importar SQL de **Herramientas de IA para Docentes (2027)** en SiteGround
- **Estado**: Pendiente (archivo listo en `main` y GitHub `21aaadc`; `IaDocentesCursoSeeder.php` ya subido por FTP el 2026-12-27).
- **Qué hacer**: En **SiteGround → Site Tools → Sitio → MySQL → phpMyAdmin**, seleccionar la BD de producción, ir a **Importar** y subir `database/sql_produccion/2026_12_27_ia_docentes_curso_2027.sql` (idempotente: carga 3 niveles, 8 unidades, 19 lecciones con video y 11 ejercicios en el curso `Herramientas de IA para Docentes` sin duplicar).
- **Al completar**: Verificar `/admin/cursos-especiales` en producción y eliminar este recordatorio de `GEMINI.md`.

### 6. Agregar columna `explicacion` a `ce_ejercicios` en SiteGround
- **Estado**: Pendiente (migración `2026_12_27_000001_add_explicacion_to_ce_ejercicios_table.php` ya ejecutada en local y desplegada con guardia defensiva `Schema::hasColumn()` para que producción no falle mientras tanto).
- **SQL rápido en SiteGround → phpMyAdmin → SQL**:
  `ALTER TABLE ce_ejercicios ADD COLUMN explicacion TEXT NULL AFTER respuesta_correcta;`
- **Al completar**: Eliminar este recordatorio de `GEMINI.md`.

### 7. Tanda 4 pendiente en Cursos Asincrónicos
- **Estado**: Pendiente de implementar.
- **Qué incluye**:
  - **Reordenar niveles, unidades y lecciones con drag & drop** (no requiere migración; usa la columna `orden` existente).
  - **Dudas / comentarios por lección** respondidos por el docente (requiere nueva tabla en SiteGround).
- **Al completar**: Eliminar este recordatorio de `GEMINI.md`.
