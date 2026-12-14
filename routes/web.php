<?php

/* use App\Http\Controllers\Auth\RegisterController; */
use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\CursosEspeciales\CeAudioStreamController;
use App\Http\Controllers\EnlacesController;
use App\Http\Controllers\PpdController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

Route::get('/', function () {
    return view('welcome');
})->name('index');
Route::post('solicitar-informes', [App\Http\Controllers\InformesController::class, 'enviar'])
    ->name('informes.enviar')->middleware('throttle:5,1');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('nosotros', [EnlacesController::class, 'nosotros'])->name('nosotros');
//Programas
Route::get('programas/educacion-inicial', [EnlacesController::class, 'inicial'])->name('inicial');
Route::get('programas/educacion-primaria', [EnlacesController::class, 'primaria'])->name('primaria');
Route::get('programas/educacion-primaria-EIB', [EnlacesController::class, 'primariaEIB'])->name('primariaEIB');
Route::get('programas/formacion-continua', [EnlacesController::class, 'formacion'])->name('formacion');

Route::get('profesionalizacion-docente', [EnlacesController::class, 'profesionalizacion'])->name('profesionalizacion');

//Admisión
Route::get('admision/admision-ordinario', [EnlacesController::class, 'ordinario'])->name('ordinario');
Route::get('admision/admison-exoneracion', [EnlacesController::class, 'exoneracion'])->name('exoneracion');
Route::get('admision/traslado-externo', [EnlacesController::class, 'traslado'])->name('traslado');
Route::get('admision/resultados', [EnlacesController::class, 'resultados'])->name('resultados');

//Titulacion
Route::get('tramite-de-titulacion', [EnlacesController::class, 'tramiteTitulacion'])->name('tramiteTitulacion');
Route::get('plan-de-trabajo', [EnlacesController::class, 'plan'])->name('plan');
Route::get('titulacion/investigacion', [EnlacesController::class, 'tinvestigacion'])->name('tinvestigacion');
Route::get('titulacion/tesis', [EnlacesController::class, 'tesis'])->name('tesis');
Route::get('tramites-presenciales', [EnlacesController::class, 'tramites'])->name('tramites');

//Trámites
Route::get('tramites/matricula', [EnlacesController::class, 'matricula'])->name('matricula');
Route::get('tramites/traslado', [EnlacesController::class, 'Ttraslado'])->name('Ttraslado');
Route::get('tramites/licencia', [EnlacesController::class, 'licencia'])->name('licencia');
Route::get('tramites/mesa-de-partes', [EnlacesController::class, 'partes'])->name('partes');
Route::get('tramites/pagos-extraordinarios', [EnlacesController::class, 'extraordinarios'])->name('extraordinarios');

//Líneas
Route::get('lineas/tutoria', [EnlacesController::class, 'tutoria'])->name('tutoria');
Route::get('lineas/bienestar', [EnlacesController::class, 'bienestar'])->name('bienestar');
Route::get('lineas/area-de-investigacion', [EnlacesController::class, 'investigacion'])->name('investigacion');
Route::get('lineas/practica-pre-profesional', [EnlacesController::class, 'preProfesional'])->name('preProfesional');
Route::get('lineas/subvenciones-y-becas', [EnlacesController::class, 'subvenciones'])->name('subvenciones');

//Información
Route::get('informacion/novedades', [EnlacesController::class, 'novedades'])->name('novedades');
Route::get('informacion/articulos', [EnlacesController::class, 'articulos'])->name('articulos');
Route::get('informacion/proyectos-académicos', [EnlacesController::class, 'proyectos'])->name('proyectos');
Route::get('informacion/innovaciones', [EnlacesController::class, 'innovaciones'])->name('innovaciones');
Route::get('informacion/bolsa-de-trabajo', [EnlacesController::class, 'bolsa'])->name('bolsa');

//Foot
Route::get('informacion-institucional', [EnlacesController::class, 'informacion'])->name('informacion');
Route::get('informacion-institucional/plana-docente', [EnlacesController::class, 'planaDocente'])->name('planaDocente');
Route::get('politica-de-privacidad', [EnlacesController::class, 'politica'])->name('politica');
Route::get('terminos-y-condiciones', [EnlacesController::class, 'terminos'])->name('terminos');

//bolsa de trabajo sin base de datos
Route::get('informacion/convocatorias', [EnlacesController::class, 'conv'])->name('conv');
Route::get('informacion/convocatorias-2', [EnlacesController::class, 'conv2'])->name('conv2');
Route::get('informacion/convocatorias-2', [EnlacesController::class, 'conv2'])->name('conv2');

//Formatos de TI y Tesis
Route::get('/alumnos/formatos', [AlumnoController::class, 'formatos'])->name('alumno.formatos');
Route::get('/alumnos/comunicados', [EnlacesController::class, 'alumnoComunicados'])
    ->middleware('auth')
    ->name('alumno.comunicados');
Route::get('/Formatos-de-TI-y-Tesis', [PpdController::class, 'formatos'])->name('ppd.formatos');

//Videos
Route::get('La-pulga-aventura', [EnlacesController::class, 'video1'])->name('video1');
Route::get('luis-pescetti-el-nino-canibal', [EnlacesController::class, 'video2'])->name('video2');
Route::get('El-negrito-aquel', [EnlacesController::class, 'video3'])->name('video3');
Route::get('La-flor-de-la-canela', [EnlacesController::class, 'video4'])->name('video4');

