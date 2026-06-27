import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';
import '../models/heater_config_model.dart';
import '../models/machine_model.dart';
import '../models/machine_status_model.dart';

/// Repositori untuk mengelola permintaan data terkait mesin dari API.
class MachineRepository {
  final DioClient _dio;

  MachineRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  /// Mengambil daftar semua mesin aktif.
  Future<List<MachineModel>> getMachines() async {
    final response = await _dio.get(ApiEndpoints.machines);
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => MachineModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Mengambil status ON/OFF runtime untuk semua mesin.
  Future<List<MachineStatusModel>> getMachineStatus() async {
    final response = await _dio.get(ApiEndpoints.machinesStatus);
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => MachineStatusModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Mengambil daftar zona heater aktif berdasarkan [machineId].
  Future<List<HeaterConfigModel>> getHeaters(int machineId) async {
    final response = await _dio.get('${ApiEndpoints.machines}/$machineId/heaters');
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => HeaterConfigModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Mengambil semua mesin termasuk yang tidak aktif (untuk halaman Settings).
  Future<List<MachineModel>> getAllMachines() async {
    final response = await _dio.get(
      ApiEndpoints.machines,
      queryParameters: {'include_inactive': 1},
    );
    final list = response.data['data'] as List<dynamic>;
    return list
        .map((json) => MachineModel.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Membuat mesin baru.
  Future<void> createMachine(Map<String, dynamic> body) async {
    await _dio.post(ApiEndpoints.machines, data: body);
  }

  /// Memperbarui data mesin berdasarkan [id].
  Future<void> updateMachine(int id, Map<String, dynamic> body) async {
    await _dio.put(ApiEndpoints.machine(id), data: body);
  }

  /// Toggle status aktif mesin berdasarkan [id].
  Future<void> toggleMachine(int id) async {
    await _dio.patch(ApiEndpoints.machineToggle(id));
  }

  /// Generate device token ESP32 untuk mesin [machineId].
  /// Returns the response data map containing `token` and optional `note`.
  Future<Map<String, dynamic>> generateToken(int machineId) async {
    final response = await _dio.post(ApiEndpoints.machineDeviceToken(machineId));
    return response.data['data'] as Map<String, dynamic>;
  }

  /// Hapus (revoke) device token ESP32 untuk mesin [machineId].
  Future<void> revokeToken(int machineId) async {
    await _dio.delete(ApiEndpoints.machineDeviceToken(machineId));
  }
}
