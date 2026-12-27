import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/application/auth_controller.dart';
import '../data/notificaciones_page.dart';
import '../data/notificaciones_repository.dart';

final notificacionesPageIndexProvider = StateProvider<int>((ref) => 1);

final notificacionesProvider = FutureProvider<NotificacionesPage>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  final page = ref.watch(notificacionesPageIndexProvider);
  return ref.watch(notificacionesRepositoryProvider).fetchNotificaciones(page: page);
});

/// Para el badge de la campanita — independiente de la lista paginada para
/// no tener que cargar la página 1 completa solo para mostrar un número.
final noLeidasCountProvider = FutureProvider<int>((ref) {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  return ref.watch(notificacionesRepositoryProvider).fetchNoLeidasCount();
});
