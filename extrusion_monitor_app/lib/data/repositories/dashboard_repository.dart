import '../../core/constants/api_endpoints.dart';
import '../../core/network/dio_client.dart';
import '../models/dashboard_model.dart';

/// Repositori untuk mengambil data dashboard admin (mirror dari web Dashboard).
class DashboardRepository {
  final DioClient _dio;

  DashboardRepository({DioClient? dioClient}) : _dio = dioClient ?? DioClient();

  Future<DashboardModel> getDashboard() async {
    final response = await _dio.get(ApiEndpoints.dashboard);
    final data = response.data['data'] as Map<String, dynamic>;
    return DashboardModel.fromJson(data);
  }
}
