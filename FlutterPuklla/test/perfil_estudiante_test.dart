import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:flutter_puklla/features/auth/data/auth_user.dart';
import 'package:flutter_puklla/features/ppd/data/ppd_data.dart';
import 'package:flutter_puklla/features/titulacion/application/titulacion_providers.dart';
import 'package:flutter_puklla/features/titulacion/data/solicitud_formulario.dart';
import 'package:flutter_puklla/features/titulacion/data/titulacion_data.dart';
import 'package:flutter_puklla/features/titulacion/presentation/solicitud_titulacion_screen.dart';

Map<String, dynamic> _me(Map<String, dynamic>? perfil, {List<String> roles = const ['alumno'], int? ppdId}) => {
      'id': 1,
      'name': 'Ana',
      'apellidos': 'Quispe',
      'email': 'ana@pukllavirtual.edu.pe',
      'roles': roles,
      'alumno_id': ppdId == null ? 3 : null,
      'ppd_id': ppdId,
      'docente_id': null,
      'perfil_estudiante': perfil,
    };

Map<String, dynamic> _perfil(String tipo, {String modalidad = 'FID', String? aviso}) => {
      'tipo_panel': tipo,
      'modalidad': modalidad,
      'es_egresado': tipo.startsWith('egresado'),
      'ciclo': {'id': 4, 'nombre': 'III', 'orden': 3},
      'programa': 'Educación Inicial',
      'titulacion': {'disponible': aviso == null, 'tiene_proceso': false, 'habilitado_por_secretaria': false, 'aviso': aviso},
    };

void main() {
  group('tipo de estudiante (perfil_estudiante de /me)', () {
    test('FID antes del Ciclo IX: sin titulación, con el aviso de desde cuándo', () {
      final u = AuthUser.fromJson(_me(_perfil('fid', aviso: 'Podrás iniciar tu proceso de titulación desde el Ciclo IX.')));

      expect(u.perfilEstudiante!.tipo, TipoPanel.fid);
      expect(u.perfilEstudiante!.titulacionDisponible, isFalse);
      expect(u.perfilEstudiante!.avisoTitulacion, contains('Ciclo IX'));
      expect(u.esPpd, isFalse);
    });

    test('PPD se reconoce por la modalidad y cuenta como alumno', () {
      final u = AuthUser.fromJson(_me(_perfil('ppd', modalidad: 'PPD'), roles: ['alumnoB'], ppdId: 7));

      expect(u.perfilEstudiante!.tipo, TipoPanel.ppd);
      expect(u.esPpd, isTrue);
      expect(u.isAlumno, isTrue);
      expect(u.perfilEstudiante!.etiqueta, 'PROFESIONALIZACIÓN DOCENTE');
    });

    test('egresado PPD y el personal sin perfil de estudiante', () {
      expect(AuthUser.fromJson(_me(_perfil('egresado_ppd', modalidad: 'PPD'))).perfilEstudiante!.tipo, TipoPanel.egresadoPpd);
      expect(AuthUser.fromJson(_me(null, roles: ['docente'])).perfilEstudiante, isNull);
    });
  });

  test('calificaciones PPD por ciclo y el formato de las notas', () {
    final c = CalificacionesPpd.fromJson({
      'programa': 'PPD Inicial',
      'nota_minima': 11,
      'resumen': {'cursos': 2, 'con_nota': 1, 'promedio': 14, 'aprobados': 1, 'desaprobados': 0},
      'ciclos': [
        {
          'ciclo_id': 1,
          'ciclo_nombre': 'Ciclo I',
          'es_mi_ciclo': true,
          'cursos': [
            {
              'curso_id': 9,
              'curso_nombre': 'Investigación',
              'competencias': [
                {'numero': 1, 'proceso': 10, 'final': 15, 'nota': 13},
              ],
              'nota_final': 14,
            },
          ],
        },
      ],
    });

    expect(c.ciclos.single.esMiCiclo, isTrue);
    expect(c.ciclos.single.cursos.single.competencias.single.nota, 13);
    expect(formatoNota(14), '14');
    expect(formatoNota(12.5), '12.5');
    expect(formatoNota(null), '—');
  });

  test('PTI vencido: trámite detenido, reinicio y ampliación sin botón', () {
    final t = TitulacionData.fromJson({
      'disponible': true,
      'tiene_proceso': true,
      'vigencia_pti': {'vence_el': '2025-01-31', 'vencido': true, 'debe_reiniciar': true, 'puede_ampliar': false, 'limite_ampliacion': '2025-02-02'},
      'solicitud_pti': {'mensaje': 'Tu PTI venció', 'boton': 'Iniciar nuevamente el proceso', 'url': 'https://x', 'formulario_app': 'solicitud-pti'},
      'ampliacion_pti': {'mensaje': 'Plazo caducado', 'boton': null, 'url': 'https://x', 'formulario_app': null, 'tono': 'mal'},
    });

    expect(t.ptiVencido, isTrue);
    expect(t.vigenciaPti!.debeReiniciar, isTrue);
    expect(t.ampliacionPti!.tieneBoton, isFalse);
    expect(t.acciones.single.boton, 'Iniciar nuevamente el proceso');
  });

  testWidgets('la revisión del TI pide la foto de cada integrante', (tester) async {
    tester.view.physicalSize = const Size(800, 3200);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(() => tester.view.resetPhysicalSize());

    final form = SolicitudFormulario.fromJson({
      'habilitada': true,
      'motivo_no_puede': null,
      'tesistas': [
        {'id': 5, 'nombre': 'Quispe, Ana'},
        {'id': 8, 'nombre': 'Mamani, Luis'},
      ],
      'valores': {'titulo': 'Mi investigación formativa', 'celulares': '987654321', 'domicilio': '', 'revision': 'primera'},
      'opciones': {
        'revisiones': [
          {'valor': 'primera', 'texto': 'Primera revisión'},
          {'valor': 'segunda', 'texto': 'Segunda revisión'},
        ],
      },
      'archivos': {
        'documento': {'extensiones': ['doc', 'docx'], 'max_mb': 10},
        'originalidad': {'extensiones': ['pdf'], 'max_mb': 10},
        'comprobantes': {'extensiones': ['pdf', 'jpg', 'png'], 'max_mb': 10, 'max_archivos': 5},
        'fotos': {'extensiones': ['jpg', 'jpeg', 'png'], 'max_mb': 5},
      },
      'pago': ['100.00', '15', 'Revisión de Trabajo de Investigación'],
    });
    expect(form.integrantes.map((i) => i.id), [5, 8]);

    await tester.pumpWidget(ProviderScope(
      overrides: [solicitudFormularioProvider(TipoSolicitud.revisionTi).overrideWith((ref) async => form)],
      child: const MaterialApp(home: SolicitudTitulacionScreen(tipo: TipoSolicitud.revisionTi)),
    ));
    await tester.pumpAndSettle();

    expect(find.textContaining('código 15'), findsOneWidget);
    // Un recuadro de foto por integrante, con su nombre.
    expect(find.text('Mamani, Luis'), findsOneWidget);
    expect(find.text('Foto tamaño carné, JPG o PNG.'), findsNWidgets(2));
  });
}
