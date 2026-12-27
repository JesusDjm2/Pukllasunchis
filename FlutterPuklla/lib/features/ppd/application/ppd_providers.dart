import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/application/auth_controller.dart';
import '../data/ppd_data.dart';
import '../data/ppd_repository.dart';

final calificacionesPpdProvider = FutureProvider<CalificacionesPpd>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  return ref.watch(ppdRepositoryProvider).fetchCalificaciones();
});

final periodoPpdProvider = FutureProvider<PeriodoPpd?>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  return ref.watch(ppdRepositoryProvider).fetchPeriodo();
});
