import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/application/auth_controller.dart';
import '../data/calificacion.dart';
import '../data/calificaciones_repository.dart';
import '../data/matricula.dart';

final matriculasProvider = FutureProvider<List<Matricula>>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  return ref.watch(calificacionesRepositoryProvider).fetchMatriculas();
});

final calificacionesProvider = FutureProvider<CalificacionesResponse>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  return ref.watch(calificacionesRepositoryProvider).fetchCalificaciones();
});
