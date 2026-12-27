import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/application/auth_controller.dart';
import '../data/taqe_data.dart';
import '../data/taqe_repository.dart';

final taqeDataProvider = FutureProvider<TaqeData>((ref) async {
  ref.watch(authControllerProvider.select((s) => s.user?.id));
  final repository = ref.watch(taqeRepositoryProvider);
  return repository.fetchTaqeData();
});
