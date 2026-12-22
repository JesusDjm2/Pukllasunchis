@include('alumnos.postulantes.admision.partials._form-periodo', [
    'modalidad' => 'FID',
    'titulo' => 'Nuevo Periodo de Admisión FID',
    'subtitulo' => 'Configura una nueva convocatoria para Formación Inicial Docente.',
    'action' => route('admin-fids.store'),
    'periodo' => null,
])
