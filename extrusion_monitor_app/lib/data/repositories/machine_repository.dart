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
}
