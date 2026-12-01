import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/network/dio_client.dart';
import 'ppd_data.dart';

final ppdRepositoryProvider = Provider<PpdRepository>((ref) => PpdRepository(ref.watch(dioProvider)));

class PpdRepository {
  const PpdRepository(this._dio);

  final Dio _dio;

  Future<CalificacionesPpd> fetchCalificaciones() async {
    try {
      final r = await _dio.get<Map<String, dynamic>>('/ppd/calificaciones');
      return CalificacionesPpd.fromJson(r.data!['data'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throwApiException(e);
    }
  }

  /// null si no hay periodo PPD activo (404 esperado, no es un error).
  Future<PeriodoPpd?> fetchPeriodo() async {
    try {
      final r = await _dio.get<Map<String, dynamic>>('/ppd/periodo-actual');
      return PeriodoPpd.fromJson(r.data!['data'] as Map<String, dynamic>);
    } on DioException catch (e) {
      if (e.response?.statusCode == 404) return null;
      throwApiException(e);
    }
  }
}
