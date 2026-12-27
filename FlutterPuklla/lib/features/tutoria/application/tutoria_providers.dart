import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/application/auth_controller.dart';
import '../data/tutoria_data.dart';
import '../data/tutoria_repository.dart';

final tutoriaDataProvider = FutureProvider<TutoriaData>((ref) async {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  final repository = ref.watch(tutoriaRepositoryProvider);
  return repository.fetchTutoriaData();
});
