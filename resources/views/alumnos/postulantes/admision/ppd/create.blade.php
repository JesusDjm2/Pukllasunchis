@include('alumnos.postulantes.admision.partials._form-periodo', [
    'modalidad' => 'PPD',
    'titulo' => 'Nuevo Proceso de Admisión PPD',
    'subtitulo' => 'Configura una nueva convocatoria para el programa de Profesionalización Docente.',
    'action' => route('admin.ppd.store'),
    'periodo' => null,
])
