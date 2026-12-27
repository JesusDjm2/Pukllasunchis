import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/application/auth_controller.dart';
import '../data/curso.dart';
import '../data/curso_repository.dart';
import '../data/periodo_actual.dart';
import '../data/periodo_actual_repository.dart';

final periodoActualProvider = FutureProvider<PeriodoActual?>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  return ref.watch(periodoActualRepositoryProvider).fetch();
});

final cursosProvider = FutureProvider<List<Curso>>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  return ref.watch(cursoRepositoryProvider).fetchCursos();
});