//360
Route::get('Tour-360', [EnlacesController::class, 'tour'])->name('tour');

/* Route::get('/clear-cache', function () {
    $exitCode = Artisan::call('cache:clear');
    $exitCode = Artisan::call('config:cache');
    $exitCode = Artisan::call('config:clear');
    $exitCode = Artisan::call('view:clear');

    if (function_exists('opcache_reset')) {
        opcache_reset();
    }

    return 'DONE';
}); */

Route::get('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/'); // Redirige al inicio
})->name('logout');

Route::get('/test-419', function () {
    throw new HttpException(419, 'Página expirada');
});

// Proxy de audio para Google Drive (requiere sesión activa)
Route::get('/ce/audio/{fileId}', [CeAudioStreamController::class, 'stream'])
    ->middleware('auth')
    ->name('ce.audio.stream');

// Formulario público de incidencias (sin login)
Route::get('/incidencias', [App\Http\Controllers\IncidenciaController::class, 'publicCreate'])->name('incidencias.public.create');
Route::post('/incidencias', [App\Http\Controllers\IncidenciaController::class, 'publicStore'])->name('incidencias.public.store');

// Formulario público del Libro de Reclamaciones (sin login)
Route::get('/libro-de-reclamaciones', [App\Http\Controllers\ReclamoController::class, 'publicCreate'])->name('reclamos.public.create');
Route::post('/libro-de-reclamaciones', [App\Http\Controllers\ReclamoController::class, 'publicStore'])
    ->middleware('throttle:3,60')
    ->name('reclamos.public.store');

// Formulario público de solicitud de tutoría individual — acceso vía QR.
// Requiere identificarse como alumno (login inline, sin salir de la vista).
Route::get('/solicitud-tutoria', [App\Http\Controllers\TutoriaController::class, 'publicCreate'])->name('tutorias.public.create');
Route::post('/solicitud-tutoria', [App\Http\Controllers\TutoriaController::class, 'publicStore'])
    ->middleware('throttle:5,60')
    ->name('tutorias.public.store');

// Formulario público del buzón de sugerencias — acceso vía QR.
// Anónima: sin login. No anónima: requiere login inline (identifica al alumno).
Route::get('/buzon-sugerencias', [App\Http\Controllers\SugerenciaController::class, 'publicCreate'])->name('sugerencias.public.create');
Route::post('/buzon-sugerencias', [App\Http\Controllers\SugerenciaController::class, 'publicStore'])
    ->middleware('throttle:5,60')
    ->name('sugerencias.public.store');

// Login inline (AJAX) para los formularios públicos de arriba — no navega fuera de la vista.
Route::post('/alumno-login-inline', [App\Http\Controllers\AlumnoAuthController::class, 'loginInline'])
    ->middleware('throttle:10,1')
    ->name('alumno.login.inline');

// ══════════════════════════════════════════════════════════════════
// SEGUIMIENTO DE EGRESADOS (Sistema Sostenible EESP Pukllasunchis - Fase 1C)
// ══════════════════════════════════════════════════════════════════

// 1. Encuesta de seguimiento SIN iniciar sesión: DNI → verificación de egresado → las mismas preguntas del perfil.
//    Las respuestas quedan «por verificar» (EncuestaPublicaController).
Route::prefix('egresados/encuesta')->name('seguimiento.encuesta')->group(function () {
    Route::get('/', [App\Http\Controllers\EncuestaPublicaController::class, 'mostrar'])->middleware('throttle:60,1');
    Route::post('/verificar', [App\Http\Controllers\EncuestaPublicaController::class, 'verificar'])->middleware('throttle:10,1')->name('.verificar');
    Route::post('/enviar', [App\Http\Controllers\EncuestaPublicaController::class, 'guardar'])->middleware('throttle:10,1')->name('.guardar');
    Route::post('/salir', [App\Http\Controllers\EncuestaPublicaController::class, 'salir'])->name('.salir');
    Route::get('/divisiones', [App\Http\Controllers\EncuestaPublicaController::class, 'divisiones'])->middleware('throttle:120,1')->name('.divisiones');
    Route::get('/lugares', [App\Http\Controllers\EncuestaPublicaController::class, 'lugares'])->middleware('throttle:60,1')->name('.lugares');
});

// Enlaces de la campaña antigua (WhatsApp): llevan a la encuesta nueva; el enlace personal evita pedir el DNI.
Route::prefix('seguimiento-egresados')->group(function () {
    Route::get('/campana-publica', [App\Http\Controllers\EncuestaPublicaController::class, 'enlace'])
        ->middleware('throttle:60,1')->name('seguimiento-egresados.campana-publica');
    Route::get('/campana/{token}', [App\Http\Controllers\EncuestaPublicaController::class, 'enlace'])
        ->middleware('throttle:60,1')->name('seguimiento-egresados.campana-token');
});

// 2. Ruta híbrida de actualización (Autenticada con control de roles o pública con token/cuarentena)
Route::post('/seguimiento-egresados/actualizar', [App\Http\Controllers\SeguimientoEgresadoController::class, 'guardarActualizacion'])
    ->middleware('throttle:30,1')
    ->name('seguimiento-egresados.actualizar');

