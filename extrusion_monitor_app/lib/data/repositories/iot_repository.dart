import '../models/iot_sensor_model.dart';
import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';

/// Repositori untuk mengambil data sensor IoT terbaru dari server.
///
/// Endpoint: GET /api/v1/iot/readings/latest/{machineId}
/// Response 404 dikonversi menjadi null (belum ada data dari ESP32).
class IotRepository {
  final DioClient _dio;

  IotRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  /// Mengambil data sensor ESP32 terbaru untuk mesin tertentu.
  ///
  /// Mengembalikan [IotSensorModel] jika data tersedia,
  /// atau null jika respons 404 (mesin belum pernah mengirim data).
  Future<IotSensorModel?> getLatestSensor(int machineId) async {
    try {
      final response = await _dio.get(ApiEndpoints.iotLatest(machineId));

      // Ambil objek data dari dalam wrapper response API
      final data = response.data?['data'];
      if (data == null || data is! Map<String, dynamic>) return null;

      return IotSensorModel.fromJson(data);
    } catch (e) {
      // Tangkap DioException 404 dan kembalikan null secara eksplisit
      rethrow;
    }
  }
}
