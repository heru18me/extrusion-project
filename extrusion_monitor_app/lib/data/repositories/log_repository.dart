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

  /// Mengambil daftar log dengan filter dan pagination.
  Future<Map<String, dynamic>> getLogs(Map<String, dynamic> params) async {
    final response = await _dio.get(ApiEndpoints.logs, queryParameters: params);
    return response.data as Map<String, dynamic>;
  }

  /// Mengekspor log ke PDF atau Excel.
  Future<void> exportLogs(String type, Map<String, dynamic> params) async {
    await _dio.get(ApiEndpoints.logsExport(type), queryParameters: params);
  }

  /// Mengambil data yield per mesin untuk grafik.
  Future<List<Map<String, dynamic>>> getYieldChart(int machineId) async {
    final response = await _dio.get(ApiEndpoints.logsYield(machineId));
    final data = response.data['data'] as List<dynamic>;
    return data.cast<Map<String, dynamic>>();
  }
}