// 3. Rutas de intranet protegidas por autenticación obligatoria y control estricto de roles
Route::middleware(['auth'])->prefix('seguimiento-egresados')->group(function () {
    // Vista principal con control de alcances (egresado solo ve su ficha, encuestador sus asignados, admin todo)
    Route::get('/', [App\Http\Controllers\SeguimientoEgresadoController::class, 'index'])
        ->name('seguimiento-egresados.index');
    Route::get('/padron', [App\Http\Controllers\SeguimientoEgresadoController::class, 'index'])
        ->name('seguimiento.index');

    // Laboratorio de Inteligencia Institucional y Observatorio Territorial (Fase 2A)
    Route::get('/laboratorio', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'index'])
        ->name('seguimiento.laboratorio');
    Route::post('/analitica', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'analiticaAjax'])
        ->name('seguimiento.analitica');
    Route::get('/analitica/exportar', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'exportar'])
        ->name('seguimiento.analitica.exportar');
    Route::get('/analitica/exportar-cohortes', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'exportarInformeCohortes'])
        ->name('seguimiento.analitica.exportar-cohortes');

    // Alias compatibles para seguimiento-egresados.*
    Route::get('/laboratorio-alias', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'index'])
        ->name('seguimiento-egresados.laboratorio');
    Route::post('/analitica-alias', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'analiticaAjax'])
        ->name('seguimiento-egresados.analitica');
    Route::get('/analitica/exportar-alias', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'exportar'])
        ->name('seguimiento-egresados.analitica.exportar');
    Route::get('/analitica/exportar-cohortes-alias', [App\Http\Controllers\SeguimientoLaboratorioController::class, 'exportarInformeCohortes'])
        ->name('seguimiento-egresados.analitica.exportar-cohortes');

    // Episodios laborales (consulta y cierre con verificación en servidor de propiedad o asignación)
    Route::get('/episodios/{userId}', [App\Http\Controllers\SeguimientoEgresadoController::class, 'obtenerEpisodios'])
        ->name('seguimiento-egresados.episodios');
    Route::post('/episodios/{id}/cerrar', [App\Http\Controllers\SeguimientoEgresadoController::class, 'cerrarEpisodio'])
        ->name('seguimiento-egresados.episodios.cerrar');

    // Gestión de contactos, llamadas e invitaciones seguras WhatsApp
    Route::post('/llamada', [App\Http\Controllers\SeguimientoEgresadoController::class, 'guardarLlamada'])
        ->name('seguimiento-egresados.llamada');
    Route::post('/auditar-contacto', [App\Http\Controllers\SeguimientoEgresadoController::class, 'auditarContacto'])
        ->name('seguimiento-egresados.auditar-contacto');
    Route::get('/enlace-whatsapp', [App\Http\Controllers\SeguimientoEgresadoController::class, 'generarEnlaceWhatsapp'])
        ->name('seguimiento-egresados.enlace-whatsapp');

    // Coordinación y Administración: Grupos de entrevistadores y Casos institucionales de acompañamiento
    Route::post('/accion', [App\Http\Controllers\SeguimientoEgresadoController::class, 'guardarAccion'])
        ->name('seguimiento-egresados.accion');
    Route::post('/avanzar-accion/{id}', [App\Http\Controllers\SeguimientoEgresadoController::class, 'avanzarAccion'])
        ->name('seguimiento-egresados.avanzar-accion');
    Route::post('/grupos', [App\Http\Controllers\SeguimientoEgresadoController::class, 'guardarGrupo'])
        ->name('seguimiento-egresados.grupos.guardar');
    Route::delete('/grupos/{id}', [App\Http\Controllers\SeguimientoEgresadoController::class, 'eliminarGrupo'])
        ->name('seguimiento-egresados.grupos.eliminar');

    // Campañas, en el orden en que las trabaja Coordinación (CampanasSeguimientoController):
    // lista por periodo → 1 datos y público → 2 formulario (seguimiento.formulario) → 3 asignar → 4 avance → 5 resultados.
    Route::get('/campanas', [App\Http\Controllers\CampanasSeguimientoController::class, 'index'])->name('seguimiento.campanas.index');
    Route::post('/campanas', [App\Http\Controllers\CampanasSeguimientoController::class, 'guardar'])->middleware('throttle:30,1')->name('seguimiento.campanas.guardar');
    Route::get('/campanas/{campana}/datos', [App\Http\Controllers\CampanasSeguimientoController::class, 'datos'])->whereNumber('campana')->name('seguimiento.campanas.datos');
    Route::put('/campanas/{campana}', [App\Http\Controllers\CampanasSeguimientoController::class, 'actualizar'])->whereNumber('campana')->name('seguimiento.campanas.actualizar');
    Route::get('/campanas/{campana}/asignar', [App\Http\Controllers\CampanasSeguimientoController::class, 'asignar'])->whereNumber('campana')->name('seguimiento.campanas.asignar');
    Route::post('/campanas/{campana}/asignar', [App\Http\Controllers\CampanasSeguimientoController::class, 'asignarGuardar'])->whereNumber('campana')->middleware('throttle:60,1')->name('seguimiento.campanas.asignar.guardar');
    Route::get('/campanas/{campana}/avance', [App\Http\Controllers\CampanasSeguimientoController::class, 'avance'])->whereNumber('campana')->name('seguimiento.campanas.avance');
    Route::post('/campanas/{campana}/avisar', [App\Http\Controllers\CampanasSeguimientoController::class, 'avisar'])->whereNumber('campana')->middleware('throttle:10,1')->name('seguimiento.campanas.avisar');
    Route::get('/campanas/{campana}/exportar', [App\Http\Controllers\CampanasSeguimientoController::class, 'exportar'])->whereNumber('campana')->middleware('throttle:10,1')->name('seguimiento.campanas.exportar');
    Route::get('/campanas/{campana}/resultados', [App\Http\Controllers\CampanasSeguimientoController::class, 'resultados'])->whereNumber('campana')->name('seguimiento.campanas.resultados');
    // Docente: «No se pudo contactar» (o quitar esa marca) sobre una asignación propia.
    Route::post('/asignaciones/{asignacion}/no-contacto', [App\Http\Controllers\CampanasSeguimientoController::class, 'noContacto'])->whereNumber('asignacion')->middleware('throttle:60,1')->name('seguimiento.asignaciones.no-contacto');

    // Pantallas anteriores de gestión y monitoreo: llevan a las nuevas.
    Route::get('/campanas/gestion', fn () => redirect()->route('seguimiento.campanas.index'))->name('seguimiento.campanas.gestion');
    Route::get('/campanas/gestion-alias', fn () => redirect()->route('seguimiento.campanas.index'))->name('seguimiento-egresados.campanas.gestion');

    Route::post('/campanas/distribuir/preview', [App\Http\Controllers\SeguimientoCampanaController::class, 'previewDistribucion'])
        ->name('seguimiento.campanas.distribuir.preview');
    Route::post('/campanas/distribuir', [App\Http\Controllers\SeguimientoCampanaController::class, 'ejecutarDistribucion'])
        ->name('seguimiento.campanas.distribuir');

    Route::post('/campanas/asignar-seleccionados/preview', [App\Http\Controllers\SeguimientoCampanaController::class, 'previewAsignarSeleccionados'])
        ->name('seguimiento.campanas.asignar-seleccionados.preview');
    Route::post('/campanas/asignar-seleccionados', [App\Http\Controllers\SeguimientoCampanaController::class, 'ejecutarAsignarSeleccionados'])
        ->name('seguimiento.campanas.asignar-seleccionados');

    Route::get('/campanas/{campanaId}/monitoreo', fn ($campanaId) => redirect()->route('seguimiento.campanas.avance', (int) $campanaId))
        ->whereNumber('campanaId')->name('seguimiento.campanas.monitoreo');
    Route::get('/campanas/{campanaId}/monitoreo-alias', fn ($campanaId) => redirect()->route('seguimiento.campanas.avance', (int) $campanaId))
        ->whereNumber('campanaId')->name('seguimiento-egresados.campanas.monitoreo');

    Route::post('/campanas/reasignar', [App\Http\Controllers\SeguimientoCampanaController::class, 'reasignar'])
        ->name('seguimiento.campanas.reasignar');

    Route::get('/campanas/{campanaId}/territorio', [App\Http\Controllers\SeguimientoCampanaController::class, 'territorio'])
        ->name('seguimiento.campanas.territorio');
    Route::get('/campanas/{campanaId}/territorio-alias', [App\Http\Controllers\SeguimientoCampanaController::class, 'territorio'])
        ->name('seguimiento-egresados.campanas.territorio');

    // Docente: «Mis egresados» (llenar el formulario de cada uno o registrar que no se pudo contactar).
    Route::get('/mis-asignaciones', [App\Http\Controllers\CampanasSeguimientoController::class, 'misEgresados'])
        ->name('seguimiento-egresados.mis-asignaciones');
    Route::get('/mis-asignaciones-alias', [App\Http\Controllers\CampanasSeguimientoController::class, 'misEgresados'])
        ->name('seguimiento.docente.mis-asignaciones');

    // Datos reunidos fuera del sistema (Excel): importar con vista previa, y Servicio al Perú (Coordinación).
    Route::get('/importar', [App\Http\Controllers\SeguimientoHistoricosController::class, 'index'])->name('seguimiento.historicos');
    Route::post('/importar/previa', [App\Http\Controllers\SeguimientoHistoricosController::class, 'previsualizar'])->middleware('throttle:20,1')->name('seguimiento.historicos.previa');
    Route::post('/importar/aplicar', [App\Http\Controllers\SeguimientoHistoricosController::class, 'aplicar'])->middleware('throttle:10,1')->name('seguimiento.historicos.aplicar');
    Route::post('/importar/cancelar', [App\Http\Controllers\SeguimientoHistoricosController::class, 'cancelar'])->name('seguimiento.historicos.cancelar');
    Route::get('/servicio-peru', [App\Http\Controllers\SeguimientoHistoricosController::class, 'servicioPeru'])->name('seguimiento.servicio-peru');
    Route::put('/servicio-peru/{registro}', [App\Http\Controllers\SeguimientoHistoricosController::class, 'servicioPeruGuardar'])
        ->whereNumber('registro')->middleware('throttle:60,1')->name('seguimiento.servicio-peru.guardar');

    // Bandeja de respuestas de la encuesta (Coordinación): por verificar (sin sesión) y registradas en perfiles.
    Route::get('/respuestas', [App\Http\Controllers\SeguimientoRespuestasController::class, 'index'])->name('seguimiento.respuestas');
    Route::post('/respuestas/{respuesta}/validar', [App\Http\Controllers\SeguimientoRespuestasController::class, 'validar'])
        ->whereNumber('respuesta')->middleware('throttle:60,1')->name('seguimiento.respuestas.validar');
    Route::post('/respuestas/{respuesta}/descartar', [App\Http\Controllers\SeguimientoRespuestasController::class, 'descartar'])
        ->whereNumber('respuesta')->middleware('throttle:60,1')->name('seguimiento.respuestas.descartar');
});

