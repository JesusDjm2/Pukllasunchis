/// Espejo de `GET /api/v1/ppd/calificaciones`: lo mismo que alumnos/ppd/calificaciones en la web (un bloque por
/// ciclo del programa; por curso, la nota de cada competencia = 40 % proceso + 60 % final, y la final).
class CalificacionesPpd {
  const CalificacionesPpd({
    required this.programa,
    required this.notaMinima,
    required this.resumen,
    this.ciclos = const [],
  });

  factory CalificacionesPpd.fromJson(Map<String, dynamic> json) => CalificacionesPpd(
        programa: json['programa'] as String? ?? 'Programa PPD',
        notaMinima: json['nota_minima'] as int? ?? 11,
        resumen: ResumenPpd.fromJson(json['resumen'] as Map<String, dynamic>? ?? const {}),
        ciclos: (json['ciclos'] as List? ?? const [])
            .map((e) => CicloPpd.fromJson(e as Map<String, dynamic>))
            .toList(),
      );

  final String programa;
  final int notaMinima;
  final ResumenPpd resumen;
  final List<CicloPpd> ciclos;
}

class ResumenPpd {
  const ResumenPpd({this.cursos = 0, this.conNota = 0, this.promedio, this.aprobados = 0, this.desaprobados = 0});

  factory ResumenPpd.fromJson(Map<String, dynamic> json) => ResumenPpd(
        cursos: json['cursos'] as int? ?? 0,
        conNota: json['con_nota'] as int? ?? 0,
        promedio: (json['promedio'] as num?)?.toDouble(),
        aprobados: json['aprobados'] as int? ?? 0,
        desaprobados: json['desaprobados'] as int? ?? 0,
      );

  final int cursos;
  final int conNota;
  final double? promedio;
  final int aprobados;
  final int desaprobados;
}

class CicloPpd {
  const CicloPpd({required this.id, required this.nombre, required this.esMiCiclo, this.cursos = const []});

  factory CicloPpd.fromJson(Map<String, dynamic> json) => CicloPpd(
        id: json['ciclo_id'] as int? ?? 0,
        nombre: json['ciclo_nombre'] as String? ?? '',
        esMiCiclo: json['es_mi_ciclo'] as bool? ?? false,
        cursos: (json['cursos'] as List? ?? const [])
            .map((e) => CursoPpdNota.fromJson(e as Map<String, dynamic>))
            .toList(),
      );

  final int id;
  final String nombre;
  final bool esMiCiclo;
  final List<CursoPpdNota> cursos;
}

class CursoPpdNota {
  const CursoPpdNota({
    required this.cursoId,
    required this.nombre,
    this.docentes = '',
    this.competencias = const [],
    this.nivelDesempeno,
    this.valoracion,
    this.notaFinal,
    this.observaciones,
  });

  factory CursoPpdNota.fromJson(Map<String, dynamic> json) => CursoPpdNota(
        cursoId: json['curso_id'] as int? ?? 0,
        nombre: json['curso_nombre'] as String? ?? '',
        docentes: json['docentes'] as String? ?? '',
        competencias: (json['competencias'] as List? ?? const [])
            .map((e) => CompetenciaPpdNota.fromJson(e as Map<String, dynamic>))
            .toList(),
        nivelDesempeno: (json['nivel_desempeno'] as num?)?.toDouble(),
        valoracion: (json['valoracion'] as num?)?.toDouble(),
        notaFinal: (json['nota_final'] as num?)?.toDouble(),
        observaciones: json['observaciones'] as String?,
      );

  final int cursoId;
  final String nombre;
  final String docentes;
  final List<CompetenciaPpdNota> competencias;

  /// Nivel de desempeño de 1 a 4.
  final double? nivelDesempeno;
  final double? valoracion;

  /// Calificación del sistema (vigesimal).
  final double? notaFinal;
  final String? observaciones;
}

class CompetenciaPpdNota {
  const CompetenciaPpdNota({required this.numero, this.proceso, this.finalNota, this.nota});

  factory CompetenciaPpdNota.fromJson(Map<String, dynamic> json) => CompetenciaPpdNota(
        numero: json['numero'] as int? ?? 0,
        proceso: (json['proceso'] as num?)?.toDouble(),
        finalNota: (json['final'] as num?)?.toDouble(),
        nota: (json['nota'] as num?)?.toDouble(),
      );

  final int numero;
  final double? proceso;
  final double? finalNota;
  final double? nota;
}

/// Espejo de `GET /api/v1/ppd/periodo-actual`: periodo PPD (anual, matrícula por semestre) y la matrícula del alumno.
class PeriodoPpd {
  const PeriodoPpd({required this.nombre, required this.formularioHabilitado, this.semestreMatricula, this.matricula});

  factory PeriodoPpd.fromJson(Map<String, dynamic> json) {
    final m = json['matricula'] as Map<String, dynamic>?;
    return PeriodoPpd(
      nombre: json['nombre'] as String? ?? '',
      formularioHabilitado: json['formulario_habilitado'] as bool? ?? false,
      semestreMatricula: json['semestre_matricula'] as int?,
      matricula: m != null
          ? MatriculaPpd(
              estado: m['estado'] as String? ?? '',
              semestre: m['semestre'] as String? ?? '',
              voucherVerificado: m['voucher_verificado'] as bool? ?? false,
            )
          : null,
    );
  }

  final String nombre;
  final bool formularioHabilitado;
  final int? semestreMatricula;
  final MatriculaPpd? matricula;
}

class MatriculaPpd {
  const MatriculaPpd({required this.estado, required this.semestre, required this.voucherVerificado});

  final String estado;
  final String semestre;
  final bool voucherVerificado;
}

/// Nota con el formato de la web: sin ceros sobrantes ("13", "12.5"); "—" si no hay.
String formatoNota(double? n) {
  if (n == null) return '—';
  return n == n.roundToDouble() ? n.toStringAsFixed(0) : n.toStringAsFixed(2).replaceFirst(RegExp(r'0+$'), '');
}
