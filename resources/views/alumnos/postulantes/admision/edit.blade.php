@include('alumnos.postulantes.admision.partials._form-periodo', [
    'modalidad' => 'FID',
    'titulo' => 'Editar Periodo de Admisión FID',
    'subtitulo' => 'Actualiza el nombre, las fechas de inscripción, BECA 18 o el estado de esta convocatoria FID.',
    'action' => route('admin-fids.update', $adminFid),
    'periodo' => $adminFid,
])
