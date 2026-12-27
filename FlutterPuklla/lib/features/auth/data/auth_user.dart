/// Espejo de la respuesta de `GET /api/v1/me`.
class AuthUser {
  const AuthUser({
    required this.id,
    required this.name,
    required this.apellidos,
    required this.email,
    this.foto,
    required this.roles,
    this.beca = false,
    this.exoneradoPago = false,
    this.condicion,
    this.esEgresado = false,
    required this.alumnoId,
    this.ppdId,
    required this.docenteId,
    this.perfilEstudiante,
  });

  factory AuthUser.fromJson(Map<String, dynamic> json) {
    final perfil = json['perfil_estudiante'] as Map<String, dynamic>?;
    return AuthUser(
      id: json['id'] as int,
      name: json['name'] as String,
      apellidos: json['apellidos'] as String?,
      email: json['email'] as String,
      foto: json['foto'] as String?,
      roles: List<String>.from(json['roles'] as List? ?? const []),
      beca: json['beca'] as bool? ?? false,
      exoneradoPago: json['exonerado_pago'] as bool? ?? false,
      condicion: json['condicion'] as String?,
      esEgresado: json['es_egresado'] as bool? ?? false,
      alumnoId: json['alumno_id'] as int?,
      ppdId: json['ppd_id'] as int?,
      docenteId: json['docente_id'] as int?,
      perfilEstudiante: perfil != null ? PerfilEstudiante.fromJson(perfil) : null,
    );
  }

  final int id;
  final String name;
  final String? apellidos;
  final String email;
  final String? foto;
  final List<String> roles;
  final bool beca;
  final bool exoneradoPago;

  bool get esExoneradoBeca => beca || exoneradoPago;

  /// `condicion` del usuario en la web (Regular, Egresado…).
  final String? condicion;

  /// Egresado: la web le da su propia intranet (titulación, bolsa, comunicados),
  /// sin matrícula, cursos del periodo, tutoría ni investigaciones.
  final bool esEgresado;

  /// Ficha FID (`alumnos`) o PPD (`ppds`).
  final int? alumnoId;
  final int? ppdId;
  final int? docenteId;

  /// Tipo de estudiante con el que se arman el dashboard y el menú; null para el personal.
  final PerfilEstudiante? perfilEstudiante;

  bool get isAlumno =>
      alumnoId != null || ppdId != null || roles.contains('alumno') || roles.contains('alumnoB') || perfilEstudiante != null;
  bool get isDocente => docenteId != null || roles.contains('docente');
  bool get isTutor => roles.contains('tutor');
  bool get isDocenteOTutor => isDocente || isTutor;

  /// Profesionalización Docente (activo o egresado).
  bool get esPpd => perfilEstudiante?.esPpd ?? (ppdId != null || roles.contains('alumnoB'));
}

/// Tipo de estudiante que calcula la API con las mismas reglas que la web (`PerfilEstudiante`).
enum TipoPanel {
  /// FID de los ciclos I–VIII: sin titulación.
  fid,

  /// FID desde el Ciclo IX, habilitado por Secretaría o con proceso iniciado.
  fidTitulacion,

  /// Profesionalización Docente: puede titularse desde el Ciclo I.
  ppd,
  egresadoFid,
  egresadoPpd;

  static TipoPanel? deApi(String? valor) => switch (valor) {
        'fid' => TipoPanel.fid,
        'fid_titulacion' => TipoPanel.fidTitulacion,
        'ppd' => TipoPanel.ppd,
        'egresado_fid' => TipoPanel.egresadoFid,
        'egresado_ppd' => TipoPanel.egresadoPpd,
        _ => null,
      };
}

class PerfilEstudiante {
  const PerfilEstudiante({
    required this.tipo,
    required this.modalidad,
    required this.esEgresado,
    this.cicloNombre,
    this.cicloOrden,
    this.programa,
    required this.titulacionDisponible,
    required this.tieneProceso,
    required this.habilitadoPorSecretaria,
    this.avisoTitulacion,
  });

  factory PerfilEstudiante.fromJson(Map<String, dynamic> json) {
    final ciclo = json['ciclo'] as Map<String, dynamic>?;
    final tit = json['titulacion'] as Map<String, dynamic>? ?? const {};
    return PerfilEstudiante(
      tipo: TipoPanel.deApi(json['tipo_panel'] as String?) ?? TipoPanel.fid,
      modalidad: json['modalidad'] as String? ?? 'FID',
      esEgresado: json['es_egresado'] as bool? ?? false,
      cicloNombre: ciclo?['nombre'] as String?,
      cicloOrden: ciclo?['orden'] as int?,
      programa: json['programa'] as String?,
      titulacionDisponible: tit['disponible'] as bool? ?? false,
      tieneProceso: tit['tiene_proceso'] as bool? ?? false,
      habilitadoPorSecretaria: tit['habilitado_por_secretaria'] as bool? ?? false,
      avisoTitulacion: tit['aviso'] as String?,
    );
  }

  final TipoPanel tipo;

  /// FID | PPD
  final String modalidad;
  final bool esEgresado;
  final String? cicloNombre;

  /// 1..10; null si no tiene ciclo o es de una promoción de egresados.
  final int? cicloOrden;
  final String? programa;
  final bool titulacionDisponible;
  final bool tieneProceso;
  final bool habilitadoPorSecretaria;

  /// Por qué todavía no ve la titulación (FID antes del Ciclo IX).
  final String? avisoTitulacion;

  bool get esPpd => modalidad == 'PPD';

  /// Rótulo corto del tipo para la cabecera del dashboard.
  String get etiqueta => switch (tipo) {
        TipoPanel.fid || TipoPanel.fidTitulacion => 'ESTUDIANTE FID',
        TipoPanel.ppd => 'PROFESIONALIZACIÓN DOCENTE',
        TipoPanel.egresadoFid => 'EGRESADO(A) FID',
        TipoPanel.egresadoPpd => 'EGRESADO(A) PPD',
      };
}
