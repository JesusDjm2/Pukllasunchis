class DocenteTutoriaItem {
  const DocenteTutoriaItem({
    required this.id,
    required this.alumnoNombre,
    this.ciclo,
    this.programa,
    this.urgencia,
    required this.motivo,
    required this.estado,
    this.fecha,
    this.notasAtencion,
  });

  factory DocenteTutoriaItem.fromJson(Map<String, dynamic> json) {
    return DocenteTutoriaItem(
      id: json['id'] as int? ?? 0,
      alumnoNombre: json['alumno_nombre'] as String? ?? 'Alumno',
      ciclo: json['ciclo'] as String?,
      programa: json['programa'] as String?,
      urgencia: json['urgencia'] as String?,
      motivo: json['motivo'] as String? ?? '',
      estado: json['estado'] as String? ?? 'pendiente',
      fecha: json['fecha'] as String?,
      notasAtencion: json['notas_atencion'] as String?,
    );
  }

  final String? notasAtencion;
  bool get atendida => estado == 'atendida';

  final int id;
  final String alumnoNombre;
  final String? ciclo;
  final String? programa;
  final String? urgencia;
  final String motivo;
  final String estado;
  final String? fecha;
}

class DocenteSugerenciaItem {
  const DocenteSugerenciaItem({
    required this.id,
    required this.alumnoNombre,
    this.ciclo,
    this.programa,
    required this.mensaje,
    required this.estado,
    this.fecha,
    this.notasAtencion,
  });

  factory DocenteSugerenciaItem.fromJson(Map<String, dynamic> json) {
    return DocenteSugerenciaItem(
      id: json['id'] as int? ?? 0,
      alumnoNombre: json['alumno_nombre'] as String? ?? 'Alumno',
      ciclo: json['ciclo'] as String?,
      programa: json['programa'] as String?,
      mensaje: json['mensaje'] as String? ?? '',
      estado: json['estado'] as String? ?? 'pendiente',
      fecha: json['fecha'] as String?,
      notasAtencion: json['notas_atencion'] as String?,
    );
  }

  final String? notasAtencion;
  bool get revisada => estado == 'revisada';

  final int id;
  final String alumnoNombre;
  final String? ciclo;
  final String? programa;
  final String mensaje;
  final String estado;
  final String? fecha;
}

class DocenteTutorDashboard {
  const DocenteTutorDashboard({
    this.ciclos = const [],
    this.ciclosDetalle = const [],
    this.tutorias = const [],
    this.sugerencias = const [],
  });

  factory DocenteTutorDashboard.fromJson(Map<String, dynamic> json) {
    final ciclosList = json['ciclos'] as List? ?? [];
    final tutoriasList = json['tutorias'] as List? ?? [];
    final sugerenciasList = json['sugerencias'] as List? ?? [];

    return DocenteTutorDashboard(
      ciclos: ciclosList
          .map((c) => (c as Map<String, dynamic>)['nombre'] as String? ?? '')
          .where((s) => s.isNotEmpty)
          .toList(),
      ciclosDetalle: ciclosList.map((c) => TutorCiclo.fromJson(c as Map<String, dynamic>)).toList(),
      tutorias: tutoriasList
          .map((t) => DocenteTutoriaItem.fromJson(t as Map<String, dynamic>))
          .toList(),
      sugerencias: sugerenciasList
          .map((s) => DocenteSugerenciaItem.fromJson(s as Map<String, dynamic>))
          .toList(),
    );
  }

  final List<String> ciclos;

  /// Sus ciclos con el resumen académico y los enlaces de los QR de tutoría y sugerencias.
  final List<TutorCiclo> ciclosDetalle;
  final List<DocenteTutoriaItem> tutorias;
  final List<DocenteSugerenciaItem> sugerencias;
}

/// Ciclo que tutorea (espejo de cada tarjeta de tutor/index en la web).
class TutorCiclo {
  const TutorCiclo({
    required this.id,
    required this.nombre,
    this.programa,
    this.alumnos = 0,
    this.enRiesgo = 0,
    this.desaprobados = 0,
    this.promedio,
    this.qrTutoria,
    this.qrSugerencia,
  });

