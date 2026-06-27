import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';
import '../models/heater_config_model.dart';

/// Repositori untuk mengelola konfigurasi zona heater per mesin.
class HeaterConfigRepository {
  final DioClient _dio;

  HeaterConfigRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  /// Mengambil semua zona heater (aktif + nonaktif) untuk mesin [machineId].
  Future<List<HeaterConfigModel>> getAllHeaters(int machineId) async {
    final response = await _dio.get(
      ApiEndpoints.machineHeaters(machineId),
      queryParameters: {'include_inactive': 1},
    );
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => HeaterConfigModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Membuat zona heater baru untuk mesin [machineId].
  Future<void> createHeater(int machineId, Map<String, dynamic> body) async {
    await _dio.post(ApiEndpoints.machineHeaters(machineId), data: body);
  }

  /// Memperbarui zona heater [configId] pada mesin [machineId].
  Future<void> updateHeater(
    int machineId,
    int configId,
    Map<String, dynamic> body,
  ) async {
    await _dio.put(ApiEndpoints.machineHeater(machineId, configId), data: body);
  }

  /// Toggle status aktif zona heater [configId] pada mesin [machineId].
  Future<void> toggleHeater(int machineId, int configId) async {
    await _dio.patch(ApiEndpoints.machineHeaterToggle(machineId, configId));
  }
}
