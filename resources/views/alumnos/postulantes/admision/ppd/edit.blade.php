@include('alumnos.postulantes.admision.partials._form-periodo', [
    'modalidad' => 'PPD',
    'titulo' => 'Editar Proceso de Admisión PPD',
    'subtitulo' => 'Actualiza el nombre, las fechas de inscripción o el estado de esta convocatoria PPD.',
    'action' => route('admin.ppd.update', $admin_ppd),
    'periodo' => $admin_ppd,
])