/*
|--------------------------------------------------------------------------
| Ayllu Puklla — Un espacio para aprender y construir comunidad (MVP Fase 1)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/inicio', [App\Http\Controllers\Ayllu\AylluController::class, 'inicio'])
        ->name('ayllu.inicio');
    Route::get('/ayllu', function () {
        return redirect()->route('ayllu.inicio');
    })->name('ayllu.redirect');

    // Publicaciones comunitarias, reacciones y moderación (Plano 1)
    Route::post('/ayllu/publicaciones', [App\Http\Controllers\Ayllu\AylluController::class, 'storePublicacion'])
        ->name('ayllu.publicaciones.store');
    Route::match(['put', 'patch'], '/ayllu/publicaciones/{publicacion}', [App\Http\Controllers\Ayllu\AylluController::class, 'updatePublicacion'])
        ->name('ayllu.publicaciones.update');
    Route::post('/ayllu/publicaciones/{publicacion}/comentar', [App\Http\Controllers\Ayllu\AylluController::class, 'storeComentario'])
        ->name('ayllu.publicaciones.comentar');
    Route::post('/ayllu/publicaciones/{publicacion}/reaccionar', [App\Http\Controllers\Ayllu\AylluController::class, 'toggleReaccion'])
        ->name('ayllu.publicaciones.reaccionar');
    Route::post('/ayllu/publicaciones/{publicacion}/destacar', [App\Http\Controllers\Ayllu\AylluController::class, 'toggleDestacar'])
        ->name('ayllu.publicaciones.destacar');
    Route::delete('/ayllu/publicaciones/{publicacion}', [App\Http\Controllers\Ayllu\AylluController::class, 'eliminarPublicacion'])
        ->name('ayllu.publicaciones.eliminar');

    // Comunidades de Curso, Sílabo Vivo y Evaluación Formativa (Plano 2)
    Route::get('/ayllu/cursos/{curso}', [App\Http\Controllers\Ayllu\AylluController::class, 'cursoComunidad'])
        ->name('ayllu.cursos.show');
    Route::post('/ayllu/cursos/{curso}/entregas', [App\Http\Controllers\Ayllu\AylluController::class, 'storeEntregaFormativa'])
        ->name('ayllu.cursos.entregas.store');
    Route::post('/ayllu/entregas/{entrega}/retroalimentar', [App\Http\Controllers\Ayllu\AylluController::class, 'storeRetroalimentacion'])
        ->name('ayllu.entregas.retroalimentar');
    Route::post('/ayllu/entregas/{entrega}/portafolio', [App\Http\Controllers\Ayllu\AylluController::class, 'togglePortafolio'])
        ->name('ayllu.entregas.portafolio');

    // Mesa Docente de Proyectos Integradores Anuales + Portafolio Docente EIB
    Route::get('/ayllu/proyecto-integrador', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'index'])
        ->name('ayllu.proyecto');
    Route::get('/ayllu/proyecto-integrador/aportes/{aporte}', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'showAporte'])
        ->name('ayllu.pi.aportes.show');
    Route::match(['put', 'patch'], '/ayllu/proyecto-integrador/aportes/{aporte}', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'actualizarAporteOperativo'])
        ->name('ayllu.pi.aportes.update');
    Route::post('/ayllu/proyecto-integrador/aportes/{aporte}/versiones', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'storeEvidenciaVersion'])
        ->name('ayllu.pi.versiones.store');
    Route::post('/ayllu/proyecto-integrador/versiones/{version}/revisar', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'revisarOIntegrarVersion'])
        ->name('ayllu.pi.versiones.revisar');
    Route::get('/ayllu/proyecto-integrador/versiones/{version}/archivo', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'descargarArchivoEvidencia'])
        ->name('ayllu.pi.versiones.archivo');
    Route::post('/ayllu/proyecto-integrador/versiones/{version}/restriccion', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'actualizarRestriccionEvidencia'])
        ->name('ayllu.pi.versiones.restriccion');
    Route::post('/ayllu/proyecto-integrador/articulaciones', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'storeArticulacion'])
        ->name('ayllu.pi.articulaciones.store');
    Route::post('/ayllu/proyecto-integrador/bitacora', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'storeBitacora'])
        ->name('ayllu.pi.bitacora.store');
    Route::post('/ayllu/proyecto-integrador/sintesis', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'solicitarSintesisComunitaria'])
        ->name('ayllu.pi.sintesis.store');
    Route::post('/ayllu/proyecto-integrador/sintesis/{sintesis}/revisar', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'revisarSintesisComunitaria'])
        ->name('ayllu.pi.sintesis.revisar');
    Route::post('/ayllu/proyecto-integrador/coordinacion/importar', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'ejecutarImportacionWeb'])
        ->name('ayllu.pi.coordinacion.importar');
    Route::post('/ayllu/proyecto-integrador/coordinacion/adoptar-version', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'adoptarVersionDefinicion'])
        ->name('ayllu.pi.coordinacion.adoptar');
    Route::post('/ayllu/proyecto-integrador/ejecuciones/{ejecucion}/hitos', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'guardarFechasHitosOperativos'])
        ->name('ayllu.pi.ejecuciones.hitos');
    Route::post('/ayllu/proyecto-integrador/coordinacion/asignaciones', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'asignarDocenteMesa'])
        ->name('ayllu.pi.asignaciones.store');
    Route::post('/ayllu/proyecto-integrador/coordinacion/asignaciones/{asignacion}/revocar', [App\Http\Controllers\Ayllu\AylluMesaProyectoController::class, 'revocarAsignacionMesa'])
        ->name('ayllu.pi.asignaciones.revocar');

    // Comunidades y Grupos Interculturales (Ayllus)
    Route::get('/ayllu/grupos', [App\Http\Controllers\Ayllu\AylluController::class, 'grupos'])
        ->name('ayllu.grupos');
    Route::post('/ayllu/grupos', [App\Http\Controllers\Ayllu\AylluController::class, 'storeGrupo'])
        ->name('ayllu.grupos.store');
    Route::post('/ayllu/grupos/{grupo}/miembro', [App\Http\Controllers\Ayllu\AylluController::class, 'toggleMiembroGrupo'])
        ->name('ayllu.grupos.miembro');

    // Calendario Vivo y Chat Académico (Rimanakuy)
    Route::get('/ayllu/calendario', [App\Http\Controllers\Ayllu\AylluController::class, 'calendario'])
        ->name('ayllu.calendario');
    Route::post('/ayllu/calendario', [App\Http\Controllers\Ayllu\AylluController::class, 'storeEventoCalendario'])
        ->name('ayllu.calendario.store');
    Route::get('/ayllu/chat', [App\Http\Controllers\Ayllu\AylluController::class, 'chat'])
        ->name('ayllu.chat');
    Route::post('/ayllu/chat', [App\Http\Controllers\Ayllu\AylluController::class, 'storeMensajeChat'])
        ->name('ayllu.chat.store');

    // Mi Espacio Privado (Plano 3: Notas Oficiales, Asistencia, Matrícula y Trámites)
    Route::get('/ayllu/mi-espacio-privado', [App\Http\Controllers\Ayllu\AylluController::class, 'miEspacioPrivado'])
        ->name('ayllu.privado');

    // Perfil Intercultural y Portafolio EIB
    Route::get('/ayllu/perfil/{usuario?}', [App\Http\Controllers\Ayllu\AylluController::class, 'perfil'])
        ->name('ayllu.perfil');
    Route::post('/ayllu/perfil', [App\Http\Controllers\Ayllu\AylluController::class, 'actualizarPerfil'])
        ->name('ayllu.perfil.update');
});

if (app()->isLocal()) {
    Route::prefix('auditoria')->group(function () {
        Route::get('/login/{perfil}', function (string $perfil) {
            $emails = [
                'superadmin' => 'auditor.superadmin@puklla.test',
                'empleabilidad' => 'auditor.coordinacion@puklla.test',
                'docente-seguimiento' => 'auditor.docente.seguimiento@puklla.test',
                'docente-regular' => 'auditor.docente.regular@puklla.test',
                'coordinacion' => 'auditor.coordinacion@puklla.test',
                'direccion' => 'auditor.direccion@puklla.test',
                'egresada' => 'auditor.egresada@puklla.test',
            ];

            $email = $emails[$perfil] ?? null;
            if (!$email) {
                return redirect()->route('login')->withErrors(['email' => "Perfil de auditoría '{$perfil}' no reconocido."]);
            }

            $user = \App\Models\User::where('email', $email)->first();
            if (!$user) {
                \Illuminate\Support\Facades\Artisan::call('puklla:auditoria-perfiles');
                $user = \App\Models\User::where('email', $email)->first();
            }

            if ($user) {
                \Illuminate\Support\Facades\Auth::login($user);
                request()->session()->regenerate();

                if ($user->hasRole('super-admin')) {
                    return redirect()->route('admin')->with('userData', $user);
                } elseif ($user->hasRole('seguimiento-egresados')) {
                    return redirect()->route('seguimiento-egresados.index');
                } elseif ($user->hasRole('admin')) {
                    return redirect()->route('admin')->with('userData', $user);
                } elseif ($user->hasRole('docente') && $user->docente) {
                    return redirect()->route('vistaDocente', ['docente' => $user->docente->id]);
                } elseif ($user->condicion === 'Egresado') {
                    return redirect()->route('egresado.intranet');
                }
                return redirect('/home');
            }

            return redirect()->route('login')->withErrors(['email' => "No se pudo iniciar sesión como {$email}"]);
        })->name('auditoria.login.perfil');

        Route::get('/logout', function () {
            \Illuminate\Support\Facades\Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect()->route('login')->with('success', 'Sesión de auditoría cerrada correctamente.');
        })->name('auditoria.logout');
    });

    Route::get('/dev/login-docente', function () {
        $docente = \App\Models\Docente::first();
        if ($docente && $docente->user) {
            \Illuminate\Support\Facades\Auth::login($docente->user);
            return redirect()->route('vistaDocente', ['docente' => $docente->id]);
        }
        return response('No se encontró docente en la base de datos.', 404);
    })->name('dev.login-docente');

    // Accesos directos de prueba interactiva exclusivamente en entorno local para Ayllu Puklla
    Route::get('/dev/ayllu/{rol}', function (string $rol) {
        abort_unless(app()->environment('local'), 404);

        $user = null;
        if ($rol === 'alumno-fid') {
            $alumno = \App\Models\Alumno::whereHas('user')->whereHas('cursos')->first()
                ?? \App\Models\Alumno::whereHas('user')->first();
            $user = $alumno?->user;
        } elseif ($rol === 'alumno-ppd') {
            $ppd = \App\Models\ppd::whereHas('user')->first();
            $user = $ppd?->user;
        } elseif ($rol === 'docente') {
            $docente = \App\Models\Docente::whereHas('user')->whereHas('cursos')->first()
                ?? \App\Models\Docente::whereHas('user')->first();
            $user = $docente?->user;
        } elseif ($rol === 'coordinacion') {
            $user = \App\Models\User::role(['super-admin', 'admin'])->first();
        }

        if (!$user) {
            return response("No se encontró usuario local para el perfil '{$rol}'.", 404);
        }

        \Illuminate\Support\Facades\Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('ayllu.inicio')
            ->with('success', 'Sesión interactiva iniciada como: ' . $user->name . ' (' . strtoupper($rol) . ')');
    })->name('dev.ayllu.login');
}



// Enlace común para Piloto de la Red de Egresados (PUKLLA-BETA-PILOTO)
Route::get('/seguimiento/piloto/{codigo}', [App\Http\Controllers\PerfilEgresadoController::class, 'piloto'])
    ->name('seguimiento.piloto');
Route::get('/seguimiento-egresados/piloto/{codigo}', [App\Http\Controllers\PerfilEgresadoController::class, 'piloto'])
    ->name('seguimiento-egresados.piloto');

// Mi espacio del egresado: identidad siempre tomada de la sesión, nunca del payload.
Route::middleware(['auth'])->prefix('seguimiento-egresados')->group(function () {
    Route::get('/mi-espacio', [App\Http\Controllers\PerfilEgresadoController::class, 'index'])->name('seguimiento.mi-espacio');
    Route::post('/mi-espacio', [App\Http\Controllers\PerfilEgresadoController::class, 'guardar'])->middleware('throttle:30,1')->name('seguimiento.mi-espacio.guardar');
    Route::post('/mi-espacio/confirmar-sin-cambios', [App\Http\Controllers\PerfilEgresadoController::class, 'confirmarSinCambios'])->middleware('throttle:30,1')->name('seguimiento.mi-espacio.confirmar-sin-cambios');
    Route::post('/mi-espacio/borrador', [App\Http\Controllers\PerfilEgresadoController::class, 'borrador'])->middleware('throttle:30,1')->name('seguimiento.mi-espacio.borrador');
    Route::get('/divisiones-territoriales', [App\Http\Controllers\PerfilEgresadoController::class, 'divisiones'])->name('seguimiento.divisiones');
    Route::get('/lugares', [App\Http\Controllers\PerfilEgresadoController::class, 'lugares'])->name('seguimiento.lugares');
    Route::get('/observatorio-conectado', [App\Http\Controllers\PerfilEgresadoController::class, 'observatorio'])->name('seguimiento.observatorio-conectado');
    Route::get('/observatorio-conectado/datos', [App\Http\Controllers\PerfilEgresadoController::class, 'datosObservatorio'])->name('seguimiento.observatorio-conectado.datos');
});

Route::middleware('auth')->prefix('seguimiento-egresados/panel')->group(function () {
    Route::get('/coordinacion', [App\Http\Controllers\SeguimientoPanelController::class,'coordinacion'])->name('seguimiento.panel.coordinacion');
    // Formulario de seguimiento (plantilla base y copia por campaña): lo ven Coordinación y admin; lo editan Coordinación y super-admin.
    Route::get('/formulario', [App\Http\Controllers\SeguimientoFormularioController::class, 'editar'])->name('seguimiento.formulario');
    Route::post('/formulario', [App\Http\Controllers\SeguimientoFormularioController::class, 'guardar'])->middleware('throttle:30,1')->name('seguimiento.formulario.guardar');
    Route::get('/formulario/vista-previa', [App\Http\Controllers\SeguimientoFormularioController::class, 'vistaPrevia'])->name('seguimiento.formulario.vista-previa');
    Route::post('/formulario/copiar', [App\Http\Controllers\SeguimientoFormularioController::class, 'copiar'])->middleware('throttle:30,1')->name('seguimiento.formulario.copiar');
    Route::post('/campanas', [App\Http\Controllers\SeguimientoPanelController::class,'crearCampana'])->name('seguimiento.panel.campana');
    Route::post('/casos/{caso}', [App\Http\Controllers\SeguimientoPanelController::class,'gestionarCaso'])->name('seguimiento.panel.caso');
    Route::post('/campanas/{campana}/cerrar', [App\Http\Controllers\SeguimientoPanelController::class,'cerrarCampana'])->name('seguimiento.panel.cerrar');
    Route::get('/informes/{corte}', [App\Http\Controllers\SeguimientoPanelController::class,'informe'])->name('seguimiento.panel.informe');
    Route::get('/entrevista/{egresado}', [App\Http\Controllers\PerfilEgresadoController::class,'entrevista'])->name('seguimiento.panel.entrevista');
    Route::post('/entrevista/{egresado}', [App\Http\Controllers\PerfilEgresadoController::class,'guardarEntrevista'])->name('seguimiento.panel.entrevista.guardar');
    Route::get('/conciliacion-historica', [App\Http\Controllers\SeguimientoPanelController::class,'conciliacionHistorica'])->name('seguimiento.panel.conciliacion');
    Route::post('/conciliacion-historica/{registro}/resolver', [App\Http\Controllers\SeguimientoPanelController::class,'resolverConciliacionHistorica'])->whereNumber('registro')->name('seguimiento.panel.conciliacion.resolver');
    Route::get('/antecedentes/{egresado}', [App\Http\Controllers\SeguimientoPanelController::class,'antecedentesEgresado'])->whereNumber('egresado')->name('seguimiento.panel.antecedentes');
});

Route::middleware('auth')->prefix('red-puklla')->name('red.')->group(function () {
    Route::get('/', [App\Http\Controllers\RedPukllaController::class,'inicio'])->name('inicio');
    Route::get('/comunidad', [App\Http\Controllers\RedPukllaController::class,'inicio'])->name('comunidad');
    Route::post('/publicaciones', [App\Http\Controllers\RedPukllaController::class,'publicar'])->middleware('throttle:20,1')->name('publicar');
    Route::get('/publicaciones/{id}', [App\Http\Controllers\RedPukllaController::class,'publicacion'])->whereNumber('id')->name('publicacion');
    Route::post('/publicaciones/{id}/editar', [App\Http\Controllers\RedPukllaController::class,'editarPublicacion'])->whereNumber('id')->middleware('throttle:20,1')->name('publicacion.editar');
    Route::post('/publicaciones/{id}/comentar', [App\Http\Controllers\RedPukllaController::class,'comentar'])->whereNumber('id')->middleware('throttle:20,1')->name('comentar');
    Route::post('/publicaciones/{id}/participar', [App\Http\Controllers\RedPukllaController::class,'accion'])->whereNumber('id')->middleware('throttle:20,1')->name('accion');
    Route::post('/publicaciones/{id}/difundir', [App\Http\Controllers\RedPukllaController::class,'difundir'])->whereNumber('id')->middleware('throttle:20,1')->name('difundir');
    Route::get('/ayllus', [App\Http\Controllers\RedPukllaController::class,'grupos'])->name('grupos');
    Route::post('/ayllus', [App\Http\Controllers\RedPukllaController::class,'crearGrupo'])->middleware('throttle:20,1')->name('grupos.crear');
    Route::get('/ayllus/{id}', [App\Http\Controllers\RedPukllaController::class,'grupo'])->whereNumber('id')->name('grupo');
    Route::post('/ayllus/{id}/miembros', [App\Http\Controllers\RedPukllaController::class,'membresia'])->whereNumber('id')->middleware('throttle:20,1')->name('membresia');
    Route::post('/ayllus/{id}/chat', [App\Http\Controllers\RedPukllaController::class,'mensaje'])->whereNumber('id')->middleware('throttle:20,1')->name('mensaje');
    Route::post('/ayllus/{id}/encuentros', [App\Http\Controllers\RedPukllaController::class,'evento'])->whereNumber('id')->middleware('throttle:20,1')->name('evento');
    Route::get('/oportunidades', [App\Http\Controllers\RedPukllaController::class,'oportunidades'])->name('oportunidades');
    Route::post('/oportunidades', [App\Http\Controllers\RedPukllaController::class,'crearOportunidad'])->middleware('throttle:20,1')->name('oportunidades.crear');
    Route::get('/oportunidades/{id}', [App\Http\Controllers\RedPukllaController::class,'oportunidad'])->whereNumber('id')->name('oportunidad');
    Route::post('/oportunidades/{id}/editar', [App\Http\Controllers\RedPukllaController::class,'editarOportunidad'])->whereNumber('id')->middleware('throttle:20,1')->name('oportunidad.editar');
    Route::post('/guardados', [App\Http\Controllers\RedPukllaController::class,'guardar'])->middleware('throttle:20,1')->name('guardar');
    Route::get('/mi-espacio', [App\Http\Controllers\RedPukllaController::class,'espacio'])->name('espacio');
    Route::post('/avisos', [App\Http\Controllers\RedPukllaController::class,'avisos'])->middleware('throttle:20,1')->name('avisos');
    Route::post('/avisos/{id}/leer', [App\Http\Controllers\RedPukllaController::class,'leerAviso'])->whereUuid('id')->middleware('throttle:20,1')->name('avisos.leer');
    Route::get('/moderacion', [App\Http\Controllers\RedPukllaController::class,'moderacion'])->name('moderacion');
    Route::post('/moderacion', [App\Http\Controllers\RedPukllaController::class,'moderar'])->middleware('throttle:20,1')->name('moderar');
});

// ── Vistas previas para capturas de la Guía del Estudiante ───────────────
Route::get('/guia-preview/{modo}', function ($modo) {
    $alumno = App\Models\Alumno::find(361);
    if (! $alumno) {
        $alumno = App\Models\Alumno::where('ciclo_id', 2)->first();
    }
    if ($alumno && $alumno->user) {
        auth()->login($alumno->user);
    }
    $periodoActual = App\Models\PeriodoActual::where('actual', true)->first();
    return view('alumnos.taqe.guia_preview', compact('alumno', 'periodoActual', 'modo'));
})->name('guia.preview');



