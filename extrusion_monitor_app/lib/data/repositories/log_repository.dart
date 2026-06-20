import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';

/// Repositori untuk mengelola pengiriman log produksi ke API.
class LogRepository {
  final DioClient _dio;

  LogRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  /// Mengirimkan log produksi baru ke server.
  Future<void> submitLog(Map<String, dynamic> body) async {
    await _dio.post(
      ApiEndpoints.logs,
      data: body,
    );
  }
}