  factory TutorCiclo.fromJson(Map<String, dynamic> json) {
    final r = json['resumen'] as Map<String, dynamic>? ?? const {};
    return TutorCiclo(
      id: json['id'] as int? ?? 0,
      nombre: json['nombre'] as String? ?? '',
      programa: json['programa'] as String?,
      alumnos: r['alumnos'] as int? ?? 0,
      enRiesgo: r['en_riesgo'] as int? ?? 0,
      desaprobados: r['desaprobados'] as int? ?? 0,
      promedio: (r['promedio'] as num?)?.toDouble(),
      qrTutoria: json['qr_tutoria'] as String?,
      qrSugerencia: json['qr_sugerencia'] as String?,
    );
  }

  final int id;
  final String nombre;
  final String? programa;
  final int alumnos;

  /// Alumnos que están desaprobando algún curso.
  final int enRiesgo;
  final int desaprobados;
  final double? promedio;

  /// Enlaces públicos que la web imprime como QR para que los alumnos pidan tutoría o dejen sugerencias.
  final String? qrTutoria;
  final String? qrSugerencia;

  String get titulo => nombre.toLowerCase().startsWith('ciclo') ? nombre : 'Ciclo $nombre';
}

/// Detalle de un ciclo: sus alumnos con contacto y seguimiento académico (tutor/ciclo en la web).
class TutorCicloDetalle {
  const TutorCicloDetalle({
    required this.id,
    required this.nombre,
    this.programa,
    this.periodo,
    this.alumnos = const [],
  });

  factory TutorCicloDetalle.fromJson(Map<String, dynamic> json) => TutorCicloDetalle(
        id: json['id'] as int? ?? 0,
        nombre: json['nombre'] as String? ?? '',
        programa: json['programa'] as String?,
        periodo: json['periodo'] as String?,
        alumnos: (json['alumnos'] as List? ?? const [])
            .map((a) => TutorAlumno.fromJson(a as Map<String, dynamic>))
            .toList(),
      );

  final int id;
  final String nombre;
  final String? programa;
  final String? periodo;
  final List<TutorAlumno> alumnos;

  String get titulo => nombre.toLowerCase().startsWith('ciclo') ? nombre : 'Ciclo $nombre';
}

class TutorAlumno {
  const TutorAlumno({
    required this.id,
    required this.clave,
    required this.nombre,
    this.foto,
    this.correo,
    this.telefono,
    this.egresado = false,
    this.promedio,
    this.desaprobados = const [],
    this.pendientes = 0,
  });

  factory TutorAlumno.fromJson(Map<String, dynamic> json) => TutorAlumno(
        id: json['id'] as int? ?? 0,
        clave: json['clave'] as String? ?? '',
        nombre: json['nombre'] as String? ?? '',
        foto: json['foto'] as String?,
        correo: json['correo'] as String?,
        telefono: json['telefono'] as String?,
        egresado: json['egresado'] as bool? ?? false,
        promedio: (json['promedio'] as num?)?.toDouble(),
        desaprobados: (json['desaprobados'] as List? ?? const [])
            .map((d) => d as Map<String, dynamic>)
            .map((d) => '${d['curso']} (${d['nota']} · ${d['de']})')
            .toList(),
        pendientes: (json['pendientes'] as List? ?? const []).length,
      );

  final int id;

  /// Clave con la que se lo elige como destinatario de un mensaje ("fid-12").
  final String clave;
  final String nombre;
  final String? foto;
  final String? correo;
  final String? telefono;
  final bool egresado;
  final double? promedio;

  /// Cursos que está desaprobando: "Curso (nota · Parcial 1)".
  final List<String> desaprobados;

  /// Cursos pendientes de ciclos anteriores.
  final int pendientes;

  bool get enRiesgo => desaprobados.isNotEmpty;
}

